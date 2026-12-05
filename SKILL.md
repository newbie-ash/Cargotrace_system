---
name: cargotrace-engineering-standards
description: Domain rules, architecture patterns, geospatial routing standards, and testing rules for CargoTrace (Delixie). Apply whenever writing or reviewing Models, Services, Controllers, Vue/Inertia views, MapLibre maps, GSAP motion, or Tests.
---

# CargoTrace Domain & Engineering Skill

When developing or refactoring any feature in **CargoTrace (Delixie)**, strictly enforce these patterns and rules.

## 1. Service Layer & Controller Separation

- **NEVER** place state transition checks, ETA math, geospatial routing, or exception resolution logic inside a Controller.
- Controllers must only:
  1. Authorize the request (`$this->authorize(...)` or `RoleMiddleware`).
  2. Validate input via a dedicated `FormRequest`.
  3. Call a method on a Service class (`ShipmentService`, `TrackingService`, `RoutePathService`, `EtaService`, `ExceptionService`, `TariffEstimatorService`, `GeminiAiService`).
  4. Return an Inertia response, redirect, PDF download, or API JSON Resource.

## 2. Shipment State Machine Pattern

Always validate status transitions deterministically in `ShipmentService`:

```php
public const ALLOWED_TRANSITIONS = [
    'CREATED'    => ['BOOKED', 'CANCELLED'],
    'BOOKED'     => ['PICKED_UP', 'CANCELLED'],
    'PICKED_UP'  => ['IN_TRANSIT'],
    'IN_TRANSIT' => ['DELIVERED'],
    'DELIVERED'  => [], // Terminal state
    'CANCELLED'  => [], // Terminal state
];

public function canTransition(string $from, string $to): bool
{
    return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
}
```
- If a transition is invalid, throw a `DomainException` with an explicit message explaining why the transition is prohibited.

## 3. Append-Only Tracking Events

- `TrackingEvent` records are immutable history. Never call `update()` on an existing `TrackingEvent` to represent a new milestone.
- Always enforce chronological order (`occurred_at >= $latestEvent->occurred_at`).
- When simulating waypoints (`TrackingService::simulateNextCheckpoint()`), always delegate coordinate math to `RoutePathService::interpolateWaypoint()`.

## 4. Global Multimodal Routing & Antimeridian Rules

- **Antimeridian (`180°` Pacific):** Never draw linear longitude spans across `0°` when the shortest spherical route crosses `180°` (e.g., `KRPUS` → `USLAX`). Always unwrap polyline vertices and marker longitudes using `unwrapLongitudeSequence()` and compute viewport framing via `computeUnwrappedView()`, while normalizing popup coordinates and weather queries back to `[-180, 180]` via `normalizeLng()`.
- **Cross-Ocean Land Protection:** Never allow `LAND` trucking carriers across ocean-separated ports. Enforce `RoutePathService::isOverlandConnected()` in `ShipmentRequest::after()` and mirror `isLandRouteFeasible()` in `Shipments/Create.vue`.

## 5. External API Resilience & UI Motion Rules

- **HTTP Client:** Wrap external calls (Open-Meteo Weather, Gemini AI, Nominatim) in `try / catch` with timeouts/retries and safe fallback arrays.
- **GSAP Motion (`useGsapMotion.js`):**
  - Restrict entrance/reveal motion to scroll sections, containers, KPI counters, and card content staggers (`transform` + `opacity` only, `clearProps: 'transform,opacity'`).
  - Use the shared MapLibre globe view and respect reduced-motion preferences. Keep vehicle and overlay motion scoped to its component.
  - Always clean up contexts (`ctx.revert()`) on unmount, skip above-fold elements (`top < innerHeight * 0.95`), and respect `prefers-reduced-motion: reduce`.
- **File Modularity:** Keep Vue pages/components and utility modules cleanly decoupled below **300 lines**.

## 6. Mandatory Automated Test Coverage

Every new module or routing rule must include PHPUnit feature tests covering:
1. RBAC & customer tenant isolation (`401` / `403`).
2. Shipment FSM validation & chronological tracking constraints.
3. Cross-ocean `LAND` rejection (`422` validation errors) and Pacific Antimeridian waypoint interpolation (`MultimodalRoutingTest.php`).
4. ETA delay thresholds and API endpoint contracts.

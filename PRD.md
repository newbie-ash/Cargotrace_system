# Product Requirements Document (PRD) — CargoTrace (Delixie)

**Project Name:** CargoTrace (Delixie) — Global Shipment Visibility & Tracking Platform  
**Course:** Web Programming 2 (Final Project / UAS)  
**Target Timeline:** < 1 Month (< 30 Days)  
**Project Goal:** Build a production-grade Laravel 13 + Vue 3 software engineering portfolio platform that is thoroughly tested, cleanly documented, and ready for a live demo and code ownership interview.

---

## 1. Problem Statement & Solution

### 1.1 Problems Addressed
- Shipment visibility is fragmented across maritime, air cargo, and overland trucking operators.
- Customers lack real-time insight into transit milestones, weather risks, ETA accuracy, and carbon impact.
- Standard straight-line mapping cuts across continents and breaks on Trans-Pacific (`180°` Antimeridian) corridors.
- Operators need an actionable dashboard to triage delays and resolve logistics exceptions quickly.

### 1.2 CargoTrace Solution
- Unified management for shipments, manifests, carriers, strategic hubs, tariffs, and chronological events.
- Mode-specific global routing engine (`SEA` weighted ocean corridors including North Pacific & Panama Canal, `AIR` shortest Great-Circle arcs, `LAND` OSRM roads + ocean-separation guard).
- Individual project scenario: origin and destination are selected from global hubs rather than restricted to one group route; six exception types and multiple operational KPIs remain available.
- Interactive MapLibre GL globe and flat-map views with Open-Meteo weather telemetry.
- Deterministic delay detection, GLEC carbon accounting, DomPDF e-Bill of Lading export, and Gemini AI Copilot (`Fixie`).

---

## 2. Scope & System Boundaries

### 2.1 Implemented Scope
- Shipment lifecycle management enforcing backend Finite State Machine validation (`ShipmentService`).
- Append-only historical tracking timeline & MapLibre GL visualization (`SEA`, `AIR`, `LAND`, 3D vehicle icons, `180°` unwrapped Pacific routing).
- Cross-ocean `LAND` trucking prevention (`RoutePathService` + `ShipmentRequest` + frontend UI warning).
- Deterministic ETA vs. Expected Arrival delay classification and exception lifecycle (`OPEN` → `INVESTIGATING` → `RESOLVED`).
- Configurable delay alert at 6 hours by default; an unknown delay cause is not automatically classified as weather.
- Server-side RBAC for `admin`, `operator`, and `customer`, plus customer self-registration (`/register`). The web form requires a phone number and a confirmed password of at least eight characters. Company name is optional.
- Sanctum RESTful API, Open-Meteo weather integration (`/api/weather`), Vue-rendered analytics dashboard, DomPDF e-B/L export, and Google Gemini Copilot (`Fixie`).
- **Layered Motion & Smooth Scroll:** `motion-v` (`^2.13.0`) card reveal/hover presets (`motionPresets.js`), `lenis` (`^1.3.30` via `useLenis.js`) synchronized with GSAP `3.15` (`ScrollTrigger`, counters, curtain splash), and `useTheme.js` + `ThemeToggle.vue` Light/Dark mode switching with circular `View Transitions` wipe.
- **Live Currency & Tariff Benchmark Calibration:** `TariffEstimatorService` calculates live USD/IDR exchange rates (Frankfurter ECB + ExchangeRate-API cached failover to Rp 15.800) with public freight index metadata (`benchmark_source`).
- **Privacy & Automated Verification:** Public tracking omits free-text event descriptions and weather snapshots. Automated verification (`158` PHPUnit tests, `1143` assertions) covers server-side roles, shipment isolation, routing guardrails, live FX conversion fallback, and sign-out flows from full-bleed status pages.

### 2.2 Out-of-Scope
- Direct commercial EDI contracts with live customs agencies or real payment billing gateways.
- Hardware GPS transponder firmware integration.
- Microservice splitting (intentionally kept as a clean Service-Layer Monolith).

---

## 3. User Roles & Permissions Matrix

All web/Inertia and API endpoints enforce backend authorization (`RoleMiddleware`, Policies, FormRequests):

| Capability / Feature | Administrator (`admin`) | Operator (`operator`) | Customer (`customer`) |
| :--- | :---: | :---: | :---: |
| Manage Users & RBAC Roles | Yes | No | No |
| Manage Master Data (`Carriers`, `Locations`) | Yes | View only | No |
| View Operational Dashboard & Charts | Yes | Yes | No (Customer Portal) |
| Create & Update Shipments | Yes | Yes | No |
| Log & Simulate Tracking Events | Yes | Yes | No |
| Create, Investigate & Resolve Exceptions | Yes | Yes | View Relevant Only |
| View Own Shipments, Timeline, Route Map & e-B/L | Yes | Yes | Yes (Strictly Own) |
| Use the authenticated tariff and emissions calculator | Yes | Yes | Yes |
| Query AI Copilot (`Fixie`) | Yes | Yes | Yes (Scoped) |
| View System Audit Logs (`/audit-logs`) | Yes | No | No |

---

## 4. Functional Requirements & Business Rules

### FR-01: Shipment Lifecycle & State Machine
- **Status Flow:** `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED` (plus pre-transit `CANCELLED`).
- **Validation:** Enforced in `ShipmentService`; terminal states (`DELIVERED`, `CANCELLED`) block further mutations.

### FR-02: Historical Tracking & Chronological Timeline
- **Append-Only Rule:** Past `TrackingEvent` rows are never overwritten to simulate new states.
- **Validation:** `occurred_at` must be monotonic (`>=` latest event).
- **Simulation:** `TrackingService::simulateNextCheckpoint()` steps waypoints along real Pacific sea corridors (`SEA`), Great-Circle airways (`AIR`), or overland highways (`LAND`).

### FR-03: Deterministic ETA, Delay Engine & Exception Management
- Compares `estimated_arrival` against `expected_arrival` (`LOW`, `MEDIUM`, `HIGH` severity brackets).
- Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` across `OPEN` → `INVESTIGATING` → `RESOLVED`.

### FR-04: Global Multimodal Routing, Maps & Weather API
- **SEA:** Haversine-weighted Dijkstra sea lanes avoiding landmasses (Malacca, Suez, Panama Canal, North Pacific `180°` wrap).
- **AIR:** Shortest spherical Great Circle arc with unwrapped `[-180..+360]` MapLibre polyline geometry.
- **LAND:** Live OSRM road geometry + Trans-Java fallback, blocked across separated oceans on both backend and UI.
- **Weather:** Cached Open-Meteo integration (`ExternalIntegrationService`) displaying live temperature, wind speed, and maritime safety badges.

### FR-05: Operational Dashboard, Tariff Calculator & AI Copilot
- Database-backed shipment and carrier charts, eight staff KPIs, and four customer KPIs. All three roles plus public/auth pages share Warm Paper Light Mode and Midnight Violet Dark Mode (`#14033E`/`#1E055E`/`#966DFF`/`#E8DFFF`) via a persistent floating pill with circular View Transition switching.
- The public and authenticated calculators estimate freight cost (USD & cached live IDR FX), benchmark source attribution, transit duration, and CO2e. On `/calculator`, the selected vehicle remains visible above the result in a smaller size.
- Draggable Gemini AI Copilot (`Fixie`) grounded strictly to user-authorized shipment records.

### FR-06: REST API & Quality Contract
- Laravel Sanctum authentication (`/api/login`, `/api/logout`, `/api/user`), shipment/tracking/exception endpoints, public tracking (`/track-public` on the web routes), and consistent HTTP status codes (`200`, `201`, `401`, `403`, `404`, `422`).

### FR-07: Account Access and Status Pages
- Signed-in users can end their session through **Keluar ke Beranda** on web status pages. Public landing navigation shows the dashboard action for a signed-in user.
- Full-bleed Web status pages (`Error.vue`, `Maintenance.vue`, `delixie-status.blade.php`) use `auth-harbor.webp`, directional dark scrims, and `#ff6eb4` typography, while API errors keep their JSON contract.

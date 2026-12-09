# System Architecture & Technical Blueprint — CargoTrace (Delixie)

This document defines the architectural standards, service layer boundaries, database schema, geospatial routing engine, and integration patterns for **CargoTrace**.

---

## 1. Technology Stack

- **Application Backend:** PHP 8.3+, Laravel 13.x (`laravel/framework: ^13.17`)
- **Database:** SQLite (Local / CI) & MySQL 8+ (Production InnoDB, composite indexes, strict foreign keys)
- **Frontend SPA Bridge & UI:** Vue 3.5 (`@inertiajs/vue3: ^3.10`), Inertia.js Laravel (`^3.6`), Vite 8, Tailwind CSS v4 (`@tailwindcss/vite`)
- **Geospatial & 3D Visualization:** MapLibre GL (6.20) handles globe and flat projections. World Atlas and topojson-client provide local land geometry. OSRM provides driving routes, and Esri provides satellite imagery.
- **Motion, Smooth Scroll & Data Visualization:** `motion-v` (`^2.13.0` with `<MotionConfig reducedMotion="user">` & `motionPresets.js`), `lenis` (`^1.3.30` via `useLenis.js`), GSAP (`^3.15.1` + `ScrollTrigger`), Chart.js (`^4.6.1`) canvas Bar & Doughnut charts (theme-synced via `dashboardCharts.js`), and Lucide (`^1.0.0`) icons.
- **Theme Engine & Styling Tokens:** CSS custom property Light/Dark theming in `app.css` / `delixie-landing.css` managed by `useTheme.js` + `ThemeToggle.vue` (`localStorage` key `delixie.theme`, inline pre-paint script in `app.blade.php`, circular `View Transitions` wipe).
- **PDF & Reporting:** `barryvdh/laravel-dompdf` (`^3.1`), Client-side SVG QR & SHA-256 Digest
- **AI & External Integrations:** Google Gemini (`gemini-3.5-flash-lite` via `GeminiAiService`), Open-Meteo Weather API, Nominatim Geocoding, Frankfurter / open.er-api Exchange Rate APIs
- **API, Security & Auth:** RESTful JSON API, Laravel Sanctum (`^4.0`), `WebRegisterRequest`, `CheckMaintenanceMode`, `SecurityHeadersMiddleware`, Role Middleware & Laravel Policies
- **Testing & QA Tools:** PHPUnit `12.5.12` (`158` tests / `1143` assertions), Laravel Pint, and Puppeteer / Edge Headless Chromium visual verification.

---

## 2. Layered Architecture Guideline

CargoTrace strictly separates HTTP transport concerns from domain logic using a **Service Layer Pattern**:

`Browser / API Client` → `Routes + Middleware` → `Controllers + FormRequests / Policies` → `Service Layer (app/Services/)` → `Eloquent Models / External APIs`

### 2.1 Layer Responsibilities
1. **Routes & Middleware (`routes/web.php`, `routes/api.php`):**
   - Route definition, authentication (`auth`, `auth:sanctum`), and role-based access middleware (`role:admin,operator,customer`).
2. **FormRequests & Policies (`app/Http/Requests/`, `app/Policies/`):**
   - Input validation (`422 Unprocessable Entity` on failure, including cross-ocean `LAND` trucking check in `ShipmentRequest::after()`) and resource-level authorization (`ShipmentPolicy`, `ExceptionPolicy`) ensuring Customers can only access their own shipments (`403 Forbidden` otherwise).
3. **Controllers (`app/Http/Controllers/`, `app/Http/Controllers/Api/`):**
   - Thin orchestrators: receive validated payloads, invoke dedicated Service classes, and return Inertia responses (`Inertia::render`), redirects, PDF downloads, or JSON resources.
4. **Service Layer (`app/Services/`):**
   - Houses all business rules, FSM state transitions, chronological guards, antimeridian route interpolation, ETA/delay math, Gemini AI grounding, and transactional boundaries (`DB::transaction`).
5. **Models & Persistence (`app/Models/`):**
   - Eloquent definitions, relationships, scopes, and casts.

---

## 3. Core Service Layer Design (9 Services)

### 3.1 `ShipmentService`
- Generates unique shipment numbers (`CT-YYYY-XXXXXX`).
- Persists shipments and `shipment_items` atomically inside `DB::transaction()`.
- Enforces the **Shipment Finite State Machine**:
  - `CREATED` → `BOOKED`, `CANCELLED`
  - `BOOKED` → `PICKED_UP`, `CANCELLED`
  - `PICKED_UP` → `IN_TRANSIT`
  - `IN_TRANSIT` → `DELIVERED`
  - `DELIVERED` / `CANCELLED` → *(Terminal State)*

### 3.2 `TrackingService`
- Appends immutable `TrackingEvent` records (strictly **append-only**).
- Enforces non-decreasing `occurred_at` chronology.
- Uses `RoutePathService::interpolateWaypoint()` during checkpoint simulation (`simulateNextCheckpoint`) so coordinates advance along real maritime corridors or shortest Pacific Great Circle arcs rather than crossing landmass backwards.
- Dispatches customer notifications (`ShipmentEventNotification`) and audit entries.

### 3.3 `RoutePathService`
- Validates overland road feasibility (`isOverlandConnected`) comparing island/continental regions (`JAVA` = `IDJKT`/`IDSUB` permitted; cross-ocean routes like `KRPUS` → `USLAX` blocked for `LAND` carriers).
- Interpolates checkpoints across real world shipping chokepoints (`KRPUS`/`CNSHA`/`SGSIN` ↔ `USLAX` via Trans-Pacific, `NLRTM` ↔ `USLAX` via Panama Canal, `SGSIN` ↔ `NLRTM` via Suez) and spherical Great Circle paths (`AIR`) normalized to `[-180, 180]`.

### 3.4 `EtaService`
- Compares `estimated_arrival` against `expected_arrival`: `delay_hours = max(0, (eta - expected) / 3600)`.
- Uses the configured 6-hour alert threshold and configurable severity bands (`LOW`, `MEDIUM`, `HIGH`) from `config/cargotrace.php`.
- Reports unknown-cause delays without creating a misleading `WEATHER_DELAY` exception.

### 3.5 `ExceptionService`
- Manages `ShipmentException` lifecycle (`OPEN` → `INVESTIGATING` → `RESOLVED`) across 6 exception categories (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`).
- Calculates resolution duration for operational SLA KPIs.

### 3.6 `TariffEstimatorService`
- Computes shipping rates across `SEA`, `AIR`, and `LAND` tariff schedules (`shipping_tariffs` including `benchmark_source` reference metadata), route distance (antimeridian-safe Haversine), transit duration, and GLEC carbon emissions.
- Resolves live USD/IDR exchange rates (`getUsdToIdrRate`) via Frankfurter (ECB) and ExchangeRate-API (`open.er-api`) with `Cache::put` TTL caching and static fallback (`15800`).

### 3.7 `ExternalIntegrationService`
- Integrates Open-Meteo Weather & Nominatim Geocoding via Laravel HTTP client (`timeout`, retries, `Cache::remember`) with safe fallback payloads on outage.

### 3.8 `GeminiAiService`
- Grounds `Fixie` Copilot queries with scoped active shipment telemetry (`Gemini 3.5 Flash Lite`) and provides deterministic rule fallback if `services.gemini.api_key` is unconfigured.

### 3.9 `AuditLogService`
- Records immutable `audit_logs` (`shipment.created`, `tracking_event.appended`, `shipment.status_changed`, `exception.resolved`) with actor, IP, user agent, and old/new JSON diffs.

---

## 4. Frontend Modular Architecture (`< 300` Lines Guideline)

- **Layout, Motion, Smooth Scroll & Theme (`resources/js/Composables/`, `resources/js/Utils/`):**
  - `useGsapMotion.js`: Centralizes GSAP `usePageEntrance`, `useStaggerEntrance`, `useScrollReveal` (with above-fold guard & `onLeave` fallback), and `useCountUp`, always calling `ctx.revert()` on unmount and respecting `prefers-reduced-motion: reduce`.
  - `motionPresets.js` + `motion-v`: Provides `landingCardMotion` (`once: true, amount: 0.15`) and `dashboardCardMotion` entrance/hover presets wrapped inside `<MotionConfig reducedMotion="user">` in `app.js`.
  - `useLenis.js` + `lenis`: Coordinates smooth scrolling with GSAP `ScrollTrigger.update`, excludes `dialog` and `[data-lenis-prevent]` overlays, throttles heavy landing WebGL orbit/dash animations via `lenis-scrolling`, and guards map wheel zoom with `Ctrl`/`Meta`.
  - `useTheme.js` + `ThemeToggle.vue`: Toggles `html.dark` / `data-theme`, avoids `:global(html.dark)` inside `<style scoped>` (stripped by Vite 8 LightningCSS) by driving CSS custom properties (`app.css`, `delixie-landing.css`) and explicit component class bindings (`.auth-stage--dark`, `.workspace-theme`, chart `--color-chart-*` variables).
  - `useSakuraRain.js` + `sakura-rain`: Mounts a click-through, `prefers-reduced-motion`-aware petal canvas (`zIndex: 60`) exclusively on editorial auth pages (`GuestLayout.vue` when `editorial` is true) and calls `destroy()` on unmount.
- **Geospatial Utilities (`resources/js/Utils/`):**
  - `nauticalCorridors.js` (`281` lines): Haversine-weighted Dijkstra sea corridor router (`HUB_COORDS`, `SEA_EDGES`), `unwrapLongitudeSequence`, `normalizeLng`, `shortestDeltaLng`, and `isLandRouteFeasible`.
  - `routePathGenerator.js` (`157` lines): Great-Circle `AIR` arcs, `SEA` corridors, OSRM `LAND` fetching, antimeridian-safe `calculateBearing` & `buildDenseRoute`.
  - `vehicleMarkers3d.js` (`152` lines): Top-down 3D shaded SVG vessel, plane, and truck markers rotated dynamically by heading.
- **Role-Based Portals & Landing (`resources/js/Pages/`, `resources/js/Components/`):**
  - The public landing page composes `LandingSplash.vue`, `HeroSection.vue` (`#delixie-hero-cutout` & hover video), `LandingServices.vue`, `LandingTransport.vue`, `HubNetwork.vue`, and `FloatingUtilityWidget.vue`. The hub map uses one MapLibre instance for globe and Mercator projections, preloaded smoothly via `requestIdleCallback` with local land geometry, `Ctrl`/`Meta` scroll guard (avoiding `cooperativeGestures` dark flashes), and optional external imagery and labels.
  - `AuthenticatedLayout.vue` chooses staff or customer navigation. Both use a sticky pill (`NavbarPill`, `AdminTopNavPill`, `CustomerNavbar`) with Light/Dark theme toggle and semantic tokens from `resources/css/app.css`. `ShipmentRouteMap.vue` shares route rendering across shipment and customer views. Mobile initially uses the bundled light vector map.
  - The authenticated calculator switches from a full-size vehicle preview to a compact image above the result. Its result mode drives the image after submission.
  - The Next.js prototype lives in `landing-next/` and has a separate build.

### 4.1 Web errors and session boundaries

- `bootstrap/app.php` renders 403, 404, 419, 500, and 503 as Inertia status pages for web requests. The web fallback loads session middleware for unmatched browser URLs. API errors retain JSON responses.
- The status page uses `sessionActive` to show a public link or an explicit `POST /logout` action. Logout invalidates the server session, regenerates the CSRF token, and clears Inertia history before redirecting to the landing page.
- Authenticated responses with a web session use `Cache-Control: private, no-store`. Inertia history encryption is enabled for authenticated HTTPS requests.
- The maintenance middleware serves the scheduled status page and returns HTTP 503 JSON for API requests during maintenance. Blade 403/503 fallbacks share a standalone design.

---

## 5. Database Schema (Core Tables)

1. **`users`** — `id`, `name`, `email`, `password`, `role` (`admin`, `operator`, `customer`), `phone`, `company_name`
2. **`carriers`** — `id`, `code`, `name`, `transport_mode` (`SEA`, `AIR`, `LAND`, `MULTIMODAL`), `contact_email`, `contact_phone`, `is_active`
3. **`locations`** — `id`, `code`, `name`, `city`, `country`, `type` (`PORT`, `AIRPORT`, `WAREHOUSE`, `HUB`), `latitude`, `longitude`, `is_active`
4. **`shipments`** — `id`, `shipment_number`, `reference_number`, `customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `created_by`, `cargo_type`, `total_weight_kg`, `total_volume_cbm`, `expected_departure`, `expected_arrival`, `estimated_arrival`, `actual_arrival`, `current_status`, `current_lat`, `current_lng`, `is_delayed`, `delay_duration_hours`, `delay_severity`, `delay_reason`
5. **`shipment_items`** — `id`, `shipment_id`, `sku`, `description`, `quantity`, `weight_kg`, `volume_cbm`, `declared_value`
6. **`tracking_events`** — `id`, `shipment_id`, `location_id`, `created_by`, `status`, `event_type`, `latitude`, `longitude`, `description`, `weather_snapshot` (JSON), `occurred_at`
7. **`shipment_exceptions`** — `id`, `shipment_id`, `tracking_event_id`, `reported_by`, `resolved_by`, `exception_type`, `severity`, `status`, `description`, `resolution_notes`, `detected_at`, `resolved_at`
8. **`shipping_tariffs`** — `id`, `transport_mode`, `service_name`, `benchmark_source`, `base_fee_usd`, `rate_per_kg_usd`, `rate_per_km_usd`, `min_weight_kg`, `avg_speed_kmh`, `handling_hours`, `is_active`
9. **`notifications`** — Laravel UUID notification records linked to `User`
10. **`audit_logs`** — `id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `user_agent`
11. **`system_settings`** — Dynamic operational configuration parameters (geocoding/weather providers)

# CargoTrace (Delixie) — Global Shipment Visibility & Tracking Platform

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Inertia 3](https://img.shields.io/badge/Inertia.js-3.x-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-v4.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MapLibre GL](https://img.shields.io/badge/MapLibre_GL-6.20-396B94?style=for-the-badge&logo=maplibre&logoColor=white)](https://maplibre.org)
[![GSAP](https://img.shields.io/badge/GSAP-3.15-88CE02?style=for-the-badge&logo=greensock&logoColor=white)](https://gsap.com)
[![Test Suite](https://img.shields.io/badge/Tests-124%20Passed%20(813%20Assertions)-brightgreen?style=for-the-badge&logo=phpunit&logoColor=white)](tests/)

> **Academic Milestone:** Web Programming 2 Final Project (UAS)  
> **Architecture:** Service-Layer Monolith with Inertia.js (Vue 3) & RESTful Sanctum API  
> **UI Design Language:** Delixie Obsidian Telemetry — Deep Obsidian Canvas (`#101820`), Studio Surface (`#0B1218`), Coral Accent (`#F43F5E`), Ice Frost (`#B8D0DE`), and Crisp High-Contrast Typography (`#F0F5F7`).

---

## Platform Interface & Screenshots

### 1. Public Landing Page, 3D Globe & Multimodal Fleet Showcase
*Interactive Three.js / Globe.gl 3D Digital Twin with preserved native rotation, bilingual toggle (ID/EN), scroll-triggered GSAP reveals, live Maritime Bottleneck Ticker, Ocean/Air/Overland fleet showcase (`#fleet`), public shipment tracker, tariff & CO₂ calculator, and interactive world map.*

| Hero & 3D Globe (`/`) | Multimodal Fleet Showcase (`/#fleet`) |
|:---:|:---:|
| ![CargoTrace Landing Hero](docs/screenshots/landing_page_preview.png) | ![Multimodal Fleet Showcase](docs/screenshots/landing_fleet_showcase.png) |

**Interactive route map on the landing page**

![CargoTrace Intercontinental Route Map](docs/screenshots/landing_route_map_preview.png)

---

### 2. Administrator Operational Command Dashboard
*Full executive mission control for Administrators featuring status volume bar chart, fleet allocation donut, 8 Bento KPI cards with GSAP stagger & count-up motion, delay review queue, carrier SLA scorecard, and full RBAC + Audit Log sidebar navigation.*

![CargoTrace Operational Admin Dashboard](docs/screenshots/admin_dashboard_preview.png)

---

### 3. Operator Logistics Dispatcher Dashboard
*Role-scoped operational workspace for Dispatchers (`OPERATOR`) displaying live active shipment analytics, SLA compliance metrics, and quick dispatch tools while locking Admin-only User/RBAC management out of scope.*

![CargoTrace Operator Dispatcher Dashboard](docs/screenshots/operator_dashboard_preview.png)

---

### 4. Customer Interactive Cargo Tracking Portal
*Streamlined customer workspace featuring role-isolated shipment counts, 30s live telemetry auto-sync, searchable cargo list, chronological checkpoint timeline, and responsive MapLibre GL route simulation with 3D transport icons. The mobile map defaults to a locally bundled vector land layer; satellite imagery remains optional when external tiles are available.*

![CargoTrace Customer Tracking Dashboard](docs/screenshots/customer_dashboard_preview.png)

---

### 5. Shipments Split View & Official e-Bill of Lading Archive
*Split-screen tracking workbench with aligned scrollable cargo selector and de-noised legal e-Bill of Lading archive supporting DomPDF export, client-side SVG QR codes, and SHA-256 verification seals.*

| Shipments Split View (`/shipments`) | Official e-B/L & Documents (`/documents`) |
|:---:|:---:|
| ![Shipments Split View](docs/screenshots/shipments_split_preview.png) | ![CargoTrace Document Catalog](docs/screenshots/documents_preview.png) |

---

### 6. Customer Self-Registration & Authentication
*Role-locked onboarding flow (`/register`) and glassmorphic authentication cards (`/login`) over live telemetry wave canvas backgrounds.*

| Customer Registration (`/register`) | Liquid Glass Login (`/login`) |
|:---:|:---:|
| ![Customer Registration](docs/screenshots/customer_register_preview.png) | ![Liquid Glass Login](docs/screenshots/login_preview.png) |

---

## 1. Problem Statement & Executive Summary

International freight forwarding and multimodal logistics (maritime, air, and land cargo) face persistent operational blind spots:
- **Fragmented Visibility:** Shippers and consignees lack unified, real-time tracking across sea lanes, air airways, and overland trucking corridors.
- **Unrealistic Naïve Routing Bugs:** Standard straight-line map polylines cut across continents and fail when crossing the 180° International Date Line (Trans-Pacific routes like Korea → USA).
- **Undetected Delays & Weak Audit Trails:** Port congestion, customs holds, and maritime weather disrupt schedules without deterministic alerts or tamper-evident event history.

**CargoTrace (Delixie)** resolves these challenges through a Laravel 13 + Vue 3 Service-Layer platform featuring append-only chronological tracking, Antimeridian-aware world multimodal routing (`RoutePathService` + `nauticalCorridors.js`), deterministic ETA/delay evaluation, GLEC green carbon accounting, DomPDF e-Bill of Lading verification, a Gemini-powered draggable AI Copilot (`Fixie`), and strict server-side RBAC.

---

## 2. Core Feature Highlights

### 2.1 Multimodal Shipment Lifecycle & Finite State Machine
- Monotonic status progression: `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`.
- Controlled pre-transit cancellation: `CREATED` / `BOOKED` → `CANCELLED`.
- Terminal state locks preventing mutations once `DELIVERED` or `CANCELLED`.
- Atomic transaction registration with unique tracking IDs (`CT-YYYY-XXXXXX`) via `ShipmentService`.

### 2.2 Global Mode-Aware Routing & Antimeridian (`180°`) Support
- **Maritime (`SEA`):** Weighted Dijkstra shortest ocean path routing across real global corridors including Trans-Pacific North routes (`KRPUS`/`CNSHA`/`SGSIN` ↔ `USLAX` crossing the `180°` Pacific continuously), the Panama Canal (`NLRTM` ↔ `USLAX`), Malacca Strait, Suez Canal, and Java Sea — avoiding landmass shortcuts.
- **Air Freight (`AIR`):** Shortest spherical Great-Circle flight arcs across the Pacific/polar corridors with monotonic longitude unwrapping (`unwrapLongitudeSequence`).
- **Overland Trucking (`LAND`):** Live driving road geometry fetched from OSRM (`router.project-osrm.org`) with curated Trans-Java toll fallback (`IDJKT` ↔ `IDSUB`) and strict cross-ocean validation in both `Shipments/Create.vue` and `ShipmentRequest.php` rejecting ocean-separated `LAND` routes (e.g., Korea → USA).
- **3D Mode-Specific Markers & Simulation:** Custom top-down rotated 3D ship, cargo aircraft, and box-truck markers (`vehicleMarkers3d.js`) gliding smoothly across unwrapped MapLibre camera bounds (`computeUnwrappedView`).
- **Mobile Map Resilience:** Customer desktop and mobile views share `ShipmentRouteMap.vue` and MapLibre GL. Mobile starts with the bundled `world-atlas` land geometry in a dark vector style, so coastlines and routes remain visible without raster tile access. Satellite mode uses Esri imagery; tile errors return mobile users to the local vector style. The map container has a bounded mobile height to initialize at a measurable size.

### 2.3 Append-Only Chronological Tracking Engine
- Non-decreasing timestamp validation in `TrackingService`: checkpoints cannot be inserted earlier than the latest recorded event.
- Shipment state machine rejects skipped, backward, and terminal transitions.
- Realistic checkpoint simulation (`RoutePathService::interpolateWaypoint`) generating waypoints strictly along the real Pacific/maritime/air corridor rather than naive straight lines.

### 2.4 Deterministic ETA & Rule-Based Delay Engine
- Evaluates `estimated_arrival` against `expected_arrival` inside `EtaService`.
- Marks a shipment delayed at 6 hours by default (`CARGOTRACE_DELAY_ALERT_HOURS`); the threshold is configurable.
- Configurable severity classification:
  - `0 < delay <= 6 hours`: `LOW`
  - `6 < delay <= 24 hours`: `MEDIUM`
  - `> 24 hours`: `HIGH`
- A detected delay triggers an alert, not an automatic weather exception; operators record the cause when it is known.
- Structured exception lifecycle (`OPEN` → `INVESTIGATING` → `RESOLVED`) covering `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`.

### 2.5 Green Logistics Carbon Accounting (GLEC Framework)
- Deterministic CO₂e estimation across Calculator, Shipment Show, Split Cockpit, and e-B/L:
  - **Maritime Vessel (`SEA`):** `0.015 kg CO₂e / t·km`
  - **Overland Truck (`LAND`):** `0.095 kg CO₂e / t·km`
  - **Air Cargo Freighter (`AIR`):** `0.500 kg CO₂e / t·km`

### 2.6 Digital e-Bill of Lading, PDF Export & Cryptographic Seal
- Printable modal (`BillOfLadingModal.vue`) and DomPDF server-side document export (`barryvdh/laravel-dompdf`).
- Pure client-side SVG QR verification linking to public tracking (`/?track=CT-...`), SHA-256 verification digest, and native Web Share / clipboard fallback.

### 2.7 Modular Architecture (`< 300` Lines) & GSAP Motion System
- Decoupled Vue 3 micro-components kept strictly under 300 lines per file (`HeroFleetShowcase.vue`, `ShipmentSplitView.vue`, `useGsapMotion.js`, `nauticalCorridors.js`, `routePathGenerator.js`).
- Centralized GSAP 3.15 motion (`useGsapMotion.js`) scoped cleanly to scroll reveals (`ScrollTrigger`), container switches, and card content staggers while honoring `prefers-reduced-motion` and preserving native `HeroGlobe3D` 3D rotation.

---

## 3. AI Agents, Developer Tools & Engineering Skills

### 3.1 In-App AI Copilot Agent (`Fixie`)
- **Backend Engine (`app/Services/GeminiAiService.php` & `AiCopilotController`):** Powered by Google Gemini (`gemini-3.5-flash-lite` via `services.gemini.api_key`), grounded exclusively with tenant-scoped active shipment telemetry (`origin`, `destination`, `status`, `ETA`, `delay_hours`, `cargo_type`). Includes deterministic offline fallback responses if no API key is configured.
- **Frontend Interface (`DraggableAiCopilot.vue` & `FixieAssistantFab.vue`):** Repositionable pointer/touch-draggable floating copilot supporting delay diagnosis, tracking queries, and tariff advice scoped to the user's RBAC role.
### 3.2 Geospatial, Atmospheric & Motion Tools
| Tool / Library | Role in CargoTrace |
|---|---|
| **MapLibre GL (`6.20`) + `world-atlas`** | Shared customer desktop/mobile route renderer with satellite tiles, a locally bundled mobile vector basemap, unwrapped sea/air/land routes, 3D markers, and custom bounds framing. |
| **Globe.gl (`2.46`) + `topojson-client`** | Interactive 3D landing-page Digital Twin Earth with continuously rotating (`autoRotate`) trade arcs and port pins. |
| **GSAP (`3.15`) + `ScrollTrigger`** | GPU-friendly entrance, container switch, KPI count-up, and viewport-safe scroll reveals (`ctx.revert()` cleanup). |
| **Open-Meteo API** | Cached (`/api/weather`) port temperature, wind velocity, WMO weather codes, and maritime safety badges. |
| **OSRM Driving Engine + Nominatim** | Live highway geometry for connected overland `LAND` corridors and location geocoding fallback. |
| **Chart.js (`4.6`) & DomPDF (`3.1`)** | Interactive status/carrier analytics on dashboards and downloadable PDF waybills. |
| **Puppeteer + PHPUnit (`12.5`)** | Headless Chromium visual/DOM verification (1280px desktop & mobile drawer) and 132 automated feature tests. |

### 3.3 Engineering Skills & Agent Rules
Project coding standards and automation guardrails are codified in repository skills and instruction manifests:
- **Development assistants:** Antigravity and Codex were used to help build and maintain this website. Antigravity supported planning, implementation, and project workflow; Codex supported repository changes, responsive UI debugging, build verification, and documentation. Their output was reviewed against the codebase and tested.
- **Models used during development:** Antigravity — Gemini Flash 4.8; Codex — GPT 6.2 Astra and GPT 6 Sol. These are development assistants; the in-app Fixie copilot uses the separately documented Gemini model in section 3.1.
- **Domain & Architecture Skill ([`SKILL.md`](SKILL.md)):** Enforces Service-Layer separation, FSM state machine validation, append-only `TrackingEvent` chronology, and external API resilience.
- **Repository `.claude/skills/`:**
  - `laravel-best-practices` — Eloquent query optimization (N+1 prevention), FormRequests, DB transactions, security & config hygiene.
  - `testing-best-practices` — `RefreshDatabase` feature test isolation, HTTP contract assertions, and RBAC boundary proofs.
  - `tailwindcss-development` — Tailwind CSS v4 `@theme` design tokens, responsive drawer/grid layouts, and de-noised surfaces.
  - `infer-conventions` & `deploying-to-cloud` — Convention alignment and deployment checklist readiness.
- **Collaboration & Code Ownership Blueprint ([`AGENTS.md`](AGENTS.md)):** Enforces plan-before-coding, zero-assumption clarification, strict `< 300`-line file modularity, and **Code Ownership Breakdown** readiness per feature.

---

## 4. System Architecture & Service Layer Blueprint

CargoTrace strictly enforces the **Service Layer Pattern**. Controllers handle HTTP transport only and delegate domain logic to `app/Services/`:

```
HTTP / Inertia / Sanctum Request
        │
        ▼
FormRequest Validation & Policies (app/Http/Requests/, app/Policies/)
        │
        ▼
Thin Controllers (app/Http/Controllers/)
        │
        ├──▶ ShipmentService            (CRUD, FSM State Transitions, TX Safety)
        ├──▶ TrackingService            (Append-Only Checkpoints, Chronology Guard)
        ├──▶ RoutePathService           (World Sea Corridors, 180° Unwrap, Land Check)
        ├──▶ EtaService                 (Haversine ETA Math & Delay Severity)
        ├──▶ ExceptionService           (Incident Lifecycle & Resolution Metrics)
        ├──▶ TariffEstimatorService     (Multimodal Cost & GLEC CO₂ Estimator)
        ├──▶ ExternalIntegrationService (Open-Meteo Weather & Nominatim Cache)
        ├──▶ GeminiAiService            (Scoped Fixie Copilot AI Reasoning)
        └──▶ AuditLogService            (Immutable Mutation Audit Trail)
        │
        ▼
Eloquent ORM & SQLite / MySQL Database
```

---

## 5. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places as customer"
    USERS ||--o{ SHIPMENTS : "creates as operator"
    USERS ||--o{ AUDIT_LOGS : "triggers action"
    USERS ||--o{ NOTIFICATIONS : "receives"

    CARRIERS ||--o{ SHIPMENTS : "transports"

    LOCATIONS ||--o{ SHIPMENTS : "origin hub"
    LOCATIONS ||--o{ SHIPMENTS : "destination hub"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint location"

    SHIPMENTS ||--o{ TRACKING_EVENTS : "chronological timeline"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "cargo manifest items"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "operational incidents"
    SHIPMENTS ||--o{ AUDIT_LOGS : "audited entity"

    SHIPPING_TARIFFS {
        bigint id PK
        string transport_mode UK
        string service_name
        decimal base_fee_usd
        decimal rate_per_kg_usd
        decimal rate_per_km_usd
        integer avg_speed_kmh
        integer handling_hours
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        string reference_number
        string current_status
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        boolean is_delayed
        decimal delay_duration_hours
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        decimal total_weight_kg
        decimal total_volume_cbm
    }
```

---

## 6. Role-Based Access Control (RBAC) Matrix

| Feature / Resource | Administrator (`admin`) | Operator (`operator`) | Customer (`customer`) | Guest / Public |
|---|:---:|:---:|:---:|:---:|
| **Public Landing Page, 3D Globe & Fleet Showcase** | ✅ | ✅ | ✅ | ✅ |
| **Public Waybill Tracking (`/?track=`)** | ✅ | ✅ | ✅ | ✅ |
| **Customer Self-Registration (`/register`)** | ❌ (Redirect) | ❌ (Redirect) | ❌ (Redirect) | ✅ |
| **Operational Command Dashboard** | ✅ (Full View) | ✅ (Operational View) | ❌ | ❌ |
| **Customer Tracking Portal** | ❌ | ❌ | ✅ (Own Shipments) | ❌ |
| **Create Shipments (with LAND Ocean Validation)** | ✅ | ✅ | ❌ | ❌ |
| **Log & Simulate Checkpoints** | ✅ | ✅ | ❌ | ❌ |
| **Create & Resolve Exceptions** | ✅ | ✅ | View Relevant Only | ❌ |
| **Print & Download PDF e-B/L** | ✅ | ✅ | ✅ (Own Cargo) | ✅ (Public Verify) |
| **Audit Log Console (`/audit-logs`)** | ✅ | ✅ (Activity View) | ❌ | ❌ |
| **User Management & RBAC (`/users`)** | ✅ | ❌ | ❌ | ❌ |

---

## 7. RESTful API Specification (Sanctum Authenticated)

Authenticate via Bearer Token from `POST /api/login`.

- **Auth:** `POST /api/login`, `POST /api/logout`, `GET /api/user`
- **Shipments & Exceptions:** `GET /api/shipments`, `POST /api/shipments`, `GET /api/shipments/{id}`, `PUT /api/shipments/{id}`, `POST /api/shipments/{id}/events`, `POST /api/shipments/{id}/exceptions`, `PUT /api/exceptions/{id}/resolve`
- **Public & AI Telemetry:** `GET /api/tracking/public?shipment_number=CT-2026-XXXXXX`, `GET /api/weather?latitude={lat}&longitude={lng}`, `POST /api/copilot/ask`

---

## 8. Installation & Local Development Setup

### Prerequisites
- PHP >= 8.3 (SQLite3 / MySQL, cURL, MBString, BCMath, GD)
- Composer >= 2.x & Node.js >= 20.x

### Quickstart
```bash
git clone https://github.com/newbie-ash/Cargotrace_system.git
cd cargotracer
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Access the application at `http://127.0.0.1:8000`.

### Production deployment (Render)

1. Set `APP_KEY` as a persistent service secret. Generate it locally with `php artisan key:generate --show`, then copy the full `base64:...` value to Render **Environment**. Keep the same value across deploys; changing it invalidates encrypted data and sessions.
2. Configure `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for the production MySQL database in Render **Environment** (`DB_PORT` too, if it differs from 3306). Set `APP_URL` to the public HTTPS URL. The `render.yaml` placeholders prompt only when creating a new Blueprint; add them manually to an existing service.
3. Deploy with `AUTO_MIGRATE=true`. The container runs `php artisan migrate --force` before starting the web server and stops if the key, migrations, or cache build fail. Review the deploy logs if startup stops.
4. Never run `php artisan migrate:fresh --seed` or `php artisan db:seed` on production: `DatabaseSeeder` deliberately rejects production because the sample accounts use public passwords. The local quickstart above is for development only.
5. On the first production deployment, create an administrator without the demo seeder. Render Free has no interactive shell, so temporarily add `BOOTSTRAP_ADMIN=true`, `BOOTSTRAP_ADMIN_NAME`, `BOOTSTRAP_ADMIN_EMAIL`, and `BOOTSTRAP_ADMIN_PASSWORD` as service environment variables. Use a unique email and a password of at least 12 characters with uppercase, lowercase, a number, and a symbol. Deploy: after migrations, startup calls `php artisan cargotrace:bootstrap-admin --from-env`. It creates an admin only when none exists, and rejects missing or weak credentials. Once the admin is created, remove **all four** bootstrap variables from Render Environment and redeploy. Never commit these credentials or place the password in command arguments.
6. On a service with interactive shell access, run `php artisan cargotrace:bootstrap-admin` instead. The command asks for the name, email, and password with hidden password input. Public registration creates customer accounts only. If a production database was seeded before these safeguards, inspect and rotate or remove its demo credentials separately.

---

## 9. Default Demonstration Credentials

These accounts exist only after running the demo seeder outside production.

| Role | Email Address | Password | Intended Portal |
|---|---|---|---|
| **System Administrator** | `admin@cargotrace.app` | `password` | Full Mission Control, Users/RBAC & Audit Logs |
| **Logistics Dispatcher** | `operator@cargotrace.app` | `password` | Operational Dispatch, Shipments & Exception Handling |
| **Verified Customer** | `customer@cargotrace.app` | `password` | Scoped Customer Tracking Portal & e-B/L Documents |
| **New Customer Registration** | Self-Register at `/register` | Custom | Immediate Customer Tracking Access |

---

## 10. Automated Testing & Quality Assurance

```bash
php artisan test
```

**Latest Observed Verification Results:**
```json
{"tool":"phpunit","result":"passed","tests":124,"passed":124,"assertions":813,"duration_ms":16848}
```

### Key Feature Test Suites
- `tests/Feature/MultimodalRoutingTest.php` — Cross-ocean `LAND` rejection, overland Java acceptance, and Trans-Pacific `180°` checkpoint verification.
- `tests/Feature/ShipmentLifecycleTest.php` — Finite state machine validation and immutable terminal state guards.
- `tests/Feature/TrackingChronologyValidationTest.php` — Non-decreasing timestamp enforcement.
- `tests/Feature/EtaDelayDetectionTest.php` — Deterministic delay severity classification.
- `tests/Feature/CustomerPortalEnhancementTest.php` — Customer isolation (`403` cross-tenant guard) and self-registration.
- `tests/Feature/AiCopilotTest.php` — Gemini AI Copilot endpoint authorization and scoped context checks.

---

## 11. Code Ownership Interview Readiness Guide

1. **Why is business logic decoupled into `app/Services/`?**  
   Controllers stay thin (HTTP mapping only). Services like `ShipmentService`, `TrackingService`, and `RoutePathService` share identical validation and transaction logic across Inertia web routes, Sanctum API endpoints, seeders, and Artisan commands.
2. **Why is crossing the `180°` Antimeridian solved with longitude unwrapping instead of naive straight lines?**  
   Map projections wrapping `-118.27°` next to `+129.04°` draw polylines backwards across Eurasia. `unwrapLongitudeSequence()` and `computeUnwrappedView()` extend Pacific coordinates monotonically (`129° → 180° → 241.73°`) while normalizing display popups and weather queries back to `[-180, 180]`.
3. **Why is cross-ocean `LAND` trucking blocked on both `ShipmentRequest` and `Shipments/Create.vue`?**  
   Frontend disabling improves UX immediately, while server-side validation in `ShipmentRequest::after()` enforces data integrity against direct API or modified client payloads.

## 12. Known Limitations

- The world map can display shipments between configured hubs worldwide. Detailed maritime corridors are curated for selected trade lanes; other sea pairs use geographic interpolation and should not be presented as verified navigable routes.
- Weather data supplies context only. An ETA deviation triggers a delay warning without assigning a weather cause; operators record a specific exception once verified.
- Deployment availability depends on configuring the production database and application key. The repository's Render configuration alone does not prove that a live instance is running.

---

*Developed by Fikri Haykal Rananta Sinulingga (Delixie) — Web Programming 2 Final Project (UAS).*

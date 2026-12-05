# CargoTrace (Delixie) — Global Shipment Visibility & Tracking Platform

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Inertia 3](https://img.shields.io/badge/Inertia.js-3.x-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-v4.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MapLibre GL](https://img.shields.io/badge/MapLibre_GL-6.20-396B94?style=for-the-badge&logo=maplibre&logoColor=white)](https://maplibre.org)
[![GSAP](https://img.shields.io/badge/GSAP-3.15-88CE02?style=for-the-badge&logo=greensock&logoColor=white)](https://gsap.com)
[![Feature Tests](https://img.shields.io/badge/Feature_Tests-PHPUnit-2965A2?style=for-the-badge&logo=phpunit&logoColor=white)](tests/Feature/)

> **Academic Milestone:** Web Programming 2 Final Project (UAS)  
> **Architecture:** Service-Layer Monolith with Inertia.js (Vue 3) & RESTful Sanctum API  
> **Interface:** An editorial Delixie landing page, light role-based workspaces, and responsive floating navigation.

---

## Platform Interface & Screenshots

The screenshots below show an earlier UI revision. The descriptions reflect the current application. See the [design notes](desain.md) for the current palette and interaction details.

### 1. Public Landing Page, 3D Globe & Multimodal Fleet Showcase
*The public site includes a hub directory with an interactive MapLibre globe and flat map, a swipeable sea, air, and road showcase, public shipment tracking, and a tariff and emissions calculator. The floating navigation supports Indonesian and English.*

| Landing Page | Transport Showcase |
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
*Customer self-registration and login use a split layout with port imagery. Web registration requires a phone number and a password of at least eight characters. The company name is optional. Password recovery is available from the login form. For a signed-in user, **Keluar ke Beranda** on error pages ends the current session before returning home.*

| Customer Registration (`/register`) | Login (`/login`) |
|:---:|:---:|
| ![Customer Registration](docs/screenshots/customer_register_preview.png) | ![Login](docs/screenshots/login_preview.png) |


## Project Documentation

- [Architecture](ARCHITECTURE.md) and [product requirements](PRD.md)
- [UI and motion design](desain.md) and [project workflow](WORKFLOW.md)
- [Data dictionary](docs/DATA_DICTIONARY.md) and [implementation history](docs/laporan-perubahan-delixie.md)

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
- **Mobile Map Resilience:** Customer desktop and mobile views share `ShipmentRouteMap.vue` and MapLibre GL. Mobile starts with the bundled `world-atlas` land geometry in a light vector style, so coastlines and routes remain visible without raster tile access. Satellite mode uses Esri imagery; tile errors return mobile users to the local vector style. The map container has a bounded mobile height to initialize at a measurable size.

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

### 2.7 Workspace Navigation & Motion
- Admin, Operator, and Customer share a light workspace palette and a centered floating pill that stays visible while scrolling. Admin and Operator can search for shipments from the pill. Customer can open navigation, notifications, and account controls.
- GSAP handles page entrances, scroll reveals, and KPI counters. The landing transport carousel uses pointer gestures and CSS transforms, while MapLibre manages the globe. Motion follows the system reduced-motion preference.
- The authenticated tariff calculator displays the selected vehicle before submission. The illustration shrinks above the result and follows the transport mode returned with the estimate.

---

## 3. AI Agents, Developer Tools & Engineering Skills

### 3.1 In-App AI Copilot Agent (`Fixie`)
- **Backend Engine (`app/Services/GeminiAiService.php` & `AiCopilotController`):** Powered by Google Gemini (`gemini-3.5-flash-lite` via `services.gemini.api_key`), grounded exclusively with tenant-scoped active shipment telemetry (`origin`, `destination`, `status`, `ETA`, `delay_hours`, `cargo_type`). Includes deterministic offline fallback responses if no API key is configured.
- **Frontend Interface (`DraggableAiCopilot.vue`):** Repositionable pointer/touch-draggable floating copilot supporting delay diagnosis, tracking queries, and tariff advice scoped to the user's RBAC role.
### 3.2 Geospatial, Atmospheric & Motion Tools
| Tool / Library | Role in CargoTrace |
|---|---|
| **MapLibre GL (`6.20`) + `world-atlas`** | Shared customer desktop/mobile route renderer with satellite tiles, a locally bundled mobile vector basemap, unwrapped sea/air/land routes, 3D markers, and custom bounds framing. |
| **MapLibre GL + topojson-client** | The landing page shares port pins and routes across globe and flat projections. Auto-rotation resumes after gestures in globe view. |
| **GSAP (`3.15`) + `ScrollTrigger`** | GPU-friendly entrance, container switch, KPI count-up, and viewport-safe scroll reveals (`ctx.revert()` cleanup). |
| **Open-Meteo API** | Cached (`/api/weather`) port temperature, wind velocity, WMO weather codes, and maritime safety badges. |
| **OSRM Driving Engine + Nominatim** | Live highway geometry for connected overland `LAND` corridors and location geocoding fallback. |
| **Vue and SVG; DomPDF** | Shipment status bars and carrier allocation SVG charts in the dashboard, plus server-rendered PDF waybills. |
| **PHPUnit and Microsoft Edge** | Feature-test coverage and desktop/mobile browser checks with simulated data. |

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
- **Collaboration & Code Ownership Blueprint ([`AGENTS.md`](AGENTS.md)):** Enforces plan-before-coding, clarification of ambiguous business rules and a **Code Ownership Breakdown** for each completed feature.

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

| Feature | Admin | Operator | Customer | Guest |
|---|---|---|---|---|
| Landing page, public tracking, and public tariff estimates | Yes | Yes | Yes | Yes |
| Self-register as a customer | Sign out first | Sign out first | Sign out first | Yes |
| Staff dashboard, shipment operations, and checkpoint logging | Yes | Yes | No | No |
| Customer tracking dashboard | No | No | Own shipments | No |
| Shipment details, e-B/L archive, and exports | Yes | Yes | Own shipments | No |
| Authenticated tariff and emissions calculator | Yes | Yes | Yes | No |
| Carrier and location records | Manage | View | No | No |
| System audit log and user management | Yes | No | No | No |

---

## 7. REST and Web Endpoints

Use a Sanctum bearer token from `POST /api/login` for protected REST endpoints.

- **Authentication:** `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`.
- **Shipments:** List and create with `/api/shipments`. View, update, and delete at `/api/shipments/{id}` subject to role and resource policies.
- **Tracking and exceptions:** Read or append tracking events at `/api/shipments/{id}/tracking`. List or create exceptions at `/api/shipments/{id}/exceptions`, and update them with `PATCH /api/exceptions/{id}`.
- **Public endpoints:** `GET /track-public?tracking_number=…`, `GET /estimate-tariff`, and `GET /api/weather?latitude=…&longitude=…`.
- **Web features:** The authenticated calculator submits to `POST /calculator/estimate`. Fixie uses `POST /copilot/query`.

See the [web routes](routes/web.php), [API routes](routes/api.php), and [Postman collection](docs/CargoTrace_Postman_Collection.json) for the complete route definitions and example requests.

---

## 8. Installation & Local Development Setup

### Prerequisites
- PHP >= 8.3 (SQLite3 / MySQL, cURL, MBString, BCMath, GD)
- Composer 2.x and Node.js 20.19+ on Node 20, or 22.12+. See the [Laravel server requirements](https://laravel.com/docs/13.x/deployment#server-requirements) and [Vite compatibility notes](https://vite.dev/guide/#scaffolding-your-first-vite-project).

### Quickstart
```bash
git clone https://github.com/newbie-ash/Cargotrace_system.git cargotracer
cd cargotracer
composer install
npm ci
cp .env.example .env
php artisan key:generate
# Configure DB_* in .env for a local development database.
php artisan migrate --seed
npm run build
php artisan serve
```

The example environment uses MySQL. To use SQLite, create an empty `database/database.sqlite` file, set `DB_CONNECTION=sqlite`, and remove `DB_DATABASE` from `.env` before migrating.

Open [the local application](http://127.0.0.1:8000). The separate [Next.js landing prototype](landing-next/README.md) has its own setup.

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

Run the feature suite against the isolated SQLite database configured in [phpunit.xml](phpunit.xml). If local Laravel configuration and routes are cached, run `php artisan config:clear` and `php artisan route:clear` before testing. Run `npm run build` to verify production assets.

Local verification on 5 December 2026 passed 153 feature tests with 1,119 assertions using an isolated test configuration. The production asset build also passed.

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
- The transport backdrop is served from `public/images/transports/atlas-night.webp`. Vite currently leaves its absolute URL for the server to resolve at runtime.
- Deployment availability depends on configuring the production database and application key. The repository's Render configuration alone does not prove that a live instance is running.

---

*Developed by Fikri Haykal Rananta Sinulingga (Delixie) — Web Programming.*

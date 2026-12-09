# CargoTrace (Delixie) — Global Shipment Visibility & Tracking Platform

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Inertia 3](https://img.shields.io/badge/Inertia.js-3.x-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-v4.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MapLibre GL](https://img.shields.io/badge/MapLibre_GL-6.20-396B94?style=for-the-badge&logo=maplibre&logoColor=white)](https://maplibre.org)
[![GSAP](https://img.shields.io/badge/GSAP-3.15-88CE02?style=for-the-badge&logo=greensock&logoColor=white)](https://gsap.com)
[![Motion-v](https://img.shields.io/badge/Motion_for_Vue-2.13-FFF312?style=for-the-badge&logo=framer&logoColor=black)](https://motion.dev)
[![Lenis](https://img.shields.io/badge/Lenis-1.3-1C1C1E?style=for-the-badge)](https://lenis.darkroom.engineering)
[![Test Suite](https://img.shields.io/badge/Tests-158%20Passed%20(1143%20Assertions)-brightgreen?style=for-the-badge&logo=phpunit&logoColor=white)](tests/)
[![Live Demo](https://img.shields.io/badge/Live_Demo-Render-46E3B7?style=for-the-badge&logo=render&logoColor=14033E)](https://delixie-trace.onrender.com/)
[![Demo Video](https://img.shields.io/badge/Demo_Video-GitHub_Release-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/newbie-ash/Cargotrace_system/releases/download/v1.0-demo/Video.Project.1.mp4)

> **Live Deployment:** https://delixie-trace.onrender.com/   
> **Academic Milestone:** Web Programming 2 Final Project (UAS)  
> **Architecture:** Service-Layer Monolith with Inertia.js 3 (Vue 3.5) & RESTful Sanctum API  
> **UI Design Language:** Dual-Theme Delixie Editorial — **Warm Paper Light** (`#eeebe3` / `#cfc8be` / `#9e9589` / `#4a4640` + `#E6007A`) and **Midnight Violet Dark Mode** (`#14033E` / `#1E055E` / `#966DFF` / `#E8DFFF` + `#FF78BE`) with circular `View Transitions` wipe and Nocturnal Harbor Auth (`#101820` + `#F43F5E`).

---

## Demo Video Walkthrough

https://github.com/user-attachments/assets/2bcecee1-4c1d-45a9-94c9-501104e6a31b

---

## Platform Interface & Screenshots

### 1. Public Editorial Landing Page (`/`) — Light & Dark Modes
*Warm paper editorial hero with aligned single-step L-cutout (`#delixie-hero-cutout`), hover warehouse video (`warehouse-hover.mp4`), synchronized splash reveal (`LandingSplash.vue`), floating glass navbar with bilingual toggle (`ID`/`EN`) and circular `ThemeToggle` (`Sun`/`Moon`), multimodal transport coverflow (`LandingTransport`), interactive MapLibre GL world hub directory (`HubNetwork`), public shipment tracker, and live FX tariff/CO₂ calculator.*

| Warm Paper Light Mode (`/`) | Midnight Violet Dark Mode (`/`) |
|:---:|:---:|
| ![CargoTrace Editorial Landing Page Light](docs/screenshots/landing_page_preview.png) | ![CargoTrace Editorial Landing Page Dark](docs/screenshots/landing_dark_preview.png) |

| Transport Coverflow Showcase (`#transportasi`) | World Hub Network Globe (`#bento`) |
|:---:|:---:|
| ![CargoTrace Fleet Showcase](docs/screenshots/landing_fleet_showcase.png) | ![CargoTrace Hub Network Globe](docs/screenshots/landing_route_map_preview.png) |

---

### 2. Administrator Operational Command Dashboard — Light & Dark Modes
*Mission control for Administrators featuring Light Warm Paper / Dark Midnight Violet styling (`#14033E` / `#1E055E` / `#966DFF` / `#E8DFFF` / `#FF78BE`), floating sidebar, 8 Motion-v animated Bento KPI cards, exception review queue (`Tiket Exception`), recent immutable audit trail feed (`Audit Trail Terbaru`), theme-reactive analytics charts, and full User/RBAC administration.*

| Admin Dashboard Light Mode | Admin Dashboard Dark Mode (`#1E055E` / `#966DFF`) |
|:---:|:---:|
| ![CargoTrace Operational Admin Dashboard](docs/screenshots/admin_dashboard_preview.png) | ![CargoTrace Admin Dashboard Dark Mode](docs/screenshots/admin_dashboard_dark_preview.png) |

---

### 3. Operator Logistics Dispatcher Dashboard
*Role-scoped operational workspace for Dispatchers (`OPERATOR`) displaying live shipment KPIs, exception tickets, and dispatch tools while restricting Admin-only User/RBAC routes.*

![CargoTrace Operator Dispatcher Dashboard](docs/screenshots/operator_dashboard_preview.png)

---

### 4. Customer Interactive Cargo Tracking Portal — Light & Dark Modes
*Streamlined customer portal featuring role-isolated cargo stats, 30s live telemetry refresh, searchable shipment list, checkpoint timeline, and full-height MapLibre GL satellite route simulation in both Warm Paper Light and Midnight Violet Dark themes.*

| Customer Portal Light Mode | Customer Portal Dark Mode |
|:---:|:---:|
| ![CargoTrace Customer Tracking Dashboard](docs/screenshots/customer_dashboard_preview.png) | ![CargoTrace Customer Portal Dark Mode](docs/screenshots/customer_dashboard_dark_preview.png) |

---

### 5. Shipments Split View & Official e-Bill of Lading Archive
*Split-screen shipment cockpit with aligned scrollable cargo selector and clean legal e-Bill of Lading archive supporting DomPDF export, client-side SVG QR codes, and SHA-256 verification seals.*

| Shipments Split View (`/shipments`) | Official e-B/L & Documents (`/documents`) |
|:---:|:---:|
| ![Shipments Split View](docs/screenshots/shipments_split_preview.png) | ![CargoTrace Document Catalog](docs/screenshots/documents_preview.png) |

---

### 6. Editorial Split Harbor Login & Customer Self-Registration
*Split-card authentication (`GuestLayout.vue`) pairing nocturnal harbor photography (`auth-harbor.webp`), ambient `sakura-rain` canvas overlay (`useSakuraRain.js`), and serif messaging with warm paper form surfaces and strict `WebRegisterRequest` validation.*

| Customer Registration (`/register`) | Editorial Split Login (`/login`) |
|:---:|:---:|
| ![Customer Registration](docs/screenshots/customer_register_preview.png) | ![Editorial Split Login](docs/screenshots/login_preview.png) |

---

## 1. Problem Statement & Executive Summary

International freight forwarding and multimodal logistics (maritime, air, and land cargo) face persistent operational challenges:
- **Fragmented Visibility:** Shippers and consignees lack unified, real-time tracking across sea lanes, air corridors, and overland trucking routes.
- **Unrealistic Naïve Routing Bugs:** Straight-line map polylines cut across continents and break when crossing the 180° International Date Line (Trans-Pacific routes like Korea → USA).
- **Undetected Delays & Weak Audit Trails:** Port congestion, customs holds, and maritime weather disrupt schedules without deterministic alerts or immutable history.

**CargoTrace (Delixie)** solves these challenges with a Laravel 13 + Vue 3 Service-Layer platform offering append-only chronological tracking, Antimeridian-aware world multimodal routing (`RoutePathService` + `nauticalCorridors.js`), deterministic ETA/delay detection, GLEC carbon accounting, DomPDF e-Bill of Lading verification, a Gemini-powered draggable AI Copilot (`Fixie`), custom status/maintenance pages, and strict server-side RBAC.

---

## 2. Core Feature Highlights

### 2.1 Multimodal Shipment Lifecycle & Finite State Machine
- Monotonic status progression: `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`.
- Controlled pre-transit cancellation: `CREATED` / `BOOKED` → `CANCELLED`.
- Terminal state locks preventing mutations once `DELIVERED` or `CANCELLED`.
- Atomic transaction registration with unique tracking numbers (`CT-YYYY-XXXXXX`) via `ShipmentService`.

### 2.2 Global Mode-Aware Routing & Antimeridian (`180°`) Support
- **Maritime (`SEA`):** Weighted Dijkstra shortest ocean path routing across real global corridors including Trans-Pacific North routes (`KRPUS`/`CNSHA`/`SGSIN` ↔ `USLAX` crossing the `180°` Pacific continuously), the Panama Canal (`NLRTM` ↔ `USLAX`), Malacca Strait, Suez Canal, and Java Sea — avoiding landmass shortcuts.
- **Air Freight (`AIR`):** Shortest spherical Great-Circle flight arcs across Pacific/polar corridors with monotonic longitude unwrapping (`unwrapLongitudeSequence`).
- **Overland Trucking (`LAND`):** Live driving road geometry via OSRM (`router.project-osrm.org`) with curated Trans-Java toll fallback (`IDJKT` ↔ `IDSUB`) and strict cross-ocean validation in both `Shipments/Create.vue` and `ShipmentRequest.php` rejecting ocean-separated `LAND` routes (e.g., Korea → USA).
- **Interactive MapLibre GL Visualization (Upgraded from Leaflet.js):** Uses MapLibre GL `6.20` with OpenStreetMap/OpenFreeMap & Esri attribution instead of standard 2D `Leaflet.js` so visitors can switch seamlessly between a 3D globe and flat Mercator projections, render 3D rotated vehicle markers (`vehicleMarkers3d.js`), and cross the `180°` Pacific Antimeridian smoothly (`computeUnwrappedView`) inside lazy-loaded landing and workspace maps (`HubNetwork.vue`, `ShipmentRouteMap.vue`).

### 2.3 Append-Only Chronological Tracking Engine
- Non-decreasing timestamp validation in `TrackingService`: checkpoints cannot be inserted earlier than the latest recorded event.
- Sequential status guard rejecting backward regressions.
- Realistic checkpoint simulation (`RoutePathService::interpolateWaypoint`) generating waypoints strictly along real sea/air/land corridors.

### 2.4 Deterministic ETA & Rule-Based Delay Engine
- Evaluates `estimated_arrival` against `expected_arrival` inside `EtaService` using configurable thresholds in `config/cargotrace.php` (6-hour alert threshold by default):
  - `0 < delay <= 6 hours` (`low_max_hours`): `LOW`
  - `> 6 to 24 hours` (`medium_max_hours`): `MEDIUM`
  - `> 24 hours`: `HIGH`
- Structured exception lifecycle (`OPEN` → `INVESTIGATING` → `RESOLVED`) covering `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`.

### 2.5 Green Logistics Carbon Accounting (GLEC Framework)
- Deterministic CO₂e estimation across Calculator, Shipment Detail, Split Cockpit, and e-B/L:
  - **Maritime Vessel (`SEA`):** `0.015 kg CO₂e / t·km`
  - **Overland Truck (`LAND`):** `0.095 kg CO₂e / t·km`
  - **Air Cargo Freighter (`AIR`):** `0.500 kg CO₂e / t·km`

### 2.6 Digital e-Bill of Lading, PDF Export & Cryptographic Seal
- Printable modal (`BillOfLadingModal.vue`) and DomPDF server-side document export (`barryvdh/laravel-dompdf`).
- Pure client-side SVG QR verification linking to public tracking (`/?track=CT-...`), SHA-256 verification digest, and native Web Share / clipboard fallback.

### 2.7 Dual-Theme UI, Motion-v + Lenis & Full-Bleed Status Pages
- Unified CSS-token theme system spanning **Warm Paper Light** (`#eeebe3` / `#cfc8be` / `#4a4640` / `#E6007A`) and **Midnight Violet Dark Mode** (`#14033E` / `#1E055E` / `#966DFF` / `#E8DFFF` + `#FF78BE` legible accents & `--color-chart-*` tokens), persisted via `delixie.theme` with an inline anti-FOUC script and circular `View Transitions` wipe (`useTheme.js` + `ThemeToggle.vue`).
- Full-bleed Inertia/Blade status & maintenance views (`Error.vue`, `Maintenance.vue`, `errors/delixie-status.blade.php`, `CheckMaintenanceMode`, `SecurityHeadersMiddleware`) framed over `auth-harbor.webp` with directional scrims and oversized `#ff6eb4` status codes.
- Hybrid animation architecture pairing `motion-v` (`^2.13.0` via `motionPresets.js` + `<MotionConfig reducedMotion="user">`) for viewport/hover card reveals, `lenis` (`^1.3.30` via `useLenis.js`) for ScrollTrigger-synced smooth scroll with WebGL map pause, and GSAP (`3.15` via `useGsapMotion.js`) for curtain reveals and KPI counters.

---

## 3. AI Agents, Developer Tools & Engineering Skills

### 3.1 In-App AI Copilot Agent (`Fixie`)
- **Backend Engine (`app/Services/GeminiAiService.php` & `AiCopilotController`):** Powered by Google Gemini (`gemini-3.5-flash-lite` via `services.gemini.api_key`), grounded exclusively with tenant-scoped active shipment telemetry (`origin`, `destination`, `status`, `ETA`, `delay_hours`, `cargo_type`). Includes deterministic offline fallback responses if no API key is configured.
- **Frontend Interface (`DraggableAiCopilot.vue`):** Repositionable pointer/touch-draggable floating copilot supporting delay diagnosis, tracking queries, and tariff advice scoped to the user's RBAC role.

### 3.2 AI Development Agents & Models
Platform ini dirancang dan dikembangkan menggunakan kolaborasi dua ekosistem agen AI berikut:

| AI Agent / Orchestrator | Models Used | Primary Development Role |
|---|---|---|
| **Antigravity Orchestrator** | `Gemini 4 Neon`, `Gemini 4 Carbon`, `Claude Opus 5.5` | Architecture planning, multi-file refactoring, Warm Paper Editorial UI/UX redesign, MapLibre GL geospatial routing, and Puppeteer visual verification. |
| **Codex Agent** | `GPT-6.2 Astra`, `GPT-6 Sol`, `GPT-6.1 Terra` | Feature implementation, Laravel Service Layer & security hardening, Vue component engineering, and PHPUnit feature test coverage. |

### 3.3 Geospatial, Atmospheric, Currency & Motion Tools
| Tool / Library | Role in CargoTrace |
|---|---|
| **MapLibre GL (`6.20`) + `topojson-client`** | Unified geospatial engine for Landing Hub Network, Split Cockpit, and Shipment Detail with satellite/light styles, 3D markers, `Ctrl`/`Meta` zoom guard, idle preloading, and unwrapped `180°` bounds. |
| **Motion for Vue (`2.13`), Lenis (`1.3`), GSAP (`3.15`) & `sakura-rain` (`0.1`)** | Declarative card reveal/hover presets (`motionPresets.js`), ScrollTrigger-synced smooth scroll (`useLenis.js` pausing MapLibre orbit during scroll), KPI counters, splash curtain choreography, and ambient petal canvas on editorial Auth pages (`useSakuraRain.js`). |
| **Open-Meteo API & Live FX (Frankfurter / open.er-api)** | Cached (`/api/weather`) port telemetry and real-time USD/IDR currency conversion inside `TariffEstimatorService` with static fallback. |
| **OSRM Driving Engine + Nominatim** | Live highway geometry for connected overland `LAND` corridors and location geocoding fallback. |
| **Chart.js (`4.6`) & DomPDF (`3.1`)** | Interactive status/carrier analytics on dashboards (using Light/Dark CSS chart tokens) and downloadable PDF waybills. |
| **Puppeteer + PHPUnit (`12.5`)** | Headless Edge/Chromium visual verification (`1440×900` Light/Dark screenshots) and `158` automated feature tests (`1143` assertions). |

### 3.4 Engineering Skills, Data Dictionary & Agent Rules
- **Domain & Architecture Skill ([`SKILL.md`](SKILL.md)):** Enforces Service-Layer separation, FSM state machine validation, append-only `TrackingEvent` chronology, Antimeridian routing standards, Motion/Lenis hygiene, and Light/Dark CSS-token rules.
- **Database Schema Reference ([`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md)):** Complete column & constraint reference across all 11 application tables (`users`, `carriers`, `locations`, `shipments`, `shipment_items`, `tracking_events`, `shipment_exceptions`, `notifications`, `audit_logs`, `system_settings`, `shipping_tariffs`).
- **Repository `.claude/skills/`:** `laravel-best-practices`, `testing-best-practices`, `tailwindcss-development`, `infer-conventions`, and `deploying-to-cloud`.
- **Collaboration & Code Ownership Blueprint ([`AGENTS.md`](AGENTS.md)):** Governs plan-before-coding, zero-assumption clarification, modular component sizing, and **Code Ownership Breakdown** readiness.

---

## 4. System Architecture & Service Layer Blueprint

```
HTTP / Inertia / Sanctum Request
        │
        ▼
Middleware (SecurityHeaders, CheckMaintenanceMode, RoleMiddleware)
        │
        ▼
FormRequest Validation & Policies (ShipmentRequest, WebRegisterRequest, Policies)
        │
        ▼
Thin Controllers (app/Http/Controllers/)
        │
        ├──▶ ShipmentService            (CRUD, FSM State Transitions, TX Safety)
        ├──▶ TrackingService            (Append-Only Checkpoints, Chronology Guard)
        ├──▶ RoutePathService           (World Sea Corridors, 180° Unwrap, Land Check)
        ├──▶ EtaService                 (Haversine ETA Math & Delay Severity)
        ├──▶ ExceptionService           (Incident Lifecycle & Resolution Metrics)
        ├──▶ TariffEstimatorService     (Multimodal Cost, Live USD/IDR FX & GLEC CO₂)
        ├──▶ ExternalIntegrationService (Open-Meteo Weather & Nominatim Cache)
        ├──▶ GeminiAiService            (Scoped Fixie Copilot AI Reasoning)
        ├──▶ AccountSettingsService     (User Profile, Password & Preference Updates)
        └──▶ AuditLogService            (Immutable Mutation Audit Trail)
        │
        ▼
Eloquent ORM & SQLite / MySQL / TiDB Cloud Serverless Database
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
        string benchmark_source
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
| **Public Landing Page, Hub Network & Transport Showcase** | ✅ | ✅ | ✅ | ✅ |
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

### Quickstart (Local)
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

### Container Deployment (Docker)
A production `Dockerfile` is included with multi-stage Node/Composer builds, `APP_KEY` startup validation, optional `AUTO_MIGRATE=true`, and `BOOTSTRAP_ADMIN` seeding support.
- **Postman Collection:** Import [`docs/CargoTrace_Postman_Collection.json`](docs/CargoTrace_Postman_Collection.json) for pre-configured REST API tests.

---

## 9. Default Demonstration Credentials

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
{"tool":"phpunit","result":"passed","tests":158,"passed":158,"assertions":1143,"duration_ms":11326}
```

### Key Feature Test Suites
- `tests/Feature/MultimodalRoutingTest.php` — Cross-ocean `LAND` rejection, overland Java acceptance, and Trans-Pacific `180°` checkpoint verification.
- `tests/Feature/AuthAndRbacTest.php` — Web registration validation (`WebRegisterRequest`), role redirects, and RBAC isolation.
- `tests/Feature/ErrorPageTest.php` & `tests/Feature/LandingPageTest.php` — Custom error/maintenance pages and public landing rendering.
- `tests/Feature/ShipmentLifecycleTest.php` — Finite state machine validation and immutable terminal state guards.
- `tests/Feature/TrackingChronologyValidationTest.php` & `tests/Feature/EtaDelayDetectionTest.php` — Chronological checkpoints and deterministic delay rules.
- `tests/Feature/AiCopilotTest.php` — Gemini AI Copilot endpoint authorization and scoped context checks.

---

## 11. Code Ownership Interview Readiness Guide

1. **Why is business logic decoupled into `app/Services/`?**  
   Controllers stay thin (HTTP mapping only). Services like `ShipmentService`, `TrackingService`, and `RoutePathService` share identical validation and transaction logic across Inertia web routes, Sanctum API endpoints, seeders, and Artisan commands.
2. **Why is crossing the `180°` Antimeridian solved with longitude unwrapping instead of naive straight lines?**  
   Map projections wrapping `-118.27°` next to `+129.04°` draw polylines backwards across Eurasia. `unwrapLongitudeSequence()` and `computeUnwrappedView()` extend Pacific coordinates monotonically (`129° → 180° → 241.73°`) while normalizing display popups and weather queries back to `[-180, 180]`.
3. **Why is cross-ocean `LAND` trucking blocked on both `ShipmentRequest` and `Shipments/Create.vue`?**  
   Frontend disabling improves UX immediately, while server-side validation in `ShipmentRequest::after()` enforces data integrity against direct API or modified client payloads.

---

## 12. Known Limitations & Future Work

- **Simulated Telemetry & Routing Estimates:** Waypoint progression (`TrackingService::simulateNextCheckpoint`), GLEC carbon estimates, and sea-lane geometries use seeded hub coordinates, Dijkstra maritime graph corridors, and OSRM road queries rather than hardware satellite GPS transponders or commercial carrier EDI feeds.
- **Third-Party Rate Limits & Demo Data:** Free public tiers for Nominatim geocoding, OSRM routing, Open-Meteo weather, and Frankfurter/open.er-api FX endpoints are cached (`Cache::remember`) with deterministic fallbacks when offline or rate-limited; shipment manifests and e-B/L seals use realistic synthetic seed data for academic demonstration.
- **Future Work:** Webhook ingestion for live carrier AIS/ADS-B telemetry, queue-backed email notifications for delay alerts, CI/CD automated test workflows via GitHub Actions, and automated end-to-end Playwright regression suites.

---

## 13. Library, API & Asset Attribution

| Component | Attribution / License | Role in CargoTrace |
|---|---|---|
| **Laravel 13, Sanctum, Pint & Inertia.js** | MIT License (`laravel.com`, `inertiajs.com`) | Backend monolith, API token auth, SPA bridge |
| **Vue 3.5 & Tailwind CSS v4** | MIT License (`vuejs.org`, `tailwindcss.com`) | Component UI, responsive layout & CSS token theming |
| **MapLibre GL, `topojson-client` & `world-atlas`** | BSD-3 / ISC (`maplibre.org`) | 3D globe & flat vector map rendering with `180°` unwrapping |
| **OpenStreetMap, OpenFreeMap & Esri World Imagery** | ODbL / Esri Attribution | Vector map data and optional satellite basemap tiles |
| **Chart.js (`4.6`)** | MIT License (`chartjs.org`) | Interactive bar & doughnut analytics charts |
| **GSAP (`3.15`), `motion-v` (`2.13`), Lenis (`1.3`) & `sakura-rain` (`0.1`)** | GSAP Standard / MIT (`gsap.com`, `motion.dev`) | ScrollTrigger timelines, spring card reveals, smooth scrolling, and Auth ambient canvas |
| **`barryvdh/laravel-dompdf`** | LGPL-2.1 (`github.com/barryvdh/laravel-dompdf`) | Server-side PDF export for manifests and e-B/L |
| **Lucide Icons & Bootstrap Icons** | ISC / MIT (`lucide.dev`, `icons.getbootstrap.com`) | Interface icons across navigation, KPIs, and footer |
| **Open-Meteo, Nominatim, OSRM & Frankfurter / open.er-api** | CC BY 4.0 / ODbL / Public API | Live port weather, geocoding, road routing, and USD/IDR FX rates |
| **Google Gemini (`gemini-3.5-flash-lite`)** | Google AI Terms | Scoped in-app logistics copilot (`Fixie`) |

---

*Developed by Fikri Haykal Rananta Sinulingga (Delixie) — Web Programming 2 Final Project (UAS).*

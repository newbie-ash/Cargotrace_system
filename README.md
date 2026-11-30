# CargoTrace (Delixie) — Global Shipment Visibility & Tracking Platform

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-v4.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MapLibre GL](https://img.shields.io/badge/MapLibre_GL-6.20-396B94?style=for-the-badge&logo=maplibre&logoColor=white)](https://maplibre.org)
[![Open-Meteo](https://img.shields.io/badge/Open--Meteo-Live_Weather-orange?style=for-the-badge)](https://open-meteo.com)
[![Test Suite](https://img.shields.io/badge/Tests-121%20Passed%20(802%20Assertions)-brightgreen?style=for-the-badge&logo=phpunit&logoColor=white)](tests/)

> **Academic Milestone:** Web Programming 2 Final Project (UAS)  
> **Architecture:** Service-Layer Monolith with Inertia.js (Vue 3) & RESTful Sanctum API  
> **UI Design Language:** Modern Maritime Liquid Glass & Solid Dashboard — Deep Obsidian Teal (`#101820`), Steel Slate (`#354B60`), Ice Frost (`#F0F5F7`), Rose Accent (`#F43F5E`), and high-readability enterprise data presentation.

---

## 📸 Platform Interface & Screenshots

### 🌐 Public Landing Page & Interactive 3D Digital Twin
*High-performance 3D Globe with dual-language toggle (ID/EN), real-time MapLibre GL maritime corridor rendering, interactive cargo cost & CO₂ footprint calculator, and instant public tracking.*

![CargoTrace Landing Page](docs/screenshots/landing_page_preview.png)

---

### 📊 Mission Control Operational Dashboard
*Unified operational telemetry for Administrators and Logistics Operators featuring active fleet distribution, Chart.js SLA delivery analytics, live delay radar, and audit logging.*

![CargoTrace Operational Admin Dashboard](docs/screenshots/admin_dashboard_preview.png)

---

## 1. Problem Statement & Executive Summary

International freight forwarding and multimodal logistics (maritime, air, and land cargo) face significant operational challenges:
- **Fragmented Visibility:** Cargo shippers and consignees lack real-time visibility into intercontinental transit milestones.
- **Undetected Delays:** Port congestion, customs inspections, and adverse maritime weather cause costly supply chain disruptions without early automated warnings.
- **Weak Audit Trails:** Inconsistent checkpoint logging allows out-of-order or retroactively altered tracking data, compromising SLA verifications.

**CargoTrace (Delixie)** resolves these challenges through an enterprise-grade visibility platform offering append-only chronological tracking, deterministic delay detection, interactive geospatial route mapping, green logistics carbon accounting (GLEC framework), verifiable e-Bill of Lading documentation, and strict role-based access control (RBAC).

---

## 2. Core Feature Highlights

### 2.1 Multimodal Shipment Lifecycle & Finite State Machine
- Monotonic status progression: $\text{CREATED} \rightarrow \text{BOOKED} \rightarrow \text{PICKED\_UP} \rightarrow \text{IN\_TRANSIT} \rightarrow \text{DELIVERED}$.
- Terminal state locks for `DELIVERED` and `CANCELLED` statuses.
- Automatic shipment number generation (format: `CT-YYYY-XXXXXX`).

### 2.2 Append-Only Chronological Tracking Engine
- Non-decreasing timestamp enforcement: checkpoints cannot be logged earlier than the latest recorded event.
- Sequential status monotonic check: rejects status regressions or illegal jumps.
- Delta duration math (`+X.Xh delta`) between consecutive transit milestones.

### 2.3 Interactive Geospatial Route Visualization (Leaflet.js + OpenStreetMap)
- Dark canvas vector maps with route polylines and port beacons.
- Live radar beacon on the active maritime carrier.
- Interactive pan-to-map: clicking any timeline checkpoint centers the viewport and highlights coordinates.

### 2.4 Deterministic ETA & Rule-Based Delay Engine
- Evaluates estimated arrival against expected contractual arrival.
- Deterministic severity classification:
  - $\le 12\text{ hours}$: `LOW`
  - $12 \text{ to } 48\text{ hours}$: `MEDIUM`
  - $> 48\text{ hours}$: `HIGH`
- Reactive incident generation (`WEATHER_DELAY`, `CUSTOMS_HOLD`, `PORT_CONGESTION`) with customer in-app notifications and audit logging.

### 2.5 Green Logistics Carbon Accounting (GLEC Framework)
- Deterministic emission calculations based on Global Logistics Emissions Council (GLEC) modal factors:
  - **Maritime Vessel (SEA):** $0.015\text{ kg CO}_2\text{e / t-km}$
  - **Overland Truck (LAND):** $0.095\text{ kg CO}_2\text{e / t-km}$
  - **Air Cargo Freighter (AIR):** $0.500\text{ kg CO}_2\text{e / t-km}$
- Calculates equivalent tree absorption offsets and efficiency ratings.

### 2.6 Digital e-Bill of Lading & Web Share API
- Printable, high-contrast modal document conforming to international maritime standard formatting.
- Embedded SVG QR code linking to authentic public verification URLs.
- Native mobile Web Share API integration with automatic fallback to clipboard copy.

### 2.7 Live Telemetry Polling & Auto-Sync Engine
- Periodic 20–30s polling powered by Inertia.js partial reloads (`only: ['shipment']`).
- Lazy closure prop optimization: static location catalogs are skipped during telemetry updates.
- Tab visibility awareness: pauses automatically when the browser tab is hidden to save battery and network bandwidth.

---

## 3. System Architecture & Service Layer Blueprint

CargoTrace enforces strict separation of concerns through a dedicated **Service Layer Architecture**:

```
Browser / REST Client
       │
       ▼
Routes & Middleware (auth, role:admin,operator,customer, throttle)
       │
       ▼
Controllers & FormRequests (ShipmentController, TrackingEventRequest)
       │
       ▼
┌────────────────────────────────────────────────────────┐
│                     SERVICE LAYER                      │
│                                                        │
│  • ShipmentService          • TrackingService          │
│  • EtaService               • ExceptionService         │
│  • ExternalIntegrationService (Weather & Geocoding)    │
│  • TariffEstimatorService   • AuditLogService          │
└────────────────────────────────────────────────────────┘
       │
       ▼
Eloquent Models & Database (MySQL / SQLite) ──► External APIs (Open-Meteo)
```

### Key Service Responsibilities:
- **`ShipmentService`:** Atomic shipment creation with line items, state machine validation, and status transitions.
- **`TrackingService`:** Append-only event creation, chronological time verification, monotonic status rules, and customer notification dispatch.
- **`EtaService`:** Mathematical delay delta calculations, threshold evaluation, automated incident reporting, and CLI command scheduler (`cargotrace:check-delays`).
- **`ExceptionService`:** Incident lifecycle management (`OPEN` $\rightarrow$ `INVESTIGATING` $\rightarrow$ `RESOLVED`) and SLA resolution metrics.
- **`ExternalIntegrationService`:** Graceful HTTP client calls with caching (`Cache::remember`) to Open-Meteo Weather and Nominatim Geocoding APIs.
- **`AuditLogService`:** Immutable audit logging for critical mutations with IP, user ID, and before/after payloads.

---

## 4. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : creates
    USERS ||--o{ SHIPMENTS : owns_as_customer
    USERS ||--o{ AUDIT_LOGS : triggers
    CARRIERS ||--o{ SHIPMENTS : transports
    LOCATIONS ||--o{ SHIPMENTS : origin_port
    LOCATIONS ||--o{ SHIPMENTS : destination_port
    LOCATIONS ||--o{ TRACKING_EVENTS : logged_at
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : tracks
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : encounters
    SHIPMENT_EXCEPTIONS ||--o{ AUDIT_LOGS : records

    USERS {
        bigint id PK
        string name
        string email UK
        string role "admin|operator|customer"
        string company_name
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        string transport_mode "SEA|AIR|LAND|MULTIMODAL"
        boolean is_active
    }

    LOCATIONS {
        bigint id PK
        string code UK "UN/LOCODE"
        string name
        string city
        string country
        string type "PORT|AIRPORT|WAREHOUSE|HUB"
        decimal latitude
        decimal longitude
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK "CT-YYYY-XXXXXX"
        string reference_number
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string current_status "CREATED|BOOKED|PICKED_UP|IN_TRANSIT|DELIVERED|CANCELLED"
        boolean is_delayed
        decimal delay_duration_hours
        string delay_severity "LOW|MEDIUM|HIGH"
        timestamp expected_departure
        timestamp expected_arrival
        timestamp estimated_arrival
        timestamp actual_arrival
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        string status
        string event_type "NORMAL|EXCEPTION|SYSTEM"
        decimal latitude
        decimal longitude
        text description
        json weather_snapshot
        timestamp occurred_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string exception_type "CUSTOMS_HOLD|WEATHER_DELAY|PORT_CONGESTION|DAMAGED|MISROUTED|DOCUMENTATION_ISSUE"
        string severity "LOW|MEDIUM|HIGH|CRITICAL"
        string status "OPEN|INVESTIGATING|RESOLVED"
        timestamp detected_at
        timestamp resolved_at
    }
```

---

## 5. Role-Based Access Control (RBAC) Matrix

| Capability / Action | Administrator | Logistics Operator | Customer |
| :--- | :---: | :---: | :---: |
| Manage System Configuration & Thresholds | Yes | No | No |
| Manage Master Data (`Carriers`, `Locations`) | Full CRUD | Read-Only | No |
| Create, Edit & Cancel Shipments | Yes | Yes | No |
| Append Tracking Events & Milestones | Yes | Yes | No |
| Investigate & Resolve Operational Exceptions | Yes | Yes | Read-Only (Own) |
| View Shipments, Journey Map & e-Bill of Lading | All Shipments | All Shipments | **Strictly Own Shipments** |
| Share Public Tracking Link via Web Share API | Yes | Yes | Yes |
| View System Audit Logs (`audit_logs`) | Full Access | No | No |

---

## 6. RESTful API Specification (Sanctum Authenticated)

All endpoints accept and return JSON. Authenticate by including `Authorization: Bearer <token>` in HTTP headers.

### Authentication Endpoints
- `POST /api/v1/auth/token` — Exchange user credentials for a Personal Access Token.
- `GET /api/v1/auth/me` — Retrieve the currently authenticated user's profile and assigned role.
- `POST /api/v1/auth/revoke` — Invalidate the active bearer token.

### Shipments & Telemetry
- `GET /api/v1/shipments` — Paginated list of shipments (strictly scoped to `customer_id` for Customer role).
- `POST /api/v1/shipments` — Create a new shipment order (restricted to Admin & Operator).
- `GET /api/v1/shipments/{number}` — Detailed metadata, carrier specs, and line items.
- `POST /api/v1/shipments/{number}/events` — Append an append-only tracking milestone with chronological validation.

### Public Telemetry Endpoint (No Auth Required)
- `GET /track-public?tracking_number={number}` — Returns sanitized public journey progress and weather telemetry. Rate-limited by `throttle:30,1`.

---

## 7. Installation & Local Development Setup

### System Prerequisites
- **PHP:** `^8.3` (Extensions: `pdo_sqlite`, `pdo_mysql`, `curl`, `mbstring`, `openssl`, `bcmath`)
- **Composer:** `^2.6`
- **Node.js & NPM:** `^20.x` / `^10.x`
- **Database:** SQLite (default for development/testing) or MySQL 8.0+

### Setup Steps

```bash
# 1. Clone repository
git clone https://github.com/newbie-ash/inventory_system_elektronik.git cargotracer
cd cargotracer

# 2. Install PHP backend dependencies
composer install

# 3. Install frontend JavaScript dependencies
npm install

# 4. Configure environment variables
cp .env.example .env
php artisan key:generate

# 5. Run database migrations and seed realistic demonstration data
php artisan migrate:fresh --seed

# 6. Compile frontend production assets (Vite)
npm run build

# 7. Start the local development server
php artisan serve
```

Access the application in your browser at: **`http://127.0.0.1:8000`**

---

## 8. Default Demonstration Credentials

The database seeder automatically initializes dedicated accounts representing each RBAC role:

| Role | Email Address | Password | Intended Use Case |
| :--- | :--- | :--- | :--- |
| **System Administrator** | `admin@cargotrace.app` | `password` | Carrier Scorecards, Master Data CRUD, Audit Logs |
| **Logistics Operator** | `operator@cargotrace.app` | `password` | Mission Control Action Queue, Checkpoints, Status Transitions |
| **Customer (Shipper A)** | `customer@cargotrace.app` | `password` | Alexander Wright (Indo-Pacific Electronics Ltd.) |
| **Customer (Shipper B)** | `customer2@cargotrace.app` | `password` | Siti Rahmawati (PT Nusantara Tekstil Mandiri) |

---

## 9. Automated Testing & Quality Assurance

CargoTrace maintains a comprehensive automated testing suite written with PHPUnit covering domain logic, state machine boundaries, RBAC isolation, API contracts, and chronological validation.

```bash
# Execute the complete automated test suite
php artisan test
```

### Test Suite Summary:
```
Tests:    121 passed (802 assertions)
Duration: 15.13s
Status:   100% PASS (Zero Failures, Zero Deprecations)
```

**Key Test Files:**
- `tests/Feature/ShipmentLifecycleTest.php` — State machine transitions & terminal status locks.
- `tests/Feature/TrackingChronologyValidationTest.php` — Sequential timestamp & monotonic status enforcement.
- `tests/Feature/EtaDelayDetectionTest.php` — Mathematical delay calculations & automated incident triggers.
- `tests/Feature/TelemetryPollingTest.php` — Inertia partial reload isolation & public telemetry responsiveness.
- `tests/Feature/ShipmentApiTest.php` — Sanctum authentication, authorization boundaries, and validation rules.
- `tests/Feature/WeatherApiTest.php` — Open-Meteo integration, caching, and coordinate validations.
- `tests/Feature/LocaleTest.php` — Dual-language (ID/EN) session and cookie state synchronizations.
- `tests/Feature/CarrierScorecardTest.php` — Carrier operational performance and on-time delivery rates.

---

## 10. Third-Party Attributions & Compliance

- **Cartography:** [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors, [Leaflet.js](https://leafletjs.com), and [CartoDB](https://carto.com/attributions) Dark Matter tiles.
- **Meteorological Data:** [Open-Meteo](https://open-meteo.com/) Free Weather API.
- **Carbon Accounting Standard:** [Global Logistics Emissions Council (GLEC)](https://www.smartfreightcentre.org/en/glec-framework/) Framework v3 for freight GHG emissions accounting.
- **Icons:** [Bootstrap Icons](https://icons.getbootstrap.com/).

---

## 11. Code Ownership Interview Readiness Guide

Designed for the Web Programming 2 **Code Ownership Interview (5% + individual multiplier)**. Be prepared to explain:

1. **Why is business logic decoupled into `app/Services/`?**  
   Controllers remain thin (HTTP request mapping only). Domain logic is reusable across Web controllers, REST API endpoints, CLI Artisan commands (`cargotrace:check-delays`), and background queue jobs.
2. **Why are chronological tracking rules enforced in `TrackingService` instead of FormRequests?**  
   Form requests only inspect isolated incoming payloads. They lack database state context. Placing validation in `TrackingService` ensures append-only integrity regardless of entry point (Web, API, IoT webhook).
3. **What prevents data leakage between rival customers?**  
   Server-side query scoping (`where('customer_id', $user->id)`) in `ShipmentController` and `ShipmentPolicy` authorization. Even if a customer tampers with frontend DOM elements or guesses URL IDs, unauthorized requests return `403 Forbidden`.
4. **How to execute a live threshold change during the demo?**  
   Open `config/cargotrace.php` or `.env`, adjust `CARGOTRACE_GROUP_DELAY_THRESHOLD`, or edit `TrackingService::STATUS_RANKS` to insert a new intermediate status dynamically.

---

## 12. Enterprise Extensions & Delivered Milestones

Strategic capabilities developed and integrated into CargoTrace:

1. **✅ Dedicated Admin Audit Trail Viewer (`/audit-logs`):**
   - Interactive administrative console to inspect immutable audit trails recorded in `audit_logs`.
   - Search & filter by user, event action, IP address, and date range.
   - Visual JSON payload diff comparing `old_values` and `new_values`.

2. **✅ Geospatial Weather Overlay Badges on MapLibre Map:**
   - Real-time weather badges anchored directly onto port/checkpoint pins.
   - Visual display of temperature, sky conditions, and wind speed (km/h) from Open-Meteo cache.
   - Live maritime sailing condition chip (`Kondisi Aman`, `Gelombang Sedang`, `Waspada Badai`).

3. **✅ Manifest & Verifiable e-Bill of Lading with Dynamic QR Code:**
   - One-click manifest data export to standard CSV format.
   - Printable e-Bill of Lading conforming to ISO 28000 & UNCITRAL MLETR standards.
   - Pure client-side SVG QR code linking to authentic public tracking URLs, verifiable with any smartphone camera.
   - Cryptographic SHA-256 digital seal verification.

4. **✅ Dual-Language i18n System (Indonesian / English):**
   - Instant zero-latency language switching via reactive Vue composable (`useI18n`).
   - Seamless session & cookie synchronization with Laravel backend (`SetLocaleMiddleware`).

5. **✅ Interactive Logistics AI Copilot with Draggable Floating Widget:**
   - Free-floating AI button with smooth pointer and touch drag physics (repositionable anywhere in the viewport without blocking tables or maps).
   - Conversational assistant for instant shipment status lookup, delay root-cause analysis, and arrival forecasts.
   - Smart multimodal freight tariff comparisons (Air vs. Sea vs. Land) and GLEC carbon footprint benchmarks via natural language prompts.
   - Strict tenant-scoped data isolation ensuring customers can only query their authenticated organization's shipments.

---

*Developed by Muhammad Fikri (Delixie) — Web Programming 2 Final Project.*

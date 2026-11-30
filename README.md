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
> **UI Design Language:** Modern Maritime Liquid Glassmorphism — Deep Obsidian Canvas (`#101820`), Delixie Coral Accent (`#F43F5E`), Soft Ice Frost (`#B8D0DE`), and High-Contrast Typography (`#F0F5F7`).

---

## 📸 Platform Interface & Screenshots

### 🌐 1. Public Landing Page & Interactive 3D Digital Twin
*High-performance 3D Globe with dual-language toggle (ID/EN), real-time MapLibre GL maritime corridor rendering, interactive cargo cost & CO₂ footprint calculator, and instant public tracking.*

![CargoTrace Landing Page](docs/screenshots/landing_page_preview.png)

---

### 📊 2. Mission Control Operational Command Dashboard
*Executive command dashboard for Administrators and Operators featuring floating frosted glass sidebar, status distribution bar chart, carrier fleet allocation donut, 8 Bento KPI cards, review queue, and carrier SLA scorecard.*

![CargoTrace Operational Admin Dashboard](docs/screenshots/admin_dashboard_preview.png)

---

### 📦 3. Customer Interactive Cargo Tracking Portal
*Dedicated customer dashboard featuring maritime slide banner, auto-sync telemetry polling (30s), shipment search, status filter pills, interactive MapLibre GL route tracking, and instant e-B/L modal access.*

![CargoTrace Customer Tracking Dashboard](docs/screenshots/customer_dashboard_preview.png)

---

### 📄 4. Official e-Bill of Lading & Document Catalog
*Simplified, de-noised legal document archive with high-contrast metadata, ISO 28000 compliance, instant printable modal, offline SVG QR code, and SHA-256 digital verification seal.*

![CargoTrace Document Catalog](docs/screenshots/documents_preview.png)

---

### 🔐 5. Customer Self-Registration & Liquid Glass Login
*Full customer onboarding flow with role-scoped registration (`/register`) and liquid glassmorphic authentication cards displaying ambient backlights and live telemetry waves.*

| Customer Registration (`/register`) | Liquid Glass Login (`/login`) |
|:---:|:---:|
| ![Customer Registration](docs/screenshots/customer_register_preview.png) | ![Liquid Glass Login](docs/screenshots/login_preview.png) |

---

## 1. Problem Statement & Executive Summary

International freight forwarding and multimodal logistics (maritime, air, and land cargo) face significant operational challenges:
- **Fragmented Visibility:** Cargo shippers and consignees lack real-time visibility into intercontinental transit milestones.
- **Undetected Delays:** Port congestion, customs inspections, and adverse maritime weather cause costly supply chain disruptions without early automated warnings.
- **Weak Audit Trails:** Inconsistent checkpoint logging allows out-of-order or retroactively altered tracking data, compromising SLA verifications.

**CargoTrace (Delixie)** resolves these challenges through an enterprise-grade visibility platform offering append-only chronological tracking, deterministic delay detection, interactive geospatial route mapping, green logistics carbon accounting (GLEC framework), verifiable e-Bill of Lading documentation, customer self-registration, and strict role-based access control (RBAC).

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

### 2.3 Interactive Geospatial Route Visualization (MapLibre GL + Leaflet.js)
- Dark canvas nautical vector maps with geodesic route polylines and port beacons.
- Live radar beacon on the active vessel or vehicle.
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

### 2.6 Digital e-Bill of Lading & Cryptographic Verification
- Printable, high-contrast modal document conforming to international maritime standard formatting.
- Pure client-side SVG QR code linking to authentic public verification URLs.
- SHA-256 digital seal verification string for non-repudiation.
- Native mobile Web Share API integration with automatic fallback to clipboard copy.

### 2.7 Modern Liquid Glassmorphism & Micro-Component Architecture (< 300 Lines)
- Complete UI refactoring into decoupled micro-components strictly below 300 lines each to prevent code bloat and avoid token limits.
- High-translucency frosted glass styling (`bg-white/[0.04] bg-[#101820]/45 backdrop-blur-2xl`) allowing dynamic nautical telemetry waves to shine through.
- De-noised card containers removing box-inside-box nesting for clean enterprise data readability.

---

## 3. System Architecture & Service Layer Blueprint

CargoTrace strictly enforces the **Service Layer Pattern**. Controllers remain thin, delegating all domain logic and transactional boundaries to dedicated services in `app/Services/`:

```
HTTP / REST Request
        │
        ▼
FormRequest Validation (app/Http/Requests/)
        │
        ▼
Thin Controller (app/Http/Controllers/)
        │
        ├──▶ ShipmentService            (CRUD, State Machine, Status Transitions)
        ├──▶ TrackingService            (Chronological Checkpoints, Non-Decreasing Time)
        ├──▶ EtaService                 (Haversine Distance, Dynamic ETA & Speeds)
        ├──▶ ExceptionService           (Threshold Delays, Incident Flagging, Queue)
        ├──▶ ExternalIntegrationService (Open-Meteo Weather API & Caching)
        └──▶ AuditLogService            (Immutable Security & Operational Logging)
        │
        ▼
Eloquent Models & Database (SQLite / MySQL)
```

---

## 4. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places as customer"
    USERS ||--o{ SHIPMENTS : "creates as operator"
    USERS ||--o{ AUDIT_LOGS : "triggers action"
    USERS ||--o{ NOTIFICATIONS : "receives"
    
    CARRIERS ||--o{ SHIPMENTS : "transports"
    
    LOCATIONS ||--o{ SHIPMENTS : "origin port"
    LOCATIONS ||--o{ SHIPMENTS : "destination port"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint location"
    
    SHIPMENTS ||--o{ TRACKING_EVENTS : "records chronological history"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains cargo items"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "flags incidents"
    SHIPMENTS ||--o{ AUDIT_LOGS : "audited"
    
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        string reference_number
        string current_status
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        boolean is_delayed
        integer delay_duration_hours
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        decimal total_weight_kg
        decimal total_volume_cbm
    }
```

---

## 5. Role-Based Access Control (RBAC) Matrix

| Feature / Resource | Administrator (`admin`) | Operator (`operator`) | Customer (`customer`) | Guest / Public |
|---|:---:|:---:|:---:|:---:|
| **Public Landing Page & 3D Globe** | ✅ | ✅ | ✅ | ✅ |
| **Public Waybill Tracking (`/?track=`)** | ✅ | ✅ | ✅ | ✅ |
| **Customer Self-Registration (`/register`)** | ❌ (Redirect) | ❌ (Redirect) | ❌ (Redirect) | ✅ |
| **Mission Control Dashboard** | ✅ (Full View) | ✅ (Full View) | ❌ | ❌ |
| **Customer Tracking Portal** | ❌ | ❌ | ✅ (Scoped to Self) | ❌ |
| **Create & Update Shipments** | ✅ | ✅ | ❌ | ❌ |
| **Log Tracking Checkpoint** | ✅ | ✅ | ❌ | ❌ |
| **Resolve Operational Exception** | ✅ | ✅ | ❌ | ❌ |
| **Print & Verify e-B/L PDF Modal** | ✅ | ✅ | ✅ (Own Cargo) | ✅ (Public Scan) |
| **Dedicated Audit Log GUI (`/audit-logs`)**| ✅ | ❌ | ❌ | ❌ |
| **User Management & Role Assignment** | ✅ | ❌ | ❌ | ❌ |

---

## 6. RESTful API Specification (Sanctum Authenticated)

All endpoints accept and return JSON. Authenticate via Bearer Token obtained from `POST /api/login`.

### Authentication Endpoints
- `POST /api/login` — Authenticate and retrieve Sanctum bearer token.
- `POST /api/logout` — Revoke current access token.
- `GET /api/user` — Retrieve authenticated user profile and permissions.

### Core Logistics Endpoints
- `GET /api/shipments` — List shipments (customers receive tenant-scoped results).
- `POST /api/shipments` — Register new shipment (*Operators & Admins*).
- `GET /api/shipments/{id}` — Retrieve shipment detail, checkpoints, and route metadata.
- `PUT /api/shipments/{id}` — Update cargo parameters (*Operators & Admins*).
- `POST /api/shipments/{id}/events` — Append chronological checkpoint (*Operators & Admins*).
- `POST /api/shipments/{id}/exceptions` — Flag operational exception or delay (*Operators & Admins*).
- `PUT /api/exceptions/{id}/resolve` — Resolve open exception (*Operators & Admins*).

### Public Telemetry & Integration Endpoints
- `GET /api/tracking/public?shipment_number=CT-2026-XXXXXX` — Unauthenticated public tracking.
- `GET /api/weather?lat={lat}&lon={lon}` — Live Open-Meteo weather telemetry with 1-hour cache.

---

## 7. Installation & Local Development Setup

### Prerequisites
- PHP >= 8.3 with SQLite3, cURL, MBString, and BCMath extensions
- Composer >= 2.x
- Node.js >= 20.x & npm >= 10.x

### Quickstart Guide
```bash
# 1. Clone repository
git clone https://github.com/username/cargotrace.git
cd cargotrace

# 2. Install backend dependencies
composer install

# 3. Install frontend dependencies
npm install

# 4. Environment configuration
cp .env.example .env
php artisan key:generate

# 5. Database migration & automated seeding
php artisan migrate:fresh --seed

# 6. Build production frontend assets
npm run build

# 7. Start local development server
php artisan serve
```

Platform will be accessible at `http://127.0.0.1:8000`.

---

## 8. Default Demonstration Credentials

| Role | Email Address | Password | Intended Portal |
|---|---|:---:|---|
| **System Administrator** | `admin@cargotrace.app` | `password` | Operational Command Dashboard & Audit Logs |
| **Logistics Dispatcher** | `operator@cargotrace.app` | `password` | Operational Command Dashboard & Quick Logger |
| **Verified Customer** | `customer@cargotrace.app` | `password` | Customer Tracking Portal & Documents |
| **New Customer Registration** | Public Self-Registration at `/register` | Custom | Customer Tracking Portal |

---

## 9. Automated Testing & Quality Assurance

CargoTrace features a **100% passing automated test suite** covering state transitions, chronological constraints, delay math, GLEC carbon accounting, and API contracts:

```bash
php artisan test
```

**Latest Verification Results:**
```json
{"tool": "phpunit", "result": "passed", "tests": 121, "passed": 121, "assertions": 802, "duration_ms": 15720}
```

### Key Feature Test Suites
- `tests/Feature/ShipmentStatusTransitionTest.php` — Finite state machine validation.
- `tests/Feature/TrackingChronologyTest.php` — Non-decreasing timestamp enforcement.
- `tests/Feature/EtaDelayCalculationTest.php` — Deterministic delay severity classification.
- `tests/Feature/WeatherApiTest.php` — Open-Meteo caching and coordinate validation.
- `tests/Feature/CarrierScorecardTest.php` — SLA delivery rate calculations.

---

## 10. Code Ownership Interview Readiness Guide

Designed for the Web Programming 2 **Code Ownership Interview (5% + individual multiplier)**:

1. **Why is business logic decoupled into `app/Services/`?**  
   Controllers remain thin (HTTP mapping only). Logic is reused across Web controllers, REST API, CLI commands (`cargotrace:check-delays`), and queue jobs.
2. **Why are chronological tracking rules enforced in `TrackingService` instead of FormRequests?**  
   Form requests lack database state context. Placing validation in `TrackingService` ensures append-only integrity regardless of entry point (Web, API, IoT webhook).
3. **What prevents data leakage between rival customers?**  
   Server-side query scoping (`where('customer_id', $user->id)`) and `ShipmentPolicy`. Even if a customer tampers with frontend DOM elements or guesses URL IDs, unauthorized requests return `403 Forbidden`.
4. **Why is customer self-registration locked to `customer` role?**  
   Prevent privilege escalation. Operators and Admins are seeded or created through secure administrative workflows.

---

## 11. Enterprise Extensions & Delivered Milestones

1. **✅ Modern Maritime Liquid Glassmorphism (< 300 Lines Constraint):**
   - Translucent glass styling (`bg-white/[0.04] bg-[#101820]/45 backdrop-blur-2xl`) letting live telemetry wave background shine through.
   - Decoupled into micro-components strictly below 300 lines each for maximum maintainability.
2. **✅ Customer Self-Registration Portal (`/register`):**
   - Public customer sign-up with password confirmation, auto-login, and immediate routing to customer tracking portal.
3. **✅ Simplified, De-noised Enterprise Container Interface:**
   - Removed nested dark boxes (*box-inside-box*) across Document Catalog and Shipment Registration.
   - Clean, open horizontal metrics with crystal-clear contrast and typography.
4. **✅ Dedicated Admin Audit Trail Console (`/audit-logs`):**
   - Inspect immutable audit trails with search, action filtering, and JSON payload diffs.
5. **✅ Maritime Weather Telemetry Overlay (Open-Meteo):**
   - Real-time weather badges, temperature, wind speed, and sailing condition chips on port pins.
6. **✅ Verifiable e-Bill of Lading with Dynamic QR Code & SHA-256 Seal:**
   - Printable modal, ISO 28000 & MLETR compliance, client-side SVG QR code, and cryptographic seal.
7. **✅ Interactive Logistics AI Copilot Fixie (Google Gemini Powered):**
   - Free-floating draggable copilot widget for instant tracking, delay analysis, and tariff queries.

---

*Developed by Muhammad Fikri (Delixie) — Web Programming 2 Final Project (UAS).*

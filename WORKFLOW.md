# Project Execution Workflow (< 1 Month / 7 Phases) — CargoTrace

This document governs how the Developer (Student) and **Agent Antigravity** collaborate to complete **CargoTrace** within < 30 days, covering all academic milestones (P8–P15).

---

## 1. The 6-Step Interactive Loop (Applied to Every Feature)

To ensure two-way communication and 100% readiness for the **Code Ownership Interview**, every task follows this loop:

1. **Clarify & Question (Agent → Student):**
   - Agent reviews the current phase goal, checks existing code, and asks 1–5 clarifying questions if anything is ambiguous.
2. **Propose & Recommend (Agent ↔ Student):**
   - Agent proposes the technical design (tables, service methods, routes, UI layout) and recommends helpful tools/improvements. Student approves or adjusts.
3. **Incremental Implementation (Agent):**
   - Agent writes clean, modular code following `ARCHITECTURE.md` and `SKILL.md`.
4. **Automated Verification (Agent & Student):**
   - Agent writes/runs PHPUnit feature tests (`php artisan test`) to prove the feature and its edge cases work.
5. **Code Ownership Briefing (Agent $\rightarrow$ Student):**
   - Agent explains *why* the code was written this way and asks 1 quick interview-style check question to make sure the Student understands the implementation.
6. **Meaningful Git Commit (Student):**
   - Agent provides a descriptive *Conventional Commit* message for the Student to commit to GitHub.

---

## 2. Master Schedule & Phase Breakdown (< 30 Days)

### Phase 0: Discovery, Repo Audit & Group Scenario Alignment (Days 1–2 | Milestone P8)
- [ ] Inspect existing repository (`inventory_system_elektronik`) and decide cleanup/reuse strategy.
- [x] Confirm individual global scenario: selectable worldwide hubs, 6-hour delay alert, all six exception types, and multiple dashboard KPIs.
- [ ] Finalize Entity Relationship Diagram (ERD) and Data Dictionary for the 9 mandatory tables.
- [ ] Configure `.env.example` and `config/cargotrace.php`.

### Phase 1: Database Foundations, RBAC & Master Data (Days 3–6 | Milestone P8–P9)
- [ ] Create migrations, models, and relationships for all 9 core tables (`users`, `carriers`, `locations`, `shipments`, `shipment_items`, `tracking_events`, `shipment_exceptions`, `notifications`, `audit_logs`).
- [ ] Configure Authentication, `RoleMiddleware` (`admin`, `operator`, `customer`), and Laravel Policies.
- [ ] Implement `AuditLogService` and CRUD for Master Data (`Carriers`, `Locations`, `Users`).
- [ ] Write Feature Tests for Auth & RBAC isolation.

### Phase 2: Shipment Lifecycle & Historical Tracking Engine (Days 7–11 | Milestone P9–P10)
- [ ] Build `ShipmentService` (shipment creation with items, unique number generation, state machine validation).
- [ ] Build `TrackingService` (append-only tracking events, chronological timestamp validation, current location update).
- [ ] Create Blade UI for Shipment List, Create/Edit Shipment, and Chronological Shipment Timeline (distinguishing normal vs. exception events).
- [ ] Write Feature Tests for valid/invalid status transitions and tracking timeline order.

### Phase 3: Deterministic ETA/Delay Engine & Exception Management (Days 12–15 | Milestone P11)
- [ ] Build `EtaService` (ETA vs. Expected Arrival comparison, delay duration math, configurable severity thresholds).
- [ ] Build `ExceptionService` (`OPEN` $\rightarrow$ `INVESTIGATING` $\rightarrow$ `RESOLVED` workflow, 6 mandatory exception types).
- [ ] Integrate delay badges, reason display, and Exception Management modals/forms into the Shipment UI.
- [ ] Write Unit/Feature Tests for ETA delay rules and exception lifecycle.

### Phase 4: REST API, Leaflet Map & External API Integration (Days 16–20 | Milestone P11–P12)
- [ ] Implement all mandatory REST API endpoints with Laravel Sanctum, API Resources, server-side pagination, and consistent JSON error handling.
- [ ] Integrate **Leaflet.js + OpenStreetMap** on the Shipment Detail page (Origin, Destination, Tracking markers, route polyline, popups, attribution).
- [ ] Build `ExternalIntegrationService` using Laravel HTTP Client (Geocoding API + Weather API) with caching, timeouts, and graceful error fallbacks.
- [ ] Export and verify the **Postman Collection**.

### Phase 5: Operational Dashboard, Search/Filter & Notifications (Days 21–24 | Milestone P13)
- [ ] Build dynamic Operational Dashboard powered by real database queries and **Chart.js** (Total Shipments, In Transit, Delivered, Delayed, Open Exceptions, Shipment by Status/Carrier, Delay/Exception Rate).
- [ ] Refactor UI architecture from liquid-glass translucency to **Clean Minimalist & Solid Design** (Solid Warm Bone `#FAEFDB` surfaces, crisp 1px `#012B23/10` borders, zero GPU blur artifacts, high data density).
- [ ] Implement multi-parameter Search & Filter (shipment/reference number, status, carrier, origin, destination, date range, delay status) with sorting and server-side pagination.
- [ ] Implement In-App Notifications (and optional Email notifications) for status updates, delays, and exceptions.

### Phase 6: Security Hardening, Realistic Seeders & Full Test Suite (Days 25–27 | Milestone P14)
- [x] Build `DatabaseSeeder` with realistic, consistent global demo data (including accounts for Admin, Operator, and Customer).
- [x] Perform Security Audit (Backend authorization on all routes, FormRequest validation, CSRF, XSS, SQLi, Mass Assignment protection, zero secrets in Git).
- [x] Run full automated test suite (132 tests / 844 assertions passing; verified through direct PHPUnit bootstrap on this OneDrive workspace).

### Phase 7: Cloud Deployment, English Documentation & Interview Prep (Days 28–30 | Milestone P15)
- [x] Gunakan `TelemetryWaveBg` varian landing pada login/register, semua peran, error dan maintenance; terapkan liquid glass ringan pada panel serta navigasi dengan fallback solid.
- [x] Tambahkan Pengaturan Akun untuk admin, operator, dan customer: edit profil pribadi, konfirmasi sandi saat mengganti email, dan ganti kata sandi dengan audit aman; akses melalui navigasi akun.
- [x] Selaraskan animasi masuk pada halaman admin, operator, customer, login, dan register; rapikan layout operasional dan form autentikasi dengan permukaan solid dan efek yang lebih tenang.
- [x] Implementasikan hero bertema peta batimetri: SVG kontur dekoratif, parallax ringan pada desktop, masking text tanpa highlight, dan fallback reduced motion.
- [x] Tambahkan page transition singkat melalui `usePageEntrance` untuk layout admin/customer dan guest tanpa animasi masuk ganda.
- [ ] Uji visual desktop/mobile, back/forward, dan login di browser setelah deployment manual.
- [x] Build production UI (`Welcome.vue`, `HeroFleetShowcase.vue`, Role Dashboards, MapLibre + Globe.gl + GSAP motion system).
- [x] Write & sync English documentation (`README.md`, `ARCHITECTURE.md`, `PRD.md`, `SKILL.md`, `desain.md`) with fresh Puppeteer UI screenshots.
- [ ] Conduct final **Mock Code Ownership Interview** rehearsal.

---

## 3. Delivered Strategic Extensions

### Extension 1: Dedicated Admin Audit Trail Viewer (`/audit-logs`) — Shipped
- Immutable audit inspection with action/actor filters and payload diffs.

### Extension 2: Live Open-Meteo Weather Overlays & Antimeridian World Routing — Shipped
- Cached weather pins, mode-specific 3D icons (`vehicleMarkers3d.js`), Dijkstra sea corridors including North Pacific (`180°`) and Panama Canal (`nauticalCorridors.js`), Great-Circle `AIR`, and cross-ocean `LAND` validation (`RoutePathService`).

### Extension 3: Export Manifest & Operational e-B/L Reports (CSV & DomPDF) — Shipped
- High-contrast printable e-B/L modal, DomPDF downloads, SVG QR codes, and SHA-256 verification seals.

### Extension 4: Draggable Logistics AI Copilot `Fixie` (`GeminiAiService`) — Shipped
- Role-scoped Gemini AI copilot widget with tracking analysis and tariff insights.

### Extension 5: GSAP Scroll, Container & Card Motion System (`useGsapMotion.js`) — Shipped
- Lightweight entrance/scroll/counter motion with `prefers-reduced-motion` support while preserving `HeroGlobe3D` rotation.

---

## 4. Git Commit & Workflow Conventions

To satisfy the **Anti-Copy-Paste Policy** and prove organic engineering progress, commit frequently after every sub-feature using *Conventional Commits*:
- `feat(db): add migrations and eloquent relations for 9 core cargotrace tables`
- `feat(shipment): implement state transition validation in ShipmentService`
- `feat(tracking): enforce append-only chronological events in TrackingService`
- `feat(eta): add configurable delay threshold and severity calculation`
- `feat(api): add sanctum endpoints for shipments, tracking, and exceptions`
- `feat(map): integrate leaflet.js route map and open-meteo weather client`
- `test(shipment): add feature tests for rbac isolation and invalid transitions`
- `docs(readme): add english technical documentation, erd, and setup guide`

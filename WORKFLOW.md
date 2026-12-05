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
5. **Code Ownership Briefing (Agent → Student):**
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
- [ ] Build `ExceptionService` (`OPEN` → `INVESTIGATING` → `RESOLVED` workflow, 6 mandatory exception types).
- [ ] Integrate delay badges, reason display, and Exception Management modals/forms into the Shipment UI.
- [ ] Write Unit/Feature Tests for ETA delay rules and exception lifecycle.

### Phase 4: REST API, MapLibre Map & External API Integration (Days 16-20 | Milestone P11-P12)
- [ ] Implement all mandatory REST API endpoints with Laravel Sanctum, API Resources, server-side pagination, and consistent JSON error handling.
- [x] Integrate **MapLibre GL** on the Shipment Detail page (Origin, Destination, Tracking markers, route polyline, popups, attribution).
- [ ] Build `ExternalIntegrationService` using Laravel HTTP Client (Geocoding API + Weather API) with caching, timeouts, and graceful error fallbacks.
- [ ] Export and verify the **Postman Collection**.

### Phase 5: Operational Dashboard, Search/Filter & Notifications (Days 21–24 | Milestone P13)
- [x] Render database-backed staff and customer dashboards with KPI cards, shipment status charts, and carrier allocation.
- [x] Apply the light workspace palette across Admin, Operator, and Customer, including solid panels and a sticky floating pill.
- [x] Implement shipment search, filters, sorting, and server-side pagination.
- [x] Implement in-app notifications for shipment events and delays.

### Phase 6: Security Hardening, Realistic Seeders & Full Test Suite (Days 25–27 | Milestone P14)
- [x] Build `DatabaseSeeder` with realistic, consistent global demo data (including accounts for Admin, Operator, and Customer).
- [x] Perform Security Audit (Backend authorization on all routes, FormRequest validation, CSRF, XSS, SQLi, Mass Assignment protection, zero secrets in Git).
- [x] Run the PHPUnit feature suite (`154` tests, `1120` assertions passing). See verification notes in [README](README.md).

### Phase 7: Cloud Deployment, English Documentation & Interview Prep (Days 28–30 | Milestone P15)
- [x] Apply Delixie’s editorial design to login, registration, error, and maintenance pages.
- [x] Add account settings for Admin, Operator, and Customer, including profile edits, password confirmation for email changes, and audited password changes.
- [x] Align entrance animations across dashboards and authentication pages. Use solid surfaces and restrained motion in operational layouts and forms.
- [x] Use port photography in the hero, service cards, and a transport carousel with details for each mode.
- [x] Add a short page transition through `usePageEntrance` for staff, customer, and guest layouts, with one entrance animation per navigation.
- [ ] Verify desktop and mobile layouts, browser back and forward navigation, and login after manual deployment.
- [x] Build the production UI with Vite, MapLibre, Vue, and GSAP.
- [x] Synchronize README, architecture, requirements, domain guidelines, and design notes with the current application.
- [x] Capture new screenshots showing the light workspace and the current public landing page (`docs/screenshots/*.png`).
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
- Lightweight entrance/scroll/counter motion with `prefers-reduced-motion` support while preserving MapLibre globe rotation.

---

## 4. Git Commit & Workflow Conventions

To satisfy the **Anti-Copy-Paste Policy** and prove organic engineering progress, commit frequently after every sub-feature using *Conventional Commits*:
- `feat(db): add migrations and eloquent relations for 9 core cargotrace tables`
- `feat(shipment): implement state transition validation in ShipmentService`
- `feat(tracking): enforce append-only chronological events in TrackingService`
- `feat(eta): add configurable delay threshold and severity calculation`
- `feat(api): add sanctum endpoints for shipments, tracking, and exceptions`
- `feat(map): integrate MapLibre route map and open-meteo weather client`
- `test(shipment): add feature tests for rbac isolation and invalid transitions`
- `docs(readme): add english technical documentation, erd, and setup guide`

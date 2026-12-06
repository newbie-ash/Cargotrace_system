# Delixie / CargoTrace Change Report

This report covers portal and deployment work, landing page revisions, and updates to the transport showcase. It draws on commit history, the workspace, and recorded test results.

## Current implementation

- The main application uses Laravel 13, Vue 3.5, and Inertia 3. The landing page presents the synchronized `LandingSplash` curtain and L-cutout `HeroSection` (with `warehouse-hover.mp4` hover preview), About, Services, Transport coverflow, Hub Network, and public tracking/calculator tools. MapLibre renders both the globe and the flat map with idle preloading, `Ctrl`/`Meta`-guarded wheel zoom, and active Lenis scroll pause to avoid WebGL flickering.
- Public pages, guest auth (`GuestLayout.vue`), and all three role workspaces (Admin, Operator, Customer) support both Warm Paper Light Mode (`#EEEBE3` / `#F8F7F4`) and Midnight Violet Dark Mode (`#14033E` / `#1E055E` / `#966DFF` / `#E8DFFF` + `#FF78BE` high-contrast accents) toggled via `ThemeToggle.vue` (`useTheme.js`) with circular `View Transitions` wipe and persisted `localStorage` state (`delixie.theme`).
- `motion-v` (`^2.13.0`) and `lenis` (`^1.3.30`) drive card reveals, micro-hovers, and smooth scrolling alongside GSAP `3.15` timelines and KPI counters, respecting `prefers-reduced-motion`.
- `TariffEstimatorService` integrates live USD/IDR exchange rate calibration (Frankfurter ECB + `open.er-api` cached failover) and `benchmark_source` attribution stored on `shipping_tariffs`.
- The vehicle illustration stays visible when the calculator displays a result. Map control groups can wrap, and the Delivered Shipments KPI uses a package icon with a check mark.
- Error pages (`Error.vue` + Blade `delixie-status.blade.php` for 403, 404, 419, 500, and 503) render a full-bleed `auth-harbor.webp` backdrop with directional dark scrim and oversized status codes (`#ff6eb4`). **Keluar ke Beranda** (Sign out and return home) ends the session and takes the user to the public site.
- The Next.js prototype has its own build in `landing-next`. See the [design notes](../design.md) and [README](../README.md) for the current application.

## Portal, maintenance, and documentation

| Area | Recorded change | Evidence |
| --- | --- | --- |
| Mobile navigation | Refined the customer navbar and staff header, including notification controls, narrow layouts, and safe spacing around display cutouts. Added bottom navigation to the mobile portal. | `05c1b47`, `5e1f394`, `56229d2` |
| Admin and Operator sidebar | Moved the profile, account settings, and sign-out controls to the staff sidebar. The desktop sidebar has a viewport height limit and scrolls independently. | `56229d2`, [AdminSidebar.vue](../resources/js/Components/Layout/AdminSidebar.vue) |
| Customer shipment map | Desktop and mobile use MapLibre GL. Mobile initially uses the local vector map, with Esri satellite imagery available as an option. The map retains checkpoints and mode-specific markers. | `5e1f394`, [README](../README.md) |
| Operator e-B/L | Adjusted the modal, cargo table, print sizing, and narrow-screen layout. | `56229d2`, `df5c5b2`, [BillOfLadingModal.vue](../resources/js/Components/BillOfLadingModal.vue) |
| Password recovery | Added Vue pages and routes for password recovery and reset, rate limiting for submissions, and feature tests. | `d2c4ea8`, [routes/web.php](../routes/web.php) |
| Maintenance | Middleware directs web visitors to the Vue/Inertia page at `/maintenance`. API requests receive HTTP 503 with a JSON response. Laravel also has a Blade 503 fallback. | `df5c5b2`, [CheckMaintenanceMode.php](../app/Http/Middleware/CheckMaintenanceMode.php) |
| UI cleanup | Simplified decorative elements, promotional copy, and legacy landing components. The changes also covered authentication, the calculator, document pages, and dashboard views. | `d2c4ea8`, `df5c5b2` |
| README | An earlier revision refreshed screenshots for the public site, fleet, maps, authentication, and dashboards. The README also records the use of Codex and Antigravity and lists the documented models. | `d2c4ea8`, [README](../README.md) |

## Docker and the Admin account

- An earlier verification run built the `cargotrace:verify` image successfully.
- The entrypoint checks `APP_KEY` before startup. It runs migrations when `AUTO_MIGRATE=true`. Admin account setup uses `BOOTSTRAP_ADMIN` and account details from the environment.
- Startup stopped as expected when the key was missing. With a test key, startup reached migrations and stopped because the container could not reach MySQL at `127.0.0.1:3306`.
- The recorded verification covers the image build and both startup outcomes. Startup with a live database and admin account provisioning on a deployment remain to be verified.

## Early Laravel and Vue landing page revisions

1. **Visual direction.** Trackivo informed the section order and page narrative. Delixie adopted broken white, charcoal, and magenta, a floating navigation pill, full-screen logistics photography, and a visible shipment tracking action. Assets included ports, warehouses, coastal roads, and container terminals.
2. **Navigation and map placement.** One revision placed Hub Network directly after the hero, with the carrier list on the left and the map on the right on desktop. **Lacak Resi** (Track Shipment) opened the public form and focused the tracking input.
3. **Satellite globe.** In that revision, Globe.gl and `topojson-client` rendered the globe and country boundaries with a Blue Marble texture. Clicking or zooming switched to MapLibre and moved the camera toward the selected area. Pins focused individual hubs, and visitors could return to the globe.
4. **Transport carousel.** An expandable list became a 3D coverflow for air, road, and sea freight, with road selected initially. Each image had its own loading placeholder. The carousel used local Delixie artwork and supported an optional image endpoint.
5. **Transport details.** Opening details moved the vehicle left into a full-width section. The text appeared on the right on wide screens and below the image on narrow ones. Each mode used a different backdrop with Georgia headings.
6. **Detail content.** Each mode described suitable freight, preparation before shipping, and qualitative guidance on speed, capacity, and cost. The text followed the ID/EN language setting.

See [Welcome.vue](../resources/js/Pages/Welcome.vue), [LandingServices.vue](../resources/js/Components/Landing/LandingServices.vue), and [HubNetwork.vue](../resources/js/Components/Landing/HubNetwork.vue) for files involved in these revisions. The early direction is recorded in the [redesign plan](redesign-cargotrace.md).

## Next.js landing prototype

1. The prototype uses Next.js, Tailwind CSS, and Framer Motion. Its layout follows a full-screen photo hero, About, Services, and a combined Hub Network and tracking section.
2. Shipment lookup uses Laravel's public endpoint. A valid result moves the camera to the route and draws a magenta line. A failed lookup clears the previous result and route.
3. Globe and flat-map views use a single MapLibre canvas with adaptive projection. Estimated routes connect hubs by transport mode and handle the international date line for Pacific crossings. The MapLibre worker is served as a local asset.
4. Stars, a moon, and a ringed planet frame the globe. **Lihat dunia** (View World) and **Fokus rute** (Focus Route) are available after a tracking result is found.
5. The Services section uses tabs for trucks, aircraft, and ships. The three Delixie vehicle renders were also reused in the Vue carousel.

Setup instructions are in the [prototype README](../landing-next/README.md). The map and route logic are in [hub-map.jsx](../landing-next/app/hub-map.jsx) and [tracking-route.js](../landing-next/app/tracking-route.js).

## Verification during the early revisions

- **Laravel and Vue.** The Vite build passed. Browser checks covered the three vehicle images, mode selection, opening and closing details, and the right-hand detail column at 862 px without horizontal overflow.
- **Next.js.** The production build passed. Browser checks covered service navigation, the three vehicle tabs, Jakarta–Surabaya tracking, camera movement, the magenta satellite route, and clearing the result for an unknown tracking number. Transpacific sea and air routes were checked in both directions.
- **Follow-up verification.** The report recorded pending checks for layout and swipe on physical devices, e-B/L printing at different sizes and page counts, and Docker startup with an active database.
- **Git status at the time.** The redesign and Next.js prototype were still in the workspace.
- **Screenshots.** The README images document an earlier UI revision. Updated coverflow screenshots were pending when this report was written.

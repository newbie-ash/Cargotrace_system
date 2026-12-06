# Delixie UI and Motion Design

## Current implementation

The landing page uses port photography, serif typography, and magenta accents. The Admin, Operator, and Customer workspaces use a light neutral palette.

| Area | Palette | Source |
| --- | --- | --- |
| Landing page | Broken White #F8F7F4, Charcoal #1C1C1E, Magenta #E6007A | [delixie-landing.css](resources/css/delixie-landing.css) |
| Workspace | Broken White #EEEBE3, Soft Greige #CFC8BE, Warm Taupe #9E9589, Deep Espresso #4A4640, Brand Accent Bridge #E6007A | [app.css](resources/css/app.css) |

### Public experience

- The floating navigation pill includes an ID/EN language switcher. The account action opens the login form for guests and the dashboard for users with an active session.
- The Transport carousel shows air, road, and sea freight. Swiping keeps the carousel centered. The active card is more opaque, while detail text fades in and rises and the illustration fades in. On pointer devices, the magnetic effect moves the Transport and Services card frames.
- Hub Network uses one MapLibre canvas for globe and flat-map views. Visitors can select ports or open sample routes from the Cargo List. The globe rotates when the view supports it. The map distinguishes estimated routes from recorded checkpoints.
- Login and registration use port photography. Error and maintenance pages use the landing page's imagery, typography, and colors, with standalone Blade fallbacks (`delixie-status.blade.php`). **Keluar ke Beranda** (Sign out and return home) ends the active session before returning to the public site.
- Account Settings (`Account/Settings.vue`) provides profile edits, password-confirmed email changes, and audited password updates for Admin, Operator, and Customer roles.

### Workspace

- The Admin, Operator, and Customer topbars stay visible while scrolling. Staff can search for shipments, while customers have navigation and account controls. Bottom navigation provides quick access on narrow screens.
- The calculator shows a ship, plane, or truck based on the mode. When results appear, the illustration shrinks and stays above the estimate and cost breakdown.
- Map controls are grouped by map layer and route action. The groups can wrap onto separate rows in narrow panels. The light vector map is available locally. Satellite mode uses Esri imagery.
- The e-B/L list uses compact text and labels that can wrap. The staff dashboard uses a package icon with a check mark for the **Kargo Terkirim** (Delivered Shipments) KPI.

GSAP handles entrance animations, scroll reveals, and KPI counters. CSS handles carousel and detail transitions. Motion follows the system's `prefers-reduced-motion` setting.

## Early design exploration

The initial brief combined Winzy's cinematic layering, Veluno's editorial split layout, and Sentral Cargo's shipping tools. It explored glass surfaces, an asymmetric bento grid, and small interactive animations. The proposed stack at the time was Vue 3, Inertia.js, Laravel 12, and Tailwind CSS v4.

- **Winzy-inspired hero.** A centered translucent navigation pill, oversized type behind the vehicle, bottom-left metrics and tracking action, and a glass fleet preview on the right.
- **Veluno-inspired hero.** A light asymmetric layout with an editorial headline, a rotating circular badge, and a large container or map image with a cutout corner.
- **Layout options.** The brief considered a dark cinematic hero followed by the light editorial section, or a Vue transition between the two hero modes.
- **Feature grid.** Proposed panels covered route previews, ETA and delay severity, transport modes and carriers, port weather and geocoding, and exception management. The early map concept used Leaflet.
- **Motion and color.** Proposed effects included layered parallax, a rotating stamp, animated counters, card lift, and a tracking-result reveal. The early palette used dark slate and blue for the hero, light slate and white for editorial sections, cyan and blue for accents, and amber or orange for status highlights.

### Original design prompt

The original Indonesian prompt is preserved here as a historical reference.

```text
Halo Agent! Saya ingin membuat halaman **Landing Page publik (`/` -> `resources/js/Pages/Welcome.vue`)** untuk proyek **CargoTrace** kita (Vue 3 + Inertia.js + Laravel 12 + Tailwind CSS v4).

Saya ingin menggabungkan **fungsionalitas logistik Sentral Cargo** dengan **2 referensi desain Hero modern (Winzy & Veluno)**, ditambah gaya **Glassmorphism**, **Bento Grid**, dan **Animasi Interaktif**.

Berikut spesifikasi lengkap yang harus kamu bangun:

### 1. DUAL-HERO EXPERIENCE (Gabungan Gaya "Winzy" & "Veluno")
Kita akan menampilkan kedua gaya Hero ini secara harmonis (atau dilengkapi *Interactive Hero Mode Switcher* + transisi sekuensial):

- **Hero Stage 1 — Gaya "Winzy" (Cinematic Layered Typography & Glassmorphism):**
  - **Floating Glass Pill Navbar:** Di bagian atas tengah menggunakan `backdrop-blur-xl bg-white/10 border border-white/20 rounded-full` berisi menu navigasi dan tombol `Log in` / `Dashboard` berbentuk pil putih.
  - **Giant Layered Background Text:** Teks raksasa **`CARGOTRACE`** (atau **`LOGISTICS`**) dengan ukuran sangat besar (`text-[12vw] font-black tracking-tighter text-white/15 select-none`) yang berada di lapisan belakang visual kargo/rute global.
  - **Bottom-Left Live Stats & Pill CTA:** Menampilkan 3 metrik nyata dari database (`Total Shipments`, `Active Carriers`, `Global Ports/Hubs`) dengan *animated counter*, deskripsi singkat, dan tombol putih bulat `Track Shipment` + ikon lingkaran panah diagonal (`↗`) persis seperti desain Winzy.
  - **Bottom-Right Glass Slider Card (`01/03`):** Kartu kaca (*glassmorphism*) yang menampilkan *preview* rute/moda pengiriman populer dengan indikator *progress bar* `01/03`.

- **Hero Stage 2 — Gaya "Veluno" (Clean Editorial Split + Rotating Circular Stamp):**
  - **Left Column:** Tipografi editorial besar nan tajam (*"Timeless Precision Meets Global Visibility"*), sub-deskripsi, tombol kapsul gelap dengan ikon panah lingkaran, serta *Mini Feature Card* di kiri bawah.
  - **Centerpiece — Rotating Circular Badge:** Badge SVG teks melingkar yang berputar halus (`animate-[spin_12s_linear_infinite]`) bertuliskan `"REAL-TIME SHIPMENT TRACKING • GLOBAL VISIBILITY •"` dengan lingkaran hitam dan panah `↗` di tengahnya.
  - **Right Column — Cutout Showcase & Multi-Tab Tracking Utility:** Kartu visual dengan lekukan sudut (*custom rounded/cutout style* ala Veluno) yang memuat **3-Tab Utility Bar ala Sentral Cargo**:
    - **Tab 1 (Cek Resi Instan):** Input `shipment_number` / `reference_number` yang langsung menampilkan *stepper* status (`CREATED` s/d `DELIVERED`), lokasi terkini, status *Delay/On-Time*, dan 3 *tracking events* terakhir.
    - **Tab 2 (Cek Rute & Estimasi):** Pilih *Origin*, *Destination*, dan *Moda (`AIR`, `SEA`, `LAND`)*.
    - **Tab 3 (Eksplorasi Lokasi Hub/Port):** Daftar pelabuhan/bandara aktif beserta koordinatnya.

### 2. BENTO GRID SECTION (Untuk Fitur & Layanan)
Buat seksi fitur dan layanan ekspedisi (Udara, Laut, Darat) menggunakan **Asymmetric Bento Grid (`grid-cols-1 md:grid-cols-12 gap-6`)** dengan efek **Glassmorphism & Hover Glow**:
- Kotak Bento 1 (`col-span-8`): Visualisasi *Live Route & Timeline Visibility*.
- Kotak Bento 2 (`col-span-4`): *Deterministic ETA & Delay Severity Rule* (`LOW`, `MEDIUM`, `HIGH`).
- Kotak Bento 3 (`col-span-4`): *Ekspedisi Udara, Laut, & Darat* beserta daftar mitra *Carrier* dari database.
- Kotak Bento 4 (`col-span-4`): *Weather & Geocoding Context Integration*.
- Kotak Bento 5 (`col-span-4`): *Exception Management Workflow* (`OPEN` -> `INVESTIGATING` -> `RESOLVED`).

### 3. ANIMASI & INTERAKTIVITAS
- Tambahkan animasi halus menggunakan CSS/Vue Transition:
  - *Fade-up & scale* saat elemen masuk layar.
  - *Continuous slow spin* pada *Circular Stamp* ala Veluno.
  - *Hover lift* (`hover:-translate-y-1.5`), *glass reflection*, dan *pulse indicator* pada status pengiriman.
  - *Number counter animation* pada statistik database.

### 4. BACKEND & ROUTING (`routes/web.php`)
- Ubah route `/` agar menampilkan halaman `Welcome.vue` (tidak langsung redirect paksa ke `/login`), sambil mengirimkan data statistik nyata (`shipments_count`, `carriers`, `locations`) dan mendukung query pencarian resi publik (`?tracking_number=...`).
- Pastikan semua automated test yang sudah ada tetap **PASS** (sesuaikan jika ada test yang mengecek route `/`).

Sesuai aturan kolaborasi kita:
1. Paparkan dulu rencana perubahan route/controller dan struktur komponen di `Welcome.vue`.
2. Tanyakan jika ada hal yang perlu diklarifikasi sebelum kamu menulis kodenya!
```

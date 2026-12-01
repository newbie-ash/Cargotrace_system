import { ref, computed } from 'vue';

const STORAGE_KEY = 'cargotrace_locale';

// Initialize locale from localStorage, HTML lang tag, or default to 'id'
const initialLocale = (() => {
    if (typeof window !== 'undefined') {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored === 'id' || stored === 'en') return stored;
    }
    return 'id';
})();

export const currentLocale = ref(initialLocale);

export const dictionaries = {
    id: {
        nav: {
            home: 'Beranda',
            shipments: 'Daftar Pengiriman',
            carriers: 'Mitra Ekspedisi',
            locations: 'Pelabuhan & Hub',
            users: 'Pengguna',
            audit_logs: 'Audit Trail',
            dashboard: 'Dashboard',
            login: 'Masuk Akun',
            register: 'Daftar Akun',
            logout: 'Keluar Akun',
            track_instant: 'Cek Resi Instan',
            tariff_calculator: 'Kalkulator Tarif',
            hub_network: 'Jaringan Hub',
            advantages: 'Keunggulan',
            quick_track_placeholder: 'Lacak resi...',
        },
        hero: {
            badge: 'CargoTrace 2.0 • Global Shipment Visibility',
            title_prefix: 'Global Logistics.',
            title_highlight: 'Tracked in Real-Time.',
            subtitle: 'Pantau pergerakan armada laut, udara, dan darat dengan akurasi telemetri geospasial tinggi, perhitungan estimasi tiba cerdas, dan e-Bill of Lading digital.',
            cta_track: 'Lacak Pengiriman Sekarang',
            cta_features: 'Pelajari Fitur',
            active_route: 'Rute Pelayaran Aktif',
            main_corridor: 'KORIDOR UTAMA',
            eta_status: 'ESTIMASI TIBA',
            on_time: 'Tepat Waktu',
        },
        fleet: {
            eyebrow: 'ARMADA MULTIMODA',
            heading: 'Tiga Moda Logistik dalam Satu Kendali.',
            sub: 'Beralih antar armada laut, udara, dan darat dengan data koridor aktif, kecepatan jelajah, serta jejak emisi GLEC.',
            tab_sea: 'Laut',
            tab_air: 'Udara',
            tab_land: 'Darat',
            speed_label: 'Kecepatan',
            capacity_label: 'Kapasitas',
            emission_label: 'Emisi GLEC',
            carriers_label: 'Mitra Armada',
            corridor_label: 'Koridor Aktif',
            cta_tariff: 'Simulasi Tarif Moda',
            cta_track: 'Lacak Resi',
            units_suffix: 'operator',
        },
        ticker: {
            bottleneck_watch: 'BOTTLENECK WATCH',
        },
        utility: {
            tab_track: 'Cek Resi Instan',
            tab_tariff: 'Cek Tarif & ETA',
            tab_hubs: 'Jaringan Hub',
            label_tracking_input: 'Nomor Resi / Referensi Pengiriman (Pencarian Publik Tanpa Login)',
            placeholder_tracking: 'Contoh: TRK-2026-0001 atau PO-2026-SEA-001',
            btn_track: 'Lacak Pengiriman',
            sample_label: 'Resi Sampel:',
            result_title: 'HASIL PELACAKAN RESI',
            progress_timeline: 'Timeline Progres',
            estimated_cost: 'ESTIMASI BIAYA',
            estimated_transit: 'ESTIMASI TRANSIT',
            carbon_footprint: 'JEJAK KARBON (GLEC)',
            hub_search_placeholder: 'Cari kode pelabuhan, nama kota, atau negara...',
            active_shipments: 'Pengiriman Aktif',
            fleet_partners: 'Mitra Ekspedisi',
            ports_hubs: 'Pelabuhan & Hub',
            verified_tariff: 'Tarif dasar terverifikasi',
            port_buffer: 'Termasuk buffer pelabuhan',
            tree_offset: 'pohon/thn offset',
        },
        bento: {
            section_title: 'Lintasan Maritim & Koridor Intermodal.',
            section_desc: 'Pantau pergerakan armada lintas samudera dan transfer darat yang menghubungkan pelabuhan strategis di Asia, Eropa, dan Amerika secara terverifikasi.',
            map_title: 'Peta Navigasi Interkontinental',
            live_feed: 'Live Geospatial Feed',
            satellite: 'Satelit',
            dark: 'Dark',
            eurasia_corridor: 'Koridor Eurasia (IDJKT → NLRTM)',
            trans_atlantic: 'Trans-Atlantik',
            east_asia: 'Asia Timur',
            mapped_ports: 'Pelabuhan Terpetakan',
            fleet_partner_title: 'MITRA EKSPEDISI GLOBAL',
            fleet_integration: 'Integrasi Armada',
            fleet_desc: 'Koneksi EDI & REST API terverifikasi dengan operator pelayaran dan logistik kontinental terkemuka.',
            telemetry_connected: 'API Telemetri Terhubung',
            sla_heading: 'Keunggulan Operasional & Presisi SLA.',
            sla_desc: 'Sistem otomatis deterministik untuk deteksi deviasi jalur, manajemen kendala logistik, dan transparansi kepatuhan waktu kirim.',
            card_eta_title: 'Deteksi Keterlambatan ETA',
            card_eta_desc: 'Algoritma prediktif menganalisis cuaca maritim dan deviasi rute untuk mendeteksi potensi keterlambatan sebelum kapal merapat.',
            threshold_label: 'Deviasi Ambang',
            card_eta_badge: '> 6 Jam (Auto Alert)',
            card_exception_title: 'Penanganan Insiden Proaktif',
            card_exception_desc: 'Pencatatan insiden Customs Hold, Weather Alert, dan Port Congestion dengan siklus resolusi yang teraudit transparan.',
            card_sla_title: 'Ketepatan Jadwal Armada',
            card_sla_desc: 'Persentase pengantaran kargo tepat waktu dihitung langsung dari histori database pengiriman aktual.',
            sla_standard: 'Memenuhi Standar',
        },
        common: {
            active: 'Aktif',
            status: 'Status',
            search: 'Cari',
            filter: 'Filter',
            actions: 'Aksi',
            detail: 'Detail',
            back: 'Kembali',
            save: 'Simpan',
            cancel: 'Batal',
            loading: 'Memuat...',
            days: 'Hari',
            mode: 'Moda',
            close: 'Tutup',
            language: 'Bahasa',
        },
    },
    en: {
        nav: {
            home: 'Home',
            shipments: 'Shipment List',
            carriers: 'Fleet Partners',
            locations: 'Ports & Hubs',
            users: 'Users',
            audit_logs: 'Audit Trail',
            dashboard: 'Dashboard',
            login: 'Sign In',
            register: 'Register',
            logout: 'Sign Out',
            track_instant: 'Track Shipment',
            tariff_calculator: 'Tariff Calculator',
            hub_network: 'Hub Network',
            advantages: 'Features',
            quick_track_placeholder: 'Track shipment...',
        },
        hero: {
            badge: 'CargoTrace 2.0 • Global Shipment Visibility',
            title_prefix: 'Global Logistics.',
            title_highlight: 'Tracked in Real-Time.',
            subtitle: 'Monitor maritime, air, and overland fleet movements with high-accuracy geospatial telemetry, intelligent ETA calculation, and digital e-Bill of Lading.',
            cta_track: 'Track Shipment Now',
            cta_features: 'Explore Features',
            active_route: 'Active Maritime Route',
            main_corridor: 'MAIN CORRIDOR',
            eta_status: 'ESTIMATED ARRIVAL',
            on_time: 'On Time',
        },
        fleet: {
            eyebrow: 'MULTIMODAL FLEET',
            heading: 'Three Freight Modes Under One Control.',
            sub: 'Switch across ocean, air, and overland cargo assets with live corridor telemetry, cruising speed, and GLEC carbon ratings.',
            tab_sea: 'Ocean',
            tab_air: 'Air',
            tab_land: 'Overland',
            speed_label: 'Cruising Speed',
            capacity_label: 'Payload',
            emission_label: 'GLEC Emission',
            carriers_label: 'Fleet Partners',
            corridor_label: 'Active Corridor',
            cta_tariff: 'Estimate Mode Tariff',
            cta_track: 'Track Cargo',
            units_suffix: 'carriers',
        },
        ticker: {
            bottleneck_watch: 'BOTTLENECK WATCH',
        },
        utility: {
            tab_track: 'Instant Tracking',
            tab_tariff: 'Tariff & ETA Calculator',
            tab_hubs: 'Hub Network',
            label_tracking_input: 'Tracking / Reference Number (Public Search Without Login)',
            placeholder_tracking: 'E.g.: TRK-2026-0001 or PO-2026-SEA-001',
            btn_track: 'Track Shipment',
            sample_label: 'Sample Tracking:',
            result_title: 'TRACKING RESULT',
            progress_timeline: 'Progress Timeline',
            estimated_cost: 'ESTIMATED COST',
            estimated_transit: 'ESTIMATED TRANSIT',
            carbon_footprint: 'CARBON FOOTPRINT (GLEC)',
            hub_search_placeholder: 'Search port code, city name, or country...',
            active_shipments: 'Active Shipments',
            fleet_partners: 'Fleet Partners',
            ports_hubs: 'Ports & Hubs',
            verified_tariff: 'Verified base tariff',
            port_buffer: 'Includes port buffer',
            tree_offset: 'trees/yr offset',
        },
        bento: {
            section_title: 'Maritime Corridors & Intermodal Lanes.',
            section_desc: 'Track cross-ocean fleet movements and overland transfers connecting strategic logistics ports across Asia, Europe, and America.',
            map_title: 'Intercontinental Navigation Map',
            live_feed: 'Live Geospatial Feed',
            satellite: 'Satellite',
            dark: 'Dark',
            eurasia_corridor: 'Eurasia Corridor (IDJKT → NLRTM)',
            trans_atlantic: 'Trans-Atlantic',
            east_asia: 'East Asia',
            mapped_ports: 'Mapped Ports',
            fleet_partner_title: 'GLOBAL FLEET PARTNERS',
            fleet_integration: 'Fleet Integration',
            fleet_desc: 'Verified EDI & REST API telemetry integrations with premier continental shipping and logistics carriers.',
            telemetry_connected: 'Telemetry API Connected',
            sla_heading: 'Operational Excellence & SLA Precision.',
            sla_desc: 'Deterministic automated systems for route deviation alerts, logistics exception management, and delivery compliance.',
            card_eta_title: 'Predictive ETA Delay Detection',
            card_eta_desc: 'Machine-learning algorithms analyze maritime weather and route deviation to detect potential delays prior to vessel docking.',
            threshold_label: 'Threshold Deviation',
            card_eta_badge: '> 6 Hours (Auto Alert)',
            card_exception_title: 'Proactive Incident Resolution',
            card_exception_desc: 'Audited lifecycle logging for Customs Hold, Weather Alert, and Port Congestion with transparent timestamps.',
            card_sla_title: 'Fleet Schedule Reliability',
            card_sla_desc: 'On-time delivery performance rate computed directly from verifiable historical cargo records.',
            sla_standard: 'Meets Standards',
        },
        common: {
            active: 'Active',
            status: 'Status',
            search: 'Search',
            filter: 'Filter',
            actions: 'Actions',
            detail: 'Details',
            back: 'Back',
            save: 'Save',
            cancel: 'Cancel',
            loading: 'Loading...',
            days: 'Days',
            mode: 'Mode',
            close: 'Close',
            language: 'Language',
        },
    },
};

/**
 * Translate a dot-nested key string (e.g., 'nav.shipments' or 'hero.cta_track').
 */
export function t(path, fallback = '') {
    const lang = currentLocale.value || 'id';
    const dict = dictionaries[lang] || dictionaries.id;
    const parts = path.split('.');
    let current = dict;

    for (const part of parts) {
        if (current && typeof current === 'object' && part in current) {
            current = current[part];
        } else {
            // Fallback to id dictionary if key missing in current language
            let fallbackDict = dictionaries.id;
            for (const fbPart of parts) {
                if (fallbackDict && typeof fallbackDict === 'object' && fbPart in fallbackDict) {
                    fallbackDict = fallbackDict[fbPart];
                } else {
                    return fallback || path;
                }
            }
            return typeof fallbackDict === 'string' ? fallbackDict : (fallback || path);
        }
    }

    return typeof current === 'string' ? current : (fallback || path);
}

/**
 * Switch the application language synchronously and sync with Laravel session.
 */
export function setLocale(newLocale) {
    if (newLocale !== 'id' && newLocale !== 'en') return;

    currentLocale.value = newLocale;

    if (typeof window !== 'undefined') {
        localStorage.setItem(STORAGE_KEY, newLocale);
        document.documentElement.lang = newLocale;

        // Non-blocking sync with Laravel session
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/locale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                body: JSON.stringify({ locale: newLocale }),
            }).catch(() => {
                // Silently keep frontend locale if offline
            });
        } catch (e) {
            // No-op
        }
    }
}

/**
 * Vue Composable for easy usage in setup scripts
 */
export function useI18n() {
    return {
        locale: currentLocale,
        isId: computed(() => currentLocale.value === 'id'),
        isEn: computed(() => currentLocale.value === 'en'),
        t,
        setLocale,
    };
}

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
            title_highlight: 'Terpantau dalam Satu Sistem.',
            subtitle: 'Lacak status pengiriman laut, udara, dan darat melalui pembaruan event, estimasi tiba, serta dokumen digital.',
            cta_track: 'Lacak Pengiriman Sekarang',
            cta_features: 'Pelajari Fitur',
            active_route: 'Contoh Rute Pelayaran',
            main_corridor: 'KORIDOR UTAMA',
            eta_status: 'ESTIMASI TIBA',
            on_time: 'Contoh Jadwal',
        },
        fleet: {
            eyebrow: 'ARMADA MULTIMODA',
            heading: 'Tiga Moda Logistik dalam Satu Kendali.',
            sub: 'Jelajahi contoh moda laut, udara, dan darat beserta koridor dan spesifikasi ilustratif.',
            tab_sea: 'Laut',
            tab_air: 'Udara',
            tab_land: 'Darat',
            speed_label: 'Kecepatan',
            capacity_label: 'Kapasitas',
            emission_label: 'Emisi GLEC',
            carriers_label: 'Mitra Armada',
            corridor_label: 'Contoh Koridor',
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
            placeholder_tracking: 'Contoh: CT-2026-ABC123 atau nomor referensi',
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
            section_desc: 'Jelajahi contoh koridor global dan lokasi hub yang tersimpan dalam sistem.',
            map_title: 'Peta Navigasi Interkontinental',
            live_feed: 'Peta Rute Ilustratif',
            satellite: 'Satelit',
            dark: 'Dark',
            eurasia_corridor: 'Koridor Eurasia (IDJKT → NLRTM)',
            trans_atlantic: 'Trans-Atlantik',
            east_asia: 'Asia Timur',
            mapped_ports: 'Pelabuhan Terpetakan',
            fleet_partner_title: 'MITRA EKSPEDISI GLOBAL',
            fleet_integration: 'Integrasi Armada',
            fleet_desc: 'Daftar mitra ekspedisi yang dikelola dalam aplikasi untuk simulasi pengiriman.',
            telemetry_connected: 'Data Mitra Tersimpan',
            sla_heading: 'Keunggulan Operasional & Presisi SLA.',
            sla_desc: 'Sistem otomatis deterministik untuk deteksi deviasi jalur, manajemen kendala logistik, dan transparansi kepatuhan waktu kirim.',
            card_eta_title: 'Deteksi Keterlambatan ETA',
            card_eta_desc: 'Aturan berbasis estimasi dan event perjalanan menandai keterlambatan mulai 6 jam; bukan prediksi berbasis pembelajaran mesin.',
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
            title_highlight: 'Tracked in One Place.',
            subtitle: 'Follow sea, air, and land shipment events, arrival estimates, and digital documents.',
            cta_track: 'Track Shipment Now',
            cta_features: 'Explore Features',
            active_route: 'Sample Maritime Route',
            main_corridor: 'MAIN CORRIDOR',
            eta_status: 'ESTIMATED ARRIVAL',
            on_time: 'Sample Schedule',
        },
        fleet: {
            eyebrow: 'MULTIMODAL FLEET',
            heading: 'Three Freight Modes Under One Control.',
            sub: 'Explore sample sea, air, and land modes with illustrative corridors and specifications.',
            tab_sea: 'Ocean',
            tab_air: 'Air',
            tab_land: 'Overland',
            speed_label: 'Cruising Speed',
            capacity_label: 'Payload',
            emission_label: 'GLEC Emission',
            carriers_label: 'Fleet Partners',
            corridor_label: 'Sample Corridor',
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
            placeholder_tracking: 'E.g.: CT-2026-ABC123 or a reference number',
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
            section_desc: 'Explore illustrative global corridors and hub locations stored in the system.',
            map_title: 'Intercontinental Navigation Map',
            live_feed: 'Illustrative Route Map',
            satellite: 'Satellite',
            dark: 'Dark',
            eurasia_corridor: 'Eurasia Corridor (IDJKT → NLRTM)',
            trans_atlantic: 'Trans-Atlantic',
            east_asia: 'East Asia',
            mapped_ports: 'Mapped Ports',
            fleet_partner_title: 'GLOBAL FLEET PARTNERS',
            fleet_integration: 'Fleet Integration',
            fleet_desc: 'Carrier records managed in the application for shipment demonstrations.',
            telemetry_connected: 'Carrier Data Available',
            sla_heading: 'Operational Excellence & SLA Precision.',
            sla_desc: 'Deterministic automated systems for route deviation alerts, logistics exception management, and delivery compliance.',
            card_eta_title: 'ETA Delay Detection',
            card_eta_desc: 'Rules based on arrival estimates and tracking events flag delays starting at six hours.',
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

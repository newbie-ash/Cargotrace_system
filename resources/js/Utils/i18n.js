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
            title: 'Logistik darat, udara, dan laut.',
            subtitle: 'Cek status kargo, lihat perkiraan tiba, dan hitung tarif untuk rute pilihanmu.',
            cta_track: 'Lacak Resi',
        },
        landing: {
            shipment_tools: 'Alat pengiriman',
            hero_first: 'Ketahui perjalanan',
            hero_emphasis: 'kargomu,',
            hero_last: 'dari awal hingga tiba',
            hero_copy: 'Pantau status kargo darat, udara, dan laut. Masukkan nomor resi untuk melihat posisi terakhir dan perkiraan tiba.',
            about: 'Tentang',
            about_title: 'Dari pelabuhan hingga tujuan.',
            about_description: 'Delixie menyatukan informasi pengiriman darat, udara, dan laut. Lihat status, riwayat perpindahan kargo, dan perkiraan tiba dari satu nomor resi.',
            services: 'Layanan',
            services_title: 'Semua kendali kirim, satu tempat.',
            transport: 'Transportasi',
            transport_title: 'Pilih jalur tercepat tiap muatan.',
            transport_description: 'Kirim dokumen kilat lewat udara, palet antarkota via darat, hingga kontainer penuh jalur laut. Klik kartu armada untuk melihat kecocokan muatan, persiapan kirim, dan faktor biaya.',
            land: 'Pengiriman Darat',
            air: 'Kargo Udara',
            sea: 'Angkutan Laut',
            land_description: 'Pantau pengiriman truk dan distribusi antarlokasi.',
            air_description: 'Cek status kargo udara dan estimasi tiba.',
            sea_description: 'Ikuti perjalanan kargo antarpelabuhan.',
            modes: 'Moda transportasi',
            hubs_registered: 'Hub terdaftar',
            public_tracking: 'Cek resi',
            no_account: 'Tanpa login',
            navigation: 'Navigasi utama',
            start: 'Mulai Sekarang',
            vehicle_truck: 'Truk',
            vehicle_plane: 'Pesawat',
            vehicle_ship: 'Kapal',
            fleet_land: 'Pilih pengiriman darat untuk distribusi antarkota atau perjalanan dari pelabuhan ke gudang.',
            fleet_land_service: 'Penjemputan dan pengantaran antarkota',
            fleet_land_tracking: 'Pemantauan status di titik transit',
            fleet_air: 'Untuk muatan dengan tenggat ketat, gunakan jalur udara dan pantau perpindahannya melalui hub kargo.',
            fleet_air_service: 'Pengiriman antarabandara',
            fleet_air_tracking: 'Pembaruan status dan perkiraan tiba',
            fleet_sea: 'Pantau pengiriman kontainer antarpelabuhan, dari keberangkatan hingga tiba di terminal tujuan.',
            fleet_sea_service: 'Pengiriman kontainer melalui jalur laut',
            fleet_sea_tracking: 'Pelacakan asal, tujuan, dan checkpoint',
            tracking_description: 'Masukkan nomor resi atau referensi untuk melihat status, riwayat, dan rute pengiriman.',
            tariff_description: 'Pilih hub asal dan tujuan, moda, serta berat kargo untuk melihat estimasi biaya dan waktu tiba.',
            network_description: 'Cari pelabuhan atau hub logistik berdasarkan nama, kota, negara, atau kode, lalu jelajahi lokasinya di globe.',
            network_title: 'Terhubung lintas pelabuhan dunia.',
            tracking_title: 'Pantau posisi dan rute seketika.',
            tariff_title: 'Hitung estimasi biaya sebelum kirim.',
            hub_corridors: 'Contoh koridor',
            hub_directory: 'Direktori jaringan hub',
            hub_ports: 'Pelabuhan',
            hub_cargo: 'Daftar Kargo',
            no_demo_routes: 'Rute contoh belum tersedia.',
            demo_modes: { LAND: 'Darat', AIR: 'Udara', SEA: 'Laut' },
            demo_play: 'Putar simulasi',
            demo_pause: 'Jeda simulasi',
            demo_progress: 'Progres simulasi',
            hub_search: 'Cari hub logistik',
            no_hubs: 'Tidak ada hub yang cocok dengan pencarian ini.',
            tracking_map: 'Peta rute pengiriman',
            countries: 'Negara',
            map_label: 'Peta interaktif jaringan hub',
            show_world: 'Lihat dunia',
            focus_route: 'Fokus rute',
            map_unavailable: 'Peta tidak dapat ditampilkan di perangkat ini.',
            route_caption: 'Garis solid menghubungkan checkpoint yang tercatat. Garis putus-putus menunjukkan rute perkiraan.',
            route_recorded: 'Garis solid menghubungkan checkpoint yang tercatat.',
            route_estimated: 'Garis putus-putus menunjukkan rute perkiraan.',
            route_missing: 'Koordinat rute belum tersedia untuk pengiriman ini.',
            open_menu: 'Buka menu',
            close_menu: 'Tutup menu',
        },
        utility: {
            tab_track: 'Cek Resi Instan',
            tab_tariff: 'Cek Tarif & ETA',
            tab_hubs: 'Jaringan Hub',
            label_tracking_input: 'Nomor resi atau referensi',
            placeholder_tracking: 'Nomor resi atau referensi',
            btn_track: 'Lacak Pengiriman',
            result_title: 'HASIL PELACAKAN RESI',
            progress_timeline: 'Timeline Progres',
            estimated_cost: 'ESTIMASI BIAYA',
            estimated_transit: 'ESTIMASI TRANSIT',
            carbon_footprint: 'JEJAK KARBON (GLEC)',
            hub_search_placeholder: 'Cari kode pelabuhan, nama kota, atau negara...',
            active_shipments: 'Pengiriman Aktif',
            fleet_partners: 'Mitra Ekspedisi',
            ports_hubs: 'Pelabuhan & Hub',
        },
        bento: {
            map_title: 'Peta hub',
            satellite: 'Satelit',
            dark: 'Gelap',
            map_unavailable: 'Peta tidak dapat dimuat.',
            no_hubs: 'Belum ada hub dengan koordinat.',
            no_carriers: 'Belum ada mitra aktif.',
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
            title: 'Logistics by road, air and sea.',
            subtitle: 'Check cargo status, see estimated arrival times, and calculate rates for your route.',
            cta_track: 'Track Shipment',
        },
        landing: {
            shipment_tools: 'Shipment tools',
            hero_first: 'Follow',
            hero_emphasis: 'your cargo,',
            hero_last: 'from departure to arrival',
            hero_copy: 'Track road, air, and ocean shipments. Enter a tracking number to see the last known location and estimated arrival.',
            about: 'About',
            about_title: 'From port to destination.',
            about_description: 'Delixie brings together road, air, and ocean shipments. Use one tracking number to see the status, cargo movement history, and estimated arrival.',
            services: 'Services',
            services_title: 'Every shipping tool, one place.',
            transport: 'Transport',
            transport_title: 'Choose the right route for every load.',
            transport_description: 'Ship urgent documents by air, intercity pallets by road, or full containers by sea. Select a fleet card to preview cargo fit, readiness, and rate drivers.',
            land: 'Road Freight',
            air: 'Air Cargo',
            sea: 'Ocean Freight',
            land_description: 'Track road freight and distribution between locations.',
            air_description: 'Check air cargo status and estimated arrival.',
            sea_description: 'Follow cargo shipments between ports.',
            modes: 'Transport modes',
            hubs_registered: 'Registered hubs',
            public_tracking: 'Shipment tracking',
            no_account: 'No account needed',
            navigation: 'Main navigation',
            start: 'Get Started',
            vehicle_truck: 'Truck',
            vehicle_plane: 'Aircraft',
            vehicle_ship: 'Ship',
            fleet_land: 'Choose road freight for intercity delivery or transfers from port to warehouse.',
            fleet_land_service: 'Intercity pickup and delivery',
            fleet_land_tracking: 'Status updates at transit points',
            fleet_air: 'Ship time-sensitive cargo by air and follow its movement through cargo hubs.',
            fleet_air_service: 'Airport-to-airport freight',
            fleet_air_tracking: 'Status and estimated arrival updates',
            fleet_sea: 'Follow container shipments from departure to arrival at the destination terminal.',
            fleet_sea_service: 'Ocean container shipping',
            fleet_sea_tracking: 'Origin, destination, and checkpoint tracking',
            tracking_description: 'Enter a tracking or reference number to see the shipment status, history, and route.',
            tariff_description: 'Choose the origin and destination hubs, mode, and cargo weight to estimate costs and arrival time.',
            network_description: 'Find ports and logistics hubs by name, city, country, or code, then explore them on the globe.',
            network_title: 'Connected across global ports.',
            tracking_title: 'Track status and route in seconds.',
            tariff_title: 'Estimate shipping costs upfront.',
            hub_corridors: 'Sample corridors',
            hub_directory: 'Hub network directory',
            hub_ports: 'Ports',
            hub_cargo: 'Cargo List',
            no_demo_routes: 'Sample routes are unavailable.',
            demo_modes: { LAND: 'Land', AIR: 'Air', SEA: 'Sea' },
            demo_play: 'Play simulation',
            demo_pause: 'Pause simulation',
            demo_progress: 'Simulation progress',
            hub_search: 'Search logistics hubs',
            no_hubs: 'No hubs match your search.',
            tracking_map: 'Shipment route map',
            countries: 'Countries',
            map_label: 'Interactive hub network map',
            show_world: 'Show world',
            focus_route: 'Focus route',
            map_unavailable: 'The map is unavailable on this device.',
            route_caption: 'Solid lines connect recorded checkpoints. Dashed lines show the estimated route.',
            route_recorded: 'Solid lines connect recorded checkpoints.',
            route_estimated: 'Dashed lines show the estimated route.',
            route_missing: 'Route coordinates are unavailable for this shipment.',
            open_menu: 'Open menu',
            close_menu: 'Close menu',
        },
        utility: {
            tab_track: 'Instant Tracking',
            tab_tariff: 'Tariff & ETA Calculator',
            tab_hubs: 'Hub Network',
            label_tracking_input: 'Tracking or reference number',
            placeholder_tracking: 'Tracking or reference number',
            btn_track: 'Track Shipment',
            result_title: 'TRACKING RESULT',
            progress_timeline: 'Progress Timeline',
            estimated_cost: 'ESTIMATED COST',
            estimated_transit: 'ESTIMATED TRANSIT',
            carbon_footprint: 'CARBON FOOTPRINT (GLEC)',
            hub_search_placeholder: 'Search port code, city name, or country...',
            active_shipments: 'Active Shipments',
            fleet_partners: 'Fleet Partners',
            ports_hubs: 'Ports & Hubs',
        },
        bento: {
            map_title: 'Hub map',
            satellite: 'Satellite',
            dark: 'Dark',
            map_unavailable: 'The map could not load.',
            no_hubs: 'No hubs with coordinates yet.',
            no_carriers: 'No active carriers yet.',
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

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
            title: 'Pelacakan kargo laut, udara, dan darat',
            subtitle: 'Cek status pengiriman dan estimasi tiba, atau hitung biaya untuk rute pilihanmu.',
            cta_track: 'Cek resi',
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
            title: 'Track sea, air and road freight',
            subtitle: 'Check shipment status and arrival estimates, or calculate shipping costs for your route.',
            cta_track: 'Track shipment',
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

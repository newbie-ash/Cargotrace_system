/**
 * 3D Shaded Top-Down Map Marker SVGs (Oriented 0 deg / North UP)
 * Rotates naturally with calculateBearing(lat1, lng1, lat2, lng2).
 */

export const getModeVisualMeta = (mode = 'SEA') => {
    const m = (mode || 'SEA').toUpperCase();
    if (m === 'AIR') {
        return {
            color: '#38BDF8',
            glow: 'rgba(56, 189, 248, 0.55)',
            dash: [6, 4],
            label: 'Jalur Penerbangan Udara',
            speedLabel: '850 km/h (Cruise Airway)',
        };
    }
    if (m === 'LAND') {
        return {
            color: '#10B981',
            glow: 'rgba(16, 185, 129, 0.55)',
            dash: null,
            label: 'Jalur Darat / Tol',
            speedLabel: '75 km/h (Overland Highway)',
        };
    }
    return {
        color: '#F43F5E',
        glow: 'rgba(244, 63, 94, 0.55)',
        dash: [2, 4],
        label: 'Alur Pelayaran Laut',
        speedLabel: '21.4 Knots (Sea Lane)',
    };
};

export const get3DVehicleMarkerHtml = (mode = 'SEA', heading = 0) => {
    const rot = Math.round(heading);
    const m = (mode || 'SEA').toUpperCase();

    if (m === 'AIR') {
        return `
            <div style="transform: rotate(${rot}deg);" class="transition-transform duration-75 flex items-center justify-center">
                <svg viewBox="0 0 64 64" class="w-9 h-9 drop-shadow-[0_4px_8px_rgba(0,0,0,0.75)]" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="planeBody3d" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#CBD5E1"/>
                            <stop offset="45%" stop-color="#FFFFFF"/>
                            <stop offset="100%" stop-color="#94A3B8"/>
                        </linearGradient>
                        <linearGradient id="planeWing3d" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#F8FAFC"/>
                            <stop offset="100%" stop-color="#94A3B8"/>
                        </linearGradient>
                    </defs>
                    <!-- Swept Main Wings -->
                    <path d="M32 20 L6 38 L8 42 L32 33 L56 42 L58 38 Z" fill="url(#planeWing3d)" stroke="#475569" stroke-width="0.8"/>
                    <!-- Winglets -->
                    <path d="M6 38 L5 41 L8 42 Z" fill="#F43F5E"/>
                    <path d="M58 38 L59 41 L56 42 Z" fill="#F43F5E"/>
                    <!-- 4 Turbofan Engines -->
                    <rect x="16" y="30" width="4" height="8" rx="2" fill="#334155"/>
                    <rect x="22" y="27" width="4" height="8" rx="2" fill="#334155"/>
                    <rect x="38" y="27" width="4" height="8" rx="2" fill="#334155"/>
                    <rect x="44" y="30" width="4" height="8" rx="2" fill="#334155"/>
                    <!-- Tail Stabilizer -->
                    <path d="M32 49 L20 57 L22 59 L32 55 L42 59 L44 57 Z" fill="url(#planeWing3d)" stroke="#475569" stroke-width="0.7"/>
                    <!-- 3D Cylindrical Fuselage -->
                    <path d="M32 5 C35.5 5 36.5 13 36.5 28 L35 56 C35 58 29 58 29 56 L27.5 28 C27.5 13 28.5 5 32 5 Z" fill="url(#planeBody3d)" stroke="#64748B" stroke-width="0.8"/>
                    <!-- Cockpit Glass -->
                    <path d="M29.2 12 Q32 9.5 34.8 12 L34 14 Q32 12.5 30 14 Z" fill="#0F172A"/>
                    <!-- Vertical Tail Fin -->
                    <rect x="31" y="48" width="2" height="10" rx="1" fill="#F43F5E"/>
                </svg>
            </div>
        `;
    }

    if (m === 'LAND') {
        return `
            <div style="transform: rotate(${rot}deg);" class="transition-transform duration-75 flex items-center justify-center">
                <svg viewBox="0 0 64 64" class="w-9 h-9 drop-shadow-[0_4px_8px_rgba(0,0,0,0.75)]" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="truckBox3d" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#E2E8F0"/>
                            <stop offset="50%" stop-color="#FFFFFF"/>
                            <stop offset="100%" stop-color="#CBD5E1"/>
                        </linearGradient>
                        <linearGradient id="truckCab3d" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#CBD5E1"/>
                            <stop offset="50%" stop-color="#FFFFFF"/>
                            <stop offset="100%" stop-color="#94A3B8"/>
                        </linearGradient>
                    </defs>
                    <!-- Wing Mirrors -->
                    <rect x="17" y="13" width="4" height="2.5" rx="0.8" fill="#1E293B"/>
                    <rect x="43" y="13" width="4" height="2.5" rx="0.8" fill="#1E293B"/>
                    <!-- Wheels Protrusion -->
                    <rect x="19" y="15" width="3" height="7" rx="1" fill="#0F172A"/>
                    <rect x="42" y="15" width="3" height="7" rx="1" fill="#0F172A"/>
                    <rect x="19" y="42" width="3" height="9" rx="1" fill="#0F172A"/>
                    <rect x="42" y="42" width="3" height="9" rx="1" fill="#0F172A"/>
                    <!-- White Tractor Cab (Front / North) -->
                    <rect x="21" y="7" width="22" height="15" rx="4" fill="url(#truckCab3d)" stroke="#64748B" stroke-width="0.9"/>
                    <!-- Windshield -->
                    <path d="M23 9.5 Q32 7.5 41 9.5 L40 13.5 Q32 12 24 13.5 Z" fill="#0F172A"/>
                    <!-- Headlights -->
                    <rect x="23" y="7" width="4" height="1.5" rx="0.5" fill="#FDE68A"/>
                    <rect x="37" y="7" width="4" height="1.5" rx="0.5" fill="#FDE68A"/>
                    <!-- Roof Wind Deflector -->
                    <path d="M24 16 L40 16 L41 21 L23 21 Z" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="0.7"/>
                    <!-- White Rigid Cargo Box (Matching Uploaded Model) -->
                    <rect x="20" y="21" width="24" height="36" rx="2" fill="url(#truckBox3d)" stroke="#94A3B8" stroke-width="1.2"/>
                    <!-- Silver Box Roof Edge Ribs -->
                    <line x1="23" y1="22" x2="23" y2="56" stroke="#CBD5E1" stroke-width="0.8"/>
                    <line x1="41" y1="22" x2="41" y2="56" stroke="#CBD5E1" stroke-width="0.8"/>
                    <!-- Rear Tailgate Reflectors -->
                    <rect x="21" y="56" width="4" height="1.5" fill="#F43F5E"/>
                    <rect x="39" y="56" width="4" height="1.5" fill="#F43F5E"/>
                </svg>
            </div>
        `;
    }

    // SEA Default: 3D Top-Down Container Vessel
    return `
        <div style="transform: rotate(${rot}deg);" class="transition-transform duration-75 flex items-center justify-center">
            <svg viewBox="0 0 64 64" class="w-9 h-9 drop-shadow-[0_4px_8px_rgba(0,0,0,0.8)]" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="shipHull3d" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#0D4A3E"/>
                        <stop offset="50%" stop-color="#157A67"/>
                        <stop offset="100%" stop-color="#09382F"/>
                    </linearGradient>
                </defs>
                <!-- 3D Hull -->
                <path d="M32 4 C39 10 42 18 42 28 L41 55 C41 58 38 60 32 60 C26 60 23 58 23 55 L22 28 C22 18 25 10 32 4 Z" fill="url(#shipHull3d)" stroke="#B8D0DE" stroke-width="0.9"/>
                <!-- Foredeck Bulbous Tip -->
                <path d="M32 6 L37 15 L27 15 Z" fill="#991B1B"/>
                <!-- Stacked 3D Shipping Containers -->
                <rect x="25" y="17" width="6.5" height="9" rx="0.7" fill="#F43F5E" stroke="#101820" stroke-width="0.6"/>
                <rect x="32.5" y="17" width="6.5" height="9" rx="0.7" fill="#38BDF8" stroke="#101820" stroke-width="0.6"/>
                <rect x="25" y="27" width="6.5" height="9" rx="0.7" fill="#10B981" stroke="#101820" stroke-width="0.6"/>
                <rect x="32.5" y="27" width="6.5" height="9" rx="0.7" fill="#F59E0B" stroke="#101820" stroke-width="0.6"/>
                <rect x="25" y="37" width="6.5" height="8" rx="0.7" fill="#E2E8F0" stroke="#101820" stroke-width="0.6"/>
                <rect x="32.5" y="37" width="6.5" height="8" rx="0.7" fill="#F43F5E" stroke="#101820" stroke-width="0.6"/>
                <!-- Aft White Bridge Superstructure & Bridge Wings -->
                <rect x="21" y="47" width="22" height="5" rx="1" fill="#F8FAFC" stroke="#64748B" stroke-width="0.7"/>
                <rect x="26" y="49" width="12" height="6" rx="1" fill="#CBD5E1" stroke="#475569" stroke-width="0.6"/>
                <rect x="30.5" y="52" width="3" height="3.5" rx="0.6" fill="#0F172A"/>
            </svg>
        </div>
    `;
};

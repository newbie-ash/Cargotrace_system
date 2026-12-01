export const FLEET_MODE_ORDER = ['SEA', 'AIR', 'LAND'];

export function getFleetModeSpecs(t, isId) {
    return {
        SEA: {
            id: 'SEA',
            tabLabel: t('fleet.tab_sea'),
            icon: 'bi-water',
            badge: 'MARITIME • AIS-9811',
            title: isId ? 'Kapal Kontainer Samudera' : 'Ocean Container Vessel',
            desc: isId
                ? 'Angkutan antarbenua berkapasitas tinggi melintasi jalur pelayaran utama dengan pantauan AIS serta cuaca laut.'
                : 'High-capacity intercontinental freight along primary sea lanes with live AIS telemetry and marine weather checks.',
            image: '/images/transports/sea_freight_ship.png',
            alt: 'Ocean Container Ship',
            glowClass: 'bg-[#F43F5E]/20',
            accentText: 'text-[#F43F5E]',
            accentDot: 'bg-[#F43F5E]',
            corridor: 'IDJKT -> NLRTM',
            corridorCities: 'Jakarta -> Rotterdam',
            telemetryTag: '21.4 KTS • HDG 312°',
            speed: '21.4 KTS',
            capacity: '24,000 TEU',
            emission: '0.015 kg CO₂/t·km',
            rating: 'GLEC Tier-A',
        },
        AIR: {
            id: 'AIR',
            tabLabel: t('fleet.tab_air'),
            icon: 'bi-airplane',
            badge: 'AIR EXPRESS • ADS-B LIVE',
            title: isId ? 'Pesawat Kargo Freighter' : 'Wide-Body Air Freighter',
            desc: isId
                ? 'Pengiriman ekspres prioritas tinggi antarkawasan melalui koridor penerbangan kargo internasional terverifikasi.'
                : 'Priority intercontinental airlift routed through verified international air freight hubs with live arrival estimates.',
            image: '/images/transports/air_freight_plane.png',
            alt: 'Cargo Aircraft Freighter',
            glowClass: 'bg-sky-400/20',
            accentText: 'text-sky-300',
            accentDot: 'bg-sky-400',
            corridor: 'SGSIN -> EDDF',
            corridorCities: 'Singapore -> Frankfurt',
            telemetryTag: '850 KM/H • FL380',
            speed: '850 km/h',
            capacity: '135 Ton',
            emission: '0.500 kg CO₂/t·km',
            rating: 'Express Priority',
        },
        LAND: {
            id: 'LAND',
            tabLabel: t('fleet.tab_land'),
            icon: 'bi-truck',
            badge: 'OVERLAND • GPS FLEET',
            title: isId ? 'Truk Box Logistik' : 'Overland Box Freight',
            desc: isId
                ? 'Distribusi darat jalur tol terhubung langsung dari gudang manufaktur menuju terminal pelabuhan tujuan.'
                : 'Scheduled highway freight distribution linking inland fulfillment hubs directly to port cargo terminals.',
            image: '/images/transports/land_freight_truck.png',
            alt: 'Logistics Box Truck',
            glowClass: 'bg-emerald-400/20',
            accentText: 'text-emerald-300',
            accentDot: 'bg-emerald-400',
            corridor: 'IDJKT -> IDSUB',
            corridorCities: 'Jakarta -> Surabaya',
            telemetryTag: '75 KM/H • E-TOLL CORRIDOR',
            speed: '75 km/h',
            capacity: '28 Ton',
            emission: '0.095 kg CO₂/t·km',
            rating: 'GLEC Eco-Fleet',
        },
    };
}

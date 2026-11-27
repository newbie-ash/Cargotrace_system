<script setup>
import { computed } from 'vue';

const props = defineProps({
    mode: {
        type: String,
        default: 'SEA', // 'SEA' | 'AIR' | 'LAND' | 'ROAD'
    },
    className: {
        type: String,
        default: 'w-full h-auto',
    },
});

const normalizedMode = computed(() => {
    const m = (props.mode || '').toUpperCase();
    if (m.includes('AIR') || m.includes('PLANE')) return 'AIR';
    if (m.includes('LAND') || m.includes('TRUCK') || m.includes('ROAD')) return 'LAND';
    return 'SEA';
});
</script>

<template>
    <div :class="['relative flex items-center justify-center select-none overflow-visible', className]">
        <!-- ========================================================================= -->
        <!-- 1. SEA FREIGHT: Realistic 3D Evergreen Mega Container Vessel              -->
        <!-- ========================================================================= -->
        <div
            v-if="normalizedMode === 'SEA'"
            class="w-full h-full flex flex-col items-center justify-center py-1 px-2 group relative"
        >
            <img
                src="/images/transports/sea_freight_ship.png"
                alt="Evergreen Container Ship"
                class="w-full max-h-24 sm:max-h-28 object-contain drop-shadow-md transition-transform duration-300 group-hover:scale-[1.03]"
                loading="lazy"
                decoding="async"
            />
            <!-- Subtle Water Surface Shimmer -->
            <div class="w-4/5 h-1.5 bg-gradient-to-r from-transparent via-[#0284C7]/25 to-transparent rounded-full blur-[1px] -mt-1 pointer-events-none"></div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. AIR FREIGHT: Realistic 3D Widebody Cargo Aircraft                      -->
        <!-- ========================================================================= -->
        <div
            v-else-if="normalizedMode === 'AIR'"
            class="w-full h-full flex flex-col items-center justify-center py-1 px-2 group relative"
        >
            <img
                src="/images/transports/air_freight_plane.png"
                alt="Cargo Aircraft"
                class="w-full max-h-24 sm:max-h-28 object-contain drop-shadow-md transition-transform duration-300 group-hover:scale-[1.03]"
                loading="lazy"
                decoding="async"
            />
            <!-- Subtle Runway Shadow -->
            <div class="w-3/4 h-1.5 bg-gradient-to-r from-transparent via-[#012B23]/20 to-transparent rounded-full blur-[1px] -mt-1 pointer-events-none"></div>
        </div>

        <!-- ========================================================================= -->
        <!-- 3. LAND FREIGHT: 3D Isometric Prime Mover & 40ft Intermodal Container     -->
        <!-- ========================================================================= -->
        <svg
            v-else
            viewBox="0 0 640 320"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="w-full h-auto drop-shadow-xl"
        >
            <defs>
                <linearGradient id="truckShadow3D" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#012B23" stop-opacity="0" />
                    <stop offset="25%" stop-color="#012B23" stop-opacity="0.3" />
                    <stop offset="75%" stop-color="#012B23" stop-opacity="0.3" />
                    <stop offset="100%" stop-color="#012B23" stop-opacity="0" />
                </linearGradient>

                <!-- Cab Gradients -->
                <linearGradient id="cabRoof" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FFFFFF" />
                    <stop offset="100%" stop-color="#E2E8F0" />
                </linearGradient>
                <linearGradient id="cabSide" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#F8FAFC" />
                    <stop offset="50%" stop-color="#E2E8F0" />
                    <stop offset="100%" stop-color="#CBD5E1" />
                </linearGradient>
                <linearGradient id="cabFront" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#CBD5E1" />
                    <stop offset="50%" stop-color="#94A3B8" />
                    <stop offset="100%" stop-color="#64748B" />
                </linearGradient>
                <linearGradient id="windshield3D" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#1E293B" />
                    <stop offset="40%" stop-color="#0F172A" />
                    <stop offset="100%" stop-color="#0284C7" />
                </linearGradient>

                <!-- 40ft Container Gradients (Delixie Deep Teal) -->
                <linearGradient id="cntRoof" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#165B4C" />
                    <stop offset="100%" stop-color="#0E4438" />
                </linearGradient>
                <linearGradient id="cntSide" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#0A3D32" />
                    <stop offset="70%" stop-color="#012B23" />
                    <stop offset="100%" stop-color="#001813" />
                </linearGradient>
                <linearGradient id="cntRear" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#001F18" />
                    <stop offset="100%" stop-color="#00130F" />
                </linearGradient>
                <linearGradient id="wheelRubber" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#334155" />
                    <stop offset="50%" stop-color="#1E293B" />
                    <stop offset="100%" stop-color="#0F172A" />
                </linearGradient>
            </defs>

            <!-- 3D Ground Contact Shadow (Isometric Ellipse) -->
            <ellipse cx="320" cy="275" rx="270" ry="20" fill="url(#truckShadow3D)" />

            <!-- ===================== 1. TRAILER CHASSIS & RUNNING GEAR ===================== -->
            <!-- Skeletal Steel I-Beam Frame -->
            <polygon points="120,195 440,245 440,252 120,202" fill="#1E293B" />
            <polygon points="110,198 120,195 120,202 110,205" fill="#0F172A" />

            <!-- Landing Gear / Dolly Legs (Retracted) -->
            <rect x="360" y="240" width="10" height="20" fill="#334155" />
            <rect x="356" y="258" width="18" height="5" rx="1" fill="#475569" />

            <!-- Cylindrical Aluminum Fuel Tank -->
            <g>
                <ellipse cx="400" cy="254" rx="14" ry="7" fill="#64748B" />
                <path d="M 400 247 L 435 252 L 435 261 L 400 261 Z" fill="#94A3B8" />
                <ellipse cx="435" cy="256" rx="6" ry="5" fill="#CBD5E1" />
                <line x1="410" y1="248" x2="410" y2="261" stroke="#334155" stroke-width="1.5" />
                <line x1="425" y1="250" x2="425" y2="261" stroke="#334155" stroke-width="1.5" />
            </g>

            <!-- Rear Tandem Wheels (Trailer Axle 1 & 2) in 3D -->
            <ellipse cx="165" cy="238" rx="18" ry="26" fill="#0F172A" />
            <ellipse cx="215" cy="246" rx="18" ry="26" fill="#0F172A" />

            <!-- Near Wheel 1 (Axle 1) -->
            <g>
                <ellipse cx="175" cy="246" rx="19" ry="27" fill="url(#wheelRubber)" stroke="#0F172A" stroke-width="1.5" />
                <ellipse cx="175" cy="246" rx="11" ry="16" fill="#64748B" stroke="#CBD5E1" stroke-width="2" />
                <ellipse cx="175" cy="246" rx="5" ry="7" fill="#0F172A" />
                <circle cx="175" cy="242" r="1.5" fill="#E2E8F0" />
                <circle cx="175" cy="250" r="1.5" fill="#E2E8F0" />
            </g>
            <!-- Near Wheel 2 (Axle 2) -->
            <g>
                <ellipse cx="225" cy="254" rx="19" ry="27" fill="url(#wheelRubber)" stroke="#0F172A" stroke-width="1.5" />
                <ellipse cx="225" cy="254" rx="11" ry="16" fill="#64748B" stroke="#CBD5E1" stroke-width="2" />
                <ellipse cx="225" cy="254" rx="5" ry="7" fill="#0F172A" />
                <circle cx="225" cy="250" r="1.5" fill="#E2E8F0" />
                <circle cx="225" cy="258" r="1.5" fill="#E2E8F0" />
            </g>

            <!-- ===================== 2. 40FT INTERMODAL CONTAINER ===================== -->
            <!-- 3D Rear Face (Door End) -->
            <polygon points="60,105 110,80 110,195 60,215" fill="url(#cntRear)" stroke="#001813" stroke-width="1" />
            <line x1="80" y1="95" x2="80" y2="208" stroke="#334155" stroke-width="2" />
            <line x1="95" y1="88" x2="95" y2="200" stroke="#334155" stroke-width="2" />
            <rect x="76" y="145" width="8" height="4" fill="#E2E8F0" />
            <rect x="91" y="140" width="8" height="4" fill="#E2E8F0" />

            <!-- 3D Container Top Roof Face -->
            <polygon points="60,105 110,80 430,130 380,155" fill="url(#cntRoof)" stroke="#165B4C" stroke-width="1" />
            <line x1="120" y1="102" x2="95" y2="114" stroke="#0E4438" stroke-width="1.5" />
            <line x1="160" y1="108" x2="135" y2="120" stroke="#0E4438" stroke-width="1.5" />
            <line x1="200" y1="114" x2="175" y2="126" stroke="#0E4438" stroke-width="1.5" />
            <line x1="240" y1="120" x2="215" y2="132" stroke="#0E4438" stroke-width="1.5" />
            <line x1="280" y1="126" x2="255" y2="138" stroke="#0E4438" stroke-width="1.5" />
            <line x1="320" y1="132" x2="295" y2="144" stroke="#0E4438" stroke-width="1.5" />
            <line x1="360" y1="138" x2="335" y2="150" stroke="#0E4438" stroke-width="1.5" />
            <line x1="400" y1="145" x2="375" y2="156" stroke="#0E4438" stroke-width="1.5" />

            <!-- 3D Container Side Flank (Corrugated Panel) -->
            <polygon points="60,215 380,265 380,155 60,105" fill="url(#cntSide)" stroke="#012B23" stroke-width="1.5" />

            <!-- Vertical Corrugation Ribs -->
            <g stroke="#001813" stroke-width="2" opacity="0.7">
                <line x1="90" y1="110" x2="90" y2="220" />
                <line x1="115" y1="114" x2="115" y2="224" />
                <line x1="140" y1="118" x2="140" y2="228" />
                <line x1="165" y1="122" x2="165" y2="232" />
                <line x1="190" y1="126" x2="190" y2="236" />
                <line x1="215" y1="130" x2="215" y2="240" />
                <line x1="240" y1="134" x2="240" y2="244" />
                <line x1="265" y1="138" x2="265" y2="248" />
                <line x1="290" y1="142" x2="290" y2="252" />
                <line x1="315" y1="146" x2="315" y2="256" />
                <line x1="340" y1="150" x2="340" y2="260" />
                <line x1="365" y1="154" x2="365" y2="264" />
            </g>

            <!-- Container Corner Castings & Badges -->
            <polygon points="57,104 68,102 68,114 57,116" fill="#BE2388" />
            <polygon points="372,154 383,152 383,164 372,166" fill="#BE2388" />
            <polygon points="57,204 68,202 68,217 57,217" fill="#BE2388" />
            <polygon points="372,254 383,252 383,267 372,267" fill="#BE2388" />

            <!-- Container Identity Typography & Logo -->
            <text x="110" y="155" fill="#FAEFDB" font-family="system-ui, sans-serif" font-size="16" font-weight="900" letter-spacing="3" transform="rotate(9, 110, 155)">DELIXIE LOGISTICS</text>
            <text x="115" y="172" fill="#BE2388" font-family="monospace" font-size="10" font-weight="bold" letter-spacing="1" transform="rotate(9, 115, 172)">DLXU-984210-4 • 45G1 HC</text>

            <!-- GLEC Standard Eco Badge -->
            <polygon points="325,178 355,183 355,200 325,195" fill="#165B4C" />
            <text x="330" y="192" fill="#FAEFDB" font-family="system-ui, sans-serif" font-size="8" font-weight="bold" transform="rotate(9, 330, 192)">GLEC CO₂</text>

            <!-- ===================== 3. HEAVY 3D CAB-OVER PRIME MOVER ===================== -->
            <polygon points="390,230 430,236 425,242 385,236" fill="#0F172A" />

            <g>
                <ellipse cx="440" cy="256" rx="19" ry="27" fill="url(#wheelRubber)" stroke="#0F172A" stroke-width="1.5" />
                <ellipse cx="440" cy="256" rx="11" ry="16" fill="#64748B" stroke="#CBD5E1" stroke-width="2" />
                <ellipse cx="440" cy="256" rx="5" ry="7" fill="#0F172A" />
            </g>

            <polygon points="410,105 460,95 530,125 480,135" fill="url(#cabRoof)" stroke="#CBD5E1" stroke-width="1" />
            <polygon points="410,105 450,85 490,100 460,95" fill="#E2E8F0" stroke="#94A3B8" stroke-width="1" />

            <polygon points="410,105 480,135 480,240 410,215" fill="url(#cabSide)" stroke="#94A3B8" stroke-width="1.5" />
            <polygon points="480,135 555,165 555,255 480,240" fill="url(#cabFront)" stroke="#64748B" stroke-width="1.5" />

            <polygon points="425,120 475,142 475,175 425,160" fill="url(#windshield3D)" stroke="#334155" stroke-width="1" />
            <polygon points="475,142 545,170 545,198 475,175" fill="url(#windshield3D)" stroke="#334155" stroke-width="1" />
            <polygon points="480,146 510,158 505,188 478,172" fill="#38BDF8" fill-opacity="0.35" />

            <polygon points="470,135 550,165 548,172 470,142" fill="#0F172A" />
            <circle cx="495" cy="148" r="2" fill="#FBBF24" />
            <circle cx="515" cy="156" r="2" fill="#FBBF24" />
            <circle cx="535" cy="164" r="2" fill="#FBBF24" />

            <polygon points="475,140 488,144 488,168 475,164" fill="#0F172A" />
            <line x1="470" y1="145" x2="475" y2="145" stroke="#334155" stroke-width="2" />
            <line x1="470" y1="162" x2="475" y2="162" stroke="#334155" stroke-width="2" />

            <polygon points="488,185 548,208 548,238 488,220" fill="#0F172A" stroke="#334155" stroke-width="1.5" />
            <line x1="492" y1="195" x2="544" y2="215" stroke="#94A3B8" stroke-width="2" />
            <line x1="492" y1="203" x2="544" y2="223" stroke="#94A3B8" stroke-width="2" />
            <line x1="492" y1="211" x2="544" y2="231" stroke="#94A3B8" stroke-width="2" />
            <circle cx="518" cy="210" r="4" fill="#BE2388" />

            <polygon points="484,222 500,228 500,238 484,233" fill="#E2E8F0" stroke="#0F172A" stroke-width="1" />
            <polygon points="486,224 498,228 498,235 486,231" fill="#38BDF8" />
            <polygon points="532,240 548,246 548,254 532,249" fill="#E2E8F0" stroke="#0F172A" stroke-width="1" />
            <polygon points="534,242 546,246 546,252 534,248" fill="#38BDF8" />

            <g>
                <ellipse cx="515" cy="270" rx="19" ry="27" fill="url(#wheelRubber)" stroke="#0F172A" stroke-width="1.5" />
                <ellipse cx="515" cy="270" rx="11" ry="16" fill="#94A3B8" stroke="#F1F5F9" stroke-width="2" />
                <ellipse cx="515" cy="270" rx="5" ry="7" fill="#0F172A" />
                <circle cx="515" cy="266" r="1.5" fill="#CBD5E1" />
                <circle cx="515" cy="274" r="1.5" fill="#CBD5E1" />
            </g>
        </svg>
    </div>
</template>

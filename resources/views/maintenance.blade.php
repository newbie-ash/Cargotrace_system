<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Update Underway — Delixie CargoTrace</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#012B23] text-[#FAEFDB] font-['Plus_Jakarta_Sans',sans-serif] selection:bg-[#BE2388] selection:text-white relative overflow-x-hidden flex flex-col justify-between">
    
    <!-- Ambient Background Glows -->
    <div class="absolute -top-48 -left-48 w-96 h-96 bg-[#BE2388]/20 rounded-full blur-[130px] pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-48 w-[500px] h-[500px] bg-[#0A3D32] rounded-full blur-[150px] pointer-events-none"></div>

    <!-- Top Header -->
    <header class="relative z-10 w-full max-w-7xl mx-auto px-6 py-6 sm:py-8 flex items-center justify-between">
        <div class="inline-flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#BE2388] to-[#D42B8A] flex items-center justify-center text-white font-extrabold text-xl shadow-lg shadow-[#BE2388]/30">D</div>
            <span class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#FAEFDB]">Delixie</span>
        </div>

        <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-mono font-bold backdrop-blur-md">
            <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
            <span>SYSTEM UPGRADE IN PROGRESS</span>
        </div>
    </header>

    <!-- Main Grid -->
    <main class="relative z-10 w-full max-w-7xl mx-auto px-6 py-4 lg:py-8 flex-1 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
        <!-- Kolom Kiri -->
        <div class="lg:col-span-6 space-y-6 sm:space-y-8">
            <div class="space-y-3">
                <div class="inline-flex items-center gap-2 text-xs font-mono font-bold text-[#BE2388] tracking-widest uppercase">
                    <i class="bi bi-tools"></i>
                    <span>Scheduled Platform Maintenance</span>
                </div>

                <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight leading-[1.08] text-[#FAEFDB]">
                    System Update
                    <span class="block text-transparent bg-clip-text bg-gradient-to-r from-[#FAEFDB] via-[#E2B7D6] to-[#BE2388]">Under Construction.</span>
                </h1>

                <p class="text-base sm:text-lg text-[#FAEFDB]/80 font-normal leading-relaxed max-w-xl">
                    Kami sedang melakukan peningkatan infrastruktur rute maritim global, optimalisasi engine AIS telemetri, dan sinkronisasi database pelabuhan. Kami akan segera kembali beroperasi.
                </p>
            </div>

            <!-- Countdown Timer -->
            <div class="bg-white/5 border border-white/10 rounded-3xl p-5 sm:p-6 backdrop-blur-xl shadow-2xl">
                <div class="flex items-center justify-between text-xs font-mono font-bold text-[#FAEFDB]/70 mb-4">
                    <span class="flex items-center gap-2">
                        <i class="bi bi-clock-history text-amber-400"></i>
                        <span>ESTIMATED RETURN IN</span>
                    </span>
                    <span class="text-[#BE2388] font-bold">~ 2 Hours Window</span>
                </div>

                <div class="grid grid-cols-3 gap-3 sm:gap-4 text-center font-mono">
                    <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2">
                        <span id="countdown-hours" class="block text-3xl sm:text-5xl font-black text-[#FAEFDB]">01</span>
                        <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">HOURS</span>
                    </div>
                    <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2">
                        <span id="countdown-minutes" class="block text-3xl sm:text-5xl font-black text-[#FAEFDB]">45</span>
                        <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">MINUTES</span>
                    </div>
                    <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2">
                        <span id="countdown-seconds" class="block text-3xl sm:text-5xl font-black text-[#BE2388] animate-pulse">20</span>
                        <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">SECONDS</span>
                    </div>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs font-mono font-bold">
                    <span class="text-[#FAEFDB]/90 flex items-center gap-2">
                        <i class="bi bi-arrow-repeat animate-spin text-[#BE2388]"></i>
                        <span>UPDATING VESSEL ROUTE CACHE...</span>
                    </span>
                    <span class="text-amber-400 font-extrabold">88%</span>
                </div>
                <div class="w-full h-3.5 bg-black/40 rounded-full overflow-hidden p-0.5 border border-white/10">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#BE2388] via-[#F59E0B] to-[#BE2388] w-[88%] animate-pulse"></div>
                </div>
            </div>

            <!-- Action CTA -->
            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button onclick="window.location.reload()" class="px-6 py-3.5 rounded-2xl bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold text-sm transition-all duration-200 shadow-lg shadow-[#BE2388]/30 flex items-center gap-2.5 cursor-pointer">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>Cek Status Sistem</span>
                </button>
                <a href="https://wa.me/62895601322323?text=Halo%20Tim%20Support%20Delixie%2C%20saya%20ingin%20menanyakan%20status%20pemeliharaan%20sistem." target="_blank" rel="noopener noreferrer" class="px-6 py-3.5 rounded-2xl bg-white/10 hover:bg-emerald-500/20 border border-white/20 hover:border-emerald-500/40 text-[#FAEFDB] font-bold text-sm transition-all duration-200 backdrop-blur-md flex items-center gap-2">
                    <i class="bi bi-whatsapp text-emerald-400 text-base"></i>
                    <span>Hubungi Tim Support</span>
                </a>
            </div>
        </div>

        <!-- Kolom Kanan: Illustrated Browser & Gears -->
        <div class="lg:col-span-6 flex justify-center">
            <div class="w-full max-w-lg bg-gradient-to-b from-[#0A3D32]/80 to-[#02211B]/90 border border-white/15 rounded-[36px] p-6 sm:p-8 backdrop-blur-2xl shadow-[0_30px_90px_rgba(0,0,0,0.6)] relative overflow-hidden">
                <div class="absolute -right-12 top-7 rotate-45 bg-amber-400 text-[#012B23] font-black text-[10px] tracking-widest py-1 px-14 shadow-md uppercase select-none">
                    MAINTENANCE
                </div>

                <div class="flex items-center justify-between pb-5 border-b border-white/10 mb-6">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rose-500/90 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-400/90 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-400/90 inline-block"></span>
                    </div>
                    <div class="px-4 py-1 rounded-full bg-black/40 border border-white/10 text-[11px] font-mono text-[#FAEFDB]/60 flex items-center gap-2">
                        <i class="bi bi-lock-fill text-amber-400 text-[10px]"></i>
                        <span>delixie.onrender.com/updating</span>
                    </div>
                </div>

                <div class="relative py-8 flex flex-col items-center justify-center">
                    <div class="relative w-48 h-48 sm:w-56 sm:h-56 flex items-center justify-center">
                        <div class="absolute w-36 h-36 sm:w-44 sm:h-44 border-[6px] border-dashed border-[#BE2388] rounded-full animate-spin [animation-duration:18s] flex items-center justify-center shadow-[0_0_40px_rgba(190,35,136,0.35)]">
                            <div class="w-24 h-24 rounded-full bg-[#012B23] border border-white/20 flex items-center justify-center">
                                <i class="bi bi-gear-wide-connected text-3xl sm:text-4xl text-[#FAEFDB]"></i>
                            </div>
                        </div>

                        <div class="absolute -top-1 -right-1 w-20 h-20 border-[4px] border-dashed border-amber-400 rounded-full animate-spin [animation-duration:10s] [animation-direction:reverse] flex items-center justify-center">
                            <div class="w-10 h-10 rounded-full bg-[#02211B] border border-amber-400/40 flex items-center justify-center">
                                <i class="bi bi-gear-fill text-lg text-amber-400"></i>
                            </div>
                        </div>

                        <div class="absolute -top-3 -left-3 px-3 py-1.5 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md flex items-center gap-1.5 shadow-lg">
                            <i class="bi bi-cloud-arrow-up-fill text-sky-400 text-sm"></i>
                            <span class="text-[10px] font-mono font-bold text-sky-300">CLOUD SYNC</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-2xl bg-black/30 border border-white/10 space-y-2 text-xs">
                    <div class="flex items-center justify-between text-emerald-400">
                        <span class="flex items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Database Migration & Table Sharding</span>
                        </span>
                        <span class="font-mono text-[10px] font-bold">DONE</span>
                    </div>
                    <div class="flex items-center justify-between text-amber-300 animate-pulse">
                        <span class="flex items-center gap-2">
                            <i class="bi bi-arrow-repeat animate-spin"></i>
                            <span>Vessel GPS Telemetry & Weather API</span>
                        </span>
                        <span class="font-mono text-[10px] font-bold">IN PROGRESS</span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 w-full max-w-7xl mx-auto px-6 py-5 border-t border-white/10 text-center text-xs text-[#FAEFDB]/60 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div>
            &copy; 2026 Delixie Logistics Platform. Hak cipta dilindungi.
        </div>
        <div class="flex items-center gap-4 text-xs font-semibold text-[#FAEFDB]/80">
            <span>Status: Maintenance Window</span>
            <span>•</span>
            <a href="https://wa.me/62895601322323?text=Halo%20Tim%20Support%20Delixie%2C%20saya%20butuh%20bantuan." target="_blank" rel="noopener noreferrer" class="hover:text-emerald-400 transition">Bantuan (WhatsApp)</a>
        </div>
    </footer>

    <script>
        let s = 20, m = 45, h = 1;
        setInterval(() => {
            if (s > 0) s--;
            else {
                s = 59;
                if (m > 0) m--;
                else { m = 59; if (h > 0) h--; }
            }
            document.getElementById('countdown-seconds').innerText = String(s).padStart(2, '0');
            document.getElementById('countdown-minutes').innerText = String(m).padStart(2, '0');
            document.getElementById('countdown-hours').innerText = String(h).padStart(2, '0');
        }, 1000);
    </script>
</body>
</html>

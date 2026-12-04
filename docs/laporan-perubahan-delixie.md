# Laporan perubahan Delixie / CargoTrace

Laporan ini merangkum pekerjaan dari perbaikan portal dan deployment hingga iterasi terbaru landing page dan kartu transportasi. Riwayat commit, isi workspace, dan hasil pengujian yang tercatat menjadi dasar status di bawah ini.

## Versi yang ada sekarang

| Versi | Alamat lokal | Implementasi saat ini |
| --- | --- | --- |
| Laravel + Vue/Inertia | `http://127.0.0.1:8000/` | Landing utama. Hero foto penuh, Jaringan Hub di bawah hero, Tentang, Layanan dengan coverflow Vue, lalu formulir pelacakan dan kalkulator publik. |
| Next.js | `http://127.0.0.1:3000/` | Prototipe terpisah di `landing-next`. Jaringan Hub dan Lacak Resi menyatu, dengan fokus kamera otomatis ke rute hasil pencarian. Bagian Layanan memakai hero card bertab. |

## Portal, pemeliharaan, dan dokumentasi

| Bagian | Perubahan yang tercatat | Bukti |
| --- | --- | --- |
| Navigasi mobile | Navbar pelanggan dan header staf dirapikan, termasuk kontrol notifikasi, penyesuaian layar sempit, dan jarak aman untuk area potongan layar. Bottom navigation ditambahkan untuk portal mobile. | `05c1b47`, `5e1f394`, `56229d2` |
| Sidebar admin dan operator | Profil, pengaturan akun, dan tombol keluar dipindahkan ke sidebar staf. Sidebar desktop memiliki batas tinggi viewport dan scroll sendiri. | `56229d2`, [AdminSidebar.vue](../resources/js/Components/Layout/AdminSidebar.vue) |
| Peta pengiriman pelanggan | Desktop dan mobile menggunakan MapLibre GL. Mobile memakai peta vektor lokal sebagai tampilan awal, dengan satelit Esri sebagai opsi. Peta rute mempertahankan checkpoint dan penanda moda. | `5e1f394`, [README](../README.md) |
| e-B/L operator | Tata letak modal, tabel muatan, dan ukuran halaman cetak disesuaikan, termasuk penanganan layar sempit. | `56229d2`, `df5c5b2`, [BillOfLadingModal.vue](../resources/js/Components/BillOfLadingModal.vue) |
| Pemulihan kata sandi | Halaman Vue untuk lupa kata sandi dan reset ditambahkan. Rute tampilan serta pengajuan tersedia, dengan pembatasan laju pada pengajuan. Terdapat tes fitur pemulihan. | `d2c4ea8`, [routes/web.php](../routes/web.php) |
| Maintenance | Pengunjung web diarahkan oleh middleware ke `/maintenance`, yang dirender sebagai halaman Vue/Inertia. Respons maintenance untuk API berbentuk JSON 503. Blade `errors/503.blade.php` tersedia sebagai halaman kesalahan 503 Laravel. | `df5c5b2`, [CheckMaintenanceMode.php](../app/Http/Middleware/CheckMaintenanceMode.php) |
| Penyederhanaan UI | Elemen dekoratif, teks promosi tanpa data pendukung, dan sejumlah komponen landing lama dirapikan atau dihapus. Perubahan juga mencakup autentikasi, kalkulator, dokumen, dan sejumlah tampilan dashboard. | `d2c4ea8`, `df5c5b2` |
| README | Screenshot landing, armada, peta, login, registrasi, serta dashboard diperbarui pada iterasi sebelumnya. README mencantumkan penggunaan Codex dan Antigravity beserta model yang didokumentasikan. | `d2c4ea8`, [README](../README.md) |

## Docker dan akun admin

- Image `cargotrace:verify` berhasil dibangun dalam pengujian sebelumnya.
- Entrypoint memeriksa `APP_KEY` sebelum startup. Migrasi dijalankan bila `AUTO_MIGRATE=true`. Bootstrap admin dapat diaktifkan melalui `BOOTSTRAP_ADMIN` dan konfigurasi akun dari environment.
- Pengujian gagal terkendali saat `APP_KEY` kosong. Setelah kunci uji diisi, startup mencapai langkah migrasi dan berhenti karena MySQL di `127.0.0.1:3306` tidak dapat dijangkau dari container.
- Bukti yang tersedia mencakup build Docker dan jalur kegagalan tersebut. Startup container dengan database aktif dan keberadaan akun admin pada deployment tertentu belum dikonfirmasi dalam sesi ini.

## Redesign landing Laravel/Vue

1. **Arah visual.** Referensi Trackivo dipakai untuk susunan bagian dan narasi halaman. Delixie mengadopsi broken white, charcoal, dan magenta, topbar floating pill, foto logistik layar penuh, serta aksi **Lacak Resi** yang terlihat di hero. Aset pelabuhan, gudang, jalan pesisir, dan terminal kontainer masuk ke workspace.
2. **Navigasi dan penempatan peta.** Jaringan Hub dipindah tepat setelah hero. Daftar Mitra Ekspedisi berada di kiri dan peta di kanan pada tampilan desktop. Tombol **Lacak Resi** membawa pengguna ke formulir publik dan memfokuskan kolom resi.
3. **Globe satelit.** Globe.gl dan `topojson-client` menampilkan globe dan batas negara. Tekstur Blue Marble dipakai untuk permukaan bumi. Klik atau zoom dari globe membuka MapLibre dengan pengalihan bertahap ke area yang dipilih. Klik pin mengarah ke hub, dan pengguna bisa kembali ke globe.
4. **Carousel transportasi.** Bagian layanan berubah dari daftar yang bisa dibuka menjadi coverflow 3D dengan pilihan Udara, Darat, dan Laut. Darat aktif saat awal. Setiap gambar punya skeleton sendiri, dengan ilustrasi lokal Delixie dan dukungan pengambilan gambar lewat endpoint opsional.
5. **Detail transportasi.** Saat dibuka, kendaraan berpindah ke kiri. Bagian memakai latar selebar halaman, tanpa kotak pembungkus. Detail tampil di kanan pada layar lebar dan di bawah gambar pada layar sempit. Latar berbeda per moda, dengan judul serif Georgia.
6. **Isi detail terbaru.** Tiap moda memiliki contoh muatan yang cocok, persiapan sebelum kirim, serta keterangan kecepatan, kapasitas, dan biaya. Deskripsi bersifat kualitatif dan mengikuti pilihan bahasa ID/EN.

Berkas utama ada di [Welcome.vue](../resources/js/Pages/Welcome.vue), [LandingServices.vue](../resources/js/Components/Landing/LandingServices.vue), dan [HubNetwork.vue](../resources/js/Components/Landing/HubNetwork.vue). Arah desain awal tercatat di [rencana desain ulang](redesign-cargotrace.md).

## Prototipe landing Next.js

1. Dibuat menggunakan Next.js, Tailwind CSS, dan Framer Motion. Susunan akhir mengikuti hero foto penuh, Tentang, Layanan, lalu Jaringan Hub dan Lacak Resi dalam satu bagian.
2. Pencarian resi memakai endpoint publik Laravel. Hasil valid menggeser kamera ke rute dan menampilkan garis magenta. Pencarian yang gagal membersihkan hasil dan garis sebelumnya.
3. Globe dan peta datar memakai satu kanvas MapLibre dengan proyeksi adaptif. Rute memakai geometri perkiraan antarhub sesuai moda, termasuk penanganan garis tanggal internasional untuk lintas Pasifik. Worker MapLibre disajikan sebagai aset lokal agar garis dapat dirender.
4. Latar globe menampilkan bintang, bulan, dan planet bercincin. Kontrol **Lihat dunia** dan **Fokus rute** tersedia setelah hasil pelacakan ditemukan.
5. Bagian Layanan memakai hero card bertab untuk Truk, Pesawat, dan Kapal. Tiga render PNG 3D bermerek Delixie dibuat untuk tab tersebut dan dipakai ulang oleh carousel Vue.

Kode dan cara menjalankan tersedia di [landing-next](../landing-next/README.md). Komponen peta dan pengolahan rute ada di [hub-map.jsx](../landing-next/app/hub-map.jsx) dan [tracking-route.js](../landing-next/app/tracking-route.js).

## Verifikasi dan status penyerahan

- **Laravel/Vue:** Build Vite berhasil. Pengujian browser mencakup pemuatan tiga gambar, pemilihan moda, buka-tutup detail, serta posisi informasi di kanan gambar pada lebar 862 px tanpa overflow horizontal.
- **Next.js:** Build produksi berhasil. Pengujian browser mencakup navigasi layanan, tiga tab armada, resi Jakarta–Surabaya, pergerakan kamera, garis magenta pada peta satelit, dan penghapusan hasil ketika resi tidak ditemukan. Geometri lintas Pasifik juga diuji untuk arah pergi dan balik pada moda laut dan udara.
- **Masih perlu verifikasi:** Tampilan dan swipe pada perangkat fisik, hasil cetak e-B/L pada berbagai ukuran dan jumlah halaman, serta pengoperasian Docker dengan database aktif.
- **Status Git:** Perubahan redesign terbaru dan prototipe Next.js masih berada di workspace saat laporan ini dibuat. Status ini tidak menyatakan commit, push, atau deployment produksi.
- **Status screenshot:** Screenshot README mendokumentasikan iterasi sebelumnya. Dokumentasi visual untuk versi coverflow terbaru belum diperbarui dalam laporan ini.

# Rencana desain ulang Delixie

Delixie adalah nama yang tampil ke pengunjung. Dokumen ini menetapkan desain landing dan menjadi acuan perombakan antarmuka berikutnya.

Prioritas pertama adalah landing desktop. Penyesuaian mobile dimulai setelah tampilan desktop ditinjau dan disetujui.

Fondasi visual dan landing desktop sudah diimplementasikan. Tampilan pada lebar 1440 px masih perlu ditinjau di browser sebelum fase mobile.

## Pembacaan referensi

[Trackivo](https://trackivo.my.id/) (website milik Ghufran Fadlurahman) membuka halaman dengan pengantar produk, kemudian membahas tiga pekerjaan utama: pemantauan rute multimoda, estimasi tarif, dan penanganan keterlambatan. Pengunjung kemudian melewati bagian jaringan, angka operasional, dan manfaat sebelum menemukan pelacakan publik. Pengelompokan pekerjaan ini membantu menjelaskan produk logistik yang punya banyak fitur.

CargoTrace dapat memakai pola pengelompokan tersebut sambil menempatkan formulir resi lebih awal. Angka promosi seperti persentase akurasi dan klaim pemantauan 24 jam perlu bukti sebelum bisa dipakai. Peta publik CargoTrace menampilkan hub yang tersimpan. Detail pengiriman menampilkan checkpoint tercatat, dengan ETA dan perkiraan rute diberi label sesuai sumbernya.

Analisis Trackivo didasarkan pada konten publik yang berhasil dibaca. Tampilan visual, interaksi, dan tata letak pada HP belum terverifikasi.

## Referensi visual landing

Pin [Ware2Go Hero Section](https://pin.it/1Y7HG63BV) mengarah ke contoh hero animasi. [Pratinjau karya Clay](https://dribbble.com/shots/14051279-Ware2Go-Hero-Section) mengonfirmasi judul, pembuat, dan tujuan karya. Gerakan video pada pin belum diperiksa. Untuk Delixie, brief menetapkan kartu hero dua kolom dengan judul di kiri dan ilustrasi vektor kendaraan di kanan. Komposisi, ilustrasi, dan aksen warna dirancang untuk Delixie.

## Palet yang ditetapkan

| Proporsi visual | Warna | Pemakaian |
| --- | --- | --- |
| 60% | Broken White `#F8F7F4` | Latar landing, navigasi, dan ruang antarbagian |
| 30% | Black Charcoal `#1C1C1E` | Kartu hero, wadah grid layanan, dan footer |
| 10% | Magenta `#E6007A` | CTA utama, ikon layanan, label kategori yang bermakna, dan sorotan metrik |

Gunakan 60/30/10 sebagai patokan komposisi, dengan broken white tetap dominan pada HP dan desktop. Teks CTA magenta menggunakan putih `#FFFFFF` dengan kontras sekitar 4,52:1. Teks isi, label kecil, dan catatan metrik memakai warna netral yang kontras. Status pengiriman tetap memiliki label yang bisa dibaca tanpa mengandalkan warna.

## Rancangan landing

1. **Navigasi.** Pertahankan gaya **floating pill** untuk topbar dengan logo Delixie, tautan Layanan, Lacak Resi, dan Jaringan Hub, serta tombol magenta **Mulai Sekarang**. Di HP, tampilkan logo, aksi utama, dan tombol **Menu** yang membuka tautan lain. Beri jarak dari tepi, area poni, dan tujuan tautan di dalam halaman.
2. **Hero.** Gunakan kartu charcoal dengan judul, deskripsi singkat, tombol magenta **Mulai Sekarang**, dan tombol bergaris **Lacak Resi** di kiri. Komposisi vektor asli berisi truk kargo, pesawat, dan kapal kontainer di kanan. Pada HP, tampilkan kedua tombol sebelum ilustrasi. Gambar tetap menyampaikan makna tanpa animasi. Jika animasi dipilih saat membuat prototipe, ikuti pengaturan gerakan perangkat.
3. **Lacak pengiriman.** Formulir resi berada tepat setelah hero dan hasilnya muncul dekat formulir. Gunakan alur publik yang sudah ada untuk kondisi kosong, memuat, resi ditemukan, dan resi tidak ditemukan.
4. **Layanan.** Tampilkan tiga kartu di dalam wadah charcoal. Gunakan ikon magenta dan judul Pengiriman Darat, Kargo Udara, serta Angkutan Laut. Tiga kolom di desktop dan satu kolom di HP.
5. **Ringkasan.** Sediakan tempat untuk tiga informasi. Angka 99,8% dan 150+, serta klaim 24/7 baru dapat dipublikasikan setelah ada sumber, definisi, dan cakupan yang jelas. Usulan untuk pelepasan awal adalah 3 moda transportasi, jumlah hub terdaftar dari data aplikasi, dan Lacak tanpa login. Jumlah hub merujuk pada entri terdaftar, bukan jaminan jangkauan layanan.
6. **Kalkulator, jaringan hub, dan footer.** Pertahankan akses ke kalkulator serta peta MapLibre melalui tautan yang jelas. Gunakan footer charcoal dengan tautan yang memang berfungsi.

## Tujuan tombol

- **Mulai Sekarang** membuka halaman masuk (`/login`) untuk pengunjung, dengan tautan buat akun ke `/register` di formulir. Pengguna yang sudah masuk diarahkan ke dashboard.
- **Lacak Resi** membawa pengunjung ke formulir resi di landing dan memindahkan fokus ke kolom resi. Alur ini dapat dipakai tanpa login. Verifikasi bahwa topbar tidak menutupi formulir setelah halaman bergulir.

## Susunan halaman

| Halaman | Alur yang diusulkan |
| --- | --- |
| Landing | Navigasi → hero dua kolom → cek resi dan hasil → layanan → ringkasan → kalkulator dan jaringan hub → footer. |
| Hasil pelacakan | Status, asal dan tujuan, ETA atau waktu tiba aktual → peta dan checkpoint. Pada HP, ringkasan muncul dulu dan peta dapat dibuka sesuai kebutuhan. |
| Pelanggan | Pengiriman aktif → pencarian dan filter → detail, checkpoint, dan akses e-B/L. Gunakan bottom navbar yang sudah ada. |
| Operator | Keterlambatan dan pengecualian yang perlu ditangani → daftar pengiriman → aksi catat checkpoint dan akses dokumen. |
| Admin | Ringkasan operasional → pengiriman, data master, pengguna, serta audit. Gunakan tabel untuk pekerjaan yang membutuhkan perbandingan banyak baris. |
| Akun dan dokumen | Formulir akun satu kolom. Pratinjau e-B/L menyesuaikan layar. Hasil cetak memakai tata letak A4 dengan teks gelap dan margin yang cukup. |

## Urutan pengerjaan

1. **Fondasi landing desktop.** Siapkan wireframe pada lebar 1440 px. Definisikan token di `resources/css/app.css` untuk latar, permukaan, teks, garis, fokus, dan status. Terapkan palet 60/30/10 dan cek keterbacaan kedua tombol hero.
2. **Landing desktop siap ditinjau.** Kerjakan topbar floating pill, hero, formulir dan hasil resi, grid layanan, ringkasan, serta footer. Periksa tujuan kedua tombol, alur resi kosong atau tidak ditemukan, dan akses ke kalkulator tarif serta jaringan hub. Gunakan hasil tinjauan untuk menyelesaikan arah visual desktop.
3. **Penyesuaian landing mobile.** Setelah desktop disetujui, uji pada lebar 320, 390, dan 768 px. Rapikan menu floating pill dan area aman layar, tampilkan CTA sebelum ilustrasi, lalu sesuaikan grid layanan dan hasil resi.
4. **Portal pelanggan.** Terapkan komponen yang sama ke daftar dan detail pengiriman. Uji MapLibre dengan data checkpoint, kondisi peta gagal dimuat, serta ruang bawah untuk navbar. Periksa akses e-B/L dari HP.
5. **Portal admin dan operator.** Terapkan layout, tabel, filter, indikator status, dan tombol sesuai hak akses. Uji pencatatan checkpoint, penanganan pengecualian, dan akses dokumen dari kedua peran.
6. **Penyelesaian dan verifikasi.** Rapikan login, daftar, reset kata sandi, halaman status, dan cetak. Jalankan build serta tes regresi Laravel. Periksa navigasi keyboard, peta tanpa tile, serta PDF satu dan beberapa halaman. Perbarui tangkapan layar README setelah tampilan disetujui.

Pekerjaan ini menggunakan Laravel, Vue/Inertia, Tailwind, dan MapLibre yang sudah ada. Penghitungan tarif, aturan status, model data, dan pembatasan akses tetap menjadi tanggung jawab backend. Gunakan perubahan yang sudah ada di workspace sebagai kondisi awal saat menyiapkan cabang desain.

**Hasil pertama untuk ditinjau:** landing desktop dan tampilan hasil resi pada lebar 1440 px. Gunakan hasil ini sebagai dasar untuk penyesuaian mobile.

# Rencana perombakan desain CargoTrace

**Status:** usulan desain untuk ditinjau sebelum implementasi.

## Pembacaan referensi

[Trackivo](https://trackivo.my.id/) membuka halaman dengan pengantar produk, kemudian membahas tiga pekerjaan utama: pemantauan rute multimoda, estimasi tarif, dan penanganan keterlambatan. Pengunjung kemudian melewati bagian jaringan, angka operasional, dan manfaat sebelum menemukan pelacakan publik. Pengelompokan pekerjaan ini membantu menjelaskan produk logistik yang punya banyak fitur.

CargoTrace dapat memakai pola pengelompokan tersebut sambil menempatkan formulir resi lebih awal. Angka promosi seperti persentase akurasi dan klaim pemantauan 24 jam perlu bukti sebelum bisa dipakai. Peta publik CargoTrace menampilkan hub yang tersimpan. Detail pengiriman menampilkan checkpoint tercatat, dengan ETA dan perkiraan rute diberi label sesuai sumbernya.

Analisis Trackivo didasarkan pada konten publik yang berhasil dibaca. Tampilan visual, interaksi, dan tata letak pada HP belum terverifikasi.

## Arah visual

Broken white menjadi latar utama. Permukaan putih memisahkan area yang perlu fokus, seperti formulir, tabel, dan hasil pelacakan. Satu aksen dipakai untuk tindakan utama, tautan penting, dan fokus keyboard.

| Peran | Usulan warna | Pemakaian |
| --- | --- | --- |
| Latar utama | `#F6F3EC` | Landing dan halaman aplikasi |
| Permukaan | `#FFFFFF` | Formulir, panel, tabel, dan dialog |
| Teks utama | `#202923` | Judul, nilai, dan isi |
| Teks sekunder | `#566257` | Metadata dan bantuan singkat |
| Aksen usulan | `#285344` | Tombol utama dan fokus |
| Pembatas | `#D9D4C9` | Garis pemisah antarpanel |

Teks utama di atas broken white mencapai kontras 13,51:1, teks sekunder 5,78:1, dan teks putih di atas tombol hijau 8,71:1. Uji ulang untuk fokus, kontrol, status, dan seluruh pasangan warna ketika komponen sudah dirender.

Gunakan tipografi yang mudah dipindai dan angka rata lebar untuk resi, ETA, serta tabel. Status punya label yang terbaca tanpa mengandalkan warna. Gunakan batas dan jarak untuk memisahkan informasi. Tampilkan angka operasional hanya jika ada sumber dan definisi yang jelas.

## Susunan halaman

| Halaman | Alur yang diusulkan |
| --- | --- |
| Landing | Navigasi singkat → judul dan formulir resi dalam satu bagian → hasil pelacakan → kalkulator dan jaringan hub → footer. |
| Hasil pelacakan | Status, asal dan tujuan, ETA atau waktu tiba aktual → peta dan checkpoint. Pada HP, ringkasan muncul dulu dan peta dapat dibuka sesuai kebutuhan. |
| Pelanggan | Pengiriman aktif → pencarian dan filter → detail, checkpoint, dan akses e-B/L. Gunakan bottom navbar yang sudah ada. |
| Operator | Keterlambatan dan pengecualian yang perlu ditangani → daftar pengiriman → aksi catat checkpoint dan akses dokumen. |
| Admin | Ringkasan operasional → pengiriman, data master, pengguna, serta audit. Gunakan tabel untuk pekerjaan yang membutuhkan perbandingan banyak baris. |
| Akun dan dokumen | Formulir akun satu kolom. Pratinjau e-B/L menyesuaikan layar. Hasil cetak memakai tata letak A4 dengan teks gelap dan margin yang cukup. |

## Urutan pengerjaan

1. **Fondasi dan wireframe.** Inventarisasi kelas warna tetap di Vue. Definisikan token di `resources/css/app.css` untuk latar, permukaan, teks, garis, fokus, dan status. Siapkan wireframe landing serta hasil resi pada lebar 390 dan 1440 px. Pilih aksen dari hasil lihat kedua tampilan.
2. **Satu alur publik yang utuh.** Kerjakan navigasi, formulir, hasil, dan kondisi resi kosong, salah, atau tidak ditemukan. Sambungkan ke endpoint yang sudah dipakai. Terapkan token ke kalkulator tarif dan jaringan hub setelah alur resi stabil.
3. **Portal pelanggan.** Terapkan komponen yang sama ke daftar dan detail pengiriman. Uji MapLibre dengan data checkpoint, kondisi peta gagal dimuat, serta ruang bawah untuk navbar. Periksa akses e-B/L dari HP.
4. **Portal admin dan operator.** Terapkan layout, tabel, filter, indikator status, dan tombol sesuai hak akses. Uji pencatatan checkpoint, penanganan pengecualian, dan akses dokumen dari kedua peran.
5. **Penyelesaian dan verifikasi.** Rapikan login, daftar, reset kata sandi, halaman status, dan cetak. Jalankan build serta tes regresi Laravel. Cek 320, 390, 768, dan 1440 px, termasuk HP berponi, navigasi keyboard, resi yang valid dan tidak ditemukan, peta tanpa tile, serta PDF satu dan beberapa halaman. Perbarui tangkapan layar README setelah tampilan disetujui.

Pekerjaan ini menggunakan Laravel, Vue/Inertia, Tailwind, dan MapLibre yang sudah ada. Penghitungan tarif, aturan status, model data, dan pembatasan akses tetap menjadi tanggung jawab backend. Gunakan perubahan yang sudah ada di workspace sebagai kondisi awal saat menyiapkan cabang desain.

**Hasil pertama untuk ditinjau:** landing dan hasil resi di mobile dan desktop dengan satu set token yang bisa dipakai ulang. Setelah tahap ini, pola yang sama dapat dibawa ke dashboard.

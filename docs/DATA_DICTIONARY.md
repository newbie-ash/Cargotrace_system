# Kamus Data (Data Dictionary) — CargoTrace (Delixie)

Dokumen spesifikasi struktur basis data resmi untuk platform **CargoTrace (Delixie) - Global Shipment Visibility & Tracking Platform**. Dirancang untuk memenuhi standar arsitektur **Rubrik Penilaian UAS Pemrograman Web 2 (Target Nilai 100%)**.

---

## 1. Arsitektur Relasi Basis Data (Entity Relationship)

Platform CargoTrace menggunakan basis data relasional (RDBMS) dengan 11 tabel domain aplikasi inti yang saling terintegrasi secara ketat (*referential integrity*):

```
+---------------+       1:N       +-------------------+       1:N       +----------------------+
|     users     | <-------------- |     shipments     | <-------------- |    shipment_items    |
+---------------+                 +-------------------+                 +----------------------+
        |                                   | 1:N                                  |
        | 1:N                               v                                      |
        |                         +-------------------+                            |
        |                         |  tracking_events  | <--------------------------+
        |                         +-------------------+
        |                                   | 1:N
        |                                   v
        |                         +-------------------+
        |                         |shipment_exceptions|
        |                         +-------------------+
        |
        +-----> notifications (Polymorphic `notifiable_id`, `notifiable_type`)
        +-----> audit_logs (Polymorphic `auditable_type`, `auditable_id`)
```

---

## 2. Rincian Spesifikasi Tabel (11 Tabel Domain Inti)

### 2.1 Tabel `users`
Menyimpan identitas pengguna, autentikasi, serta hak akses berbasis peran (Role-Based Access Control / RBAC).

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik pengguna |
| `name` | VARCHAR(255) | Tidak | - | - | Nama lengkap pengguna atau operator |
| `email` | VARCHAR(255) | Tidak | - | UNIQUE, INDEX | Alamat email unik untuk kredensial login |
| `email_verified_at` | TIMESTAMP | Ya | NULL | - | Waktu verifikasi email |
| `password` | VARCHAR(255) | Tidak | - | - | Hash kata sandi terenkripsi (Bcrypt) |
| `role` | VARCHAR(50) | Tidak | `'customer'` | INDEX | Peran RBAC: `admin`, `operator`, `customer` |
| `phone` | VARCHAR(50) | Ya | NULL | - | Nomor kontak telepon / WhatsApp |
| `company_name` | VARCHAR(150) | Ya | NULL | - | Nama perusahaan afiliasi klien atau mitra |
| `remember_token` | VARCHAR(100) | Ya | NULL | - | Token sesi login persisten (*remember me*) |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pembuatan akun |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu perubahan data akun terakhir |

---

### 2.2 Tabel `carriers`
Menyimpan data operator logistik / maskapai pengangkut (shipping lines, airlines, trucking fleets).

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik armada pengangkut |
| `code` | VARCHAR(20) | Tidak | - | UNIQUE, INDEX | Kode pengenal standar (misal: `MAERSK`, `EMC`) |
| `name` | VARCHAR(100) | Tidak | - | - | Nama resmi perusahaan armada pengangkut |
| `transport_mode` | ENUM | Tidak | `'SEA'` | - | Moda transportasi: `SEA`, `AIR`, `LAND`, `MULTIMODAL` |
| `contact_email` | VARCHAR(255) | Ya | NULL | - | Email perwakilan operasional armada |
| `contact_phone` | VARCHAR(30) | Ya | NULL | - | Nomor kontak operasional armada |
| `is_active` | BOOLEAN | Tidak | `TRUE` | INDEX | Status operasional aktif armada |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pendaftaran armada |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan data armada |

---

### 2.3 Tabel `locations`
Menyimpan master data pelabuhan, bandara, hub logistik, dan gudang transit dengan koordinat geospasial presisi.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik lokasi |
| `code` | VARCHAR(20) | Tidak | - | UNIQUE, INDEX | Kode UN/LOCODE (misal: `IDJKT`, `SGSIN`, `NLRTM`) |
| `name` | VARCHAR(150) | Tidak | - | - | Nama lengkap pelabuhan / hub kargo |
| `city` | VARCHAR(100) | Tidak | - | - | Kota lokasi berada |
| `country` | VARCHAR(100) | Tidak | - | - | Negara lokasi berada |
| `type` | ENUM | Tidak | `'PORT'` | - | Tipe simpul: `PORT`, `AIRPORT`, `WAREHOUSE`, `HUB` |
| `latitude` | DECIMAL(10, 7) | Tidak | - | - | Koordinat lintang desimal geospasial |
| `longitude` | DECIMAL(10, 7) | Tidak | - | - | Koordinat bujur desimal geospasial |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pembuatan data lokasi |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan data lokasi |

---

### 2.4 Tabel `shipments`
Tabel master transaksi pengiriman barang (kargo) yang melacak siklus hidup, rute, status, dan metrik keterlambatan.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik kargo |
| `shipment_number` | VARCHAR(50) | Tidak | - | UNIQUE, INDEX | Nomor resi pelacakan publik (format: `CT-YYYY-XXXXXX`) |
| `reference_number`| VARCHAR(100) | Ya | NULL | INDEX | Nomor PO atau dokumen Bill of Lading komersial |
| `customer_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Pemilik muatan (relasi ke `users.id`) |
| `carrier_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Armada logistik (relasi ke `carriers.id`) |
| `origin_location_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Pelabuhan / hub muat asal (`locations.id`) |
| `destination_location_id`| BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Pelabuhan / hub bongkar tujuan (`locations.id`) |
| `created_by` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Operator pembuat order (`users.id`) |
| `cargo_type` | VARCHAR(100) | Tidak | - | - | Deskripsi klasifikasi komoditas barang |
| `total_weight_kg` | DECIMAL(10, 2) | Tidak | `0.00` | - | Akumulasi bobot kotor muatan dalam Kilogram |
| `total_volume_cbm`| DECIMAL(10, 2) | Tidak | `0.00` | - | Akumulasi volume kubikasi dalam $m^3$ (CBM) |
| `expected_departure` | DATETIME | Tidak | - | - | Rencana tanggal dan jam keberangkatan (ETD) |
| `expected_arrival` | DATETIME | Tidak | - | - | Rencana awal jadwal tiba (Original ETA) |
| `estimated_arrival` | DATETIME | Tidak | - | - | Estimasi kedatangan dinamis (Dynamic ETA) |
| `actual_arrival` | DATETIME | Ya | NULL | - | Jam realisasi tiba saat kargo berstatus DELIVERED |
| `current_status` | VARCHAR(30) | Tidak | `'CREATED'` | INDEX | Status operasional saat ini (`CREATED`, `IN_TRANSIT`, dll.) |
| `current_lat` | DECIMAL(10, 7) | Ya | NULL | - | Koordinat lintang posisi telemetri terakhir |
| `current_lng` | DECIMAL(10, 7) | Ya | NULL | - | Koordinat bujur posisi telemetri terakhir |
| `is_delayed` | BOOLEAN | Tidak | `FALSE` | INDEX | Flag apakah pengiriman mengalami keterlambatan |
| `delay_duration_hours`| DECIMAL(8, 2) | Tidak | `0.00` | - | Total durasi keterlambatan dalam satuan jam |
| `delay_severity` | ENUM | Ya | NULL | - | Tingkat keterlambatan: `LOW`, `MEDIUM`, `HIGH` |
| `delay_reason` | TEXT | Ya | NULL | - | Keterangan penyebab terjadinya deviasi jadwal |
| `notes` | TEXT | Ya | NULL | - | Catatan khusus penanganan kargo |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu registrasi kargo ke sistem |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan status / data kargo |

---

### 2.5 Tabel `shipment_items`
Menyimpan rincian manifes barang (line items) per kontainer pengiriman kargo.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik item muatan |
| `shipment_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Relasi ke `shipments.id` (ON DELETE CASCADE) |
| `sku` | VARCHAR(50) | Ya | NULL | INDEX | Stock Keeping Unit / Part Number barang |
| `description` | VARCHAR(255) | Tidak | - | - | Deskripsi spesifikasi fisik muatan barang |
| `quantity` | INT UNSIGNED | Tidak | `1` | - | Jumlah unit barang dalam kontainer |
| `weight_kg` | DECIMAL(10, 2) | Tidak | `0.00` | - | Berat total item dalam Kilogram |
| `volume_cbm` | DECIMAL(10, 2) | Tidak | `0.00` | - | Volume kubikasi item dalam $m^3$ |
| `declared_value`| DECIMAL(12, 2) | Tidak | `0.00` | - | Nilai pabean barang (Customs Declared Value) |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pencatatan item |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu modifikasi data item |

---

### 2.6 Tabel `tracking_events`
Log riwayat audit perjalanan kargo (*chronological event store*) dilengkapi telemetri koordinat dan integrasi cuaca maritim Open-Meteo.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik log checkpoint |
| `shipment_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Relasi ke `shipments.id` (ON DELETE CASCADE) |
| `location_id` | BIGINT UNSIGNED | Ya | NULL | FOREIGN KEY | Relasi simpul pelabuhan (`locations.id`) |
| `created_by` | BIGINT UNSIGNED | Ya | NULL | FOREIGN KEY | Petugas/operator pencatat (`users.id`) |
| `status` | VARCHAR(50) | Tidak | - | INDEX | Status yang dicatat pada momen peristiwa |
| `event_type` | ENUM | Tidak | `'NORMAL'` | - | Kategori log: `NORMAL`, `EXCEPTION`, `SYSTEM` |
| `latitude` | DECIMAL(10, 7) | Ya | NULL | - | Koordinat lintang riil saat peristiwa dicatat |
| `longitude` | DECIMAL(10, 7) | Ya | NULL | - | Koordinat bujur riil saat peristiwa dicatat |
| `description` | TEXT | Tidak | - | - | Narasi operasional aktivitas perjalanan kargo |
| `weather_snapshot` | JSON | Ya | NULL | - | Telemetri cuaca Open-Meteo (suhu, angin, dll.) |
| `occurred_at` | TIMESTAMP | Tidak | - | INDEX | Waktu kronologis riil terjadinya checkpoint |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu penyimpanan record di database |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu modifikasi record |

---

### 2.7 Tabel `shipment_exceptions`
Mencatat kendala operasional (*customs hold*, *weather delay*, *port congestion*, dll.) serta alur penyelesaiannya (*resolution workflow*).

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik insiden kendala |
| `shipment_id` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Relasi ke `shipments.id` (ON DELETE CASCADE) |
| `tracking_event_id`| BIGINT UNSIGNED | Ya | NULL | FOREIGN KEY | Tautan ke checkpoint pemicu insiden |
| `reported_by` | BIGINT UNSIGNED | Tidak | - | FOREIGN KEY | Operator pelapor kendala (`users.id`) |
| `resolved_by` | BIGINT UNSIGNED | Ya | NULL | FOREIGN KEY | Operator penyelesai kendala (`users.id`) |
| `exception_type` | ENUM | Tidak | - | INDEX | Tipe: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | ENUM | Tidak | `'MEDIUM'` | - | Tingkat keparahan: `LOW`, `MEDIUM`, `HIGH`, `CRITICAL` |
| `status` | ENUM | Tidak | `'OPEN'` | INDEX | Status penanganan: `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `description` | TEXT | Tidak | - | - | Deskripsi kronologi masalah / kendala operasional |
| `resolution_notes`| TEXT | Ya | NULL | - | Tindakan penanganan solusi yang diterapkan |
| `detected_at` | DATETIME | Tidak | - | - | Waktu terdeteksinya kendala |
| `resolved_at` | DATETIME | Ya | NULL | - | Waktu kendala berhasil diselesaikan |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pelaporan dibuat |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan status kendala |

---

### 2.8 Tabel `notifications`
Sistem notifikasi in-app real-time (Laravel Notification System) berbasis polymorphic untuk mendistribusikan alert kepada pengguna.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | CHAR(36) / UUID | Tidak | - | PRIMARY KEY | UUID unik notifikasi |
| `type` | VARCHAR(255) | Tidak | - | - | Nama kelas Notifikasi Laravel (FQN) |
| `notifiable_type`| VARCHAR(255) | Tidak | - | INDEX (Morph) | Tipe model penerima notifikasi (`App\Models\User`) |
| `notifiable_id` | BIGINT UNSIGNED | Tidak | - | INDEX (Morph) | ID pengguna penerima notifikasi |
| `data` | TEXT / JSON | Tidak | - | - | Payload data notifikasi (judul, pesan, URL kargo) |
| `read_at` | TIMESTAMP | Ya | NULL | - | Waktu notifikasi dibaca oleh pengguna |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu notifikasi diterbitkan |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan notifikasi |

---

### 2.9 Tabel `audit_logs`
Menyimpan jejak audit (*forensic log*) atas setiap aksi perubahan data kritis pada sistem demi memenuhi standar keamanan perbankan & logistik.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik entri audit log |
| `user_id` | BIGINT UNSIGNED | Ya | NULL | FOREIGN KEY | Aktor pengguna yang melakukan aksi (`users.id`) |
| `action` | VARCHAR(100) | Tidak | - | INDEX | Kata kerja aksi (misal: `SHIPMENT_CREATED`, `EXCEPTION_RESOLVED`) |
| `auditable_type`| VARCHAR(150) | Ya | NULL | INDEX (Morph) | Nama model entitas yang diubah (`App\Models\Shipment`) |
| `auditable_id` | BIGINT UNSIGNED | Ya | NULL | INDEX (Morph) | ID entitas yang diubah |
| `old_values` | JSON | Ya | NULL | - | Snapshot atribut data sebelum dimodifikasi |
| `new_values` | JSON | Ya | NULL | - | Snapshot atribut data setelah dimodifikasi |
| `ip_address` | VARCHAR(45) | Ya | NULL | - | Alamat IP jaringan asal request (IPv4/IPv6) |
| `user_agent` | TEXT | Ya | NULL | - | Informasi browser / client perangkat pengguna |
| `created_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | INDEX | Stempel waktu audit (immutable) |

---

### 2.10 Tabel `system_settings`
Menyimpan parameter konfigurasi operasional dinamis (provider API cuaca/geocoding, threshold SLA, dan flag sistem).

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik pengaturan sistem |
| `key` | VARCHAR(50) | Tidak | - | UNIQUE, INDEX | Kunci konfigurasi unik (`delay_threshold_hours`, dll.) |
| `value` | TEXT | Tidak | - | - | Nilai konfigurasi tersimpan |
| `type` | VARCHAR(20) | Tidak | `'string'` | - | Tipe casting nilai (`string`, `integer`, `float`, `boolean`, `json`) |
| `description` | VARCHAR(255) | Ya | NULL | - | Keterangan fungsi parameter konfigurasi |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pembuatan pengaturan |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan pengaturan |

---

### 2.11 Tabel `shipping_tariffs`
Menyimpan jadwal tarif dasar per moda transportasi (`SEA`, `AIR`, `LAND`) serta sumber acuan indeks tarif publik (*benchmark calibration*) yang dipakai oleh `TariffEstimatorService`.

| Nama Kolom | Tipe Data | Nullable | Nilai Default | Kunci / Indeks | Deskripsi Bisnis |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `id` | BIGINT UNSIGNED | Tidak | AUTO_INCREMENT | PRIMARY KEY | Identifikator unik jadwal tarif |
| `transport_mode` | ENUM | Tidak | - | UNIQUE | Moda kargo unik (`SEA`, `AIR`, `LAND`) |
| `service_name` | VARCHAR(100) | Tidak | - | - | Nama layanan komersial moda |
| `benchmark_source` | VARCHAR(150) | Ya | NULL | - | Sumber indeks acuan tarif (mis. Freightos FBX, TAC Index) |
| `base_fee_usd` | DECIMAL(10, 2) | Tidak | - | - | Biaya dasar pengiriman dalam USD |
| `rate_per_kg_usd` | DECIMAL(10, 4) | Tidak | - | - | Tarif tambahan per kilogram muatan dalam USD |
| `rate_per_km_usd` | DECIMAL(10, 4) | Tidak | - | - | Tarif jarak per kilometer rute dalam USD |
| `min_weight_kg` | INTEGER | Tidak | `1` | - | Ambang batas berat minimum penagihan (kg) |
| `avg_speed_kmh` | INTEGER | Tidak | `35` | - | Kecepatan jelajah rata-rata untuk estimasi durasi transit |
| `handling_hours` | INTEGER | Tidak | `24` | - | Waktu bongkar muat & pabean dasar (jam) |
| `is_active` | BOOLEAN | Tidak | `TRUE` | - | Status aktif jadwal tarif di kalkulator |
| `created_at` | TIMESTAMP | Ya | NULL | - | Waktu pembuatan tarif |
| `updated_at` | TIMESTAMP | Ya | NULL | - | Waktu pembaruan tarif |

---

## 3. Strategi Pengindeksan (Indexing) & Optimasi Kueri

1. **Pencegahan $N+1$ Problem:**
   - Semua relasi sering-pakai (`originLocation`, `destinationLocation`, `carrier`, `customer`, `items`, `trackingEvents`, `exceptions`) dieksekusi dengan *eager loading* (`with([...])`) pada Service Layer.
2. **Kunci Asing Terindeks:**
   - Seluruh kolom Foreign Key (`customer_id`, `carrier_id`, `origin_location_id`, `destination_location_id`, `shipment_id`) diberi indeks otomatis untuk mempercepat operasi `JOIN`.
3. **Filter Query Cepat:**
   - Kolom `shipments.shipment_number`, `shipments.current_status`, dan `shipments.is_delayed` diindeks khusus untuk menunjang pencarian instan pada dashboard dan pelacakan publik tanpa *full-table scan*.
4. **Urutan Kronologis Cepat:**
   - Kolom `tracking_events.occurred_at` diindeks untuk memastikan pengurutan kronologis riwayat checkpoint tetap berada pada kompleksitas $O(\log n)$.

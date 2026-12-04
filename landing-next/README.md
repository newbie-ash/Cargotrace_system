# Delixie Landing

Landing page Next.js untuk Delixie. Jalankan Laravel CargoTrace di port 8000, lalu jalankan perintah berikut dari direktori ini.

```powershell
npm ci
npm run dev
```

Buka http://localhost:3000. Gunakan `npm run build` lalu `npm start` untuk menjalankan build produksi.

| Variabel lingkungan | Nilai bawaan dan fungsi |
| --- | --- |
| `DELIXIE_BACKEND_URL` | `http://127.0.0.1:8000`. Sumber data jaringan hub dan endpoint publik `/track-public`. Atur sebelum build. |
| `DELIXIE_PORTAL_URL` | Alamat backend jika kosong. Tentukan URL yang dapat dibuka pengunjung jika portal dan backend memakai alamat berbeda. |

Jaringan Hub memakai data lokasi yang dikirim halaman publik Laravel. Jumlah hub dan negara dihitung dari data itu. MapLibre memakai satu kamera dan satu kanvas untuk proyeksi globe dan Mercator. Citra satelit Esri dimuat di atas peta dasar lokal.

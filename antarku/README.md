# ANTARKU — Aplikasi Pemesanan Mobil dengan Negosiasi Tarif

Website PHP Native (arsitektur MVC, tanpa framework) dengan peta Leaflet.js dan database MySQL/MariaDB `dbAntarku`.

## Kebutuhan

- PHP 8.0+ (ekstensi PDO MySQL), MySQL 5.7+ / MariaDB 10.4+
- Apache dengan `mod_rewrite` (XAMPP sudah termasuk). Koneksi internet untuk peta (tile OpenStreetMap), pencarian lokasi (Nominatim), dan rute (OSRM).

## Pemasangan (XAMPP)

1. Salin folder `antarku` ke `C:\xampp\htdocs\`.
2. Buka phpMyAdmin → tab **Import** → pilih `database/dbAntarku.sql` → **Import**. Database `dbAntarku` terbuat otomatis.
3. Cek `config/config.php` (host, user, password database; titik awal peta).
4. Buka `http://localhost/antarku/`.

Tanpa Apache: `php -S localhost:8000 -t public` lalu buka `http://localhost:8000`.

## Akun contoh (password semuanya `password123`)

| Peran     | Login                                                  |
| --------- | ------------------------------------------------------ |
| Penumpang | `nadia.putri@example.com` atau `081234567801`          |
| Penumpang | `raka.pratama@example.com`, `dewi.lestari@example.com` |
| Driver    | ID Driver `DR-SBY-0001` (Budi Santoso)                 |

## Mencoba alur negosiasi

Buka dua jendela berbeda (mis. satu biasa, satu mode incognito) agar dua sesi login tidak bertabrakan.

1. Penumpang: **Pesan** → isi jemput dan tujuan (cari atau ketuk peta) → tawar tarif → **Cari driver**.
2. Driver: **Mulai online** → **Lihat pesanan masuk** → **Terima** atau **Tawarkan harga lain**.
3. Penumpang menerima, menolak, atau mengajukan harga baru. Halaman diperbarui otomatis (polling 4 detik).
4. Setelah harga disepakati: driver **Saya sudah tiba** → **Selesaikan perjalanan**. Pembayaran, pendapatan, dan komisi 10% tercatat otomatis, lalu kedua pihak bisa saling menilai.

## Jika ada masalah

| Gejala                                             | Solusi                                                                                                                                                                       |
| -------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Halaman tampil tanpa gaya (teks polos, logo rusak) | Pastikan folder `public/assets` ikut tersalin, lalu muat ulang dengan Ctrl+F5. Alamat `http://localhost/antarku/` dan `http://localhost/antarku/public/` sama-sama didukung. |
| Menu menghasilkan 404                              | Aktifkan `mod_rewrite` dan `AllowOverride All` pada Apache (XAMPP: `httpd.conf`), lalu restart Apache.                                                                       |
| "Terjadi kesalahan pada database"                  | Periksa `config/config.php` (nama DB `dbAntarku`, user, password) dan pastikan `dbAntarku.sql` sudah diimpor.                                                                |
| `Class ... not found` atau berkas tidak ditemukan  | Folder tidak lengkap. Hapus folder `antarku`, lalu ekstrak ulang ZIP dengan **Extract All**.                                                                                 |

## Struktur folder

```
antarku/
├── index.php, .htaccess          # pintu masuk alternatif + rewrite
├── public/.htaccess              # rewrite saat dibuka lewat /public/
├── config/config.php             # konfigurasi database & aplikasi
├── database/dbAntarku.sql        # skema + data contoh
├── public/                       # satu-satunya folder yang diakses web
│   ├── index.php                 # front controller
│   └── assets/ (css, js, img)
└── app/
    ├── core/         # App (router), Controller, Model, Database, helpers
    ├── controllers/  # Auth, Penumpang, Driver, Api, Error
    ├── models/       # User, Penumpang, Driver, Pesanan, Penawaran, Ulasan, Saldo, Layanan
    └── views/        # layouts, partials, auth, penumpang, driver
```

## Keamanan yang sudah diterapkan

Prepared statement PDO, `password_hash`, token CSRF pada semua POST, regenerasi ID sesi saat login, escaping output (`e()`), pembatasan akses per peran, dan transaksi database untuk penyepakatan harga serta penyelesaian perjalanan.
Belum ada pembatasan percobaan login dan antarmuka admin (driver didaftarkan lewat database).

## Catatan

- Tarif rekomendasi = `tarif_dasar + jarak × tarif_per_km` dari tabel `jenis_layanan`.
- Pesanan tanpa driver dibatalkan otomatis setelah 15 menit (`config.php`).
- Server publik OSRM dan Nominatim cocok untuk pengembangan. Untuk produksi, gunakan layanan sendiri atau berbayar.

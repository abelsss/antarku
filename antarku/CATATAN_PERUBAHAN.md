# Catatan Perubahan Aplikasi ANTARKU

Diperbarui: 1 Desember 2026

Dokumen ini mencatat perubahan yang terlihat di folder kerja lokal untuk:

1. Pembatasan percobaan login.
2. Edit profil dan ganti password.
3. Pembatalan penjemputan oleh driver.
4. Penolakan tawaran balik oleh driver.

## 1. Pembatasan percobaan login

Login penumpang dan driver sekarang dibatasi berdasarkan identitas serta alamat IP:

- Maksimal 5 percobaan gagal per identitas dalam jendela 15 menit.
- Maksimal 20 percobaan gagal per alamat IP dalam jendela 15 menit.
- Kunci identitas dan IP di-hash sebelum disimpan; password dan identitas mentah tidak dicatat ke tabel limiter.
- Percobaan gagal saat memverifikasi password lama di halaman profil juga dibatasi 5 kali per 15 menit.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/controllers/AuthController.php` | `prosesLoginPenumpang()`, `prosesLoginDriver()`, dan helper limiter (sekitar baris 2, 29, 42, 77) | Memeriksa batas sebelum validasi password, mencatat login gagal, serta menghapus hitungan identitas setelah login berhasil. |
| `app/models/LoginLimiter.php` | `sisaDetik()`, `catat()`, `hapus()` | Menghitung waktu kunci, menyimpan hash kunci dan waktu percobaan, serta membersihkan data yang sudah lama. |
| `database/dbAntarku.sql` | Tabel `percobaan_login` (sekitar baris 261) | Menyimpan hash kunci dan waktu percobaan gagal. |
| `README.md` | Bagian keamanan | Menyebutkan batas percobaan login yang berlaku. |

## 2. Edit profil dan ganti password

Penumpang dan driver mendapat menu **Profil**. Pengguna dapat mengubah nama dan nomor telepon serta mengganti password. Email penumpang dan ID driver hanya ditampilkan, tidak dapat diubah dari halaman ini.

Validasi profil: nama 2–100 karakter, nomor telepon 9–15 digit dan tidak boleh dipakai akun lain. Ganti password meminta password lama, password baru minimal 8 karakter (maksimal 72), dan konfirmasi yang sama. Password disimpan menggunakan `password_hash()`.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/core/App.php` | Route profil penumpang dan driver (sekitar baris 44–49) | Menyediakan GET halaman profil dan POST untuk simpan profil/ganti password. |
| `app/controllers/ProfilController.php` | `tampil()`, `simpan()`, `sandi()` serta wrapper per peran | Memeriksa peran login, merender profil, memvalidasi data, mengganti password, dan membatasi tebakan password lama. |
| `app/models/User.php` | `find()`, `telpAdaUntukLain()`, `ubahProfil()`, `ubahSandi()` | Membaca akun, memeriksa nomor telepon duplikat, dan menyimpan perubahan. |
| `app/views/profil.php` | Form profil dan form ganti password | Menampilkan data yang dapat diubah dan form password untuk kedua peran. |
| `app/views/layouts/nav_penumpang.php` | Item menu Profil (sekitar baris 6) | Menambahkan akses Profil di navigasi penumpang. |
| `app/views/layouts/nav_driver.php` | Item menu Profil (sekitar baris 6) | Menambahkan akses Profil di navigasi driver. |

Perubahan profil tidak membutuhkan kolom database baru karena memakai kolom `users` yang sudah ada. Pembatasan password lama menggunakan tabel `percobaan_login` yang juga dipakai limiter login.

## 3. Driver membatalkan penjemputan

Saat status pesanan `menuju_jemput`, driver bisa memilih **Batalkan penjemputan**. Pesanan dikembalikan ke pencarian agar driver lain bisa menerimanya. Penumpang melihat pemberitahuan bahwa driver sebelumnya membatalkan.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/core/App.php` | Route `driver/pesanan/{id}/batal` (sekitar baris 38) | Mengarahkan POST pembatalan ke `DriverController::batal()`. |
| `app/controllers/DriverController.php` | `batal()` (sekitar baris 181) | Memastikan driver login, memanggil model, melewati pesanan di sesi driver tersebut, lalu mengirim pesan hasil. |
| `app/models/Pesanan.php` | `batalOlehDriver()` (sekitar baris 122) | Membatasi pembatalan ke pesanan milik driver tersebut yang masih `menuju_jemput`; mengosongkan driver, kendaraan, tarif, dan waktu diterima; mengatur status kembali ke `mencari_driver`; lalu mencatat waktu pencarian baru dan jumlah pembatalan. |
| `app/models/Pesanan.php` | `kedaluwarsa()` (sekitar baris 58) | Memakai `dicari_sejak` untuk menghitung ulang batas 15 menit setelah pesanan dikembalikan. |
| `app/views/driver/pesanan.php` | Cabang mode `jemput` (sekitar baris 48) | Menampilkan tombol pembatalan dengan konfirmasi. |
| `app/views/penumpang/pesanan.php` | Cabang status pencarian (sekitar baris 6) | Menampilkan pemberitahuan berdasarkan nilai `driver_batal`. |
| `database/dbAntarku.sql` | Tabel `pesanan` (sekitar baris 157–158) | Menyediakan kolom `dicari_sejak` dan `driver_batal`. |

Perubahan status menggunakan syarat ID driver dan status pesanan. Penawaran berstatus `diterima` atau `menunggu` pada pesanan tersebut ditandai `kedaluwarsa`.

## 4. Driver menolak tawaran balik

Ketika penumpang mengajukan harga balik, driver dapat memilih **Tolak & lewati pesanan** selain menyepakati atau mengajukan harga baru. Tawaran balik ditandai `kedaluwarsa`, pesanan dilewati untuk sesi driver tersebut, lalu driver kembali ke daftar pesanan.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/core/App.php` | Route `driver/penawaran/{id}/tolak` (sekitar baris 41) | Mengarahkan POST penolakan ke `DriverController::tolak()`. |
| `app/controllers/DriverController.php` | `tolak()` (sekitar baris 129) | Memastikan tawaran masih menunggu, diajukan penumpang, dan ditujukan kepada driver yang login; lalu mengakhiri tawaran dan melewati pesanan. |
| `app/views/driver/pesanan.php` | Cabang mode `negosiasi` (sekitar baris 32) | Menampilkan tombol **Tolak & lewati pesanan**. |
| `app/models/Penawaran.php` | `setStatus()` | Method yang sudah ada untuk mengubah status tawaran; dipakai kembali tanpa perubahan. |

Status `kedaluwarsa` sudah ada di ENUM `penawaran.status`, sehingga fitur ini tidak memerlukan perubahan skema database.

## Database: perubahan untuk instalasi lama

Tidak perlu membuat database baru. Untuk database `dbAntarku` yang sudah ada, perubahan ini membutuhkan:

- Tabel `percobaan_login` untuk limiter login dan percobaan password lama.
- Kolom `dicari_sejak` dan `driver_batal` pada tabel `pesanan` untuk pembatalan penjemputan.

Di phpMyAdmin, pilih `dbAntarku` → tab **SQL**. Jalankan pembuatan tabel berikut; `IF NOT EXISTS` membuatnya aman jika tabel sudah tersedia:

```sql
CREATE TABLE IF NOT EXISTS percobaan_login (
    id_percobaan  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kunci         CHAR(64)        NOT NULL,
    dibuat_pada   DATETIME        NOT NULL,
    CONSTRAINT pk_percobaan_login PRIMARY KEY (id_percobaan),
    INDEX idx_percobaan_kunci_waktu (kunci, dibuat_pada)
) ENGINE=InnoDB;
```

Sebelum menambah kolom, cek apakah kolom tersebut sudah ada:

```sql
SHOW COLUMNS FROM pesanan LIKE 'dicari_sejak';
SHOW COLUMNS FROM pesanan LIKE 'driver_batal';
```

Jika **keduanya belum ada**, jalankan:

```sql
ALTER TABLE pesanan
    ADD COLUMN dicari_sejak DATETIME NULL AFTER selesai_pada,
    ADD COLUMN driver_batal TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER dicari_sejak;
```

Jika salah satu kolom sudah ada, tambahkan hanya kolom yang belum ada agar tidak terkena error kolom duplikat. Untuk instalasi database baru, kedua kolom dan tabel limiter sudah tercantum di `database/dbAntarku.sql`; cukup import skema tersebut saat membuat database.

# Catatan Perubahan Aplikasi ANTARKU

Diperbarui: 1 Desember 2026

Dokumen ini mencatat perubahan pada aplikasi untuk:

1. Lupa Password (reset password lewat tautan token).
2. Chat dalam aplikasi antara penumpang dan driver.
3. Notifikasi (lonceng, halaman notifikasi, dan toast).
4. Perbaikan route Riwayat penumpang.

Perubahan ini menambah **13 file baru** dan mengubah **11 file lama**, serta menambah **3 tabel baru** (`reset_password`, `pesan_chat`, `notifikasi`). Tidak ada file yang dihapus dan tidak ada tabel lama yang diubah. Semua file memakai akhir baris CRLF, sama seperti proyek asli. Panduan database ada di bagian [Database: perubahan untuk instalasi lama](#database-perubahan-untuk-instalasi-lama).

## 1. Lupa Password

Di halaman login, tautan **Lupa password?** sekarang membuka halaman reset. Penumpang mengisi email atau nomor telepon, driver mengisi ID Driver. Server membuat token acak sekali pakai, menyimpan hash-nya di tabel `reset_password`, lalu menampilkan tautan reset. Tautan membuka form password baru. Setelah disimpan, token dihanguskan dan pengguna diarahkan ke halaman login.

- Token berlaku 30 menit dan hanya disimpan dalam bentuk hash SHA-256.
- Maksimal 5 permintaan reset per akun per jam.
- Pesan yang tampil sama, ada atau tidaknya akun, supaya akun terdaftar tidak terbongkar.
- Password baru minimal 8 karakter, konfirmasinya harus sama, dan tidak boleh sama dengan password yang sedang berlaku.
- Email belum diaktifkan, jadi tautan reset **ditampilkan di layar** dalam kotak "MODE PENGEMBANGAN". Untuk produksi, setel `reset_tampilkan_tautan` ke `false` dan ganti isi `salurkan()` dengan pengiriman email (mis. PHPMailer) ke `$u['email']`. Selama `true`, siapa pun yang tahu email akun orang lain dapat mereset passwordnya.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/controllers/PasswordController.php` (baru) | `lupa()` (baris 11), `kirim()` (18), `salurkan()` (40), `formReset()` (45), `prosesReset()` (53) | Menampilkan form minta tautan, membuat token, menyalurkan tautan, menampilkan form password baru, dan menyimpan password baru. |
| `app/models/ResetPassword.php` (baru) | `terlaluBanyak()` (5), `buat()` (10), `cari()` (16), `hashSekarang()` (21), `gunakan()` (25) | Membatasi permintaan, menyimpan dan mencari token, serta mengganti password dan menghanguskan token dalam satu transaksi. |
| `app/views/auth/lupa.php` (baru) | Seluruh file (20 baris) | Form "Lupa password?" dan kotak tautan mode pengembangan. |
| `app/views/auth/reset.php` (baru) | Seluruh file (18 baris) | Form "Buat password baru", atau pesan "Tautan tidak berlaku". |
| `app/views/auth/login_penumpang.php`, `login_driver.php` | Tautan "Lupa password?" (baris 9) | Mengganti `alert()` "hubungi admin" dengan tautan ke halaman reset. |
| `app/core/App.php` | Empat route `lupa-password` dan `reset-password` (GET dan POST) | Mengarahkan ke `PasswordController`. |
| `config/config.php` | `reset_berlaku_menit` dan `reset_tampilkan_tautan` (baris 19–20) | Masa berlaku token (menit) dan pengaturan tampil tautan di layar. |

Perubahan pada tautan login (sebelum → sesudah, `peran=driver` untuk login driver):

```php
// Sebelum
<a class="link right" href="#" onclick="alert('Untuk mengatur ulang password, hubungi admin ANTARKU.');return false;">Lupa password?</a>
// Sesudah
<a class="link right" href="<?= url('lupa-password') ?>?peran=penumpang">Lupa password?</a>
```

## 2. Chat dalam aplikasi

Di halaman pesanan, tombol **Hubungi** sekarang menjadi dua tombol: **Chat** (dengan lencana jumlah pesan belum dibaca) dan **Telepon**. Chat membuka halaman obrolan antara penumpang dan driver.

- Obrolan terikat pada satu pesanan; pesanan baru berarti obrolan baru yang kosong.
- Hanya penumpang dan driver pemilik pesanan yang bisa membaca atau mengirim.
- Pesan hanya bisa dikirim saat status `menuju_jemput` atau `dalam_perjalanan`. Setelah selesai atau dibatalkan, riwayat masih bisa dibaca tetapi form dinonaktifkan.
- Maksimal 500 karakter per pesan dan 20 pesan per menit per pengguna.
- Pesan baru diambil tiap 2,5 detik. Membuka obrolan menandai pesan lawan bicara sebagai dibaca.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/controllers/ChatController.php` (baru) | `konteks()` (baris 4), `aktif()` (22), `halaman()` (26), `ambil()` (40), `kirim()` (51) | Memeriksa kepemilikan pesanan, menampilkan obrolan, mengambil pesan baru (JSON), dan menyimpan pesan (JSON). |
| `app/models/Chat.php` (baru) | `daftar()` (6), `kirim()` (11), `tandaiDibaca()` (15), `belumDibaca()` (19), `terlaluCepat()` (24), `bentuk()` (29) | Akses tabel `pesan_chat`, penanda dibaca, dan batas kecepatan kirim. |
| `app/views/chat/obrolan.php` (baru) | Seluruh file (18 baris) | Gelembung pesan, form kirim, dan tombol telepon. |
| `app/views/partials/aksi_hubungi.php` (baru) | Seluruh file (9 baris) | Tombol Chat dan Telepon. Variabel `$idPesanan` dan `$telp` diberikan pemanggil lewat `partial()`. |
| `public/assets/js/chat.js` (baru) | `tambah()` (baris 13), `tutup()` (23), `ambil()` (28), pengiriman form (42) | Mengirim pesan dan memeriksa pesan baru tiap 2,5 detik. |
| `app/views/layouts/main.php` | Skrip `chat.js` (baris 70) | Memuat `chat.js` hanya pada halaman obrolan. |
| `app/views/penumpang/pesanan.php` | Blok tombol "Hubungi driver" | Mengganti tombol telepon dengan `aksi_hubungi`. |
| `app/views/driver/pesanan.php` | Blok tombol "Hubungi penumpang" (mode `jemput`) dan blok sebelum form "Selesaikan perjalanan" (mode berjalan) | Mengganti tombol telepon dengan `aksi_hubungi`; mode berjalan sebelumnya tidak punya tombol hubungi. |
| `app/core/App.php` | Route `penumpang/pesanan/{id}/chat`, `driver/pesanan/{id}/chat`, `api/pesanan/{id}/chat` (GET dan POST) | Mengarahkan ke `ChatController`. |
| `public/assets/css/app.css` | Blok "Obrolan & notifikasi" (baris 129–146) | Gaya gelembung chat, tombol, lencana, dan toast. |

Perubahan tombol di halaman pesanan (sebelum → sesudah; di halaman driver memakai `telp_penumpang`):

```php
// Sebelum
<a class="btn btn-soft btn-block" href="tel:<?= e($p['telp_driver']) ?>">Hubungi driver</a>
// Sesudah
<?php partial('aksi_hubungi', ['idPesanan' => $p['id_pesanan'], 'telp' => $p['telp_driver']]) ?>
```

## 3. Notifikasi

Header halaman sekarang punya ikon **lonceng** dengan lencana jumlah notifikasi belum dibaca. Lencana diperbarui tiap 8 detik, dan notifikasi baru muncul sebagai toast selama 5 detik. Halaman **Notifikasi** menampilkan 50 notifikasi terbaru milik akun dari semua pesanan; yang belum dibaca ditandai hijau muda, dan semuanya otomatis ditandai sudah dibaca saat halaman dibuka. Chat beruntun pada pesanan yang sama digabung menjadi satu notifikasi. Kegagalan mengirim notifikasi (mis. tabel belum dibuat) tidak menghentikan alur pemesanan dan dicatat di log PHP.

Notifikasi dibuat oleh kejadian berikut:

| Kejadian | Penerima | Judul |
|---|---|---|
| Driver menerima pesanan | Penumpang | Driver menerima pesananmu |
| Driver mengirim penawaran harga | Penumpang | Penawaran baru dari driver |
| Penumpang menawar balik | Driver | Tawaran balik dari penumpang |
| Penumpang menyetujui penawaran | Driver | Penawaran disetujui |
| Driver menyetujui tawaran penumpang | Penumpang | Harga disepakati |
| Driver menekan "Saya sudah tiba" | Penumpang | Driver sudah tiba |
| Driver menyelesaikan perjalanan | Penumpang | Perjalanan selesai |
| Penumpang membatalkan | Driver (jika sudah ada) | Pesanan dibatalkan |
| Pesan chat masuk | Lawan bicara | Pesan dari *(nama)* |

| File | Lokasi | Fungsi |
|---|---|---|
| `app/controllers/NotifikasiController.php` (baru) | `daftar()` (baris 3), `ringkas()` (11) | Menampilkan halaman notifikasi dan menandainya dibaca; memberi jumlah belum dibaca dan notifikasi terbaru untuk lonceng (JSON). |
| `app/models/Notifikasi.php` (baru) | `kirim()` (4), `belumDibaca()` (18), `daftar()` (23), `terbaruBelumDibaca()` (27), `tandaiSemua()` (30), `tandaiChat()` (33) | Akses tabel `notifikasi`. |
| `app/views/notifikasi/daftar.php` (baru) | Seluruh file (11 baris) | Daftar notifikasi. |
| `app/views/partials/lonceng.php` (baru) | Seluruh file (5 baris) | Ikon lonceng dengan lencana. |
| `app/views/layouts/main.php` | Atribut `<body>` (baris 22), lonceng di header (baris 28 dan 51) | Menambah `data-notif-url` dan memasang lonceng di kedua jenis header. |
| `public/assets/js/app.js` | Blok "Lonceng notifikasi" (baris 55–85) | Memperbarui lencana tiap 8 detik dan menampilkan toast. |
| `app/controllers/PenumpangController.php` | `terimaPenawaran()`, `batal()`, `kirimTawarBalik()` | Mengirim notifikasi ke driver. Di `batal()`, `$this->milik($id);` diganti `$p = $this->milik($id);` agar data pesanan bisa dipakai. |
| `app/controllers/DriverController.php` | `terima()`, `sepakat()`, `kirimTawar()`, `tiba()`, `selesai()` | Mengirim notifikasi ke penumpang. |
| `app/core/App.php` | Route `notifikasi` dan `api/notifikasi` | Mengarahkan ke `NotifikasiController`. |

## 4. Perbaikan route Riwayat

Halaman Riwayat penumpang memanggil `api/riwayat/sig` tiap 4 detik untuk menyegarkan diri, tetapi route-nya belum terdaftar sehingga selalu 404 (tidak terlihat karena error ditelan). Method `ApiController::riwayatSig` sudah ada; yang ditambahkan hanya satu baris route.

| File | Lokasi | Fungsi |
|---|---|---|
| `app/core/App.php` | Route `api/riwayat/sig` | Mengarahkan GET ke `ApiController::riwayatSig()`. |

## Database: perubahan untuk instalasi lama

Tidak perlu membuat database baru. Untuk database `dbAntarku` yang sudah ada, perubahan ini membutuhkan **3 tabel baru**: `reset_password` (Lupa Password), `pesan_chat` (Chat), dan `notifikasi` (Notifikasi). Tidak ada tabel atau kolom lama yang diubah.

Untuk database baru, impor `database/dbAntarku.sql` lebih dulu, lalu jalankan dua blok SQL di bawah. Di phpMyAdmin, klik database `dbAntarku` di panel kiri, lalu buka tab **SQL**.

Sebelum menjalankan, periksa bahwa tabel `users` dan `pesanan` sudah ada (hasil harus 2 baris):

```sql
SELECT table_name FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name IN ('users', 'pesanan');
```

Periksa juga bahwa tabel baru belum ada (hasil harus kosong):

```sql
SELECT table_name FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name IN ('reset_password', 'pesan_chat', 'notifikasi');
```

Jalankan **blok 1** (Lupa Password). `IF NOT EXISTS` membuatnya aman jika tabel sudah tersedia:

```sql
CREATE TABLE IF NOT EXISTS reset_password (
    id_reset     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user      INT UNSIGNED NOT NULL,
    peran        ENUM('penumpang','driver') NOT NULL,
    token_hash   CHAR(64)     NOT NULL,          -- SHA-256 dari token; token asli tidak disimpan
    kedaluwarsa  DATETIME     NOT NULL,
    terpakai     TINYINT(1)   NOT NULL DEFAULT 0,
    dibuat_pada  DATETIME     NOT NULL,
    CONSTRAINT pk_reset_password PRIMARY KEY (id_reset),
    CONSTRAINT uq_reset_token UNIQUE (token_hash),
    KEY idx_reset_user (id_user, dibuat_pada),
    CONSTRAINT fk_reset_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;
```

Lalu **blok 2** (Chat dan Notifikasi):

```sql
CREATE TABLE IF NOT EXISTS pesan_chat (
    id_pesan      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan    INT UNSIGNED NOT NULL,
    id_pengirim   INT UNSIGNED NOT NULL,          -- users.id_user
    isi           VARCHAR(500) NOT NULL,
    dibaca_pada   DATETIME     NULL,              -- diisi saat penerima membuka obrolan
    dibuat_pada   DATETIME     NOT NULL,
    CONSTRAINT pk_pesan_chat PRIMARY KEY (id_pesan),
    CONSTRAINT fk_chat_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
    CONSTRAINT fk_chat_pengirim FOREIGN KEY (id_pengirim)
        REFERENCES users (id_user) ON DELETE CASCADE,
    INDEX idx_chat_pesanan (id_pesanan, id_pesan)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi (
    id_notifikasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user       INT UNSIGNED NOT NULL,          -- penerima notifikasi
    jenis         VARCHAR(20)  NOT NULL,          -- 'chat' | 'penawaran' | 'status'
    judul         VARCHAR(100) NOT NULL,
    isi           VARCHAR(255) NOT NULL,
    tautan        VARCHAR(150) NULL,              -- alamat relatif, mis. penumpang/pesanan/12
    id_pesanan    INT UNSIGNED NULL,              -- untuk menggabungkan notifikasi chat belum dibaca
    dibaca_pada   DATETIME     NULL,
    dibuat_pada   DATETIME     NOT NULL,
    CONSTRAINT pk_notifikasi PRIMARY KEY (id_notifikasi),
    CONSTRAINT fk_notifikasi_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE,
    INDEX idx_notifikasi_user (id_user, dibaca_pada, id_notifikasi)
) ENGINE=InnoDB;
```

Setelah itu, periksa hasilnya (harus 3 baris):

```sql
SELECT table_name FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name IN ('reset_password', 'pesan_chat', 'notifikasi');
```

Jika blok 2 belum dijalankan, aplikasi tidak error: chat dan notifikasi diam-diam tidak berfungsi dan penyebabnya dicatat di log error PHP. Fitur Lupa Password membutuhkan blok 1.

### Jika ada masalah

- **Tabel `users` atau `pesanan` belum ada** (error `#1146`, atau hasil pemeriksaan pertama kurang dari 2 baris): impor skema asli proyek, yaitu `database/dbAntarku.sql` (phpMyAdmin → tab **Impor** → pilih file → **Kirim**). File ini membuat `users`, `pesanan`, dan semua tabel pendukungnya. Setelah itu jalankan ulang blok 1 dan 2.
- **Belum memilih database** (error `#1046 No database selected`) atau salah database: klik nama database `dbAntarku` di panel kiri phpMyAdmin, lalu jalankan ulang.
- **Tabel sudah ada** (error `#1050`): abaikan, aman. Blok memakai `IF NOT EXISTS` sehingga bisa dijalankan ulang.

| Kode error | Arti |
|---|---|
| `#1046` | Belum ada database yang terpilih |
| `#1146` | Tabel yang dirujuk (`users` atau `pesanan`) belum ada |
| `#1050` | Tabel sudah ada |
| `#1215` | Foreign key gagal dibuat; biasanya tabel `users` atau `pesanan` belum ada atau bukan dari skema asli |

## Cara menguji

Gunakan dua sesi berbeda (satu jendela biasa dan satu Incognito), karena satu browser tidak bisa menyimpan dua sesi login. Akun contoh (password `password123`): penumpang `nadia.putri@example.com`, driver `DR-SBY-0001`.

1. **Lupa Password:** di login penumpang klik **Lupa password?**, isi `nadia.putri@example.com`, klik **Buat tautan reset**, lalu klik **Atur ulang password**. Isi password baru dua kali. Password yang sama dengan lama, kurang dari 8 karakter, atau konfirmasi berbeda harus ditolak. Setelah berhasil, login dengan password baru; memakai tautan yang sama lagi harus ditolak.
2. **Chat:** penumpang membuat pesanan, driver mulai online lalu menerima. Di halaman pesanan klik **Chat**, kirim pesan dari kedua sisi; pesan lawan muncul sendiri dalam beberapa detik. Setelah perjalanan selesai, kolom kirim hilang dan muncul "Obrolan ditutup...".
3. **Notifikasi:** pada sisi lawan bicara, lencana lonceng bertambah dan toast muncul; buka **Notifikasi** untuk melihat daftarnya.
4. **Riwayat:** buka Riwayat penumpang, tekan F12 → tab **Network**, filter `sig`. Permintaan `api/riwayat/sig` harus berstatus **200** tiap 4 detik (sebelumnya 404).

-- =====================================================================
--  DATABASE  : dbAntarku
--  APLIKASI  : ANTARKU - pemesanan mobil dengan negosiasi tarif
--  DBMS      : MySQL 8.0+ / MariaDB 10.5+ (engine InnoDB, utf8mb4)
--  ISI FILE  : 1) struktur tabel  2) view turunan  3) data contoh
--
--  RINGKASAN RELASI
--  users          1 --- 0..1  penumpang          (profil peran penumpang)
--  users          1 --- 0..1  driver             (profil peran driver)
--  penumpang      1 --- N     pesanan
--  driver         1 --- N     kendaraan
--  driver         1 --- N     pesanan            (diisi setelah pesanan diterima)
--  driver         1 --- N     penawaran
--  driver         1 --- N     transaksi_saldo
--  jenis_layanan  1 --- N     pesanan
--  kendaraan      1 --- N     pesanan
--  pesanan        1 --- N     penawaran          (riwayat negosiasi tarif)
--  pesanan        1 --- 0..1  pembayaran
--  pesanan        1 --- N     ulasan             (maks. 2: penumpang dan driver)
--  pesanan        0..1 -- N   transaksi_saldo
--
--  CATATAN
--  - Nominal uang disimpan sebagai bilangan bulat dalam Rupiah.
--  - Rating rata-rata, jumlah perjalanan, pendapatan harian, dan saldo
--    TIDAK disimpan sebagai kolom, tetapi dihitung lewat view di bawah.
--  - Semua akun contoh memakai password: password123
--    Penumpang : nadia.putri@example.com (Nadia), raka.pratama@example.com, dewi.lestari@example.com
--    Driver    : DR-SBY-0001 (Budi, terverifikasi). DR-SBY-0002 (Andi) belum terverifikasi.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS dbAntarku
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE dbAntarku;
SET NAMES utf8mb4;

-- =====================================================================
-- 1. STRUKTUR TABEL
-- =====================================================================

-- ---------------------------------------------------------------------
-- users: akun login semua pengguna (penumpang maupun driver).
-- Penumpang login dengan email/no. telp; driver dengan kode_driver
-- (tabel driver), sehingga password tetap disimpan di sini.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id_user        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nama           VARCHAR(100)  NOT NULL,
    username       VARCHAR(50)   NULL,
    email          VARCHAR(100)  NOT NULL,
    no_telp        VARCHAR(20)   NOT NULL,
    role           ENUM('penumpang','driver','admin') NOT NULL DEFAULT 'penumpang',
    status         ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    status_online  TINYINT(1)    NOT NULL DEFAULT 0,
    terakhir_aktif DATETIME      NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    dibuat_pada    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_users PRIMARY KEY (id_user),
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email   UNIQUE (email),
    CONSTRAINT uq_users_no_telp UNIQUE (no_telp),
    INDEX idx_users_online (status_online, terakhir_aktif)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- penumpang: profil peran penumpang (relasi 1:1 ke users)
-- ---------------------------------------------------------------------
CREATE TABLE penumpang (
    id_penumpang  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user       INT UNSIGNED NOT NULL,
    CONSTRAINT pk_penumpang PRIMARY KEY (id_penumpang),
    CONSTRAINT uq_penumpang_user UNIQUE (id_user),
    CONSTRAINT fk_penumpang_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- driver: profil peran driver (relasi 1:1 ke users).
-- Driver didaftarkan admin, jadi kode_driver (mis. DR-SBY-0001) dibuat admin.
-- ---------------------------------------------------------------------
CREATE TABLE driver (
    id_driver         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user           INT UNSIGNED NOT NULL,
    kode_driver       VARCHAR(20)  NOT NULL,
    status_verifikasi ENUM('menunggu','terverifikasi','ditolak','ditangguhkan')
                      NOT NULL DEFAULT 'menunggu',
    status_online     TINYINT(1)   NOT NULL DEFAULT 0,
    lat_terakhir      DECIMAL(9,6) NULL,
    lng_terakhir      DECIMAL(9,6) NULL,
    diperbarui_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                      ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT pk_driver PRIMARY KEY (id_driver),
    CONSTRAINT uq_driver_user UNIQUE (id_user),
    CONSTRAINT uq_driver_kode UNIQUE (kode_driver),
    CONSTRAINT fk_driver_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- jenis_layanan: tipe layanan (saat ini ANTARKU Car).
-- Rekomendasi tarif pada UI = tarif_dasar + jarak_km x tarif_per_km_min/maks.
-- ---------------------------------------------------------------------
CREATE TABLE jenis_layanan (
    id_layanan         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    nama               VARCHAR(50)      NOT NULL,
    kapasitas          TINYINT UNSIGNED NOT NULL,
    tarif_dasar        INT UNSIGNED     NOT NULL,
    tarif_per_km_min   INT UNSIGNED     NOT NULL,
    tarif_per_km_maks  INT UNSIGNED     NOT NULL,
    aktif              TINYINT(1)       NOT NULL DEFAULT 1,
    CONSTRAINT pk_jenis_layanan PRIMARY KEY (id_layanan),
    CONSTRAINT uq_jenis_layanan_nama UNIQUE (nama),
    CONSTRAINT ck_layanan_tarif CHECK (tarif_per_km_min <= tarif_per_km_maks)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- kendaraan: mobil/kendaraan milik driver
-- ---------------------------------------------------------------------
CREATE TABLE kendaraan (
    id_kendaraan  INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_driver     INT UNSIGNED     NOT NULL,
    id_layanan    INT UNSIGNED     NULL,
    merek_model   VARCHAR(60)      NOT NULL,
    warna         VARCHAR(30)      NOT NULL,
    plat_nomor    VARCHAR(15)      NOT NULL,
    kapasitas     TINYINT UNSIGNED NOT NULL DEFAULT 4,
    aktif         TINYINT(1)       NOT NULL DEFAULT 1,
    CONSTRAINT pk_kendaraan PRIMARY KEY (id_kendaraan),
    CONSTRAINT uq_kendaraan_plat UNIQUE (plat_nomor),
    CONSTRAINT fk_kendaraan_driver FOREIGN KEY (id_driver)
        REFERENCES driver (id_driver) ON DELETE CASCADE,
    CONSTRAINT fk_kendaraan_layanan FOREIGN KEY (id_layanan)
        REFERENCES jenis_layanan (id_layanan) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pesanan: satu perjalanan dari pemesanan sampai selesai/dibatalkan.
-- id_driver, id_kendaraan, harga_disepakati terisi setelah ada kesepakatan.
-- Alur status: mencari_driver -> negosiasi -> diterima -> menuju_jemput
--              -> dalam_perjalanan -> selesai   (atau dibatalkan)
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
    id_pesanan        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_penumpang      INT UNSIGNED  NOT NULL,
    id_driver         INT UNSIGNED  NULL,
    id_kendaraan      INT UNSIGNED  NULL,
    id_layanan        INT UNSIGNED  NOT NULL,
    jemput_nama       VARCHAR(150)  NOT NULL,
    jemput_lat        DECIMAL(9,6)  NOT NULL,
    jemput_lng        DECIMAL(9,6)  NOT NULL,
    tujuan_nama       VARCHAR(150)  NOT NULL,
    tujuan_lat        DECIMAL(9,6)  NOT NULL,
    tujuan_lng        DECIMAL(9,6)  NOT NULL,
    jarak_km          DECIMAL(5,1)  NOT NULL,
    estimasi_menit    SMALLINT UNSIGNED NOT NULL,
    tawaran_awal      INT UNSIGNED  NOT NULL,
    harga_disepakati  INT UNSIGNED  NULL,
    metode_pembayaran ENUM('tunai','non_tunai') NOT NULL DEFAULT 'tunai',
    status            ENUM('mencari_driver','negosiasi','diterima','menuju_jemput',
                           'dalam_perjalanan','selesai','dibatalkan')
                      NOT NULL DEFAULT 'mencari_driver',
    dibatalkan_oleh   ENUM('penumpang','driver','sistem') NULL,
    alasan_batal      VARCHAR(200)  NULL,
    dibuat_pada       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diterima_pada     DATETIME      NULL,
    dijemput_pada     DATETIME      NULL,
    selesai_pada      DATETIME      NULL,
    dicari_sejak      DATETIME      NULL,
    driver_batal      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT pk_pesanan PRIMARY KEY (id_pesanan),
    CONSTRAINT fk_pesanan_penumpang FOREIGN KEY (id_penumpang)
        REFERENCES penumpang (id_penumpang),
    CONSTRAINT fk_pesanan_driver FOREIGN KEY (id_driver)
        REFERENCES driver (id_driver),
    CONSTRAINT fk_pesanan_kendaraan FOREIGN KEY (id_kendaraan)
        REFERENCES kendaraan (id_kendaraan),
    CONSTRAINT fk_pesanan_layanan FOREIGN KEY (id_layanan)
        REFERENCES jenis_layanan (id_layanan),
    CONSTRAINT ck_pesanan_harga CHECK
        (harga_disepakati IS NULL OR harga_disepakati > 0),
    INDEX idx_pesanan_penumpang (id_penumpang, dibuat_pada),
    INDEX idx_pesanan_driver (id_driver, status),
    INDEX idx_pesanan_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- notifikasi: pemberitahuan untuk pengguna terkait chat atau status pesanan.
-- ---------------------------------------------------------------------
CREATE TABLE notifikasi (
    id_notifikasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user       INT UNSIGNED NOT NULL,
    jenis         VARCHAR(20) NOT NULL,
    judul         VARCHAR(100) NOT NULL,
    isi           VARCHAR(255) NOT NULL,
    tautan        VARCHAR(150) NULL,
    id_pesanan    INT UNSIGNED NULL,
    dibaca_pada   DATETIME NULL,
    dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_notifikasi PRIMARY KEY (id_notifikasi),
    CONSTRAINT fk_notifikasi_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_notifikasi_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,

    INDEX idx_notifikasi_user (id_user, dibaca_pada, id_notifikasi)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pesan_chat: pesan antara penumpang dan driver dalam satu pesanan.
-- ---------------------------------------------------------------------
CREATE TABLE pesan_chat (
    id_pesan      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan    INT UNSIGNED NOT NULL,
    id_pengirim   INT UNSIGNED NOT NULL,
    isi           VARCHAR(500) NOT NULL,
    dibaca_pada   DATETIME NULL,
    dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_pesan_chat PRIMARY KEY (id_pesan),
    CONSTRAINT fk_chat_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
    CONSTRAINT fk_chat_pengirim FOREIGN KEY (id_pengirim)
        REFERENCES users (id_user) ON DELETE CASCADE,

    INDEX idx_chat_pesanan (id_pesanan, id_pesan)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- reset_password: token sementara untuk proses lupa/reset password.
-- ---------------------------------------------------------------------
CREATE TABLE reset_password (
    id_reset     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user      INT UNSIGNED NOT NULL,
    peran        ENUM('penumpang','driver') NOT NULL,
    token_hash   CHAR(64) NOT NULL,
    kedaluwarsa  DATETIME NOT NULL,
    terpakai     TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_reset_password PRIMARY KEY (id_reset),
    CONSTRAINT uq_reset_token UNIQUE (token_hash),
    CONSTRAINT fk_reset_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE CASCADE,

    INDEX idx_reset_user (id_user, dibuat_pada)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- penawaran: riwayat negosiasi tarif antara penumpang dan driver.
-- pengaju = 'driver'    -> driver mengajukan/menawar balik harga
-- pengaju = 'penumpang' -> penumpang mengajukan harga (termasuk tawaran awal
--                          yang langsung diterima driver)
-- Satu baris untuk setiap tawaran; id_driver = driver yang sedang bernegosiasi.
-- ---------------------------------------------------------------------
CREATE TABLE penawaran (
    id_penawaran  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan    INT UNSIGNED NOT NULL,
    id_driver     INT UNSIGNED NOT NULL,
    pengaju       ENUM('penumpang','driver') NOT NULL,
    nominal       INT UNSIGNED NOT NULL,
    status        ENUM('menunggu','diterima','ditolak','digantikan','kedaluwarsa')
                  NOT NULL DEFAULT 'menunggu',
    dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_penawaran PRIMARY KEY (id_penawaran),
    CONSTRAINT fk_penawaran_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
    CONSTRAINT fk_penawaran_driver FOREIGN KEY (id_driver)
        REFERENCES driver (id_driver),
    CONSTRAINT ck_penawaran_nominal CHECK (nominal > 0),
    INDEX idx_penawaran_pesanan (id_pesanan, dibuat_pada)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pembayaran: satu pembayaran untuk satu pesanan (relasi 1:1)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
    id_pembayaran  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan     INT UNSIGNED NOT NULL,
    metode         ENUM('tunai','non_tunai') NOT NULL,
    jumlah         INT UNSIGNED NOT NULL,
    status         ENUM('menunggu','berhasil','gagal') NOT NULL DEFAULT 'menunggu',
    dibayar_pada   DATETIME     NULL,
    CONSTRAINT pk_pembayaran PRIMARY KEY (id_pembayaran),
    CONSTRAINT uq_pembayaran_pesanan UNIQUE (id_pesanan),
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ulasan: penilaian bintang 1-5. Penumpang menilai driver dan sebaliknya,
-- sehingga pemberi dan penerima sama-sama merujuk ke users.
-- ---------------------------------------------------------------------
CREATE TABLE ulasan (
    id_ulasan     INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_pesanan    INT UNSIGNED     NOT NULL,
    id_pemberi    INT UNSIGNED     NOT NULL,
    id_penerima   INT UNSIGNED     NOT NULL,
    skor          TINYINT UNSIGNED NOT NULL,
    komentar      VARCHAR(255)     NULL,
    dibuat_pada   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_ulasan PRIMARY KEY (id_ulasan),
    CONSTRAINT uq_ulasan_pemberi UNIQUE (id_pesanan, id_pemberi),
    CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan),
    CONSTRAINT fk_ulasan_pemberi FOREIGN KEY (id_pemberi)
        REFERENCES users (id_user),
    CONSTRAINT fk_ulasan_penerima FOREIGN KEY (id_penerima)
        REFERENCES users (id_user),
    CONSTRAINT ck_ulasan_skor CHECK (skor BETWEEN 1 AND 5),
    CONSTRAINT ck_ulasan_beda CHECK (id_pemberi <> id_penerima)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- transaksi_saldo: mutasi saldo driver (tab "Saldo").
-- pendapatan menambah saldo; komisi dan penarikan mengurangi saldo.
-- Aturan komisi di data contoh (10%) hanya asumsi, sesuaikan kebijakan bisnis.
-- ---------------------------------------------------------------------
CREATE TABLE transaksi_saldo (
    id_transaksi  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_driver     INT UNSIGNED NOT NULL,
    id_pesanan    INT UNSIGNED NULL,
    jenis         ENUM('pendapatan','komisi','penarikan') NOT NULL,
    jumlah        INT UNSIGNED NOT NULL,
    dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_transaksi_saldo PRIMARY KEY (id_transaksi),
    CONSTRAINT fk_saldo_driver FOREIGN KEY (id_driver)
        REFERENCES driver (id_driver),
    CONSTRAINT fk_saldo_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan),
    CONSTRAINT ck_saldo_jumlah CHECK (jumlah > 0),
    INDEX idx_saldo_driver (id_driver, dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE percobaan_login (
    id_percobaan  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kunci         CHAR(64)        NOT NULL,
    tipe          ENUM('akun','ip') NOT NULL DEFAULT 'akun',
    peran         VARCHAR(20)     NULL,
    identitas     VARCHAR(120)    NULL,
    ip_address    VARCHAR(45)     NULL,
    status        ENUM('gagal','berhasil') NOT NULL DEFAULT 'gagal',
    aktif_limiter TINYINT(1)      NOT NULL DEFAULT 1,
    dibuat_pada   DATETIME        NOT NULL,
    CONSTRAINT pk_percobaan_login PRIMARY KEY (id_percobaan),
    INDEX idx_percobaan_kunci_waktu (kunci, dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE aktivitas_admin (
    id_aktivitas  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_admin      INT UNSIGNED    NOT NULL,
    aksi          VARCHAR(80)     NOT NULL,
    target        VARCHAR(120)    NULL,
    detail        VARCHAR(255)    NULL,
    ip_address    VARCHAR(45)     NULL,
    dibuat_pada   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_aktivitas_admin PRIMARY KEY (id_aktivitas),
    CONSTRAINT fk_aktivitas_admin_user FOREIGN KEY (id_admin)
        REFERENCES users (id_user) ON DELETE CASCADE,
    INDEX idx_aktivitas_waktu (dibuat_pada),
    INDEX idx_aktivitas_admin (id_admin, dibuat_pada)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. VIEW (nilai turunan yang tampil di UI)
-- =====================================================================

-- Rating rata-rata dan jumlah ulasan per pengguna (bintang di profil)
CREATE OR REPLACE VIEW v_rating_pengguna AS
SELECT id_penerima AS id_user,
       ROUND(AVG(skor), 1) AS rating_rata,
       COUNT(*)            AS jumlah_ulasan
FROM ulasan
GROUP BY id_penerima;

-- Pendapatan dan jumlah perjalanan selesai per driver per hari
-- ("Pendapatan hari ini" di dashboard driver)
CREATE OR REPLACE VIEW v_pendapatan_driver_harian AS
SELECT id_driver,
       DATE(selesai_pada)    AS tanggal,
       COUNT(*)              AS jumlah_perjalanan,
       SUM(harga_disepakati) AS total_pendapatan
FROM pesanan
WHERE status = 'selesai'
GROUP BY id_driver, DATE(selesai_pada);

-- Saldo driver = pendapatan - komisi - penarikan
CREATE OR REPLACE VIEW v_saldo_driver AS
SELECT id_driver,
       SUM(CASE WHEN jenis = 'pendapatan' THEN jumlah ELSE -jumlah END) AS saldo
FROM transaksi_saldo
GROUP BY id_driver;

-- Jumlah perjalanan selesai per penumpang per bulan
-- ("Perjalanan bulan ini" di riwayat penumpang)
CREATE OR REPLACE VIEW v_perjalanan_penumpang_bulanan AS
SELECT id_penumpang,
       DATE_FORMAT(dibuat_pada, '%Y-%m') AS bulan,
       COUNT(*)                          AS jumlah_perjalanan
FROM pesanan
WHERE status = 'selesai'
GROUP BY id_penumpang, DATE_FORMAT(dibuat_pada, '%Y-%m');

-- =====================================================================
-- 3. DATA CONTOH (disesuaikan dengan nama dan angka pada UI)
-- Urutan insert mengikuti ketergantungan foreign key.
-- =====================================================================

INSERT INTO users (id_user, nama, username, email, no_telp, role, status, password_hash, dibuat_pada) VALUES
(1, 'Nadia Putri',           NULL,    'nadia.putri@example.com',   '081234567801', 'penumpang', 'aktif', '$2y$10$3jeGDx4IBd9mk3kGp55fYevEvYnwCBlsOBW3gHSBChv7wlSBUzAn6', '2026-09-01 08:00:00'),
(2, 'Budi Santoso',          NULL,    'budi.santoso@example.com',  '081234567802', 'driver',    'aktif', '$2y$10$3jeGDx4IBd9mk3kGp55fYevEvYnwCBlsOBW3gHSBChv7wlSBUzAn6', '2026-08-15 09:00:00'),
(3, 'Raka Pratama',          NULL,    'raka.pratama@example.com',  '081234567803', 'penumpang', 'aktif', '$2y$10$3jeGDx4IBd9mk3kGp55fYevEvYnwCBlsOBW3gHSBChv7wlSBUzAn6', '2026-09-10 10:00:00'),
(4, 'Dewi Lestari',          NULL,    'dewi.lestari@example.com',  '081234567804', 'penumpang', 'aktif', '$2y$10$3jeGDx4IBd9mk3kGp55fYevEvYnwCBlsOBW3gHSBChv7wlSBUzAn6', '2026-09-12 11:00:00'),
(5, 'Andi Wijaya',           NULL,    'andi.wijaya@example.com',   '081234567805', 'driver',    'nonaktif', '$2y$10$3jeGDx4IBd9mk3kGp55fYevEvYnwCBlsOBW3gHSBChv7wlSBUzAn6', '2026-11-20 13:00:00'),
(6, 'Administrator ANTARKU', 'admin', 'admin@antarku.test',        '081100000001', 'admin',     'aktif', '$2y$10$i3X.ltrcve911BCz4.2bm.F4sDRm5wUf1JCCdwGmHKtLj3LbAxawW', '2026-11-01 08:00:00');

INSERT INTO penumpang (id_penumpang, id_user) VALUES
(1, 1),  -- Nadia Putri
(2, 3),  -- Raka Pratama
(3, 4);  -- Dewi Lestari

INSERT INTO driver (id_driver, id_user, kode_driver, status_verifikasi, status_online, lat_terakhir, lng_terakhir) VALUES
(1, 2, 'DR-SBY-0001', 'terverifikasi', 1, -6.242000, 106.798000),  -- Budi Santoso
(2, 5, 'DR-SBY-0002', 'menunggu',      0, NULL,      NULL);        -- Andi Wijaya

INSERT INTO jenis_layanan (id_layanan, nama, kapasitas, tarif_dasar, tarif_per_km_min, tarif_per_km_maks) VALUES
(1, 'ANTARKU Car', 4, 5000, 3200, 4200);  -- 8,4 km -> sekitar Rp32.000 - Rp40.000

INSERT INTO kendaraan (id_kendaraan, id_driver, id_layanan, merek_model, warna, plat_nomor, kapasitas, aktif) VALUES
(1, 1, 1, 'Toyota Avanza', 'Putih', 'B 1234 SJK', 4, 1),
(2, 2, 1, 'Daihatsu Xenia', 'Hitam', 'L 5678 AB',  4, 1);

INSERT INTO pesanan
(id_pesanan, id_penumpang, id_driver, id_kendaraan, id_layanan,
 jemput_nama, jemput_lat, jemput_lng, tujuan_nama, tujuan_lat, tujuan_lng,
 jarak_km, estimasi_menit, tawaran_awal, harga_disepakati, metode_pembayaran,
 status, dibatalkan_oleh, alasan_batal,
 dibuat_pada, diterima_pada, dijemput_pada, selesai_pada) VALUES
-- 1. Nadia, hari ini: tawar 32.000 -> driver 38.000 -> sepakat 35.000
(1, 1, 1, 1, 1, 'Stasiun MRT Blok M', -6.244200, 106.799000, 'Grand Indonesia', -6.195500, 106.821300,
 8.4, 25, 32000, 35000, 'tunai', 'selesai', NULL, NULL,
 '2026-11-24 10:10:00', '2026-11-24 10:13:00', '2026-11-24 10:17:00', '2026-11-24 10:42:00'),
-- 2. Nadia, 10 Nov: rute sama, pola negosiasi sama
(2, 1, 1, 1, 1, 'Stasiun MRT Blok M', -6.244200, 106.799000, 'Grand Indonesia', -6.195500, 106.821300,
 8.4, 25, 32000, 35000, 'tunai', 'selesai', NULL, NULL,
 '2026-11-10 16:48:00', '2026-11-10 16:52:00', '2026-11-10 16:56:00', '2026-11-10 17:20:00'),
-- 3. Nadia, 9 Nov: dibatalkan penumpang sebelum ada driver (tidak dikenakan biaya)
(3, 1, NULL, NULL, 1, 'Stasiun MRT Blok M', -6.244200, 106.799000, 'Grand Indonesia', -6.195500, 106.821300,
 8.4, 25, 32000, NULL, 'tunai', 'dibatalkan', 'penumpang', 'Terlalu lama menunggu driver',
 '2026-11-09 08:10:00', NULL, NULL, NULL),
-- 4. Raka, hari ini: tawar 40.000 -> driver 42.000 -> diterima (non-tunai)
(4, 2, 1, 1, 1, 'Senayan', -6.226800, 106.797200, 'Kuningan City', -6.224300, 106.830200,
 6.5, 20, 40000, 42000, 'non_tunai', 'selesai', NULL, NULL,
 '2026-11-24 09:05:00', '2026-11-24 09:08:00', '2026-11-24 09:12:00', '2026-11-24 09:28:00'),
-- 5. Dewi, hari ini: tawaran awal 28.000 langsung diterima driver
(5, 3, 1, 1, 1, 'Senayan', -6.226800, 106.797200, 'Kuningan City', -6.224300, 106.830200,
 6.5, 20, 28000, 28000, 'tunai', 'selesai', NULL, NULL,
 '2026-11-24 08:55:00', '2026-11-24 08:57:00', '2026-11-24 09:00:00', '2026-11-24 09:16:00');

INSERT INTO penawaran (id_penawaran, id_pesanan, id_driver, pengaju, nominal, status, dibuat_pada) VALUES
-- pesanan 1: driver menjawab 38.000, penumpang menawar balik 35.000, driver sepakat
(1, 1, 1, 'driver',    38000, 'digantikan', '2026-11-24 10:11:00'),
(2, 1, 1, 'penumpang', 35000, 'diterima',   '2026-11-24 10:12:00'),
-- pesanan 2
(3, 2, 1, 'driver',    38000, 'digantikan', '2026-11-10 16:49:00'),
(4, 2, 1, 'penumpang', 35000, 'diterima',   '2026-11-10 16:51:00'),
-- pesanan 4: driver menawar 42.000, penumpang menerima
(5, 4, 1, 'driver',    42000, 'diterima',   '2026-11-24 09:07:00'),
-- pesanan 5: tawaran awal penumpang langsung diterima driver
(6, 5, 1, 'penumpang', 28000, 'diterima',   '2026-11-24 08:57:00');

INSERT INTO pembayaran (id_pembayaran, id_pesanan, metode, jumlah, status, dibayar_pada) VALUES
(1, 1, 'tunai',     35000, 'berhasil', '2026-11-24 10:42:00'),
(2, 2, 'tunai',     35000, 'berhasil', '2026-11-10 17:20:00'),
(3, 4, 'non_tunai', 42000, 'berhasil', '2026-11-24 09:28:00'),
(4, 5, 'tunai',     28000, 'berhasil', '2026-11-24 09:16:00');

INSERT INTO ulasan (id_ulasan, id_pesanan, id_pemberi, id_penerima, skor, komentar, dibuat_pada) VALUES
(1, 1, 1, 2, 5, 'Ramah dan tepat waktu', '2026-11-24 10:45:00'),  -- Nadia menilai Budi
(2, 1, 2, 1, 5, NULL,                    '2026-11-24 10:46:00'),  -- Budi menilai Nadia
(3, 2, 1, 2, 5, NULL,                    '2026-11-10 17:25:00'),
(4, 4, 3, 2, 4, 'Perjalanan nyaman',     '2026-11-24 09:30:00');

INSERT INTO transaksi_saldo (id_transaksi, id_driver, id_pesanan, jenis, jumlah, dibuat_pada) VALUES
(1,  1, 2,    'pendapatan', 35000,  '2026-11-10 17:20:00'),
(2,  1, 2,    'komisi',      3500,  '2026-11-10 17:20:00'),
(3,  1, NULL, 'penarikan',  25000,  '2026-11-12 09:00:00'),
(4,  1, 5,    'pendapatan', 28000,  '2026-11-24 09:16:00'),
(5,  1, 5,    'komisi',      2800,  '2026-11-24 09:16:00'),
(6,  1, 4,    'pendapatan', 42000,  '2026-11-24 09:28:00'),
(7,  1, 4,    'komisi',      4200,  '2026-11-24 09:28:00'),
(8,  1, 1,    'pendapatan', 35000,  '2026-11-24 10:42:00'),
(9,  1, 1,    'komisi',      3500,  '2026-11-24 10:42:00');

-- =====================================================================
-- 4. CONTOH QUERY UNTUK MENGUJI
-- =====================================================================
-- Riwayat perjalanan Nadia (layar Riwayat penumpang):
--   SELECT p.dibuat_pada, p.jemput_nama, p.tujuan_nama,
--          COALESCE(p.harga_disepakati, 0) AS harga, p.status
--   FROM pesanan p JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
--   WHERE pn.id_user = 1 ORDER BY p.dibuat_pada DESC;
--
-- Riwayat negosiasi satu pesanan:
--   SELECT pengaju, nominal, status, dibuat_pada
--   FROM penawaran WHERE id_pesanan = 1 ORDER BY dibuat_pada;
--
-- Pendapatan harian driver, rating, dan saldo:
--   SELECT * FROM v_pendapatan_driver_harian WHERE id_driver = 1;
--   SELECT * FROM v_rating_pengguna WHERE id_user = 2;
--   SELECT * FROM v_saldo_driver WHERE id_driver = 1;

-- =====================================================================
--  MIGRASI ADMIN DASHBOARD ANTARKU
--  Kompatibel dengan database dbantarku yang sudah ada.
-- =====================================================================
USE dbantarku;
SET NAMES utf8mb4;

-- 1. Penambahan kolom pada tabel users (username, role, status akun)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS username VARCHAR(50) NULL AFTER nama,
    ADD COLUMN IF NOT EXISTS role ENUM('penumpang','driver','admin') NOT NULL DEFAULT 'penumpang' AFTER no_telp,
    ADD COLUMN IF NOT EXISTS status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif' AFTER role;

ALTER TABLE users
    ADD UNIQUE INDEX IF NOT EXISTS uq_users_username (username);

-- Sinkronisasi role pengguna existing berdasarkan tabel profil
UPDATE users u INNER JOIN driver d ON d.id_user = u.id_user SET u.role = 'driver' WHERE u.role <> 'admin';
UPDATE users u INNER JOIN penumpang p ON p.id_user = u.id_user SET u.role = 'penumpang' WHERE u.role <> 'admin';

-- Akun admin default (password: admin123, di-hash dengan bcrypt)
INSERT INTO users (nama, username, email, no_telp, role, status, password_hash, dibuat_pada)
SELECT 'Administrator ANTARKU', 'admin', 'admin@antarku.test', '081100000001', 'admin', 'aktif',
       '$2y$10$i3X.ltrcve911BCz4.2bm.F4sDRm5wUf1JCCdwGmHKtLj3LbAxawW', NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role = 'admin');

-- 2. Penambahan kolom aktif pada jenis_layanan
ALTER TABLE jenis_layanan
    ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1 AFTER tarif_per_km_maks;

-- 3. Penambahan metadata audit pada percobaan_login (kompatibel dengan data lama)
ALTER TABLE percobaan_login
    ADD COLUMN IF NOT EXISTS tipe ENUM('akun','ip') NOT NULL DEFAULT 'akun' AFTER kunci,
    ADD COLUMN IF NOT EXISTS peran VARCHAR(20) NULL AFTER tipe,
    ADD COLUMN IF NOT EXISTS identitas VARCHAR(120) NULL AFTER peran,
    ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL AFTER identitas,
    ADD COLUMN IF NOT EXISTS status ENUM('gagal','berhasil') NOT NULL DEFAULT 'gagal' AFTER ip_address,
    ADD COLUMN IF NOT EXISTS aktif_limiter TINYINT(1) NOT NULL DEFAULT 1 AFTER status;

-- 4. Tabel aktivitas_admin untuk mencatat aksi penting admin
CREATE TABLE IF NOT EXISTS aktivitas_admin (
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

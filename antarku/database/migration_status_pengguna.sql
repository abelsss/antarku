-- =====================================================================
--  MIGRASI PEMISAHAN STATUS AKUN DAN STATUS ONLINE/OFFLINE PENGGUNA
--  Menambahkan kolom aktivitas online/offline tersendiri pada tabel users.
-- =====================================================================
USE dbantarku;
SET NAMES utf8mb4;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS status_online TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN IF NOT EXISTS terakhir_aktif DATETIME NULL AFTER status_online;

ALTER TABLE users
    ADD INDEX IF NOT EXISTS idx_users_online (status_online, terakhir_aktif);

-- Driver yang belum disetujui verifikasinya harus berstatus akun nonaktif (Tidak Aktif)
UPDATE users u
INNER JOIN driver d ON d.id_user = u.id_user
SET u.status = 'nonaktif'
WHERE d.status_verifikasi <> 'terverifikasi';

-- =====================================================================
--  MIGRASI PENDAFTARAN DRIVER ANTARKU
--  Menambahkan relasi jenis layanan pada tabel kendaraan agar setiap
--  kendaraan/driver terhubung dengan layanan ANTARKU yang dipilih.
-- =====================================================================
USE dbantarku;
SET NAMES utf8mb4;

ALTER TABLE kendaraan
    ADD COLUMN IF NOT EXISTS id_layanan INT UNSIGNED NULL AFTER id_driver;

ALTER TABLE kendaraan
    ADD INDEX IF NOT EXISTS idx_kendaraan_layanan (id_layanan);

ALTER TABLE kendaraan
    ADD CONSTRAINT fk_kendaraan_layanan
        FOREIGN KEY (id_layanan) REFERENCES jenis_layanan (id_layanan)
        ON DELETE SET NULL;

-- Backfill kendaraan lama agar terhubung ke layanan yang paling sesuai
UPDATE kendaraan k
SET k.id_layanan = COALESCE(
    (SELECT jl.id_layanan
     FROM jenis_layanan jl
     WHERE jl.aktif = 1
     ORDER BY ABS(CAST(jl.kapasitas AS SIGNED) - CAST(k.kapasitas AS SIGNED)) ASC, jl.id_layanan ASC
     LIMIT 1),
    (SELECT jl2.id_layanan FROM jenis_layanan jl2 ORDER BY jl2.id_layanan ASC LIMIT 1)
)
WHERE k.id_layanan IS NULL;

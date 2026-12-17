-- Struktur dasar Midtrans. Jalankan sebelum migration_pembayaran_deal.sql.
-- Pilih database ANTARKU di phpMyAdmin sebelum menjalankan file ini.

ALTER TABLE `pembayaran`
    ADD COLUMN IF NOT EXISTS `komisi_jumlah`
        INT UNSIGNED NOT NULL DEFAULT 0 AFTER `dibayar_pada`;

CREATE TABLE IF NOT EXISTS `pembayaran_gateway` (
    `id_gateway` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_pesanan` INT UNSIGNED NOT NULL,
    `order_id` VARCHAR(50) NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL,
    `tautan` TEXT NOT NULL,
    `status_gateway` VARCHAR(30) NOT NULL DEFAULT 'pending',
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_gateway`),
    UNIQUE KEY `uq_gateway_order` (`order_id`),
    KEY `idx_gateway_pesanan` (`id_pesanan`),
    CONSTRAINT `fk_gateway_pesanan`
        FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

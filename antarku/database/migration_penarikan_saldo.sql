-- Pengajuan penarikan driver. Jalankan setelah tabel driver,
-- users, dan transaksi_saldo tersedia.

CREATE TABLE IF NOT EXISTS `penarikan_saldo` (
    `id_penarikan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_driver` INT UNSIGNED NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL,
    `tujuan` VARCHAR(160) NOT NULL,
    `status` ENUM('menunggu', 'selesai', 'ditolak') NOT NULL DEFAULT 'menunggu',
    `id_admin` INT UNSIGNED NULL,
    `id_transaksi` INT UNSIGNED NULL,
    `referensi` VARCHAR(80) NULL,
    `alasan_tolak` VARCHAR(255) NULL,
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `diproses_pada` DATETIME NULL,

    PRIMARY KEY (`id_penarikan`),
    UNIQUE KEY `uq_penarikan_mutasi` (`id_transaksi`),
    KEY `idx_penarikan_driver_status` (`id_driver`, `status`),
    KEY `idx_penarikan_status` (`status`, `id_penarikan`),
    KEY `fk_penarikan_admin` (`id_admin`),

    CONSTRAINT `ck_penarikan_jumlah` CHECK (`jumlah` > 0),
    CONSTRAINT `fk_penarikan_admin`
        FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`),
    CONSTRAINT `fk_penarikan_driver`
        FOREIGN KEY (`id_driver`) REFERENCES `driver` (`id_driver`),
    CONSTRAINT `fk_penarikan_mutasi`
        FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi_saldo` (`id_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

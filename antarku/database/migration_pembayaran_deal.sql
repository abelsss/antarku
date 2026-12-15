ALTER TABLE pembayaran
    ADD COLUMN batas_bayar DATETIME NULL,
    ADD COLUMN gateway_lunas VARCHAR(50) NULL,
    ADD COLUMN saldo_dicatat TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN setuju_pada DATETIME NULL;

-- Hindari pencatatan ulang saldo dari transaksi lama.
UPDATE pembayaran b
SET b.saldo_dicatat = 1
WHERE EXISTS (
    SELECT 1
    FROM transaksi_saldo t
    WHERE t.id_pesanan = b.id_pesanan
      AND t.jenis IN ('pendapatan', 'komisi')
);

ALTER TABLE pembayaran_gateway
    ADD COLUMN snap_token VARCHAR(100) NULL,
    ADD COLUMN terbayar TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN diperiksa_pada DATETIME NULL;

CREATE TABLE pengembalian_dana (
    id_refund BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_gateway BIGINT UNSIGNED NOT NULL,
    id_pesanan INT UNSIGNED NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    alasan VARCHAR(255) NOT NULL,
    tujuan VARCHAR(255) NULL,
    status ENUM('diajukan','selesai') NOT NULL DEFAULT 'diajukan',
    referensi VARCHAR(100) NULL,
    id_admin INT UNSIGNED NULL,
    selesai_pada DATETIME NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_refund),
    UNIQUE KEY uq_refund_gateway (id_gateway),

    FOREIGN KEY (id_gateway)
        REFERENCES pembayaran_gateway(id_gateway),

    FOREIGN KEY (id_pesanan)
        REFERENCES pesanan(id_pesanan),

    FOREIGN KEY (id_admin)
        REFERENCES users(id_user)
) ENGINE=InnoDB;
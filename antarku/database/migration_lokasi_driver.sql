-- Waktu pembaruan koordinat driver untuk fitur pelacakan.

ALTER TABLE `driver`
    ADD COLUMN IF NOT EXISTS `posisi_diperbarui_pada`
        DATETIME NULL DEFAULT NULL AFTER `diperbarui_pada`;

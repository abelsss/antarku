<?php
class Layanan extends Model {
    public function utama(): ?array {
        return $this->one("SELECT * FROM jenis_layanan WHERE aktif = 1 ORDER BY id_layanan LIMIT 1");
    }
}

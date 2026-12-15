<?php
class Layanan extends Model {
    public function utama(): ?array {
        return $this->one("SELECT * FROM jenis_layanan WHERE aktif = 1 ORDER BY id_layanan LIMIT 1");
    }
    public function semuaAktif(): array {
        return $this->all("SELECT * FROM jenis_layanan WHERE aktif = 1 ORDER BY id_layanan ASC");
    }
    public function findAktif(int $id): ?array {
        return $this->one("SELECT * FROM jenis_layanan WHERE id_layanan = ? AND aktif = 1 LIMIT 1", [$id]);
    }
}

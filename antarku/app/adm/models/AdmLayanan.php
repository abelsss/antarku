<?php
class AdmLayanan extends Model {
    public function semua(): array {
        return $this->all(
            "SELECT l.*, (SELECT COUNT(*) FROM pesanan p WHERE p.id_layanan = l.id_layanan) AS total_pesanan
             FROM jenis_layanan l ORDER BY l.id_layanan ASC"
        );
    }

    public function find(int $id): ?array {
        return $this->one("SELECT * FROM jenis_layanan WHERE id_layanan = ?", [$id]);
    }

    public function namaAda(string $nama, ?int $kecualiId = null): bool {
        if ($kecualiId !== null) {
            return (bool)$this->val("SELECT COUNT(*) FROM jenis_layanan WHERE nama = ? AND id_layanan <> ?", [$nama, $kecualiId]);
        }
        return (bool)$this->val("SELECT COUNT(*) FROM jenis_layanan WHERE nama = ?", [$nama]);
    }

    public function tambah(array $d): int {
        return $this->insert(
            "INSERT INTO jenis_layanan (nama, kapasitas, tarif_dasar, tarif_per_km_min, tarif_per_km_maks, aktif) VALUES (?, ?, ?, ?, ?, ?)",
            [$d['nama'], $d['kapasitas'], $d['tarif_dasar'], $d['tarif_per_km_min'], $d['tarif_per_km_maks'], $d['aktif']]
        );
    }

    public function ubah(int $id, array $d): void {
        $this->run(
            "UPDATE jenis_layanan SET nama = ?, kapasitas = ?, tarif_dasar = ?, tarif_per_km_min = ?, tarif_per_km_maks = ? WHERE id_layanan = ?",
            [$d['nama'], $d['kapasitas'], $d['tarif_dasar'], $d['tarif_per_km_min'], $d['tarif_per_km_maks'], $id]
        );
    }

    public function setAktif(int $id, bool $aktif): void {
        $this->run("UPDATE jenis_layanan SET aktif = ? WHERE id_layanan = ?", [(int)$aktif, $id]);
    }
}

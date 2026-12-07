<?php
class Driver extends Model {
    public function find(int $id): ?array {
        return $this->one("SELECT * FROM driver WHERE id_driver = ?", [$id]);
    }
    public function profil(int $id): ?array {
        return $this->one("SELECT d.id_driver, d.id_user, d.kode_driver, d.status_online, d.lat_terakhir, d.lng_terakhir,
            u.nama, u.no_telp,
            (SELECT rating_rata FROM v_rating_pengguna r WHERE r.id_user = d.id_user) AS rating,
            (SELECT COUNT(*) FROM pesanan p WHERE p.id_driver = d.id_driver AND p.status = 'selesai') AS total,
            k.id_kendaraan, k.merek_model, k.warna, k.plat_nomor
            FROM driver d JOIN users u ON u.id_user = d.id_user
            LEFT JOIN kendaraan k ON k.id_kendaraan = (SELECT id_kendaraan FROM kendaraan
                WHERE id_driver = d.id_driver AND aktif = 1 ORDER BY id_kendaraan LIMIT 1)
            WHERE d.id_driver = ?", [$id]);
    }
    public function setOnline(int $id, bool $online, ?float $lat, ?float $lng): void {
        if ($lat !== null && $lng !== null) {
            $this->run("UPDATE driver SET status_online = ?, lat_terakhir = ?, lng_terakhir = ? WHERE id_driver = ?",
                [(int)$online, $lat, $lng, $id]);
        } else {
            $this->run("UPDATE driver SET status_online = ? WHERE id_driver = ?", [(int)$online, $id]);
        }
    }
    public function setPosisi(
    int $id,
    float $lat,
    float $lng
): void {
    $this->run(
        "UPDATE driver
         SET lat_terakhir = ?,
             lng_terakhir = ?,
             posisi_diperbarui_pada = NOW()
         WHERE id_driver = ?",
        [$lat, $lng, $id]
    );
}

public function posisiTerakhir(int $id): ?array
{
    return $this->one(
        "SELECT
            lat_terakhir,
            lng_terakhir,
            TIMESTAMPDIFF(
                SECOND,
                posisi_diperbarui_pada,
                NOW()
            ) AS usia_detik
         FROM driver
         WHERE id_driver = ?",
        [$id]
    );
}
}
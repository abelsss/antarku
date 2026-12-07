<?php
class Pesanan extends Model {
    const AKTIF = ['mencari_driver', 'negosiasi', 'menuju_jemput', 'dalam_perjalanan'];

    public function buat(array $d): int {
        return $this->insert("INSERT INTO pesanan (id_penumpang, id_layanan, jemput_nama, jemput_lat, jemput_lng,
            tujuan_nama, tujuan_lat, tujuan_lng, jarak_km, estimasi_menit, tawaran_awal, metode_pembayaran, status, dibuat_pada)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'mencari_driver', ?)", [
            $d['id_penumpang'], $d['id_layanan'], $d['jemput_nama'], $d['jemput_lat'], $d['jemput_lng'],
            $d['tujuan_nama'], $d['tujuan_lat'], $d['tujuan_lng'], $d['jarak_km'], $d['estimasi_menit'],
            $d['tawaran_awal'], $d['metode_pembayaran'], date('Y-m-d H:i:s')]);
    }

    public function detail(int $id): ?array {
        return $this->one("SELECT p.*, pn.id_user AS user_penumpang, up.nama AS nama_penumpang, up.no_telp AS telp_penumpang,
            d.id_user AS user_driver, ud.nama AS nama_driver, ud.no_telp AS telp_driver,
            d.lat_terakhir AS driver_lat, d.lng_terakhir AS driver_lng,
            k.merek_model, k.warna, k.plat_nomor, l.nama AS nama_layanan, l.kapasitas AS kapasitas_layanan
            FROM pesanan p
            JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
            JOIN users up ON up.id_user = pn.id_user
            JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
            LEFT JOIN driver d ON d.id_driver = p.id_driver
            LEFT JOIN users ud ON ud.id_user = d.id_user
            LEFT JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
            WHERE p.id_pesanan = ?", [$id]);
    }

    public function aktifPenumpang(int $idPenumpang): ?array {
        $this->kedaluwarsa();
        return $this->one("SELECT * FROM pesanan WHERE id_penumpang = ? AND status IN ('mencari_driver','negosiasi','menuju_jemput','dalam_perjalanan')
            ORDER BY id_pesanan DESC LIMIT 1", [$idPenumpang]);
    }
    public function aktifDriver(int $idDriver): ?array {
        return $this->one("SELECT * FROM pesanan WHERE id_driver = ? AND status IN ('menuju_jemput','dalam_perjalanan')
            ORDER BY id_pesanan DESC LIMIT 1", [$idDriver]);
    }
    public function tujuanTerakhir(int $idPenumpang, int $n = 3): array {
        $n = max(1, $n);
        return $this->all("SELECT tujuan_nama, tujuan_lat, tujuan_lng, MAX(dibuat_pada) AS terakhir FROM pesanan
            WHERE id_penumpang = ? GROUP BY tujuan_nama, tujuan_lat, tujuan_lng ORDER BY terakhir DESC LIMIT $n", [$idPenumpang]);
    }

    // Pesanan yang belum punya driver (dilihat oleh driver)
    public function terbuka(int $limit = 20): array {
        $this->kedaluwarsa();
        $limit = max(1, $limit);
        return $this->all("SELECT p.*, up.nama AS nama_penumpang,
            (SELECT rating_rata FROM v_rating_pengguna r WHERE r.id_user = pn.id_user) AS rating,
            (SELECT COUNT(*) FROM pesanan x WHERE x.id_penumpang = p.id_penumpang AND x.status = 'selesai') AS total
            FROM pesanan p JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang JOIN users up ON up.id_user = pn.id_user
            WHERE p.id_driver IS NULL AND p.status IN ('mencari_driver','negosiasi')
            ORDER BY p.dibuat_pada DESC LIMIT $limit");
    }

    // Pesanan tanpa driver terlalu lama dibatalkan otomatis oleh sistem
    public function kedaluwarsa(): void {
        $batas = date('Y-m-d H:i:s', time() - 60 * (int)cfg('app.pesanan_kedaluwarsa_menit', 15));
        $ids = $this->all("SELECT id_pesanan FROM pesanan WHERE id_driver IS NULL AND status IN ('mencari_driver','negosiasi')
            AND COALESCE(dicari_sejak, dibuat_pada) < ?", [$batas]);
        foreach ($ids as $r) {
            $this->batal((int)$r['id_pesanan'], 'sistem', 'Tidak ada driver yang menerima', ['mencari_driver', 'negosiasi']);
        }
    }

    // Menetapkan driver + harga. Mengembalikan false bila pesanan sudah diambil/dibatalkan.
    public function finalisasi(int $idPesanan, int $idDriver, ?int $idKendaraan, int $harga, int $idPenawaran): bool {
        $this->db->beginTransaction();
        try {
            $n = $this->run("UPDATE pesanan SET id_driver = ?, id_kendaraan = ?, harga_disepakati = ?, status = 'menuju_jemput', diterima_pada = ?
                WHERE id_pesanan = ? AND id_driver IS NULL AND status IN ('mencari_driver','negosiasi')",
                [$idDriver, $idKendaraan, $harga, date('Y-m-d H:i:s'), $idPesanan]);
            if ($n === 0) { $this->db->rollBack(); return false; }
            $this->run("UPDATE penawaran SET status = 'diterima' WHERE id_penawaran = ?", [$idPenawaran]);
            $this->run("UPDATE penawaran SET status = 'kedaluwarsa' WHERE id_pesanan = ? AND id_penawaran <> ? AND status = 'menunggu'",
                [$idPesanan, $idPenawaran]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function mulaiPerjalanan(int $id, int $idDriver): bool {
        return $this->run("UPDATE pesanan SET status = 'dalam_perjalanan', dijemput_pada = ?
            WHERE id_pesanan = ? AND id_driver = ? AND status = 'menuju_jemput'", [date('Y-m-d H:i:s'), $id, $idDriver]) > 0;
    }

    // Selesai: catat pembayaran, pendapatan, dan komisi dalam satu transaksi
    public function selesaikan(int $id, int $idDriver): bool
{
    $this->db->beginTransaction();

    try {
        $p = $this->one(
            "SELECT * FROM pesanan
             WHERE id_pesanan = ? FOR UPDATE",
            [$id]
        );

        if (
            !$p ||
            (int)$p['id_driver'] !== $idDriver ||
            $p['status'] !== 'dalam_perjalanan'
        ) {
            $this->db->rollBack();
            return false;
        }

        $harga = (int)$p['harga_disepakati'];
        $rate = (float)cfg('app.komisi', 0.1);

        if ($harga <= 0 || $rate < 0 || $rate > 1) {
            throw new RuntimeException(
                'Nominal atau komisi tidak valid.'
            );
        }

        $komisi = (int)round($harga * $rate);
        $tunai = $p['metode_pembayaran'] === 'tunai';
        $now = date('Y-m-d H:i:s');

        $this->run(
            "INSERT INTO pembayaran
             (
                 id_pesanan, metode, jumlah, status,
                 dibayar_pada, komisi_jumlah
             )
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                $id,
                $p['metode_pembayaran'],
                $harga,
                $tunai ? 'berhasil' : 'menunggu',
                $tunai ? $now : null,
                $komisi,
            ]
        );

        // Tarif tunai sudah diterima langsung oleh driver.
        // Saldo aplikasi hanya dikenakan komisi.
        if ($tunai && $komisi > 0) {
            $this->run(
                "INSERT INTO transaksi_saldo
                 (id_driver, id_pesanan, jenis, jumlah)
                 VALUES (?, ?, 'komisi', ?)",
                [$idDriver, $id, $komisi]
            );
        }

        $this->run(
            "UPDATE pesanan
             SET status = 'selesai', selesai_pada = ?
             WHERE id_pesanan = ?",
            [$now, $id]
        );

        $this->db->commit();
        return true;
    } catch (Throwable $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        throw $e;
    }
}

    public function batal(int $id, string $oleh, string $alasan, array $statusBoleh): bool {
        $in = implode(',', array_fill(0, count($statusBoleh), '?'));
        $n = $this->run("UPDATE pesanan SET status = 'dibatalkan', dibatalkan_oleh = ?, alasan_batal = ?
            WHERE id_pesanan = ? AND status IN ($in)", array_merge([$oleh, $alasan, $id], $statusBoleh));
        if ($n > 0) {
            $this->run("UPDATE penawaran SET status = 'kedaluwarsa' WHERE id_pesanan = ? AND status = 'menunggu'", [$id]);
        }
        return $n > 0;
    }

    // Driver membatalkan saat menuju jemput: pesanan dikembalikan ke pencarian driver.
    public function batalOlehDriver(int $id, int $idDriver): bool {
        $this->db->beginTransaction();
        try {
            $n = $this->run("UPDATE pesanan SET id_driver = NULL, id_kendaraan = NULL, harga_disepakati = NULL,
                diterima_pada = NULL, status = 'mencari_driver', dicari_sejak = ?, driver_batal = driver_batal + 1
                WHERE id_pesanan = ? AND id_driver = ? AND status = 'menuju_jemput'",
                [date('Y-m-d H:i:s'), $id, $idDriver]);
            if ($n === 0) { $this->db->rollBack(); return false; }
            $this->run("UPDATE penawaran SET status = 'kedaluwarsa' WHERE id_pesanan = ? AND status IN ('diterima','menunggu')", [$id]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function riwayatPenumpang(int $idPenumpang, string $filter): array {
        $status = in_array($filter, ['selesai', 'dibatalkan'], true) ? "= '$filter'" : "IN ('selesai','dibatalkan')";
        return $this->all("SELECT p.*, l.nama AS nama_layanan FROM pesanan p JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
            WHERE p.id_penumpang = ? AND p.status $status ORDER BY p.dibuat_pada DESC LIMIT 50", [$idPenumpang]);
    }
    public function jumlahBulanIni(int $idPenumpang): int {
        return (int)$this->val("SELECT COUNT(*) FROM pesanan WHERE id_penumpang = ? AND status = 'selesai'
            AND DATE_FORMAT(dibuat_pada, '%Y-%m') = ?", [$idPenumpang, date('Y-m')]);
    }

    // Ringkasan dan daftar perjalanan selesai driver untuk periode hari | minggu | bulan
    public function riwayatDriver(int $idDriver, string $periode): array {
        $mulai = ['hari' => date('Y-m-d 00:00:00'),
                  'minggu' => date('Y-m-d 00:00:00', strtotime('monday this week')),
                  'bulan' => date('Y-m-01 00:00:00')][$periode] ?? date('Y-m-d 00:00:00');
        $daftar = $this->all("SELECT p.*, up.nama AS nama_penumpang FROM pesanan p
            JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang JOIN users up ON up.id_user = pn.id_user
            WHERE p.id_driver = ? AND p.status = 'selesai' AND p.selesai_pada >= ?
            ORDER BY p.selesai_pada DESC LIMIT 100", [$idDriver, $mulai]);
        return ['daftar' => $daftar, 'jumlah' => count($daftar),
                'total' => array_sum(array_column($daftar, 'harga_disepakati'))];
    }

    // Tanda perubahan untuk polling halaman pesanan
    public function sig(int $id): string {
        $r = $this->one("SELECT CONCAT_WS('|', p.status, IFNULL(p.id_driver, 0), IFNULL(p.harga_disepakati, 0),
            (SELECT COALESCE(MAX(id_penawaran), 0) FROM penawaran WHERE id_pesanan = p.id_pesanan),
            (SELECT COALESCE(GROUP_CONCAT(status ORDER BY id_penawaran), '') FROM penawaran WHERE id_pesanan = p.id_pesanan)) AS s
            FROM pesanan p WHERE p.id_pesanan = ?", [$id]);
        return md5($r['s'] ?? '');
    }
    public function sigDriver(int $idDriver): string {
        $buka = implode(',', array_column($this->terbuka(50), 'id_pesanan'));
        $aktif = $this->aktifDriver($idDriver);
        return md5($buka . '|' . ($aktif['id_pesanan'] ?? 0) . ($aktif['status'] ?? ''));
    }
    public function sigPenumpang(int $idPenumpang): string
    {
    $this->kedaluwarsa();
    $r = $this->one("SELECT CONCAT_WS('|', COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS('|', id_pesanan, status, IFNULL(harga_disepakati, 0)))), 0)) AS s
        FROM pesanan WHERE id_penumpang = ? AND status IN ('selesai','dibatalkan')", [$idPenumpang]);
    return md5($r['s'] ?? '');
    }
}

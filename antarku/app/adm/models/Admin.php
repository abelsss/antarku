<?php
class Admin extends Model {
    private const ONLINE_TTL_DETIK = 120;

    private function batasOnline(): string {
        return date('Y-m-d H:i:s', time() - self::ONLINE_TTL_DETIK);
    }

    private function hitungOnlineRow(array $row): int {
        return ((int)($row['status_online'] ?? 0) === 1
            && !empty($row['terakhir_aktif'])
            && strtotime((string)$row['terakhir_aktif']) >= (time() - self::ONLINE_TTL_DETIK)) ? 1 : 0;
    }

    // -----------------------------------------------------------------
    // Audit Aktivitas Admin
    // -----------------------------------------------------------------
    public function catatAktivitas(int $idAdmin, string $aksi, ?string $target = null, ?string $detail = null): void {
        try {
            $this->run(
                "INSERT INTO aktivitas_admin (id_admin, aksi, target, detail, ip_address, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $idAdmin,
                    potong($aksi, 80),
                    $target !== null ? potong($target, 120) : null,
                    $detail !== null ? potong($detail, 255) : null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    date('Y-m-d H:i:s'),
                ]
            );
        } catch (Throwable $e) {
            error_log('Admin::catatAktivitas: ' . $e->getMessage());
        }
    }

    public function aktivitasTerbaru(int $limit = 8): array {
        $limit = max(1, $limit);
        return $this->all(
            "SELECT a.*, u.nama AS nama_admin, u.username
             FROM aktivitas_admin a
             JOIN users u ON u.id_user = a.id_admin
             ORDER BY a.id_aktivitas DESC
             LIMIT $limit"
        );
    }

    // -----------------------------------------------------------------
    // Dashboard Statistik
    // -----------------------------------------------------------------
    public function statDashboard(): array {
        $totalPengguna = (int)$this->val("SELECT COUNT(*) FROM users WHERE role <> 'admin'");
        $totalPenumpang = (int)$this->val("SELECT COUNT(*) FROM penumpang");
        $totalDriver = (int)$this->val("SELECT COUNT(*) FROM driver");
        $driverMenunggu = (int)$this->val("SELECT COUNT(*) FROM driver WHERE status_verifikasi = 'menunggu'");
        $driverOnline = (int)$this->val(
            "SELECT COUNT(*) FROM driver WHERE status_online = 1 AND status_verifikasi = 'terverifikasi'"
        );
        $totalPesanan = (int)$this->val("SELECT COUNT(*) FROM pesanan");
        $pesananBerlangsung = (int)$this->val(
            "SELECT COUNT(*) FROM pesanan WHERE status IN ('mencari_driver','negosiasi','diterima','menuju_jemput','dalam_perjalanan')"
        );
        $pesananSelesai = (int)$this->val("SELECT COUNT(*) FROM pesanan WHERE status = 'selesai'");
        $tx = $this->one(
            "SELECT COUNT(*) AS jumlah_transaksi,
                    COALESCE(SUM(CASE WHEN status = 'berhasil' THEN jumlah ELSE 0 END), 0) AS nominal_berhasil
             FROM pembayaran"
        );
        $gagalLogin24j = (int)$this->val(
            "SELECT COUNT(*) FROM percobaan_login WHERE tipe = 'akun' AND status = 'gagal' AND dibuat_pada >= ?",
            [date('Y-m-d H:i:s', time() - 86400)]
        );

        return [
            'total_pengguna'      => $totalPengguna,
            'total_penumpang'     => $totalPenumpang,
            'total_driver'        => $totalDriver,
            'driver_menunggu'     => $driverMenunggu,
            'driver_online'       => $driverOnline,
            'total_pesanan'       => $totalPesanan,
            'pesanan_berlangsung' => $pesananBerlangsung,
            'pesanan_selesai'     => $pesananSelesai,
            'jumlah_transaksi'    => (int)($tx['jumlah_transaksi'] ?? 0),
            'nominal_transaksi'   => (int)($tx['nominal_berhasil'] ?? 0),
            'gagal_login_24j'     => $gagalLogin24j,
        ];
    }

    public function grafikPesanan(string $periode): array {
        if ($periode === '12bulan') {
            $mulai = date('Y-m-01 00:00:00', strtotime('-11 months'));
            $rows = $this->all(
                "SELECT DATE_FORMAT(dibuat_pada, '%Y-%m') AS kunci,
                        COUNT(*) AS total,
                        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                        SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS batal
                 FROM pesanan
                 WHERE dibuat_pada >= ?
                 GROUP BY DATE_FORMAT(dibuat_pada, '%Y-%m')
                 ORDER BY kunci ASC",
                [$mulai]
            );
            $map = [];
            foreach ($rows as $r) { $map[$r['kunci']] = $r; }
            $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $out = [];
            for ($i = 11; $i >= 0; $i--) {
                $ts = strtotime("-$i months");
                $k = date('Y-m', $ts);
                $label = $bln[(int)date('n', $ts)] . ' ' . date('y', $ts);
                $out[] = [
                    'label'   => $label,
                    'total'   => (int)($map[$k]['total'] ?? 0),
                    'selesai' => (int)($map[$k]['selesai'] ?? 0),
                    'batal'   => (int)($map[$k]['batal'] ?? 0),
                ];
            }
            return $out;
        }

        $hari = $periode === '30hari' ? 30 : 7;
        $mulai = date('Y-m-d 00:00:00', strtotime('-' . ($hari - 1) . ' days'));
        $rows = $this->all(
            "SELECT DATE(dibuat_pada) AS kunci,
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS batal
             FROM pesanan
             WHERE dibuat_pada >= ?
             GROUP BY DATE(dibuat_pada)
             ORDER BY kunci ASC",
            [$mulai]
        );
        $map = [];
        foreach ($rows as $r) { $map[$r['kunci']] = $r; }
        $out = [];
        for ($i = $hari - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i days");
            $k = date('Y-m-d', $ts);
            $label = $hari <= 7 ? date('d/m', $ts) : date('j', $ts);
            $out[] = [
                'label'   => $label,
                'tanggal' => date('d M Y', $ts),
                'total'   => (int)($map[$k]['total'] ?? 0),
                'selesai' => (int)($map[$k]['selesai'] ?? 0),
                'batal'   => (int)($map[$k]['batal'] ?? 0),
            ];
        }
        return $out;
    }

    public function driverTerbaru(int $limit = 5): array {
        $limit = max(1, $limit);
        return $this->all(
            "SELECT d.id_driver, d.kode_driver, d.status_verifikasi, d.status_online,
                    u.id_user, u.nama, u.email, u.no_telp, u.dibuat_pada,
                    k.merek_model, k.plat_nomor
             FROM driver d
             JOIN users u ON u.id_user = d.id_user
             LEFT JOIN kendaraan k ON k.id_kendaraan = (
                 SELECT id_kendaraan FROM kendaraan WHERE id_driver = d.id_driver ORDER BY aktif DESC, id_kendaraan ASC LIMIT 1
             )
             ORDER BY (d.status_verifikasi = 'menunggu') DESC, u.dibuat_pada DESC, d.id_driver DESC
             LIMIT $limit"
        );
    }

    public function transaksiTerbaru(int $limit = 6): array {
        $limit = max(1, $limit);
        return $this->all(
            "SELECT pb.*, p.jemput_nama, p.tujuan_nama,
                    up.nama AS nama_penumpang, ud.nama AS nama_driver
             FROM pembayaran pb
             JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
             JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
             JOIN users up ON up.id_user = pn.id_user
             LEFT JOIN driver d ON d.id_driver = p.id_driver
             LEFT JOIN users ud ON ud.id_user = d.id_user
             ORDER BY COALESCE(pb.dibayar_pada, p.dibuat_pada) DESC, pb.id_pembayaran DESC
             LIMIT $limit"
        );
    }

    // -----------------------------------------------------------------
    // Manajemen Pengguna
    // -----------------------------------------------------------------
    public function daftarPengguna(array $f, int $page = 1, int $perPage = 10): array {
        $where = ['1=1'];
        $params = [];

        if (!empty($f['q'])) {
            $q = '%' . $f['q'] . '%';
            $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR u.no_telp LIKE ? OR COALESCE(u.username, "") LIKE ? OR COALESCE(d.kode_driver, "") LIKE ?)';
            array_push($params, $q, $q, $q, $q, $q);
        }
        if (!empty($f['role']) && in_array($f['role'], ['penumpang', 'driver', 'admin'], true)) {
            $where[] = 'u.role = ?';
            $params[] = $f['role'];
        }
        if (!empty($f['status']) && in_array($f['status'], ['aktif', 'nonaktif'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $f['status'];
        }
        $batas = $this->batasOnline();
        if (!empty($f['online']) && $f['online'] === 'online') {
            $where[] = "((u.role = 'driver' AND COALESCE(d.status_online, 0) = 1) OR (u.role <> 'driver' AND u.status_online = 1 AND u.terakhir_aktif >= ?))";
            $params[] = $batas;
        } elseif (!empty($f['online']) && $f['online'] === 'offline') {
            $where[] = "((u.role = 'driver' AND COALESCE(d.status_online, 0) = 0) OR (u.role <> 'driver' AND (u.status_online = 0 OR u.terakhir_aktif IS NULL OR u.terakhir_aktif < ?)))";
            $params[] = $batas;
        }

        $sqlWhere = implode(' AND ', $where);
        $total = (int)$this->val(
            "SELECT COUNT(*) FROM users u LEFT JOIN driver d ON d.id_user = u.id_user WHERE $sqlWhere",
            $params
        );
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT u.id_user, u.nama, u.username, u.email, u.no_telp, u.role, u.status, u.status_online, u.terakhir_aktif, u.dibuat_pada,
                    CASE
                        WHEN u.role = 'driver' THEN COALESCE(d.status_online, 0)
                        WHEN u.status_online = 1 AND u.terakhir_aktif >= ? THEN 1
                        ELSE 0
                    END AS is_online,
                    pn.id_penumpang, d.id_driver, d.kode_driver, d.status_verifikasi, d.status_online AS driver_siap_order,
                    (SELECT rating_rata FROM v_rating_pengguna r WHERE r.id_user = u.id_user) AS rating,
                    (SELECT COUNT(*) FROM pesanan ps WHERE ps.id_penumpang = pn.id_penumpang) AS pesanan_penumpang,
                    (SELECT COUNT(*) FROM pesanan pd WHERE pd.id_driver = d.id_driver) AS pesanan_driver
             FROM users u
             LEFT JOIN penumpang pn ON pn.id_user = u.id_user
             LEFT JOIN driver d ON d.id_user = u.id_user
             WHERE $sqlWhere
             ORDER BY u.dibuat_pada DESC, u.id_user DESC
             LIMIT $perPage OFFSET $offset",
            array_merge([$batas], $params)
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function detailPengguna(int $idUser): ?array {
        $u = $this->one(
            "SELECT u.id_user, u.nama, u.username, u.email, u.no_telp, u.role, u.status, u.status_online, u.terakhir_aktif, u.dibuat_pada,
                    pn.id_penumpang,
                    d.id_driver, d.kode_driver, d.status_verifikasi, d.status_online AS driver_siap_order, d.diperbarui_pada AS driver_diperbarui,
                    r.rating_rata, r.jumlah_ulasan
             FROM users u
             LEFT JOIN penumpang pn ON pn.id_user = u.id_user
             LEFT JOIN driver d ON d.id_user = u.id_user
             LEFT JOIN v_rating_pengguna r ON r.id_user = u.id_user
             WHERE u.id_user = ?",
            [$idUser]
        );
        if (!$u) { return null; }
        $u['is_online'] = ($u['role'] === 'driver')
            ? ((int)($u['driver_siap_order'] ?? 0) === 1 ? 1 : 0)
            : $this->hitungOnlineRow($u);

        $u['kendaraan'] = [];
        $u['saldo_driver'] = 0;
        $u['ringkas_pesanan'] = ['total' => 0, 'selesai' => 0, 'batal' => 0];
        $u['pesanan_terakhir'] = [];

        if ($u['id_driver']) {
            $u['kendaraan'] = $this->all("SELECT * FROM kendaraan WHERE id_driver = ? ORDER BY aktif DESC, id_kendaraan ASC", [(int)$u['id_driver']]);
            $u['saldo_driver'] = (int)$this->val("SELECT COALESCE(saldo, 0) FROM v_saldo_driver WHERE id_driver = ?", [(int)$u['id_driver']]);
            $stat = $this->one(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                        SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS batal
                 FROM pesanan WHERE id_driver = ?",
                [(int)$u['id_driver']]
            );
            if ($stat) { $u['ringkas_pesanan'] = $stat; }
            $u['pesanan_terakhir'] = $this->all(
                "SELECT id_pesanan, jemput_nama, tujuan_nama, harga_disepakati, tawaran_awal, status, dibuat_pada
                 FROM pesanan WHERE id_driver = ? ORDER BY dibuat_pada DESC LIMIT 5",
                [(int)$u['id_driver']]
            );
        } elseif ($u['id_penumpang']) {
            $stat = $this->one(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                        SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS batal
                 FROM pesanan WHERE id_penumpang = ?",
                [(int)$u['id_penumpang']]
            );
            if ($stat) { $u['ringkas_pesanan'] = $stat; }
            $u['pesanan_terakhir'] = $this->all(
                "SELECT id_pesanan, jemput_nama, tujuan_nama, harga_disepakati, tawaran_awal, status, dibuat_pada
                 FROM pesanan WHERE id_penumpang = ? ORDER BY dibuat_pada DESC LIMIT 5",
                [(int)$u['id_penumpang']]
            );
        }

        return $u;
    }

    public function ubahStatusPengguna(int $idUser, string $status): bool {
        if (!in_array($status, ['aktif', 'nonaktif'], true)) { return false; }
        if ($status === 'aktif') {
            $verif = $this->val("SELECT status_verifikasi FROM driver WHERE id_user = ? LIMIT 1", [$idUser]);
            if ($verif !== false && $verif !== 'terverifikasi') {
                return false;
            }
        }
        // Hanya mengubah status akun; tidak menimpa status online/offline aktivitas pengguna
        return $this->run("UPDATE users SET status = ? WHERE id_user = ?", [$status, $idUser]) > 0;
    }

    // -----------------------------------------------------------------
    // Verifikasi Driver
    // -----------------------------------------------------------------
    public function hitungVerifikasiDriver(): array {
        $rows = $this->all("SELECT status_verifikasi, COUNT(*) AS n FROM driver GROUP BY status_verifikasi");
        $out = ['semua' => 0, 'menunggu' => 0, 'terverifikasi' => 0, 'ditolak' => 0, 'ditangguhkan' => 0];
        foreach ($rows as $r) {
            $k = $r['status_verifikasi'];
            $n = (int)$r['n'];
            if (array_key_exists($k, $out)) { $out[$k] = $n; }
            $out['semua'] += $n;
        }
        return $out;
    }

    public function daftarDriver(string $status = 'menunggu', string $q = '', int $page = 1, int $perPage = 10): array {
        $where = ['1=1'];
        $params = [];

        if ($status !== 'semua' && in_array($status, ['menunggu', 'terverifikasi', 'ditolak', 'ditangguhkan'], true)) {
            $where[] = 'd.status_verifikasi = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR u.no_telp LIKE ? OR d.kode_driver LIKE ? OR EXISTS (SELECT 1 FROM kendaraan kx WHERE kx.id_driver = d.id_driver AND (kx.plat_nomor LIKE ? OR kx.merek_model LIKE ?)))';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $sqlWhere = implode(' AND ', $where);
        $total = (int)$this->val(
            "SELECT COUNT(*) FROM driver d JOIN users u ON u.id_user = d.id_user WHERE $sqlWhere",
            $params
        );
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $batas = $this->batasOnline();
        $items = $this->all(
            "SELECT d.*, u.nama, u.email, u.no_telp, u.status AS status_akun, u.status_online, u.terakhir_aktif, u.dibuat_pada,
                    CASE WHEN u.status_online = 1 AND u.terakhir_aktif >= ? THEN 1 ELSE 0 END AS is_online,
                    d.status_online AS driver_siap_order,
                    k.merek_model, k.warna, k.plat_nomor, k.kapasitas, k.aktif AS kendaraan_aktif,
                    jl.nama AS nama_layanan,
                    (SELECT COUNT(*) FROM kendaraan kx WHERE kx.id_driver = d.id_driver) AS jumlah_kendaraan,
                    (SELECT COUNT(*) FROM pesanan p WHERE p.id_driver = d.id_driver AND p.status = 'selesai') AS total_perjalanan,
                    (SELECT rating_rata FROM v_rating_pengguna r WHERE r.id_user = d.id_user) AS rating
             FROM driver d
             JOIN users u ON u.id_user = d.id_user
             LEFT JOIN kendaraan k ON k.id_kendaraan = (
                 SELECT id_kendaraan FROM kendaraan WHERE id_driver = d.id_driver ORDER BY aktif DESC, id_kendaraan ASC LIMIT 1
             )
             LEFT JOIN jenis_layanan jl ON jl.id_layanan = k.id_layanan
             WHERE $sqlWhere
             ORDER BY (d.status_verifikasi = 'menunggu') DESC, u.dibuat_pada DESC, d.id_driver DESC
             LIMIT $perPage OFFSET $offset",
            array_merge([$batas], $params)
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function detailDriver(int $idDriver): ?array {
        $d = $this->one(
            "SELECT d.*, d.status_online AS driver_siap_order,
                    u.nama, u.email, u.no_telp, u.status AS status_akun, u.status_online, u.terakhir_aktif, u.dibuat_pada,
                    r.rating_rata, r.jumlah_ulasan,
                    COALESCE(s.saldo, 0) AS saldo
             FROM driver d
             JOIN users u ON u.id_user = d.id_user
             LEFT JOIN v_rating_pengguna r ON r.id_user = u.id_user
             LEFT JOIN v_saldo_driver s ON s.id_driver = d.id_driver
             WHERE d.id_driver = ?",
            [$idDriver]
        );
        if (!$d) { return null; }
        $d['is_online'] = $this->hitungOnlineRow($d);

        $d['kendaraan'] = $this->all(
            "SELECT k.*, jl.nama AS nama_layanan
             FROM kendaraan k
             LEFT JOIN jenis_layanan jl ON jl.id_layanan = k.id_layanan
             WHERE k.id_driver = ?
             ORDER BY k.aktif DESC, k.id_kendaraan ASC",
            [$idDriver]
        );
        $d['statistik'] = $this->one(
            "SELECT COUNT(*) AS total_pesanan,
                    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) AS dibatalkan
             FROM pesanan WHERE id_driver = ?",
            [$idDriver]
        ) ?: ['total_pesanan' => 0, 'selesai' => 0, 'batal' => 0];

        return $d;
    }

    public function verifikasiDriver(int $idDriver, string $statusBaru): bool {
        if (!in_array($statusBaru, ['terverifikasi', 'ditolak', 'ditangguhkan', 'menunggu'], true)) {
            return false;
        }
        $idUser = (int)$this->val("SELECT id_user FROM driver WHERE id_driver = ?", [$idDriver]);
        if ($idUser <= 0) { return false; }

        $this->db->beginTransaction();
        try {
            $onlineReset = $statusBaru !== 'terverifikasi' ? ', status_online = 0' : '';
            $this->run("UPDATE driver SET status_verifikasi = ? $onlineReset WHERE id_driver = ?", [$statusBaru, $idDriver]);
            $akunStatus = $statusBaru === 'terverifikasi' ? 'aktif' : 'nonaktif';
            $this->run("UPDATE users SET status = ? WHERE id_user = ?", [$akunStatus, $idUser]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // -----------------------------------------------------------------
    // Manajemen Pesanan
    // -----------------------------------------------------------------
    public function hitungPesananStatus(): array {
        $rows = $this->all("SELECT status, COUNT(*) AS n FROM pesanan GROUP BY status");
        $out = ['semua' => 0];
        foreach (['mencari_driver','negosiasi','diterima','menuju_jemput','dalam_perjalanan','selesai','dibatalkan'] as $st) {
            $out[$st] = 0;
        }
        foreach ($rows as $r) {
            $out[$r['status']] = (int)$r['n'];
            $out['semua'] += (int)$r['n'];
        }
        return $out;
    }

    public function daftarPesanan(array $f, int $page = 1, int $perPage = 12): array {
        $where = ['1=1'];
        $params = [];

        if (!empty($f['q'])) {
            $raw = trim($f['q']);
            $like = '%' . $raw . '%';
            $idNum = ctype_digit(ltrim($raw, '#')) ? (int)ltrim($raw, '#') : 0;
            if ($idNum > 0) {
                $where[] = '(p.id_pesanan = ? OR up.nama LIKE ? OR COALESCE(ud.nama, "") LIKE ? OR p.jemput_nama LIKE ? OR p.tujuan_nama LIKE ?)';
                array_push($params, $idNum, $like, $like, $like, $like);
            } else {
                $where[] = '(up.nama LIKE ? OR COALESCE(ud.nama, "") LIKE ? OR COALESCE(d.kode_driver, "") LIKE ? OR p.jemput_nama LIKE ? OR p.tujuan_nama LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like);
            }
        }
        $validStatus = ['mencari_driver','negosiasi','diterima','menuju_jemput','dalam_perjalanan','selesai','dibatalkan'];
        if (!empty($f['status']) && in_array($f['status'], $validStatus, true)) {
            $where[] = 'p.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['dari'])) {
            $where[] = 'DATE(p.dibuat_pada) >= ?';
            $params[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $where[] = 'DATE(p.dibuat_pada) <= ?';
            $params[] = $f['sampai'];
        }

        $sqlWhere = implode(' AND ', $where);
        $baseFrom = "FROM pesanan p
                     JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
                     JOIN users up ON up.id_user = pn.id_user
                     JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
                     LEFT JOIN driver d ON d.id_driver = p.id_driver
                     LEFT JOIN users ud ON ud.id_user = d.id_user";

        $total = (int)$this->val("SELECT COUNT(*) $baseFrom WHERE $sqlWhere", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT p.*, l.nama AS nama_layanan,
                    up.nama AS nama_penumpang, up.no_telp AS telp_penumpang,
                    ud.nama AS nama_driver, d.kode_driver,
                    pb.status AS status_pembayaran
             $baseFrom
             LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
             WHERE $sqlWhere
             ORDER BY p.dibuat_pada DESC, p.id_pesanan DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function detailPesanan(int $idPesanan): ?array {
        $p = $this->one(
            "SELECT p.*,
                    pn.id_user AS user_penumpang, up.nama AS nama_penumpang, up.email AS email_penumpang, up.no_telp AS telp_penumpang,
                    d.id_user AS user_driver, d.kode_driver, ud.nama AS nama_driver, ud.email AS email_driver, ud.no_telp AS telp_driver,
                    k.merek_model, k.warna, k.plat_nomor, k.kapasitas AS kapasitas_kendaraan,
                    l.nama AS nama_layanan, l.kapasitas AS kapasitas_layanan,
                    pb.id_pembayaran, pb.metode AS metode_bayar_record, pb.jumlah AS jumlah_bayar, pb.status AS status_pembayaran, pb.dibayar_pada
             FROM pesanan p
             JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
             JOIN users up ON up.id_user = pn.id_user
             JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
             LEFT JOIN driver d ON d.id_driver = p.id_driver
             LEFT JOIN users ud ON ud.id_user = d.id_user
             LEFT JOIN kendaraan k ON k.id_kendaraan = p.id_kendaraan
             LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
             WHERE p.id_pesanan = ?",
            [$idPesanan]
        );
        if (!$p) { return null; }

        $p['penawaran'] = $this->all(
            "SELECT pw.*, d.kode_driver, u.nama AS nama_driver
             FROM penawaran pw
             JOIN driver d ON d.id_driver = pw.id_driver
             JOIN users u ON u.id_user = d.id_user
             WHERE pw.id_pesanan = ?
             ORDER BY pw.dibuat_pada ASC, pw.id_penawaran ASC",
            [$idPesanan]
        );
        $p['ulasan'] = $this->all(
            "SELECT ul.*, ug.nama AS nama_pemberi, ur.nama AS nama_penerima
             FROM ulasan ul
             JOIN users ug ON ug.id_user = ul.id_pemberi
             JOIN users ur ON ur.id_user = ul.id_penerima
             WHERE ul.id_pesanan = ?
             ORDER BY ul.dibuat_pada ASC",
            [$idPesanan]
        );
        return $p;
    }

    // -----------------------------------------------------------------
    // Manajemen Transaksi
    // -----------------------------------------------------------------
    public function ringkasanTransaksi(): array {
        $pb = $this->one(
            "SELECT COUNT(*) AS total_pembayaran,
                    COALESCE(SUM(CASE WHEN status = 'berhasil' THEN jumlah ELSE 0 END), 0) AS nominal_berhasil,
                    SUM(CASE WHEN status = 'berhasil' THEN 1 ELSE 0 END) AS jml_berhasil,
                    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS jml_menunggu,
                    SUM(CASE WHEN status = 'gagal' THEN 1 ELSE 0 END) AS jml_gagal
             FROM pembayaran"
        );
        $ts = $this->one(
            "SELECT COALESCE(SUM(CASE WHEN jenis = 'pendapatan' THEN jumlah ELSE 0 END), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN jenis = 'komisi' THEN jumlah ELSE 0 END), 0) AS total_komisi,
                    COALESCE(SUM(CASE WHEN jenis = 'penarikan' THEN jumlah ELSE 0 END), 0) AS total_penarikan,
                    SUM(CASE WHEN jenis = 'penarikan' THEN 1 ELSE 0 END) AS jml_penarikan
             FROM transaksi_saldo"
        );
        return array_merge($pb ?: [], $ts ?: []);
    }

    public function daftarPembayaran(array $f, int $page = 1, int $perPage = 12): array {
        $where = ['1=1'];
        $params = [];

        if (!empty($f['metode']) && in_array($f['metode'], ['tunai', 'non_tunai'], true)) {
            $where[] = 'pb.metode = ?';
            $params[] = $f['metode'];
        }
        if (!empty($f['status']) && in_array($f['status'], ['menunggu', 'berhasil', 'gagal'], true)) {
            $where[] = 'pb.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['dari'])) {
            $where[] = 'DATE(COALESCE(pb.dibayar_pada, p.dibuat_pada)) >= ?';
            $params[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $where[] = 'DATE(COALESCE(pb.dibayar_pada, p.dibuat_pada)) <= ?';
            $params[] = $f['sampai'];
        }
        if (!empty($f['q'])) {
            $raw = trim($f['q']);
            $like = '%' . $raw . '%';
            $idNum = ctype_digit(ltrim($raw, '#')) ? (int)ltrim($raw, '#') : 0;
            if ($idNum > 0) {
                $where[] = '(pb.id_pembayaran = ? OR pb.id_pesanan = ? OR up.nama LIKE ? OR COALESCE(ud.nama, "") LIKE ?)';
                array_push($params, $idNum, $idNum, $like, $like);
            } else {
                $where[] = '(up.nama LIKE ? OR COALESCE(ud.nama, "") LIKE ? OR p.jemput_nama LIKE ? OR p.tujuan_nama LIKE ?)';
                array_push($params, $like, $like, $like, $like);
            }
        }

        $sqlWhere = implode(' AND ', $where);
        $base = "FROM pembayaran pb
                 JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                 JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
                 JOIN users up ON up.id_user = pn.id_user
                 LEFT JOIN driver d ON d.id_driver = p.id_driver
                 LEFT JOIN users ud ON ud.id_user = d.id_user";

        $total = (int)$this->val("SELECT COUNT(*) $base WHERE $sqlWhere", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT pb.*, p.jemput_nama, p.tujuan_nama, p.dibuat_pada AS waktu_pesanan, p.status AS status_pesanan,
                    up.nama AS nama_penumpang, ud.nama AS nama_driver, d.kode_driver
             $base
             WHERE $sqlWhere
             ORDER BY COALESCE(pb.dibayar_pada, p.dibuat_pada) DESC, pb.id_pembayaran DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function daftarMutasiSaldo(array $f, int $page = 1, int $perPage = 12): array {
        $where = ['1=1'];
        $params = [];

        if (!empty($f['jenis']) && in_array($f['jenis'], ['pendapatan', 'komisi', 'penarikan'], true)) {
            $where[] = 'ts.jenis = ?';
            $params[] = $f['jenis'];
        }
        if (!empty($f['dari'])) {
            $where[] = 'DATE(ts.dibuat_pada) >= ?';
            $params[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $where[] = 'DATE(ts.dibuat_pada) <= ?';
            $params[] = $f['sampai'];
        }
        if (!empty($f['q'])) {
            $raw = trim($f['q']);
            $like = '%' . $raw . '%';
            $idNum = ctype_digit(ltrim($raw, '#')) ? (int)ltrim($raw, '#') : 0;
            if ($idNum > 0) {
                $where[] = '(ts.id_transaksi = ? OR COALESCE(ts.id_pesanan, 0) = ? OR u.nama LIKE ? OR d.kode_driver LIKE ?)';
                array_push($params, $idNum, $idNum, $like, $like);
            } else {
                $where[] = '(u.nama LIKE ? OR d.kode_driver LIKE ?)';
                array_push($params, $like, $like);
            }
        }

        $sqlWhere = implode(' AND ', $where);
        $base = "FROM transaksi_saldo ts
                 JOIN driver d ON d.id_driver = ts.id_driver
                 JOIN users u ON u.id_user = d.id_user
                 LEFT JOIN pesanan p ON p.id_pesanan = ts.id_pesanan";

        $total = (int)$this->val("SELECT COUNT(*) $base WHERE $sqlWhere", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT ts.*, u.nama AS nama_driver, d.kode_driver, p.jemput_nama, p.tujuan_nama,
                    COALESCE(vs.saldo, 0) AS saldo_driver_saat_ini
             $base
             LEFT JOIN v_saldo_driver vs ON vs.id_driver = d.id_driver
             WHERE $sqlWhere
             ORDER BY ts.dibuat_pada DESC, ts.id_transaksi DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    // -----------------------------------------------------------------
    // Keamanan dan Aktivitas
    // -----------------------------------------------------------------
    public function ringkasanKeamanan(): array {
        $totalGagal = (int)$this->val("SELECT COUNT(*) FROM percobaan_login WHERE tipe = 'akun' AND status = 'gagal'");
        $gagal24j = (int)$this->val(
            "SELECT COUNT(*) FROM percobaan_login WHERE tipe = 'akun' AND status = 'gagal' AND dibuat_pada >= ?",
            [date('Y-m-d H:i:s', time() - 86400)]
        );
        $gagal15m = (int)$this->val(
            "SELECT COUNT(*) FROM percobaan_login WHERE tipe = 'akun' AND status = 'gagal' AND aktif_limiter = 1 AND dibuat_pada >= ?",
            [date('Y-m-d H:i:s', time() - 900)]
        );
        $totalBerhasil = (int)$this->val("SELECT COUNT(*) FROM percobaan_login WHERE tipe = 'akun' AND status = 'berhasil'");
        $totalAktivitas = (int)$this->val("SELECT COUNT(*) FROM aktivitas_admin");

        return [
            'total_gagal'     => $totalGagal,
            'gagal_24j'       => $gagal24j,
            'gagal_15m'       => $gagal15m,
            'total_berhasil'  => $totalBerhasil,
            'total_aktivitas' => $totalAktivitas,
        ];
    }

    public function daftarPercobaanLogin(array $f, int $page = 1, int $perPage = 15): array {
        $where = ["tipe = 'akun'"];
        $params = [];

        if (!empty($f['status']) && in_array($f['status'], ['gagal', 'berhasil'], true)) {
            $where[] = 'status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['peran']) && in_array($f['peran'], ['penumpang', 'driver', 'admin'], true)) {
            $where[] = 'peran = ?';
            $params[] = $f['peran'];
        }
        if (!empty($f['dari'])) {
            $where[] = 'DATE(dibuat_pada) >= ?';
            $params[] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $where[] = 'DATE(dibuat_pada) <= ?';
            $params[] = $f['sampai'];
        }
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $where[] = '(COALESCE(identitas, "") LIKE ? OR COALESCE(ip_address, "") LIKE ?)';
            array_push($params, $like, $like);
        }

        $sqlWhere = implode(' AND ', $where);
        $total = (int)$this->val("SELECT COUNT(*) FROM percobaan_login WHERE $sqlWhere", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT * FROM percobaan_login WHERE $sqlWhere ORDER BY dibuat_pada DESC, id_percobaan DESC LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function daftarAktivitasAdmin(int $page = 1, int $perPage = 12): array {
        $total = (int)$this->val("SELECT COUNT(*) FROM aktivitas_admin");
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = $this->all(
            "SELECT a.*, u.nama AS nama_admin, u.username
             FROM aktivitas_admin a
             JOIN users u ON u.id_user = a.id_admin
             ORDER BY a.dibuat_pada DESC, a.id_aktivitas DESC
             LIMIT $perPage OFFSET $offset"
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage];
    }

    public function aktivitasSistemTerbaru(int $limit = 10): array {
        $limit = max(1, $limit);
        return $this->all(
            "SELECT p.id_pesanan, p.status, p.dibatalkan_oleh, p.alasan_batal, p.dibuat_pada, p.selesai_pada,
                    up.nama AS nama_penumpang, ud.nama AS nama_driver
             FROM pesanan p
             JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
             JOIN users up ON up.id_user = pn.id_user
             LEFT JOIN driver d ON d.id_driver = p.id_driver
             LEFT JOIN users ud ON ud.id_user = d.id_user
             ORDER BY COALESCE(p.selesai_pada, p.dijemput_pada, p.diterima_pada, p.dibuat_pada) DESC, p.id_pesanan DESC
             LIMIT $limit"
        );
    }
}

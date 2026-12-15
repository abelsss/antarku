<?php

class PembayaranOnline extends Model
{
    public function __construct()
    {
        parent::__construct();

        $this->db->exec("SET time_zone = '+07:00'");
    }

    private function tx(callable $aksi)
    {
        $this->db->beginTransaction();

        try {
            $hasil = $aksi();
            $this->db->commit();

            return $hasil;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    private function konfigurasi(): array
    {
        $file = ROOT . '/config/midtrans.php';

        if (!is_file($file)) {
            throw new RuntimeException(
                'Konfigurasi Midtrans belum tersedia.'
            );
        }

        $c = require $file;

        if (empty($c['server_key'])) {
            throw new RuntimeException('Server Key belum diisi.');
        }

        return $c;
    }

    private function api(
        string $method,
        string $path,
        ?array $body = null
    ): array {
        $c = $this->konfigurasi();
        $snap = str_starts_with($path, '/snap/');

        $host = $snap
            ? (!empty($c['production'])
                ? 'https://app.midtrans.com'
                : 'https://app.sandbox.midtrans.com')
            : (!empty($c['production'])
                ? 'https://api.midtrans.com'
                : 'https://api.sandbox.midtrans.com');

        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL belum aktif.');
        }

        $h = curl_init($host . $path);

        curl_setopt_array($h, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $c['server_key'] . ':',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        if ($method === 'POST') {
            curl_setopt($h, CURLOPT_POST, true);

            curl_setopt(
                $h,
                CURLOPT_POSTFIELDS,
                $body === null
                    ? '{}'
                    : json_encode($body, JSON_THROW_ON_ERROR)
            );
        }

        $raw = curl_exec($h);
        $http = curl_getinfo($h, CURLINFO_HTTP_CODE);

        curl_close($h);

        // Snap belum tentu memiliki transaksi Core API
        // sebelum pengguna memilih metode pembayaran.
        if ($http === 404 && $method === 'GET') {
            return ['transaction_status' => 'not_found'];
        }

        if ($raw === false || $http < 200 || $http >= 300) {
            throw new RuntimeException(
                'Midtrans HTTP ' . $http,
                $http
            );
        }

        $j = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        if (
            !is_array($j) ||
            (
                isset($j['status_code']) &&
                (int)$j['status_code'] >= 400
            )
        ) {
            throw new RuntimeException(
                'Permintaan Midtrans belum berhasil.'
            );
        }

        return $j;
    }

    private function kunci(int $id): array
    {
        $p = $this->one(
            'SELECT * FROM pesanan
             WHERE id_pesanan = ? FOR UPDATE',
            [$id]
        );

        if (!$p) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        return $p;
    }

    private function antri(array $g, string $alasan): void
    {
        $this->run(
            "INSERT IGNORE INTO pengembalian_dana
             (id_gateway, id_pesanan, jumlah, alasan)
             VALUES (?, ?, ?, ?)",
            [
                $g['id_gateway'],
                $g['id_pesanan'],
                $g['jumlah'],
                $alasan,
            ]
        );
    }

    private function kabari(int $id, string $pesan): void
    {
        try {
            $p = (new Pesanan())->detail($id);

            if (!$p) return;

            foreach ([
                'penumpang' => 'user_penumpang',
                'driver' => 'user_driver',
            ] as $role => $kolom) {
                if (!empty($p[$kolom])) {
                    (new Notifikasi())->kirim(
                        (int)$p[$kolom],
                        'status',
                        'Status pesanan',
                        $pesan,
                        $role . '/pesanan/' . $id,
                        $id
                    );
                }
            }
        } catch (Throwable $e) {
            error_log(
                'Notifikasi pembayaran: ' . $e->getMessage()
            );
        }
    }

    public function deal(
        int $id,
        int $idDriver,
        ?int $kendaraan,
        int $harga,
        int $penawaran
    ): bool {
        $ok = $this->tx(function () use (
            $id,
            $idDriver,
            $kendaraan,
            $harga,
            $penawaran
        ) {
            // Kunci driver untuk mencegah dua deal bersamaan.
            $d = $this->one(
                'SELECT * FROM driver
                 WHERE id_driver = ? FOR UPDATE',
                [$idDriver]
            );

            $p = $this->kunci($id);

            $t = $this->one(
                'SELECT * FROM penawaran
                 WHERE id_penawaran = ? FOR UPDATE',
                [$penawaran]
            );

            $sibuk = $this->val(
                "SELECT COUNT(*) FROM pesanan
                 WHERE id_driver = ?
                   AND status IN (
                       'diterima',
                       'menuju_jemput',
                       'dalam_perjalanan'
                   )",
                [$idDriver]
            );

            $mobil = $this->val(
                'SELECT COUNT(*) FROM kendaraan
                 WHERE id_kendaraan = ?
                   AND id_driver = ?
                   AND aktif = 1',
                [$kendaraan, $idDriver]
            );

            if (
                !$d ||
                $d['status_verifikasi'] !== 'terverifikasi' ||
                !$d['status_online'] ||
                $sibuk ||
                !$mobil ||
                !$t ||
                $harga <= 0 ||
                $p['id_driver'] ||
                !in_array(
                    $p['status'],
                    ['mencari_driver', 'negosiasi'],
                    true
                ) ||
                (int)$t['id_pesanan'] !== $id ||
                (int)$t['id_driver'] !== $idDriver ||
                (int)$t['nominal'] !== $harga ||
                $t['status'] !== 'menunggu'
            ) {
                return false;
            }

            $b = $this->one(
                'SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE',
                [$id]
            );

            if ($b && $b['status'] === 'berhasil') {
                return false;
            }

            $rate = (float)cfg('app.komisi', 0.1);

            if ($rate < 0 || $rate > 1) {
                throw new RuntimeException('Komisi tidak valid.');
            }

            $now = date('Y-m-d H:i:s');
            $online = $p['metode_pembayaran'] === 'non_tunai';

            $batas = $online
                ? date('Y-m-d H:i:s', time() + 600)
                : null;

            $this->run(
                'UPDATE pesanan
                 SET id_driver = ?,
                     id_kendaraan = ?,
                     harga_disepakati = ?,
                     status = ?,
                     diterima_pada = ?
                 WHERE id_pesanan = ?',
                [
                    $idDriver,
                    $kendaraan,
                    $harga,
                    $online ? 'diterima' : 'menuju_jemput',
                    $now,
                    $id,
                ]
            );

            if ($b) {
                $this->run(
                    "UPDATE pembayaran
                     SET jumlah = ?,
                         komisi_jumlah = ?,
                         batas_bayar = ?,
                         status = 'menunggu',
                         dibayar_pada = NULL
                     WHERE id_pesanan = ?",
                    [
                        $harga,
                        (int)round($harga * $rate),
                        $batas,
                        $id,
                    ]
                );
            } else {
                $this->run(
                    "INSERT INTO pembayaran
                     (
                         id_pesanan, metode, jumlah, status,
                         komisi_jumlah, batas_bayar
                     )
                     VALUES (?, ?, ?, 'menunggu', ?, ?)",
                    [
                        $id,
                        $p['metode_pembayaran'],
                        $harga,
                        (int)round($harga * $rate),
                        $batas,
                    ]
                );
            }

            $this->run(
                "UPDATE penawaran SET status = 'diterima'
                 WHERE id_penawaran = ?",
                [$penawaran]
            );

            $this->run(
                "UPDATE penawaran SET status = 'kedaluwarsa'
                 WHERE id_pesanan = ?
                   AND id_penawaran <> ?
                   AND status = 'menunggu'",
                [$id, $penawaran]
            );

                    return true;
    });

    if ($ok) {
        $this->notifikasiPending($id);
    }

    return $ok;
}

    public function mulai(int $id, int $idPenumpang): string
    {
        $this->kedaluwarsa();

        return $this->tx(function () use ($id, $idPenumpang) {
            $p = $this->kunci($id);

            $b = $this->one(
                'SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE',
                [$id]
            );

            // Pesanan selesai tanpa batas_bayar adalah tagihan
            // lama dari alur pembayaran setelah perjalanan.
            $boleh = $p['status'] === 'diterima' ||
                (
                    $p['status'] === 'selesai' &&
                    $b &&
                    !$b['batas_bayar']
                );

            if (
                (int)$p['id_penumpang'] !== $idPenumpang ||
                !$boleh ||
                $p['metode_pembayaran'] !== 'non_tunai' ||
                !$b ||
                $b['status'] === 'berhasil' ||
                (int)$b['jumlah'] !==
                    (int)$p['harga_disepakati']
            ) {
                throw new RuntimeException(
                    'Pesanan tidak dapat dibayar.'
                );
            }

            if (
                $p['status'] === 'diterima' &&
                (
                    !$b['batas_bayar'] ||
                    strtotime($b['batas_bayar']) < time() + 30
                )
            ) {
                throw new RuntimeException(
                    'Waktu pembayaran hampir atau sudah habis.'
                );
            }

            $this->run(
                'UPDATE pembayaran
                 SET setuju_pada = COALESCE(setuju_pada, NOW())
                 WHERE id_pesanan = ?',
                [$id]
            );

            $g = $this->one(
                'SELECT * FROM pembayaran_gateway
                 WHERE id_pesanan = ?
                 ORDER BY id_gateway DESC LIMIT 1',
                [$id]
            );

            if ($g) {
                return $g['tautan'];
            }

            $c = $this->konfigurasi();
            $base = rtrim((string)($c['app_url'] ?? ''), '/');

            if (
                !filter_var($base, FILTER_VALIDATE_URL) ||
                !in_array(
                    parse_url($base, PHP_URL_SCHEME),
                    ['http', 'https'],
                    true
                )
            ) {
                throw new RuntimeException('app_url belum benar.');
            }

            $order = 'ANTARKU-' . $id . '-' .
                bin2hex(random_bytes(8));

            $awal = $p['status'] === 'selesai'
                ? time()
                : strtotime($p['diterima_pada']);

            $j = $this->api('POST', '/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $order,
                    'gross_amount' => (int)$b['jumlah'],
                ],
                'expiry' => [
                    'start_time' => date('Y-m-d H:i:s O', $awal),
                    'unit' => 'minutes',
                    'duration' => 10,
                ],
                'callbacks' => [
                    'finish' => $base .
                        '/penumpang/pesanan/' . $id,
                ],
            ]);

            $url = (string)($j['redirect_url'] ?? '');

            $host = !empty($c['production'])
                ? 'app.midtrans.com'
                : 'app.sandbox.midtrans.com';

            if (
                parse_url($url, PHP_URL_SCHEME) !== 'https' ||
                parse_url($url, PHP_URL_HOST) !== $host ||
                empty($j['token'])
            ) {
                throw new RuntimeException(
                    'Tautan Midtrans tidak valid.'
                );
            }

            $this->run(
                "INSERT INTO pembayaran_gateway
                 (
                     id_pesanan, order_id, jumlah, tautan,
                     status_gateway, snap_token
                 )
                 VALUES (?, ?, ?, ?, 'pending', ?)",
                [
                    $id,
                    $order,
                    $b['jumlah'],
                    $url,
                    $j['token'],
                ]
            );

            return $url;
        });
    }

    public static function keputusanLunas(
        array $p,
        array $b,
        string $order,
        string $waktu
    ): string {
        if (
            !empty($b['gateway_lunas']) &&
            $b['gateway_lunas'] !== $order
        ) {
            return 'refund_ganda';
        }

        if ($p['status'] === 'dibatalkan') {
            return 'refund';
        }

        if ($p['status'] === 'diterima') {
            return $b['batas_bayar'] &&
                $waktu > $b['batas_bayar']
                    ? 'refund_telat'
                    : 'jemput';
        }

        return $p['status'] === 'selesai'
            ? 'saldo'
            : 'simpan';
    }

    private function kredit(array $p, array $b): void
    {
        if ($b['saldo_dicatat']) return;

        if ($p['metode_pembayaran'] === 'non_tunai') {
            $this->run(
                "INSERT INTO transaksi_saldo
                 (id_driver, id_pesanan, jenis, jumlah)
                 VALUES (?, ?, 'pendapatan', ?)",
                [
                    $p['id_driver'],
                    $p['id_pesanan'],
                    $b['jumlah'],
                ]
            );
        }

        if ((int)$b['komisi_jumlah'] > 0) {
            $this->run(
                "INSERT INTO transaksi_saldo
                 (id_driver, id_pesanan, jenis, jumlah)
                 VALUES (?, ?, 'komisi', ?)",
                [
                    $p['id_driver'],
                    $p['id_pesanan'],
                    $b['komisi_jumlah'],
                ]
            );
        }

        $this->run(
            'UPDATE pembayaran SET saldo_dicatat = 1
             WHERE id_pesanan = ?',
            [$p['id_pesanan']]
        );
    }

    public function sinkron(string $order): string
    {
        $g = $this->one(
            'SELECT * FROM pembayaran_gateway WHERE order_id = ?',
            [$order]
        );

        if (!$g) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }

        // Status selalu diperiksa langsung ke server Midtrans.
        $j = $this->api(
            'GET',
            '/v2/' . rawurlencode($order) . '/status'
        );

        $st = (string)($j['transaction_status'] ?? '');

        if ($st === 'not_found') {
            $this->run(
                'UPDATE pembayaran_gateway
                 SET diperiksa_pada = NOW()
                 WHERE order_id = ?',
                [$order]
            );

            return $st;
        }

        $amount = (string)($j['gross_amount'] ?? '');

        if (
            ($j['order_id'] ?? '') !== $order ||
            !preg_match('/^[0-9]+(?:[.]0{1,2})?$/D', $amount) ||
            (int)$amount !== (int)$g['jumlah'] ||
            ($j['currency'] ?? 'IDR') !== 'IDR'
        ) {
            throw new RuntimeException(
                'Data pembayaran tidak cocok.'
            );
        }

        $lunas = $st === 'settlement' ||
            (
                $st === 'capture' &&
                ($j['fraud_status'] ?? '') === 'accept'
            );

        $tanggal = strtotime(
            (string)($j['settlement_time'] ?? '')
        );

        $waktu = $tanggal
            ? date('Y-m-d H:i:s', $tanggal)
            : date('Y-m-d H:i:s');

        $berubah = false;

        $hasil = $this->tx(function () use (
            $g,
            $order,
            $st,
            $lunas,
            $waktu,
            &$berubah
        ) {
            $p = $this->kunci((int)$g['id_pesanan']);

            $b = $this->one(
                'SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE',
                [$g['id_pesanan']]
            );

            if (!$b || (int)$b['jumlah'] !== (int)$g['jumlah']) {
                throw new RuntimeException('Tagihan tidak cocok.');
            }

            $this->run(
                'UPDATE pembayaran_gateway
                 SET status_gateway = ?,
                     terbayar = GREATEST(terbayar, ?),
                     diperiksa_pada = NOW()
                 WHERE order_id = ?',
                [$st, $lunas ? 1 : 0, $order]
            );

            if (!$lunas) {
                if (
                    in_array(
                        $st,
                        ['expire', 'cancel', 'deny', 'failure'],
                        true
                    ) &&
                    $p['status'] === 'diterima' &&
                    $b['status'] !== 'berhasil'
                ) {
                    $this->run(
                        "UPDATE pesanan
                         SET status = 'dibatalkan',
                             dibatalkan_oleh = 'sistem',
                             alasan_batal =
                                'Pembayaran tidak berhasil atau kedaluwarsa'
                         WHERE id_pesanan = ?",
                        [$p['id_pesanan']]
                    );

                    $this->run(
                        "UPDATE pembayaran SET status = 'gagal'
                         WHERE id_pesanan = ?",
                        [$p['id_pesanan']]
                    );
                }

                return $st;
            }

            $aksi = self::keputusanLunas(
                $p,
                $b,
                $order,
                $waktu
            );

            if ($aksi === 'refund_ganda') {
                $this->antri($g, 'Pembayaran ganda');
                return 'pengembalian';
            }

            $this->run(
                "UPDATE pembayaran
                 SET status = 'berhasil',
                     gateway_lunas = ?,
                     dibayar_pada = COALESCE(dibayar_pada, ?)
                 WHERE id_pesanan = ?",
                [$order, $waktu, $p['id_pesanan']]
            );

            if ($aksi === 'refund_telat') {
                $this->run(
                    "UPDATE pesanan
                     SET status = 'dibatalkan',
                         dibatalkan_oleh = 'sistem',
                         alasan_batal =
                            'Pembayaran melewati batas waktu'
                     WHERE id_pesanan = ?",
                    [$p['id_pesanan']]
                );
            }

            if (in_array($aksi, ['refund', 'refund_telat'], true)) {
                $this->antri(
                    $g,
                    $aksi === 'refund_telat'
                        ? 'Pembayaran terlambat'
                        : 'Pesanan dibatalkan'
                );

                return 'pengembalian';
            }

            if ($aksi === 'jemput') {
                $this->run(
                    "UPDATE pesanan SET status = 'menuju_jemput'
                     WHERE id_pesanan = ?",
                    [$p['id_pesanan']]
                );

                $berubah = true;
            }

            if ($aksi === 'saldo') {
                $this->kredit($p, $b);
            }

            return 'berhasil';
        });

        if ($berubah) {
            $this->kabari(
                (int)$g['id_pesanan'],
                'Pembayaran terkonfirmasi. Driver dapat melanjutkan penjemputan.'
            );
        }

        return $hasil;
    }

    public function cekPesanan(int $id): string
    {
        $rows = $this->all(
            'SELECT order_id FROM pembayaran_gateway
             WHERE id_pesanan = ?',
            [$id]
        );

        foreach ($rows as $g) {
            $this->sinkron($g['order_id']);
        }

        $this->kedaluwarsa();

        $info = $this->info($id);

        if ($info['refund']) {
            return 'pengembalian';
        }

        return $info['bayar']['status'] ?? 'menunggu';
    }

    public function batalkan(
        int $id,
        string $oleh,
        string $alasan,
        array $statusBoleh
    ): bool {
        $ok = $this->tx(function () use (
            $id,
            $oleh,
            $alasan,
            $statusBoleh
        ) {
            $p = $this->kunci($id);

            if (
                !in_array($p['status'], $statusBoleh, true) ||
                !in_array(
                    $p['status'],
                    [
                        'mencari_driver',
                        'negosiasi',
                        'diterima',
                        'menuju_jemput',
                    ],
                    true
                )
            ) {
                return false;
            }

            $this->run(
                "UPDATE pesanan
                 SET status = 'dibatalkan',
                     dibatalkan_oleh = ?,
                     alasan_batal = ?
                 WHERE id_pesanan = ?",
                [$oleh, $alasan, $id]
            );

            $this->run(
                "UPDATE penawaran SET status = 'kedaluwarsa'
                 WHERE id_pesanan = ? AND status = 'menunggu'",
                [$id]
            );

            $rows = $this->all(
                'SELECT * FROM pembayaran_gateway
                 WHERE id_pesanan = ? AND terbayar = 1',
                [$id]
            );

            foreach ($rows as $g) {
                $this->antri($g, $alasan);
            }

            return true;
        });

        if ($ok) {
            $this->kabari(
                $id,
                'Pesanan dibatalkan. Pembayaran yang sudah terverifikasi masuk proses pengembalian penuh.'
            );
        }

        return $ok;
    }

    public function kedaluwarsa(): void
    {
        $rows = $this->all(
            "SELECT p.id_pesanan
             FROM pesanan p
             JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
             WHERE p.status = 'diterima'
               AND p.metode_pembayaran = 'non_tunai'
               AND b.batas_bayar < ?
             LIMIT 30",
            [date('Y-m-d H:i:s')]
        );

        foreach ($rows as $r) {
            $this->batalkan(
                (int)$r['id_pesanan'],
                'sistem',
                'Batas pembayaran 10 menit habis',
                ['diterima']
            );
        }
    }

    public function selesaikan(int $id, int $driver): bool
    {
        return $this->tx(function () use ($id, $driver) {
            $p = $this->kunci($id);

            $b = $this->one(
                'SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE',
                [$id]
            );

            if (
                (int)$p['id_driver'] !== $driver ||
                $p['status'] !== 'dalam_perjalanan' ||
                !$b
            ) {
                return false;
            }

            if (
                $p['metode_pembayaran'] === 'non_tunai' &&
                (
                    $b['status'] !== 'berhasil' ||
                    !$b['gateway_lunas']
                )
            ) {
                return false;
            }

            if ($p['metode_pembayaran'] === 'tunai') {
                $this->run(
                    "UPDATE pembayaran
                     SET status = 'berhasil',
                         dibayar_pada = NOW()
                     WHERE id_pesanan = ?",
                    [$id]
                );
            }

            $this->run(
                "UPDATE pesanan
                 SET status = 'selesai', selesai_pada = NOW()
                 WHERE id_pesanan = ?",
                [$id]
            );

            $this->kredit($p, $b);

            return true;
        });
    }

    // Dipanggil oleh proses latar belakang.
    public function rawat(): void
    {
        $rows = $this->all(
            "SELECT * FROM pembayaran_gateway
             WHERE terbayar = 0
               AND status_gateway NOT IN (
                   'expire', 'cancel', 'deny', 'failure'
               )
               AND (
                   diperiksa_pada IS NULL OR
                   diperiksa_pada <
                       DATE_SUB(NOW(), INTERVAL 30 SECOND)
               )
             ORDER BY COALESCE(
                 diperiksa_pada,
                 '1970-01-01'
             )
             LIMIT 10"
        );

        foreach ($rows as $g) {
            try {
                $this->notifikasiPending();

$st = $this->sinkron($g['order_id']);
                $st = $this->sinkron($g['order_id']);

                $p = $this->one(
                    'SELECT status FROM pesanan
                     WHERE id_pesanan = ?',
                    [$g['id_pesanan']]
                );

                if (
                    $p &&
                    $p['status'] === 'dibatalkan' &&
                    !in_array(
                        $st,
                        ['berhasil', 'pengembalian'],
                        true
                    )
                ) {
                    if ($st === 'not_found') {
                        $token = $g['snap_token'] ?:
                            basename(
                                (string)parse_url(
                                    $g['tautan'],
                                    PHP_URL_PATH
                                )
                            );

                        $this->api(
                            'POST',
                            '/snap/v1/transactions/' .
                            rawurlencode($token) . '/cancel'
                        );

                        $this->run(
                            "UPDATE pembayaran_gateway
                             SET status_gateway = 'cancel'
                             WHERE id_gateway = ?
                               AND terbayar = 0",
                            [$g['id_gateway']]
                        );
                    } elseif ($st === 'pending') {
                        $this->api(
                            'POST',
                            '/v2/' .
                            rawurlencode($g['order_id']) .
                            '/expire'
                        );

                        $this->sinkron($g['order_id']);
                    }
                }
            } catch (Throwable $e) {
                error_log(
                    'Rekonsiliasi ' . $g['order_id'] .
                    ': ' . $e->getMessage()
                );
            }
        }

        $this->kedaluwarsa();
    }

    public function info(int $id): array
    {
        return [
            'bayar' => $this->one(
                'SELECT * FROM pembayaran WHERE id_pesanan = ?',
                [$id]
            ),
            'refund' => $this->all(
                'SELECT * FROM pengembalian_dana
                 WHERE id_pesanan = ? ORDER BY id_refund',
                [$id]
            ),
        ];
    }

    public function tujuanRefund(
        int $id,
        int $penumpang,
        string $tujuan
    ): void {
        if (panjang($tujuan) < 6 || panjang($tujuan) > 255) {
            throw new RuntimeException(
                'Isi tujuan pengembalian 6–255 karakter.'
            );
        }

        $this->run(
            "UPDATE pengembalian_dana r
             JOIN pesanan p ON p.id_pesanan = r.id_pesanan
             SET r.tujuan = ?
             WHERE p.id_pesanan = ?
               AND p.id_penumpang = ?
               AND r.status = 'diajukan'",
            [$tujuan, $id, $penumpang]
        );
    }

    public function daftarRefund(): array
    {
        return $this->all(
            "SELECT r.*, u.nama
             FROM pengembalian_dana r
             JOIN pesanan p ON p.id_pesanan = r.id_pesanan
             JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
             JOIN users u ON u.id_user = pn.id_user
             ORDER BY
                (r.status = 'diajukan') DESC,
                r.id_refund DESC
             LIMIT 100"
        );
    }

    public function tandaiRefund(
        int $id,
        int $admin,
        string $referensi
    ): bool {
        return $this->run(
            "UPDATE pengembalian_dana
             SET status = 'selesai',
                 referensi = ?,
                 id_admin = ?,
                 selesai_pada = NOW()
             WHERE id_refund = ?
               AND status = 'diajukan'
               AND tujuan IS NOT NULL",
            [$referensi, $admin, $id]
        ) > 0;
    }

    public function notifikasiPending(?int $id = null): void
{
    $sql = <<<'SQL'
SELECT p.id_pesanan
FROM pesanan p
JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
JOIN penumpang pn ON pn.id_penumpang = p.id_penumpang
JOIN driver d ON d.id_driver = p.id_driver
WHERE p.status = 'diterima'
  AND p.metode_pembayaran = 'non_tunai'
  AND b.status = 'menunggu'
  AND b.batas_bayar > ?
  AND (
      NOT EXISTS (
          SELECT 1 FROM notifikasi n
          WHERE n.id_user = pn.id_user
            AND n.kunci_event = CONCAT(
                'bayar-pending-penumpang-',
                p.id_pesanan
            )
      )
      OR NOT EXISTS (
          SELECT 1 FROM notifikasi n
          WHERE n.id_user = d.id_user
            AND n.kunci_event = CONCAT(
                'bayar-pending-driver-',
                p.id_pesanan
            )
      )
      OR (
          b.batas_bayar <= ?
          AND NOT EXISTS (
              SELECT 1 FROM notifikasi n
              WHERE n.id_user = pn.id_user
                AND n.kunci_event = CONCAT(
                    'bayar-reminder-',
                    p.id_pesanan
                )
          )
      )
  )
  AND (? IS NULL OR p.id_pesanan = ?)
ORDER BY b.batas_bayar
LIMIT 50
SQL;

    try {
        $rows = $this->all($sql, [
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s', time() + 120),
            $id,
            $id,
        ]);
    } catch (Throwable $e) {
        error_log(
            'Seleksi notifikasi pending: ' .
            $e->getMessage()
        );

        return;
    }

    foreach ($rows as $r) {
        $idPesanan = (int)$r['id_pesanan'];

        try {
            $this->tx(function () use ($idPesanan) {
                // Periksa lagi di dalam transaksi agar
                // pesanan yang sudah dibayar tidak diingatkan.
                $p = $this->kunci($idPesanan);

                $b = $this->one(
                    'SELECT * FROM pembayaran
                     WHERE id_pesanan = ? FOR UPDATE',
                    [$idPesanan]
                );

                if (
                    !$b ||
                    $p['status'] !== 'diterima' ||
                    $p['metode_pembayaran'] !== 'non_tunai' ||
                    $b['status'] !== 'menunggu' ||
                    !$b['batas_bayar']
                ) {
                    return;
                }

                $sisa = strtotime($b['batas_bayar']) - time();

                if ($sisa <= 0) {
                    return;
                }

                $idPenumpang = (int)$this->val(
                    'SELECT id_user FROM penumpang
                     WHERE id_penumpang = ?',
                    [$p['id_penumpang']]
                );

                $idDriver = (int)$this->val(
                    'SELECT id_user FROM driver
                     WHERE id_driver = ?',
                    [$p['id_driver']]
                );

                if (!$idPenumpang || !$idDriver) {
                    return;
                }

                $batas = date(
                    'd/m/Y H:i',
                    strtotime($b['batas_bayar'])
                );

                $notif = new Notifikasi();

                // Notifikasi awal untuk penumpang.
                $notif->kirimSekali(
                    $idPenumpang,
                    'bayar-pending-penumpang-' . $idPesanan,
                    'Selesaikan pembayaran perjalanan',
                    'Harga sudah disepakati. Batas pembayaran ' .
                    $batas . ' WIB. Jika sudah membayar, ' .
                    'buka pesanan dan periksa status pembayaran.',
                    'penumpang/pesanan/' . $idPesanan,
                    $idPesanan
                );

                // Notifikasi awal untuk driver.
                $notif->kirimSekali(
                    $idDriver,
                    'bayar-pending-driver-' . $idPesanan,
                    'Menunggu pembayaran penumpang',
                    'Harga sudah disepakati. Tunggu pembayaran ' .
                    'terkonfirmasi sebelum menjemput. ' .
                    'Batas pembayaran ' . $batas . ' WIB.',
                    'driver/pesanan/' . $idPesanan,
                    $idPesanan
                );

                // Satu pengingat saat tersisa maksimal 2 menit.
                if ($sisa <= 120) {
                    $notif->kirimSekali(
                        $idPenumpang,
                        'bayar-reminder-' . $idPesanan,
                        'Batas pembayaran hampir habis',
                        'Waktu pembayaran tersisa kurang lebih ' .
                        (int)ceil($sisa / 60) .
                        ' menit. Jika sudah membayar, segera ' .
                        'periksa status pada detail pesanan.',
                        'penumpang/pesanan/' . $idPesanan,
                        $idPesanan
                    );
                }
            });
        } catch (Throwable $e) {
            error_log(
                'Notifikasi pending pesanan ' .
                $idPesanan . ': ' . $e->getMessage()
            );
        }
    }
}
}
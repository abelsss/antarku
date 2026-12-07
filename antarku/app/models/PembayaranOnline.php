<?php

class PembayaranOnline extends Model
{
    private function konfigurasi(): array
    {
        $c = require ROOT . '/config/midtrans.php';

        if (empty($c['server_key'])) {
            throw new RuntimeException('Server Key Midtrans belum diisi.');
        }

        return $c;
    }

    private function api(
        string $method,
        string $path,
        ?array $body = null
    ): array {
        $c = $this->konfigurasi();
        $snap = $method === 'POST';

        $host = $snap
            ? ($c['production']
                ? 'https://app.midtrans.com'
                : 'https://app.sandbox.midtrans.com')
            : ($c['production']
                ? 'https://api.midtrans.com'
                : 'https://api.sandbox.midtrans.com');

        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi cURL PHP belum aktif.');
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
            CURLOPT_TIMEOUT => 20,
        ]);

        if ($snap) {
            curl_setopt($h, CURLOPT_POST, true);
            curl_setopt(
                $h,
                CURLOPT_POSTFIELDS,
                json_encode($body, JSON_THROW_ON_ERROR)
            );
        }

        $raw = curl_exec($h);
        $http = curl_getinfo($h, CURLINFO_HTTP_CODE);
        curl_close($h);

        if ($raw === false || $http < 200 || $http >= 300) {
            throw new RuntimeException(
                'Midtrans belum dapat dihubungi. Coba lagi.'
            );
        }

        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new RuntimeException('Respons Midtrans tidak valid.');
        }

        return $data;
    }

    public function mulai(int $id, int $idPenumpang): string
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
                (int)$p['id_penumpang'] !== $idPenumpang ||
                $p['status'] !== 'selesai' ||
                $p['metode_pembayaran'] !== 'non_tunai'
            ) {
                throw new RuntimeException(
                    'Pesanan belum dapat dibayar secara online.'
                );
            }

            $b = $this->one(
                "SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE",
                [$id]
            );

            if (!$b || $b['status'] === 'berhasil') {
                throw new RuntimeException(
                    'Pembayaran tidak tersedia atau sudah lunas.'
                );
            }

            if (
                (int)$b['jumlah'] !== (int)$p['harga_disepakati'] ||
                (int)$b['jumlah'] <= 0
            ) {
                throw new RuntimeException(
                    'Nominal pembayaran tidak sesuai.'
                );
            }

            $g = $this->one(
                "SELECT * FROM pembayaran_gateway
                 WHERE id_pesanan = ?
                 ORDER BY id_gateway DESC LIMIT 1",
                [$id]
            );

            // Gunakan kembali transaksi yang masih aktif.
            if (
                $g &&
                !in_array(
                    $g['status_gateway'],
                    ['expire', 'cancel', 'deny', 'failure'],
                    true
                )
            ) {
                $this->db->commit();
                return $g['tautan'];
            }

            $order = 'ANTARKU-' . $id . '-' . bin2hex(random_bytes(8));

            $j = $this->api('POST', '/snap/v1/transactions', [
    'transaction_details' => [
        'order_id' => $order,
        'gross_amount' => (int)$b['jumlah'],
    ],
    'callbacks' => [
        'finish' => 'http://localhost/antarku/antarku/penumpang/pesanan/' . $id,
    ],
]);

            $tautan = (string)($j['redirect_url'] ?? '');
            $c = $this->konfigurasi();

            $host = $c['production']
                ? 'app.midtrans.com'
                : 'app.sandbox.midtrans.com';

            if (
                parse_url($tautan, PHP_URL_SCHEME) !== 'https' ||
                parse_url($tautan, PHP_URL_HOST) !== $host
            ) {
                throw new RuntimeException(
                    'Tautan pembayaran tidak valid.'
                );
            }

            $this->run(
                "INSERT INTO pembayaran_gateway
                 (id_pesanan, order_id, jumlah, tautan, status_gateway)
                 VALUES (?, ?, ?, ?, 'pending')",
                [$id, $order, $b['jumlah'], $tautan]
            );

            $this->db->commit();
            return $tautan;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function cekPesanan(int $id): string
    {
        $g = $this->one(
            "SELECT order_id FROM pembayaran_gateway
             WHERE id_pesanan = ?
             ORDER BY id_gateway DESC LIMIT 1",
            [$id]
        );

        if (!$g) {
            throw new RuntimeException(
                'Belum ada transaksi. Klik Bayar online dahulu.'
            );
        }

        return $this->sinkron($g['order_id']);
    }

    public function sinkron(string $order): string
    {
        $g = $this->one(
            "SELECT * FROM pembayaran_gateway WHERE order_id = ?",
            [$order]
        );

        if (!$g) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }

        // Verifikasi langsung ke Midtrans, bukan dari browser
        // atau status yang dikirim dalam isi notifikasi.
        $j = $this->api(
            'GET',
            '/v2/' . rawurlencode($order) . '/status'
        );

        $amount = (string)($j['gross_amount'] ?? '');

        if (
            ($j['order_id'] ?? '') !== $order ||
            !preg_match('/^[0-9]+(?:[.]0{1,2})?$/D', $amount) ||
            (int)$amount !== (int)$g['jumlah'] ||
            ($j['currency'] ?? 'IDR') !== 'IDR'
        ) {
            throw new RuntimeException('Data transaksi tidak cocok.');
        }

        $st = (string)($j['transaction_status'] ?? '');

        $lunas = $st === 'settlement' ||
            (
                $st === 'capture' &&
                ($j['fraud_status'] ?? '') === 'accept'
            );

        $this->db->beginTransaction();

        try {
            // Kunci pesanan agar notifikasi bersamaan
            // tidak menghasilkan pendapatan ganda.
            $p = $this->one(
                "SELECT * FROM pesanan
                 WHERE id_pesanan = ? FOR UPDATE",
                [$g['id_pesanan']]
            );

            $b = $this->one(
                "SELECT * FROM pembayaran
                 WHERE id_pesanan = ? FOR UPDATE",
                [$g['id_pesanan']]
            );

            if (
                !$p ||
                !$b ||
                $p['status'] !== 'selesai' ||
                $p['metode_pembayaran'] !== 'non_tunai' ||
                empty($p['id_driver']) ||
                (int)$b['jumlah'] !== (int)$g['jumlah']
            ) {
                throw new RuntimeException(
                    'Data pesanan tidak sesuai.'
                );
            }

            if ($b['status'] === 'berhasil') {
                $this->db->commit();
                return 'berhasil';
            }

            $this->run(
                "UPDATE pembayaran_gateway
                 SET status_gateway = ? WHERE order_id = ?",
                [$st, $order]
            );

            if ($lunas) {
                $this->run(
                    "UPDATE pembayaran
                     SET status = 'berhasil', dibayar_pada = NOW()
                     WHERE id_pesanan = ?",
                    [$p['id_pesanan']]
                );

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
            } else {
                $status = in_array(
                    $st,
                    ['expire', 'cancel', 'deny', 'failure'],
                    true
                ) ? 'gagal' : 'menunggu';

                $this->run(
                    "UPDATE pembayaran SET status = ?
                     WHERE id_pesanan = ?",
                    [$status, $p['id_pesanan']]
                );
            }

            $this->db->commit();

            return $lunas ? 'berhasil' : $st;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
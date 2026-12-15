<?php

class PembayaranController extends Controller
{
    private function pemilik(int $id): void
    {
        $this->guard('penumpang');

        $p = (new Pesanan())->detail($id);

        if (
            !$p ||
            (int)$p['id_penumpang'] !==
                (int)$_SESSION['penumpang_id']
        ) {
            http_response_code(403);
            exit('Pesanan bukan milik akun ini.');
        }
    }

    public function bayar(int $id): void
    {
        $this->pemilik($id);

        if (($_POST['setuju_kebijakan'] ?? '') !== '1') {
    $this->back(
        'penumpang/pesanan/' . $id,
        'Setujui ketentuan pembayaran dan pembatalan terlebih dahulu.'
    );
}

        try {
            $tautan = (new PembayaranOnline())->mulai(
                $id,
                (int)$_SESSION['penumpang_id']
            );
        } catch (Throwable $e) {
            error_log('Pembayaran mulai: ' . $e->getMessage());

            $this->back(
                'penumpang/pesanan/' . $id,
                'Pembayaran belum dapat dibuka. Periksa konfigurasi atau coba lagi.'
            );
        }

        header('Location: ' . $tautan, true, 303);
        exit;
    }

    public function cek(int $id): void
{
    $this->pemilik($id);

    try {
        $st = (new PembayaranOnline())->cekPesanan($id);
    } catch (Throwable $e) {
        error_log($e->getMessage());

        $this->back(
            'penumpang/pesanan/' . $id,
            'Belum dapat memeriksa pembayaran. Coba lagi.'
        );
    }

    $pesan = [
        'berhasil' => 'Pembayaran terkonfirmasi.',
        'pengembalian' =>
            'Ada pengembalian dana. Periksa rinciannya di bawah.',
        'gagal' => 'Pembayaran gagal atau kedaluwarsa.',
    ][$st] ?? 'Pembayaran masih menunggu konfirmasi.';

    $this->back(
        'penumpang/pesanan/' . $id,
        $pesan,
        in_array(
            $st,
            ['berhasil', 'pengembalian'],
            true
        ) ? 'ok' : 'error'
    );
}

public function tujuanRefund(int $id): void
{
    $this->pemilik($id);

    $tujuan = trim($_POST['tujuan'] ?? '');

    if (panjang($tujuan) < 6 || panjang($tujuan) > 255) {
        $this->back(
            'penumpang/pesanan/' . $id,
            'Isi tujuan pengembalian sepanjang 6–255 karakter.'
        );
    }

    try {
        (new PembayaranOnline())->tujuanRefund(
            $id,
            (int)$_SESSION['penumpang_id'],
            $tujuan
        );
    } catch (Throwable $e) {
        error_log($e->getMessage());

        $this->back(
            'penumpang/pesanan/' . $id,
            'Tujuan pengembalian belum dapat disimpan.'
        );
    }

    $this->back(
        'penumpang/pesanan/' . $id,
        'Tujuan pengembalian disimpan.',
        'ok'
    );
}

    public function notifikasi(): void
    {
        $raw = file_get_contents(
            'php://input',
            false,
            null,
            0,
            65537
        );

        $j = strlen($raw) <= 65536
            ? json_decode($raw, true)
            : null;

        $order = is_array($j)
            ? ($j['order_id'] ?? null)
            : null;

        if (
            !is_string($order) ||
            !preg_match(
                '/^ANTARKU-[0-9]+-[a-f0-9]{16}$/D',
                $order
            )
        ) {
            $this->json(['ok' => false], 400);
        }

        try {
            (new PembayaranOnline())->sinkron($order);
        } catch (Throwable $e) {
            error_log(
                'Pembayaran notifikasi: ' . $e->getMessage()
            );

            $this->json(['ok' => false], 503);
        }

        $this->json(['ok' => true]);
    }
}
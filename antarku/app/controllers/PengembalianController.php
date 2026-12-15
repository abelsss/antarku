<?php

class PengembalianController extends AdmController
{
    public function index(): void
    {
        $this->guardAdmin();

        $this->renderAdm('pengembalian', [
            'title' => 'Pengembalian Dana',
            'active' => 'pengembalian',
            'pageSubtitle' =>
                'Pengembalian penuh untuk pembatalan dan pembayaran ganda.',
            'items' => (new PembayaranOnline())->daftarRefund(),
        ]);
    }

    public function selesai(int $id): void
    {
        $this->guardAdmin();

        $ref = trim($_POST['referensi'] ?? '');

        if (
            ($_POST['konfirmasi'] ?? '') !== '1' ||
            panjang($ref) < 6 ||
            panjang($ref) > 100
        ) {
            $this->back(
                'adm/pengembalian',
                'Isi referensi 6–100 karakter dan konfirmasi pengembalian.'
            );
        }

        $ok = (new PembayaranOnline())->tandaiRefund(
            $id,
            $this->adminId(),
            $ref
        );

        $this->back(
            'adm/pengembalian',
            $ok
                ? 'Catatan pengembalian disimpan.'
                : 'Belum ada tujuan pengembalian atau sudah selesai.',
            $ok ? 'ok' : 'error'
        );
    }
}
<?php
if ($p['metode_pembayaran'] !== 'non_tunai') return;

$info = (new PembayaranOnline())->info(
    (int)$p['id_pesanan']
);

$b = $info['bayar'];
$isPenumpang = $isPenumpang ?? false;
?>

<section class="card stack">
    <h3 class="h3">Pembayaran non-tunai</h3>

    <?php if (!$b): ?>
        <p class="muted">
            Tagihan tersedia setelah harga disepakati.
        </p>
    <?php else: ?>
        <strong class="price-lg">
            <?= rupiah($b['jumlah']) ?>
        </strong>

        <?php if ($b['status'] === 'berhasil'): ?>
            <span class="chip">
                Pembayaran terkonfirmasi
            </span>

            <p class="muted">
                <?= $p['status'] === 'dibatalkan'
                    ? 'Lihat proses pengembalian dana di bawah.'
                    : 'Pendapatan driver dicatat setelah perjalanan selesai.' ?>
            </p>

        <?php elseif ($p['status'] === 'diterima'): ?>
            <span class="chip chip-warn">
                Menunggu pembayaran
            </span>

            <p>
                Bayar sebelum
                <?= e(tanggal($b['batas_bayar'])) ?>.
            </p>

            <p class="muted">
                Driver menunggu pembayaran sebelum menjemput.
            </p>

        <?php elseif ($p['status'] === 'dibatalkan'): ?>
            <p class="muted">
                Pesanan dibatalkan. Jika pembayaran tetap masuk,
                dana akan direkonsiliasi untuk pengembalian.
            </p>

        <?php else: ?>
            <p class="muted">
                Status pembayaran:
                <?= e($b['status']) ?>.
            </p>
        <?php endif ?>

        <?php if (
            $isPenumpang &&
            $b['status'] !== 'berhasil' &&
            (
                $p['status'] === 'diterima' ||
                (
                    $p['status'] === 'selesai' &&
                    !$b['batas_bayar']
                )
            )
        ): ?>
            <form
                method="post"
                action="<?= url(
                    'penumpang/pesanan/' .
                    $p['id_pesanan'] . '/bayar'
                ) ?>"
                class="stack"
            >
                <?= csrf_field() ?>

                <label style="display:flex;align-items:flex-start;gap:10px">
                    <input
                        type="checkbox"
                        name="setuju_kebijakan"
                        value="1"
                        required
                    >

                    <span>
                        Pembatalan sebelum perjalanan dimulai
                        mendapatkan pengembalian penuh.
                        Pengembalian diproses admin; dana belum
                        dianggap kembali sampai proses selesai.
                        Saya menyetujui ketentuan ini.
                    </span>
                </label>

                <button class="btn btn-primary">
                    Bayar sekarang
                </button>
            </form>
        <?php endif ?>

        <?php if ($isPenumpang): ?>
            <form
                method="post"
                action="<?= url(
                    'penumpang/pesanan/' .
                    $p['id_pesanan'] . '/cek-pembayaran'
                ) ?>"
            >
                <?= csrf_field() ?>

                <button class="btn btn-outline">
                    Periksa pembayaran
                </button>
            </form>
        <?php endif ?>
    <?php endif ?>

    <?php foreach ($info['refund'] as $r): ?>
        <div class="card-soft stack">
            <strong>
                Pengembalian <?= rupiah($r['jumlah']) ?>
            </strong>

            <p><?= e($r['alasan']) ?></p>

            <?php if ($r['status'] === 'selesai'): ?>
                <p>Ditandai selesai oleh admin.</p>

                <small>
                    Referensi:
                    <?= e($r['referensi']) ?>
                </small>
            <?php else: ?>
                <p>
                    Menunggu proses admin.
                    Dana belum dikonfirmasi kembali.
                </p>

                <?php if ($isPenumpang): ?>
                    <form
                        method="post"
                        action="<?= url(
                            'penumpang/pesanan/' .
                            $p['id_pesanan'] .
                            '/tujuan-refund'
                        ) ?>"
                        class="stack"
                    >
                        <?= csrf_field() ?>

                        <label for="tujuan-refund-<?= (int)$r['id_refund'] ?>">
                            Tujuan pengembalian
                        </label>

                        <input
                            class="input"
                            id="tujuan-refund-<?= (int)$r['id_refund'] ?>"
                            name="tujuan"
                            minlength="6"
                            maxlength="255"
                            value="<?= e($r['tujuan'] ?? '') ?>"
                            placeholder="Bank/dompet digital, nomor, dan nama pemilik"
                            required
                        >

                        <button class="btn btn-soft">
                            Simpan tujuan pengembalian
                        </button>
                    </form>
                <?php endif ?>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</section>
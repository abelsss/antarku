<?php
$st = $p['status'];

$jarakJemput = $jarakJemput ?? null;
$sudahUlasan = $sudahUlasan ?? false;
$catatan = $catatan ?? null;
$last = $last ?? null;
$tawaranSaya = $tawaranSaya ?? null;
$penumpang = $penumpang ?? [];

$namaPenumpang = $penumpang['nama'] ?? 'Penumpang';
$totalPerjalanan = (int)($penumpang['total'] ?? 0);
$isTunai = $p['metode_pembayaran'] === 'tunai';

$mode = [
    'diterima' => 'bayar',
    'menuju_jemput' => 'jemput',
    'dalam_perjalanan' => 'berjalan',
    'selesai' => 'selesai',
    'dibatalkan' => 'tutup',
][$st] ?? ($mode ?? 'tutup');

$jemputInfo = $jarakJemput !== null
    ? angka($jarakJemput) . ' km dari kamu'
    : '';

$rute = [
    'jemput' => $p['jemput_nama'],
    'tujuan' => $p['tujuan_nama'],
    'infoJ' => $jemputInfo,
    'infoT' => angka($p['jarak_km']) . ' km',
];

$pesanBatal = $isTunai
    ? 'Batalkan penjemputan? Pesanan akan dicarikan driver lain.'
    : 'Batalkan penjemputan? Pesanan ditutup. Jika pembayaran sudah masuk, pengembalian dana diproses admin.';
?>

<?php if ($mode === 'detail'): ?>

    <span class="chip chip-warn">PESANAN BARU</span>

    <h2 class="h2"><?= e($namaPenumpang) ?></h2>

    <p class="muted">
        <?= e(bintang($penumpang['rating'] ?? null)) ?>

        <?php if ($totalPerjalanan > 0): ?>
            · <?= $totalPerjalanan ?> perjalanan
        <?php endif ?>

        · <?= $isTunai ? 'Tunai' : 'Non-tunai' ?>
    </p>

    <?php if ($catatan): ?>
        <div class="alert alert-error">
            <?= e($catatan) ?>
        </div>
    <?php endif ?>

    <?php partial('rute', $rute) ?>

    <small class="muted">Tawaran penumpang</small>
    <div class="price-lg"><?= rupiah($p['tawaran_awal']) ?></div>

    <?php if (!$isTunai): ?>
        <p class="muted small">
            Setelah harga disepakati, tunggu pembayaran terkonfirmasi
            sebelum berangkat menjemput.
        </p>
    <?php endif ?>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/terima') ?>"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-primary btn-block">
            Terima · <?= rupiah($p['tawaran_awal']) ?>
        </button>
    </form>

    <a
        class="btn btn-soft btn-block"
        href="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/tawar') ?>"
    >
        Tawarkan harga lain
    </a>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/abaikan') ?>"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Tolak pesanan
        </button>
    </form>

<?php elseif ($mode === 'negosiasi' && $last): ?>

    <span class="chip chip-warn">PENAWARAN BALIK</span>

    <h2 class="h2">
        <?= e(nama_depan($namaPenumpang)) ?> mengajukan harga
    </h2>

    <p class="muted">
        Penawaranmu sebelumnya:
        <?= rupiah($tawaranSaya['nominal'] ?? $p['tawaran_awal']) ?>
    </p>

    <?php partial('rute', $rute) ?>

    <div class="card-soft">
        <small class="muted">TAWARAN PENUMPANG</small>

        <div class="price-lg">
            <?= rupiah($last['nominal']) ?>
        </div>
    </div>

    <form
        method="post"
        action="<?= url('driver/penawaran/' . (int)$last['id_penawaran'] . '/sepakat') ?>"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-primary btn-block">
            Sepakati · <?= rupiah($last['nominal']) ?>
        </button>
    </form>

    <a
        class="btn btn-soft btn-block"
        href="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/tawar') ?>"
    >
        Tawarkan harga baru
    </a>

    <form
        method="post"
        action="<?= url('driver/penawaran/' . (int)$last['id_penawaran'] . '/tolak') ?>"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Tolak &amp; lewati pesanan
        </button>
    </form>

<?php elseif ($mode === 'menunggu' && $last): ?>

    <div class="searching">
        <div class="spinner"></div>

        <h2 class="h2">Menunggu jawaban penumpang</h2>

        <p class="muted">
            Penawaranmu <?= rupiah($last['nominal']) ?>
            sudah terkirim ke <?= e(nama_depan($namaPenumpang)) ?>.
        </p>
    </div>

    <?php partial('rute', $rute) ?>

    <a class="btn btn-outline btn-block" href="<?= url('driver/pesanan') ?>">
        Kembali ke pesanan
    </a>

<?php elseif ($mode === 'bayar'): ?>

    <span class="chip chip-warn">MENUNGGU PEMBAYARAN</span>

    <h2 class="h2">Harga sudah disepakati</h2>

    <p class="muted">
        Tunggu pembayaran penumpang terkonfirmasi
        sebelum berangkat menjemput.
    </p>

    <div class="card-soft stack">
        <strong><?= e($namaPenumpang) ?></strong>
        <span><?= rupiah($p['harga_disepakati']) ?> · Non-tunai</span>

        <small class="muted">
            Halaman akan mengikuti perubahan status pembayaran
            melalui pembaruan pesanan.
        </small>
    </div>

    <?php partial('rute', $rute) ?>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/batal') ?>"
        onsubmit="return confirm('Batalkan pesanan ini? Jika pembayaran sudah masuk, pengembalian dana diproses admin.')"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Batalkan pesanan
        </button>
    </form>

<?php elseif ($mode === 'jemput'): ?>

    <span class="chip">MENUJU TITIK JEMPUT</span>

    <h2 class="h2">Jemput <?= e($namaPenumpang) ?></h2>

    <?php if ($jarakJemput !== null): ?>
        <p class="ok">
            <strong>
                <?= (int)eta_menit($jarakJemput) ?> menit lagi
                · <?= angka($jarakJemput) ?> km
            </strong>
        </p>
    <?php endif ?>

    <?php partial('rute', $rute) ?>

    <small class="muted">Harga disepakati</small>
    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>

    <p class="muted">
        <?= $isTunai
            ? 'Pembayaran tunai dilakukan setelah perjalanan selesai.'
            : 'Penjemputan dapat dilanjutkan setelah pembayaran terkonfirmasi.' ?>
    </p>

    <?php
    partial('aksi_hubungi', [
        'idPesanan' => $p['id_pesanan'],
        'telp' => $p['telp_penumpang'] ?? '',
    ]);
    ?>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/tiba') ?>"
        onsubmit="return confirm('Penumpang sudah dijemput dan siap memulai perjalanan?')"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-primary btn-block">
            Mulai perjalanan
        </button>
    </form>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/batal') ?>"
        onsubmit="return confirm(<?= e(json_encode($pesanBatal)) ?>)"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Batalkan penjemputan
        </button>
    </form>

<?php elseif ($mode === 'berjalan'): ?>

    <span class="chip">DALAM PERJALANAN</span>

    <h2 class="h2">Menuju <?= e($p['tujuan_nama']) ?></h2>

    <p class="muted">
        <?= e($namaPenumpang) ?>
        · Estimasi <?= (int)$p['estimasi_menit'] ?> menit
    </p>

    <?php partial('rute', $rute) ?>

    <small class="muted">
        Pembayaran <?= $isTunai ? 'tunai' : 'non-tunai' ?>
        · Harga disepakati
    </small>

    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>

    <?php
    partial('aksi_hubungi', [
        'idPesanan' => $p['id_pesanan'],
        'telp' => $p['telp_penumpang'] ?? '',
    ]);
    ?>

    <form
        method="post"
        action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/selesai') ?>"
        onsubmit="return confirm('Penumpang sudah tiba di tujuan dan perjalanan selesai?')"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-primary btn-block">
            Selesaikan perjalanan
        </button>
    </form>

    <a class="btn btn-outline btn-block" href="tel:112">
        Bantuan keselamatan
    </a>

<?php elseif ($mode === 'selesai'): ?>

    <span class="chip">SELESAI</span>

    <h2 class="h2">Perjalanan selesai</h2>

    <p class="muted">
        <?= e(tanggal($p['selesai_pada'])) ?>
        · <?= e($namaPenumpang) ?>
    </p>

    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>

    <?php partial('rute', $rute) ?>

    <?php if (!$sudahUlasan): ?>
        <form
            method="post"
            action="<?= url('driver/pesanan/' . (int)$p['id_pesanan'] . '/ulasan') ?>"
            class="stack card-soft"
        >
            <?= csrf_field() ?>

            <strong>Beri nilai untuk <?= e($namaPenumpang) ?></strong>

            <div class="stars">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input
                        type="radio"
                        id="driver-skor-<?= $i ?>"
                        name="skor"
                        value="<?= $i ?>"
                        <?= $i === 5 ? 'checked' : '' ?>
                        required
                    >
                    <label for="driver-skor-<?= $i ?>">★</label>
                <?php endfor ?>
            </div>

            <input
                class="input"
                name="komentar"
                maxlength="255"
                placeholder="Komentar (opsional)"
            >

            <button type="submit" class="btn btn-primary btn-block">
                Kirim penilaian
            </button>
        </form>
    <?php endif ?>

    <a class="btn btn-soft btn-block" href="<?= url('driver') ?>">
        Kembali ke beranda
    </a>

<?php else: ?>

    <span class="chip chip-bad">DITUTUP</span>

    <h2 class="h2">Pesanan sudah tidak aktif</h2>

    <p class="muted">
        <?= e(($p['alasan_batal'] ?? '') ?: 'Pesanan ini sudah tidak tersedia.') ?>
    </p>

    <a class="btn btn-primary btn-block" href="<?= url('driver/pesanan') ?>">
        Lihat pesanan lain
    </a>

<?php endif ?>

<?php
// Rincian pembayaran hanya untuk driver yang ditugaskan pada pesanan.
if (
    !in_array($mode, ['detail', 'negosiasi', 'menunggu'], true) &&
    (int)($p['id_driver'] ?? 0) > 0 &&
    (int)$p['id_driver'] === (int)($drv['id_driver'] ?? 0)
) {
    partial('status_pembayaran', [
        'p' => $p,
        'isPenumpang' => false,
    ]);
}
?>
<?php
$st = $p['status'];
$jemputInfo = $jarakJemput !== null ? angka($jarakJemput) . ' km dari kamu' : '';
$rute = ['jemput' => $p['jemput_nama'], 'tujuan' => $p['tujuan_nama'], 'infoJ' => $jemputInfo, 'infoT' => angka($p['jarak_km']) . ' km'];
$infoPnp = e($penumpang['nama']) . ' · ' . e(bintang($penumpang['rating'])) . ($penumpang['total'] ? ' · ' . (int)$penumpang['total'] . ' perjalanan' : '');
?>

<?php if ($mode === 'detail'): ?>
    <span class="chip chip-warn">PESANAN BARU</span>
    <h2 class="h2"><?= e($penumpang['nama']) ?></h2>
    <p class="muted"><?= e(bintang($penumpang['rating'])) ?><?= $penumpang['total'] ? ' · ' . (int)$penumpang['total'] . ' perjalanan' : '' ?> · <?= $p['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></p>
    <?php if ($catatan): ?><div class="alert alert-error"><?= e($catatan) ?></div><?php endif ?>
    <?php partial('rute', $rute) ?>
    <small class="muted">Tawaran penumpang</small>
    <div class="price-lg"><?= rupiah($p['tawaran_awal']) ?></div>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/terima') ?>"><?= csrf_field() ?>
        <button class="btn btn-primary btn-block">Terima · <?= rupiah($p['tawaran_awal']) ?></button></form>
    <a class="btn btn-soft btn-block" href="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/tawar') ?>">Tawarkan harga lain</a>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/abaikan') ?>"><?= csrf_field() ?>
        <button class="btn btn-outline btn-block">Tolak pesanan</button></form>

<?php elseif ($mode === 'negosiasi'): ?>
    <span class="chip chip-warn">PENAWARAN BALIK</span>
    <h2 class="h2"><?= e(nama_depan($penumpang['nama'])) ?> mengajukan harga</h2>
    <p class="muted">Penawaranmu sebelumnya: <?= $tawaranSaya ? rupiah($tawaranSaya['nominal']) : rupiah($p['tawaran_awal']) ?></p>
    <?php partial('rute', $rute) ?>
    <div class="card-soft"><small class="muted">PENAWARAN <?= e(strtoupper(nama_depan($penumpang['nama']))) ?></small><div class="price-lg"><?= rupiah($last['nominal']) ?></div></div>
    <form method="post" action="<?= url('driver/penawaran/' . $last['id_penawaran'] . '/sepakat') ?>"><?= csrf_field() ?>
        <button class="btn btn-primary btn-block">Sepakati · <?= rupiah($last['nominal']) ?></button></form>
    <a class="btn btn-soft btn-block" href="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/tawar') ?>">Tawarkan harga baru</a>
    <form method="post" action="<?= url('driver/penawaran/' . $last['id_penawaran'] . '/tolak') ?>"><?= csrf_field() ?>
        <button class="btn btn-outline btn-block">Tolak &amp; lewati pesanan</button></form>

<?php elseif ($mode === 'menunggu'): ?>
    <div class="searching"><div class="spinner"></div>
        <h2 class="h2">Menunggu jawaban penumpang</h2>
        <p class="muted">Penawaranmu <?= rupiah($last['nominal']) ?> sudah terkirim ke <?= e(nama_depan($penumpang['nama'])) ?>.</p></div>
    <?php partial('rute', $rute) ?>
    <a class="btn btn-outline btn-block" href="<?= url('driver/pesanan') ?>">Kembali ke pesanan</a>

<?php elseif ($mode === 'jemput'): ?>
    <span class="chip">MENUJU TITIK JEMPUT</span>
    <h2 class="h2">Jemput <?= e($penumpang['nama']) ?></h2>
    <?php if ($jarakJemput !== null): ?><p class="ok"><strong><?= (int)eta_menit($jarakJemput) ?> menit lagi · <?= angka($jarakJemput) ?> km</strong></p><?php endif ?>
    <?php partial('rute', $rute) ?>
    <small class="muted">Harga disepakati</small>
    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>
    <?php partial('aksi_hubungi', ['idPesanan' => $p['id_pesanan'], 'telp' => $p['telp_penumpang']]) ?>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/tiba') ?>"><?= csrf_field() ?>
        <button class="btn btn-primary btn-block">Saya sudah tiba</button></form>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/batal') ?>"
          onsubmit="return confirm('Batalkan penjemputan? Pesanan akan dicarikan driver lain.')"><?= csrf_field() ?>
        <button class="btn btn-outline btn-block">Batalkan penjemputan</button></form>

<?php elseif ($mode === 'berjalan'): ?>
    <span class="chip">DALAM PERJALANAN</span>
    <h2 class="h2">Menuju <?= e($p['tujuan_nama']) ?></h2>
    <p class="muted"><?= e($penumpang['nama']) ?> · Estimasi <?= (int)$p['estimasi_menit'] ?> menit</p>
    <?php partial('rute', $rute) ?>
    <small class="muted">Pembayaran <?= $p['metode_pembayaran'] === 'tunai' ? 'tunai' : 'non-tunai' ?> · Harga disepakati</small>
    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>
    <?php partial('aksi_hubungi', ['idPesanan' => $p['id_pesanan'], 'telp' => $p['telp_penumpang']]) ?>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/selesai') ?>"
          onsubmit="return confirm('Selesaikan perjalanan ini?')"><?= csrf_field() ?>
        <button class="btn btn-primary btn-block">Selesaikan perjalanan</button></form>
    <a class="btn btn-outline btn-block" href="tel:112">Bantuan keselamatan</a>

<?php elseif ($mode === 'selesai'): ?>
    <span class="chip">SELESAI</span>
    <h2 class="h2">Perjalanan selesai</h2>
    <p class="muted"><?= e(tanggal($p['selesai_pada'])) ?> · <?= e($penumpang['nama']) ?></p>
    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>
    <?php partial('rute', $rute) ?>
    <?php if (!$sudahUlasan): ?>
    <form method="post" action="<?= url('driver/pesanan/' . $p['id_pesanan'] . '/ulasan') ?>" class="stack card-soft"><?= csrf_field() ?>
        <strong>Beri nilai untuk <?= e($penumpang['nama']) ?></strong>
        <div class="stars"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= $i ?>" name="skor" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="s<?= $i ?>">★</label><?php endfor ?></div>
        <input class="input" name="komentar" maxlength="255" placeholder="Komentar (opsional)">
        <button class="btn btn-primary btn-block">Kirim penilaian</button>
    </form>
    <?php endif ?>
    <a class="btn btn-soft btn-block" href="<?= url('driver') ?>">Kembali ke beranda</a>

<?php else: ?>
    <span class="chip chip-bad">DITUTUP</span>
    <h2 class="h2">Pesanan sudah tidak aktif</h2>
    <p class="muted"><?= e($p['alasan_batal'] ?: 'Pesanan ini sudah selesai atau dibatalkan.') ?></p>
    <a class="btn btn-primary btn-block" href="<?= url('driver/pesanan') ?>">Lihat pesanan lain</a>
<?php endif ?>

<?php
$badgeMap = [
    'mencari_driver'   => 'adm-badge-warn',
    'negosiasi'        => 'adm-badge-warn',
    'diterima'         => 'adm-badge-info',
    'menuju_jemput'    => 'adm-badge-info',
    'dalam_perjalanan' => 'adm-badge-info',
    'selesai'          => 'adm-badge-ok',
    'dibatalkan'       => 'adm-badge-bad',
];
$cls = $badgeMap[$p['status']] ?? 'adm-badge-muted';
?>
<div>
    <a class="adm-back-link" href="<?= url('adm/pesanan') ?>">← Kembali ke Daftar Pesanan</a>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Pesanan #<?= (int)$p['id_pesanan'] ?> · <?= e($p['nama_layanan']) ?></h2>
            <p class="adm-card-sub">Dibuat pada <?= e(tanggal($p['dibuat_pada'])) ?></p>
        </div>
        <span class="adm-badge <?= $cls ?>"><?= e(status_label($p['status'])) ?></span>
    </div>
    <div class="adm-card-body">
        <div class="adm-kv-grid">
            <div class="adm-kv">
                <small>Lokasi Penjemputan</small>
                <strong><?= e($p['jemput_nama']) ?></strong>
                <span class="adm-cell-sub">Koordinat: <?= e($p['jemput_lat']) ?>, <?= e($p['jemput_lng']) ?></span>
            </div>
            <div class="adm-kv">
                <small>Lokasi Tujuan</small>
                <strong><?= e($p['tujuan_nama']) ?></strong>
                <span class="adm-cell-sub">Koordinat: <?= e($p['tujuan_lat']) ?>, <?= e($p['tujuan_lng']) ?></span>
            </div>
            <div class="adm-kv">
                <small>Jarak &amp; Estimasi Durasi</small>
                <strong><?= angka($p['jarak_km']) ?> km · <?= (int)$p['estimasi_menit'] ?> menit</strong>
            </div>
            <div class="adm-kv">
                <small>Tarif &amp; Metode Pembayaran</small>
                <strong class="adm-money">
                    <?= $p['harga_disepakati'] ? rupiah($p['harga_disepakati']) . ' (Disepakati)' : rupiah($p['tawaran_awal']) . ' (Tawaran Awal)' ?>
                </strong>
                <span class="adm-cell-sub">Tawaran awal: <?= rupiah($p['tawaran_awal']) ?> · <?= $p['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></span>
            </div>
            <div class="adm-kv">
                <small>Waktu Diterima / Dijemput / Selesai</small>
                <span>Diterima: <?= e(tanggal($p['diterima_pada'])) ?> · Dijemput: <?= e(tanggal($p['dijemput_pada'])) ?> · Selesai: <?= e(tanggal($p['selesai_pada'])) ?></span>
            </div>
            <div class="adm-kv">
                <small>Pembatalan (jika ada)</small>
                <span>
                    <?= $p['status'] === 'dibatalkan' ? ('Oleh ' . e($p['dibatalkan_oleh'] ?: '-') . ($p['alasan_batal'] ? ': ' . e($p['alasan_batal']) : '')) : ('Tidak dibatalkan' . ($p['driver_batal'] > 0 ? ' (pernah dilepas driver ' . (int)$p['driver_batal'] . 'x)' : '')) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <h3>Informasi Penumpang</h3>
            <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/pengguna/' . (int)$p['user_penumpang']) ?>">Profil Pengguna</a>
        </div>
        <div class="adm-card-body">
            <div class="adm-kv-grid">
                <div class="adm-kv"><small>Nama Penumpang</small><strong><?= e($p['nama_penumpang']) ?></strong></div>
                <div class="adm-kv"><small>No. Telepon</small><strong><?= e($p['telp_penumpang']) ?></strong></div>
                <div class="adm-kv"><small>Email</small><strong><?= e($p['email_penumpang']) ?></strong></div>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h3>Informasi Driver &amp; Kendaraan</h3>
            <?php if ($p['id_driver']): ?>
                <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/driver/' . (int)$p['id_driver']) ?>">Profil Driver</a>
            <?php endif ?>
        </div>
        <div class="adm-card-body">
            <?php if (!$p['id_driver']): ?>
                <p class="adm-text-muted">Pesanan ini belum memiliki driver yang ditugaskan.</p>
            <?php else: ?>
                <div class="adm-kv-grid">
                    <div class="adm-kv"><small>Nama Driver</small><strong><?= e($p['nama_driver']) ?></strong></div>
                    <div class="adm-kv"><small>Kode Driver</small><strong><?= e($p['kode_driver']) ?></strong></div>
                    <div class="adm-kv"><small>No. Telepon</small><strong><?= e($p['telp_driver']) ?></strong></div>
                    <div class="adm-kv">
                        <small>Kendaraan</small>
                        <strong><?= $p['merek_model'] ? e($p['merek_model'] . ' (' . $p['warna'] . ') · ' . $p['plat_nomor']) : '-' ?></strong>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3>Riwayat Negosiasi Tarif</h3>
                <p class="adm-card-sub">Log penawaran dari tabel <code>penawaran</code></p>
            </div>
        </div>
        <div class="adm-card-body">
            <?php if (!$p['penawaran']): ?>
                <div class="adm-empty">Belum ada penawaran yang tercatat untuk pesanan ini.</div>
            <?php else: ?>
                <div class="adm-list">
                    <?php foreach ($p['penawaran'] as $pw): ?>
                        <div class="adm-list-row">
                            <div>
                                <span class="adm-cell-main">
                                    <?= $pw['pengaju'] === 'driver' ? 'Driver (' . e($pw['nama_driver']) . ')' : 'Penumpang' ?>
                                    menawar <strong class="adm-money"><?= rupiah($pw['nominal']) ?></strong>
                                </span>
                                <span class="adm-cell-sub"><?= e(tanggal($pw['dibuat_pada'])) ?></span>
                            </div>
                            <span class="adm-badge <?= $pw['status'] === 'diterima' ? 'adm-badge-ok' : ($pw['status'] === 'menunggu' ? 'adm-badge-warn' : 'adm-badge-muted') ?>">
                                <?= e(ucfirst($pw['status'])) ?>
                            </span>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3>Pembayaran &amp; Ulasan</h3>
                <p class="adm-card-sub">Catatan pembayaran serta ulasan dua arah</p>
            </div>
        </div>
        <div class="adm-card-body">
            <div style="margin-bottom:16px;">
                <small class="adm-text-muted" style="font-weight:600; display:block; margin-bottom:6px;">Status Pembayaran</small>
                <?php if ($p['id_pembayaran']): ?>
                    <div class="adm-list-row">
                        <div>
                            <span class="adm-cell-main"><?= $p['metode_bayar_record'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?> · <span class="adm-money"><?= rupiah($p['jumlah_bayar']) ?></span></span>
                            <span class="adm-cell-sub">Dibayar: <?= e(tanggal($p['dibayar_pada'])) ?></span>
                        </div>
                        <span class="adm-badge <?= $p['status_pembayaran'] === 'berhasil' ? 'adm-badge-ok' : ($p['status_pembayaran'] === 'gagal' ? 'adm-badge-bad' : 'adm-badge-warn') ?>">
                            <?= e(pembayaran_label($p['status_pembayaran'])) ?>
                        </span>
                    </div>
                <?php else: ?>
                    <p class="adm-text-muted">Belum ada catatan pembayaran pada tabel <code>pembayaran</code>.</p>
                <?php endif ?>
            </div>

            <small class="adm-text-muted" style="font-weight:600; display:block; margin-bottom:6px;">Ulasan</small>
            <?php if (!$p['ulasan']): ?>
                <p class="adm-text-muted">Belum ada ulasan untuk pesanan ini.</p>
            <?php else: ?>
                <div class="adm-list">
                    <?php foreach ($p['ulasan'] as $ul): ?>
                        <div class="adm-list-row">
                            <div>
                                <span class="adm-cell-main"><?= e($ul['nama_pemberi']) ?> → <?= e($ul['nama_penerima']) ?></span>
                                <span class="adm-cell-sub"><?= e($ul['komentar'] ?: 'Tanpa komentar') ?></span>
                            </div>
                            <span class="adm-badge adm-badge-warn">★ <?= (int)$ul['skor'] ?>/5</span>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

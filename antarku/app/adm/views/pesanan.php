<?php
$statusTabs = [
    ''                 => 'Semua',
    'mencari_driver'   => 'Mencari driver',
    'negosiasi'        => 'Negosiasi',
    'diterima'         => 'Diterima',
    'menuju_jemput'    => 'Menuju jemput',
    'dalam_perjalanan' => 'Dalam perjalanan',
    'selesai'          => 'Selesai',
    'dibatalkan'       => 'Dibatalkan',
];
$badgeMap = [
    'mencari_driver'   => 'adm-badge-warn',
    'negosiasi'        => 'adm-badge-warn',
    'diterima'         => 'adm-badge-info',
    'menuju_jemput'    => 'adm-badge-info',
    'dalam_perjalanan' => 'adm-badge-info',
    'selesai'          => 'adm-badge-ok',
    'dibatalkan'       => 'adm-badge-bad',
];
?>

<div class="adm-tabs" role="tablist">
    <?php foreach ($statusTabs as $k => $lbl):
        $cnt = $k === '' ? ($counts['semua'] ?? 0) : ($counts[$k] ?? 0);
    ?>
        <a class="adm-tab <?= $filter['status'] === $k ? 'is-active' : '' ?>"
           href="<?= url('adm/pesanan' . adm_qs(['status' => $k, 'page' => 1])) ?>">
            <span><?= e($lbl) ?></span>
            <span class="adm-tab-pill"><?= (int)$cnt ?></span>
        </a>
    <?php endforeach ?>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Daftar Pesanan</h2>
            <p class="adm-card-sub">Ditemukan <?= (int)$hasil['total'] ?> pesanan · Mode pemantauan admin</p>
        </div>
    </div>
    <div class="adm-card-body">
        <form method="get" action="<?= url('adm/pesanan') ?>" class="adm-filter-bar">
            <div class="adm-filter-item is-search">
                <label for="q">Cari ID Pesanan, Penumpang, Driver, atau Lokasi</label>
                <input class="adm-input" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Contoh: #1, Nadia, Budi, Blok M...">
            </div>
            <div class="adm-filter-item">
                <label for="status">Status Pesanan</label>
                <select class="adm-select" id="status" name="status">
                    <?php foreach ($statusTabs as $k => $lbl): ?>
                        <option value="<?= e($k) ?>" <?= $filter['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="adm-filter-item">
                <label for="dari">Dari Tanggal</label>
                <input class="adm-input" type="date" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
            </div>
            <div class="adm-filter-item">
                <label for="sampai">Sampai Tanggal</label>
                <input class="adm-input" type="date" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
            </div>
            <div class="adm-filter-actions">
                <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
                <a class="adm-btn adm-btn-outline" href="<?= url('adm/pesanan') ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$hasil['items']): ?>
            <div class="adm-empty">Tidak ada pesanan yang cocok dengan filter yang dipilih.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Penumpang &amp; Driver</th>
                            <th>Rute Perjalanan</th>
                            <th>Tarif</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['items'] as $p):
                            $cls = $badgeMap[$p['status']] ?? 'adm-badge-muted';
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main">#<?= (int)$p['id_pesanan'] ?> · <?= e($p['nama_layanan']) ?></span>
                                    <span class="adm-cell-sub"><?= e(tanggal($p['dibuat_pada'])) ?></span>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= e($p['nama_penumpang']) ?></span>
                                    <span class="adm-cell-sub">
                                        Driver: <?= $p['nama_driver'] ? e($p['nama_driver']) . ' (' . e($p['kode_driver']) . ')' : 'Belum ada driver' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= e(potong($p['jemput_nama'], 32)) ?> → <?= e(potong($p['tujuan_nama'], 32)) ?></span>
                                    <span class="adm-cell-sub"><?= angka($p['jarak_km']) ?> km · Est. <?= (int)$p['estimasi_menit'] ?> menit · <?= $p['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></span>
                                </td>
                                <td>
                                    <?php if ($p['harga_disepakati']): ?>
                                        <span class="adm-money adm-text-ok"><?= rupiah($p['harga_disepakati']) ?></span>
                                        <span class="adm-cell-sub">Awal: <?= rupiah($p['tawaran_awal']) ?></span>
                                    <?php else: ?>
                                        <span class="adm-money"><?= rupiah($p['tawaran_awal']) ?></span>
                                        <span class="adm-cell-sub">Tawaran awal</span>
                                    <?php endif ?>
                                </td>
                                <td><span class="adm-badge <?= $cls ?>"><?= e(status_label($p['status'])) ?></span></td>
                                <td><a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/pesanan/' . (int)$p['id_pesanan']) ?>">Detail</a></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php adm_partial('pagination', ['data' => $hasil, 'baseUrl' => 'adm/pesanan']); ?>
        <?php endif ?>
    </div>
</div>

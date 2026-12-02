<div class="adm-alert adm-alert-info">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><circle cx="12" cy="8" r=".5"/></svg>
    <span><strong>Informasi Pencatatan:</strong> Sistem pembayaran pesanan dan penarikan saldo driver saat ini berfungsi sebagai pencatatan database internal ANTARKU dan belum terintegrasi dengan transfer bank maupun payment gateway eksternal.</span>
</div>

<section class="adm-stats-grid-4">
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Pembayaran Berhasil</div>
            <div class="adm-stat-val"><?= rupiah($ringkasan['nominal_berhasil'] ?? 0) ?></div>
            <div class="adm-stat-sub"><?= (int)($ringkasan['jml_berhasil'] ?? 0) ?> berhasil · <?= (int)($ringkasan['jml_menunggu'] ?? 0) ?> menunggu · <?= (int)($ringkasan['jml_gagal'] ?? 0) ?> gagal</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
        </div>
    </div>
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Pendapatan Kotor Driver</div>
            <div class="adm-stat-val"><?= rupiah($ringkasan['total_pendapatan'] ?? 0) ?></div>
            <div class="adm-stat-sub">Total kredit pendapatan di mutasi saldo</div>
        </div>
        <div class="adm-stat-icon is-info">
            <svg viewBox="0 0 24 24"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
    </div>
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Komisi Platform Tercatat</div>
            <div class="adm-stat-val"><?= rupiah($ringkasan['total_komisi'] ?? 0) ?></div>
            <div class="adm-stat-sub">Potongan <?= (float)cfg('app.komisi', 0.1) * 100 ?>% per perjalanan selesai</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-6"/></svg>
        </div>
    </div>
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Penarikan Saldo Driver</div>
            <div class="adm-stat-val"><?= rupiah($ringkasan['total_penarikan'] ?? 0) ?></div>
            <div class="adm-stat-sub"><?= (int)($ringkasan['jml_penarikan'] ?? 0) ?> pengajuan tercatat</div>
        </div>
        <div class="adm-stat-icon is-warn">
            <svg viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M19 12l-7 7-7-7"/></svg>
        </div>
    </div>
</section>

<div class="adm-tabs" role="tablist">
    <a class="adm-tab <?= $tab === 'pembayaran' ? 'is-active' : '' ?>" href="<?= url('adm/transaksi?tab=pembayaran') ?>">Riwayat Pembayaran Pesanan</a>
    <a class="adm-tab <?= $tab === 'saldo' ? 'is-active' : '' ?>" href="<?= url('adm/transaksi?tab=saldo') ?>">Mutasi Saldo Driver</a>
    <a class="adm-tab <?= $tab === 'penarikan' ? 'is-active' : '' ?>" href="<?= url('adm/transaksi?tab=penarikan') ?>">
        Permintaan Penarikan Saldo
        <span class="adm-tab-pill"><?= (int)($ringkasan['jml_penarikan'] ?? 0) ?></span>
    </a>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2><?= $tab === 'pembayaran' ? 'Riwayat Pembayaran Pesanan' : ($tab === 'penarikan' ? 'Permintaan & Riwayat Penarikan Saldo' : 'Riwayat Transaksi Saldo Driver') ?></h2>
            <p class="adm-card-sub">Ditemukan <?= (int)$hasil['total'] ?> catatan transaksi</p>
        </div>
    </div>

    <div class="adm-card-body">
        <form method="get" action="<?= url('adm/transaksi') ?>" class="adm-filter-bar">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div class="adm-filter-item is-search">
                <label for="q">Cari ID Transaksi, ID Pesanan, Penumpang, atau Driver</label>
                <input class="adm-input" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Contoh: #1, Nadia, Budi, DR-SBY...">
            </div>

            <?php if ($tab === 'pembayaran'): ?>
                <div class="adm-filter-item">
                    <label for="metode">Metode Pembayaran</label>
                    <select class="adm-select" id="metode" name="metode">
                        <option value="">Semua Metode</option>
                        <option value="tunai" <?= $filter['metode'] === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="non_tunai" <?= $filter['metode'] === 'non_tunai' ? 'selected' : '' ?>>Non-tunai</option>
                    </select>
                </div>
                <div class="adm-filter-item">
                    <label for="status">Status Pembayaran</label>
                    <select class="adm-select" id="status" name="status">
                        <option value="">Semua Status</option>
                        <option value="berhasil" <?= $filter['status'] === 'berhasil' ? 'selected' : '' ?>>Berhasil</option>
                        <option value="menunggu" <?= $filter['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="gagal" <?= $filter['status'] === 'gagal' ? 'selected' : '' ?>>Gagal</option>
                    </select>
                </div>
            <?php elseif ($tab === 'saldo'): ?>
                <div class="adm-filter-item">
                    <label for="jenis">Jenis Transaksi Saldo</label>
                    <select class="adm-select" id="jenis" name="jenis">
                        <option value="">Semua Jenis</option>
                        <option value="pendapatan" <?= $filter['jenis'] === 'pendapatan' ? 'selected' : '' ?>>Pendapatan</option>
                        <option value="komisi" <?= $filter['jenis'] === 'komisi' ? 'selected' : '' ?>>Komisi</option>
                        <option value="penarikan" <?= $filter['jenis'] === 'penarikan' ? 'selected' : '' ?>>Penarikan</option>
                    </select>
                </div>
            <?php endif ?>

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
                <a class="adm-btn adm-btn-outline" href="<?= url('adm/transaksi?tab=' . e($tab)) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$hasil['items']): ?>
            <div class="adm-empty">Tidak ada data transaksi yang sesuai dengan filter.</div>
        <?php elseif ($tab === 'pembayaran'): ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>ID &amp; Pesanan</th>
                            <th>Penumpang &amp; Driver</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['items'] as $r):
                            $pbCls = ['berhasil' => 'adm-badge-ok', 'menunggu' => 'adm-badge-warn', 'gagal' => 'adm-badge-bad'][$r['status']] ?? 'adm-badge-muted';
                            $detailArr = [
                                ['ID Pembayaran', '#' . (int)$r['id_pembayaran']],
                                ['ID Pesanan', '#' . (int)$r['id_pesanan']],
                                ['Penumpang', $r['nama_penumpang']],
                                ['Driver', $r['nama_driver'] ? ($r['nama_driver'] . ' (' . $r['kode_driver'] . ')') : '-'],
                                ['Rute', $r['jemput_nama'] . ' → ' . $r['tujuan_nama']],
                                ['Metode Pembayaran', $r['metode'] === 'tunai' ? 'Tunai' : 'Non-tunai'],
                                ['Nominal', rupiah($r['jumlah'])],
                                ['Status Pembayaran', pembayaran_label($r['status'])],
                                ['Waktu Pembayaran', tanggal($r['dibayar_pada'])],
                                ['Status Pesanan', status_label($r['status_pesanan'])],
                            ];
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main">#PB-<?= (int)$r['id_pembayaran'] ?></span>
                                    <a class="adm-cell-sub adm-text-ok" href="<?= url('adm/pesanan/' . (int)$r['id_pesanan']) ?>">Pesanan #<?= (int)$r['id_pesanan'] ?> →</a>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= e($r['nama_penumpang']) ?></span>
                                    <span class="adm-cell-sub">Driver: <?= e($r['nama_driver'] ?: '-') ?></span>
                                </td>
                                <td><?= $r['metode'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></td>
                                <td class="adm-money"><?= rupiah($r['jumlah']) ?></td>
                                <td><span class="adm-badge <?= $pbCls ?>"><?= e(pembayaran_label($r['status'])) ?></span></td>
                                <td><span class="adm-cell-sub"><?= e(tanggal($r['dibayar_pada'] ?: $r['waktu_pesanan'])) ?></span></td>
                                <td>
                                    <button type="button" class="adm-btn adm-btn-outline adm-btn-sm"
                                            data-detail-title="Detail Pembayaran #PB-<?= (int)$r['id_pembayaran'] ?>"
                                            data-detail-tx="<?= e(json_encode($detailArr)) ?>">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Driver</th>
                            <th>Jenis</th>
                            <th>Pesanan Terkait</th>
                            <th>Nominal</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['items'] as $r):
                            $isPlus = $r['jenis'] === 'pendapatan';
                            $jenisBadge = [
                                'pendapatan' => ['adm-badge-ok', 'Pendapatan'],
                                'komisi'     => ['adm-badge-info', 'Komisi Platform'],
                                'penarikan'  => ['adm-badge-warn', 'Penarikan Saldo'],
                            ][$r['jenis']] ?? ['adm-badge-muted', $r['jenis']];
                            $detailArr = [
                                ['ID Transaksi Saldo', '#' . (int)$r['id_transaksi']],
                                ['Driver', $r['nama_driver'] . ' (' . $r['kode_driver'] . ')'],
                                ['Jenis Mutasi', $jenisBadge[1]],
                                ['Nominal', ($isPlus ? '+' : '−') . rupiah($r['jumlah'])],
                                ['Saldo Driver Saat Ini', rupiah($r['saldo_driver_saat_ini'])],
                                ['Pesanan Terkait', $r['id_pesanan'] ? ('#' . (int)$r['id_pesanan'] . ' (' . $r['jemput_nama'] . ' → ' . $r['tujuan_nama'] . ')') : 'Penarikan saldo mandiri'],
                                ['Waktu Dicatat', tanggal($r['dibuat_pada'])],
                                ['Keterangan Sistem', 'Tercatat dalam mutasi database internal ANTARKU'],
                            ];
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main">#TS-<?= (int)$r['id_transaksi'] ?></span>
                                </td>
                                <td>
                                    <a class="adm-cell-main" href="<?= url('adm/driver/' . (int)$r['id_driver']) ?>"><?= e($r['nama_driver']) ?></a>
                                    <span class="adm-cell-sub"><?= e($r['kode_driver']) ?> · Saldo: <?= rupiah($r['saldo_driver_saat_ini']) ?></span>
                                </td>
                                <td><span class="adm-badge <?= $jenisBadge[0] ?>"><?= e($jenisBadge[1]) ?></span></td>
                                <td>
                                    <?php if ($r['id_pesanan']): ?>
                                        <a class="adm-text-ok" href="<?= url('adm/pesanan/' . (int)$r['id_pesanan']) ?>">#<?= (int)$r['id_pesanan'] ?></a>
                                        <span class="adm-cell-sub"><?= e(potong((string)$r['tujuan_nama'], 26)) ?></span>
                                    <?php else: ?>
                                        <span class="adm-text-muted">Penarikan saldo</span>
                                    <?php endif ?>
                                </td>
                                <td class="adm-money <?= $isPlus ? 'adm-text-ok' : 'adm-text-bad' ?>">
                                    <?= $isPlus ? '+' : '−' ?><?= rupiah($r['jumlah']) ?>
                                </td>
                                <td><span class="adm-cell-sub"><?= e(tanggal($r['dibuat_pada'])) ?></span></td>
                                <td>
                                    <button type="button" class="adm-btn adm-btn-outline adm-btn-sm"
                                            data-detail-title="Detail Transaksi Saldo #TS-<?= (int)$r['id_transaksi'] ?>"
                                            data-detail-tx="<?= e(json_encode($detailArr)) ?>">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>

        <?php adm_partial('pagination', ['data' => $hasil, 'baseUrl' => 'adm/transaksi']); ?>
    </div>
</div>

<!-- Modal Detail Transaksi -->
<div class="adm-modal-backdrop" id="modalDetailTx" role="dialog" aria-modal="true" aria-labelledby="detailTxTitle">
    <div class="adm-modal" style="max-width: 560px;">
        <div class="adm-modal-head">
            <h3 id="detailTxTitle">Detail Transaksi</h3>
            <button type="button" class="adm-modal-close" data-modal-close aria-label="Tutup">✕</button>
        </div>
        <div class="adm-modal-body" id="detailTxBody"></div>
        <div class="adm-modal-foot">
            <button type="button" class="adm-btn adm-btn-primary" data-modal-close>Tutup</button>
        </div>
    </div>
</div>

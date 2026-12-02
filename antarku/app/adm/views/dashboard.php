<?php
$maxGrafik = 1;
$sumTotal = 0;
$sumSelesai = 0;
$sumBatal = 0;
foreach ($grafik as $g) {
    if ($g['total'] > $maxGrafik) { $maxGrafik = $g['total']; }
    $sumTotal += $g['total'];
    $sumSelesai += $g['selesai'];
    $sumBatal += $g['batal'];
}
?>

<!-- 6 Kartu Statistik Utama -->
<section class="adm-stats-grid" aria-label="Ringkasan Statistik">
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Total Pengguna Terdaftar</div>
            <div class="adm-stat-val"><?= number_format($stat['total_pengguna'], 0, ',', '.') ?></div>
            <div class="adm-stat-sub"><?= (int)$stat['total_penumpang'] ?> penumpang · <?= (int)$stat['total_driver'] ?> driver</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
    </div>

    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Total Driver</div>
            <div class="adm-stat-val"><?= number_format($stat['total_driver'], 0, ',', '.') ?></div>
            <div class="adm-stat-sub"><?= (int)$stat['driver_online'] ?> driver sedang online</div>
        </div>
        <div class="adm-stat-icon is-info">
            <svg viewBox="0 0 24 24"><path d="M5 16l1.6-5.2A2 2 0 0 1 8.5 9.4h7a2 2 0 0 1 1.9 1.4L19 16"/><rect x="3" y="16" width="18" height="4" rx="1.5"/></svg>
        </div>
    </div>

    <a class="adm-stat-card" href="<?= url('adm/driver?status=menunggu') ?>">
        <div>
            <div class="adm-stat-label">Driver Menunggu Verifikasi</div>
            <div class="adm-stat-val"><?= number_format($stat['driver_menunggu'], 0, ',', '.') ?></div>
            <div class="adm-stat-sub"><?= $stat['driver_menunggu'] > 0 ? 'Perlu peninjauan segera →' : 'Semua pendaftaran telah ditinjau' ?></div>
        </div>
        <div class="adm-stat-icon <?= $stat['driver_menunggu'] > 0 ? 'is-warn' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4"/><circle cx="12" cy="16" r=".5"/></svg>
        </div>
    </a>

    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Total Pesanan</div>
            <div class="adm-stat-val"><?= number_format($stat['total_pesanan'], 0, ',', '.') ?></div>
            <div class="adm-stat-sub"><?= (int)$stat['pesanan_selesai'] ?> perjalanan selesai</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
        </div>
    </div>

    <a class="adm-stat-card" href="<?= url('adm/pesanan') ?>">
        <div>
            <div class="adm-stat-label">Pesanan Sedang Berlangsung</div>
            <div class="adm-stat-val"><?= number_format($stat['pesanan_berlangsung'], 0, ',', '.') ?></div>
            <div class="adm-stat-sub">Mencari driver, negosiasi, atau jalan</div>
        </div>
        <div class="adm-stat-icon <?= $stat['pesanan_berlangsung'] > 0 ? 'is-info' : '' ?>">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
    </a>

    <a class="adm-stat-card is-accent" href="<?= url('adm/transaksi') ?>">
        <div>
            <div class="adm-stat-label">Total Transaksi Pembayaran</div>
            <div class="adm-stat-val"><?= rupiah($stat['nominal_transaksi']) ?></div>
            <div class="adm-stat-sub"><?= number_format($stat['jumlah_transaksi'], 0, ',', '.') ?> catatan pembayaran</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
        </div>
    </a>
</section>

<!-- Grafik Pesanan + Aktivitas Terbaru -->
<section class="adm-grid-dash">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Statistik Pesanan</h2>
                <p class="adm-card-sub">Total <?= $sumTotal ?> pesanan · <?= $sumSelesai ?> selesai · <?= $sumBatal ?> dibatalkan</p>
            </div>
            <div class="adm-period-tabs" role="tablist">
                <a class="<?= $periode === '7hari' ? 'is-active' : '' ?>" href="<?= url('adm/dashboard?periode=7hari') ?>">7 Hari</a>
                <a class="<?= $periode === '30hari' ? 'is-active' : '' ?>" href="<?= url('adm/dashboard?periode=30hari') ?>">30 Hari</a>
                <a class="<?= $periode === '12bulan' ? 'is-active' : '' ?>" href="<?= url('adm/dashboard?periode=12bulan') ?>">12 Bulan</a>
            </div>
        </div>
        <div class="adm-card-body">
            <div class="adm-chart-box">
                <div class="adm-bars-wrap">
                    <?php foreach ($grafik as $bar):
                        $pct = $bar['total'] > 0 ? max(6, (int)round($bar['total'] / $maxGrafik * 100)) : 0;
                        $tip = ($bar['tanggal'] ?? $bar['label']) . ': ' . $bar['total'] . ' pesanan (' . $bar['selesai'] . ' selesai, ' . $bar['batal'] . ' batal)';
                    ?>
                        <div class="adm-bar-col" title="<?= e($tip) ?>">
                            <span class="adm-bar-val"><?= $bar['total'] > 0 ? $bar['total'] : '' ?></span>
                            <div class="adm-bar-track">
                                <div class="adm-bar-fill <?= $bar['total'] === 0 ? 'is-zero' : '' ?>" style="height: <?= $pct ?>%"></div>
                            </div>
                            <span class="adm-bar-lbl"><?= e($bar['label']) ?></span>
                        </div>
                    <?php endforeach ?>
                </div>
                <div class="adm-chart-legend">
                    <span class="adm-legend-item"><span class="adm-dot adm-dot-total"></span> Total Pesanan per Periode (hover batang untuk rincian)</span>
                    <span class="adm-legend-item adm-text-muted">Gagal login 24 jam terakhir: <strong><?= (int)$stat['gagal_login_24j'] ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Aktivitas Terbaru</h2>
                <p class="adm-card-sub">Tindakan penting admin yang tercatat</p>
            </div>
            <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/keamanan') ?>">Lihat Semua</a>
        </div>
        <div class="adm-card-body">
            <?php if (!$aktivitas): ?>
                <div class="adm-empty">Belum ada aktivitas admin yang tercatat.</div>
            <?php else: ?>
                <div class="adm-list">
                    <?php foreach ($aktivitas as $a): ?>
                        <div class="adm-list-row">
                            <div>
                                <span class="adm-cell-main"><?= e($a['aksi']) ?></span>
                                <span class="adm-cell-sub">
                                    <?= e($a['target'] ?: $a['nama_admin']) ?>
                                    <?= $a['detail'] ? ' · ' . e($a['detail']) : '' ?>
                                </span>
                            </div>
                            <small class="adm-text-muted" style="white-space:nowrap"><?= e(tanggal($a['dibuat_pada'])) ?></small>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</section>

<!-- Pendaftaran Driver Terbaru + Transaksi Terbaru -->
<section class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Pendaftaran Driver Terbaru</h2>
                <p class="adm-card-sub">Prioritas driver menunggu verifikasi dan pendaftaran terkini</p>
            </div>
            <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/driver') ?>">Kelola Driver</a>
        </div>
        <div class="adm-card-body is-flush">
            <?php if (!$driverTerbaru): ?>
                <div class="adm-empty">Belum ada data driver terdaftar.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table class="adm-table" style="min-width: 480px;">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Kendaraan</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($driverTerbaru as $d):
                                $badgeClass = [
                                    'menunggu'      => 'adm-badge-warn',
                                    'terverifikasi' => 'adm-badge-ok',
                                    'ditolak'       => 'adm-badge-bad',
                                    'ditangguhkan'  => 'adm-badge-muted',
                                ][$d['status_verifikasi']] ?? 'adm-badge-muted';
                            ?>
                                <tr>
                                    <td>
                                        <span class="adm-cell-main"><?= e($d['nama']) ?></span>
                                        <span class="adm-cell-sub"><?= e($d['kode_driver']) ?> · <?= e(tanggal($d['dibuat_pada'])) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($d['merek_model']): ?>
                                            <span class="adm-cell-main"><?= e($d['merek_model']) ?></span>
                                            <span class="adm-cell-sub"><?= e($d['plat_nomor']) ?></span>
                                        <?php else: ?>
                                            <span class="adm-text-muted">Belum terdaftar</span>
                                        <?php endif ?>
                                    </td>
                                    <td><span class="adm-badge <?= $badgeClass ?>"><?= e(verif_label($d['status_verifikasi'])) ?></span></td>
                                    <td class="right"><a class="adm-btn adm-btn-soft adm-btn-sm" href="<?= url('adm/driver/' . (int)$d['id_driver']) ?>">Tinjau</a></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Transaksi Pembayaran Terbaru</h2>
                <p class="adm-card-sub">Catatan pembayaran pesanan terbaru dalam database</p>
            </div>
            <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/transaksi') ?>">Lihat Semua</a>
        </div>
        <div class="adm-card-body is-flush">
            <?php if (!$transaksiTerbaru): ?>
                <div class="adm-empty">Belum ada transaksi pembayaran tercatat.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table class="adm-table" style="min-width: 480px;">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksiTerbaru as $t):
                                $pbCls = ['berhasil' => 'adm-badge-ok', 'menunggu' => 'adm-badge-warn', 'gagal' => 'adm-badge-bad'][$t['status']] ?? 'adm-badge-muted';
                            ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('adm/pesanan/' . (int)$t['id_pesanan']) ?>" class="adm-cell-main">#<?= (int)$t['id_pesanan'] ?> · <?= e($t['nama_penumpang']) ?></a>
                                        <span class="adm-cell-sub"><?= e($t['dibayar_pada'] ? tanggal($t['dibayar_pada']) : '-') ?></span>
                                    </td>
                                    <td><?= $t['metode'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></td>
                                    <td class="adm-money"><?= rupiah($t['jumlah']) ?></td>
                                    <td><span class="adm-badge <?= $pbCls ?>"><?= e(pembayaran_label($t['status'])) ?></span></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>
</section>

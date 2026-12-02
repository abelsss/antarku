<?php
$tabItems = [
    'semua'         => 'Semua',
    'menunggu'      => 'Menunggu',
    'terverifikasi' => 'Disetujui',
    'ditolak'       => 'Ditolak',
    'ditangguhkan'  => 'Ditangguhkan',
];
?>

<?php if ($counts['menunggu'] > 0): ?>
<div class="adm-alert adm-alert-warn">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><circle cx="12" cy="16" r=".5"/></svg>
    <span>Terdapat <strong><?= (int)$counts['menunggu'] ?> driver</strong> yang sedang menunggu verifikasi admin agar dapat masuk dan menerima pesanan.</span>
</div>
<?php endif ?>

<div class="adm-tabs" role="tablist">
    <?php foreach ($tabItems as $k => $lbl): ?>
        <a class="adm-tab <?= $status === $k ? 'is-active' : '' ?>"
           href="<?= url('adm/driver' . adm_qs(['status' => $k, 'page' => 1])) ?>">
            <span><?= e($lbl) ?></span>
            <span class="adm-tab-pill"><?= (int)($counts[$k] ?? 0) ?></span>
        </a>
    <?php endforeach ?>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Daftar Mitra Driver</h2>
            <p class="adm-card-sub">Kelola verifikasi akun driver dan pantau kendaraan terdaftar</p>
        </div>
    </div>
    <div class="adm-card-body">
        <form method="get" action="<?= url('adm/driver') ?>" class="adm-filter-bar">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <div class="adm-filter-item is-search">
                <label for="q">Cari Nama, Kode Driver, Email, No. Telepon, atau Plat Nomor</label>
                <input class="adm-input" id="q" name="q" value="<?= e($q) ?>" placeholder="Contoh: Andi, DR-SBY-0002, L 5678 AB...">
            </div>
            <div class="adm-filter-actions">
                <button type="submit" class="adm-btn adm-btn-primary">Cari</button>
                <a class="adm-btn adm-btn-outline" href="<?= url('adm/driver') ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$hasil['items']): ?>
            <div class="adm-empty">Tidak ada data driver pada filter ini.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>Kontak</th>
                            <th>Kendaraan</th>
                            <th>Status Akun</th>
                            <th>Verifikasi</th>
                            <th>Perjalanan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['items'] as $d):
                            $st = $d['status_verifikasi'];
                            $isAkunAktif = ($d['status_akun'] ?? 'aktif') === 'aktif';
                            $badgeCls = [
                                'menunggu'      => 'adm-badge-warn',
                                'terverifikasi' => 'adm-badge-ok',
                                'ditolak'       => 'adm-badge-bad',
                                'ditangguhkan'  => 'adm-badge-muted',
                            ][$st] ?? 'adm-badge-muted';
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main"><?= e($d['nama']) ?></span>
                                    <span class="adm-cell-sub"><?= e($d['kode_driver']) ?> · Daftar <?= e(tanggal($d['dibuat_pada'])) ?></span>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= e($d['email']) ?></span>
                                    <span class="adm-cell-sub"><?= e($d['no_telp']) ?></span>
                                </td>
                                <td>
                                    <?php if ($d['merek_model']): ?>
                                        <span class="adm-cell-main"><?= e($d['merek_model']) ?> (<?= e($d['warna']) ?>)</span>
                                        <span class="adm-cell-sub"><?= e($d['plat_nomor']) ?> · <?= (int)$d['kapasitas'] ?> kursi</span>
                                    <?php else: ?>
                                        <span class="adm-text-muted">Belum ada kendaraan</span>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <span class="adm-badge <?= $isAkunAktif ? 'adm-badge-ok' : 'adm-badge-bad' ?>">
                                        <?= $isAkunAktif ? 'Aktif' : 'Belum Aktif' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="adm-badge <?= $badgeCls ?>"><?= e(verif_label($st)) ?></span>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= (int)$d['total_perjalanan'] ?> selesai</span>
                                    <span class="adm-cell-sub"><?= e(bintang($d['rating'])) ?></span>
                                </td>
                                <td>
                                    <div class="adm-actions">
                                        <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/driver/' . (int)$d['id_driver']) ?>">Detail</a>
                                        <?php if ($st === 'menunggu' || $st === 'ditolak' || $st === 'ditangguhkan'): ?>
                                            <form method="post" action="<?= url('adm/driver/' . (int)$d['id_driver'] . '/verifikasi') ?>"
                                                  data-confirm="Setujui pendaftaran driver <?= e($d['nama']) ?> (<?= e($d['kode_driver']) ?>)? Driver akan dapat masuk dan menerima pesanan."
                                                  data-confirm-title="Setujui Verifikasi Driver"
                                                  data-confirm-label="Ya, Setujui"
                                                  data-confirm-variant="primary">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="terverifikasi">
                                                <input type="hidden" name="redirect_to" value="list">
                                                <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Setujui</button>
                                            </form>
                                        <?php endif ?>
                                        <?php if ($st === 'menunggu'): ?>
                                            <form method="post" action="<?= url('adm/driver/' . (int)$d['id_driver'] . '/verifikasi') ?>"
                                                  data-confirm="Tolak pendaftaran driver <?= e($d['nama']) ?> (<?= e($d['kode_driver']) ?>)? Driver tidak akan diizinkan masuk ke aplikasi."
                                                  data-confirm-title="Tolak Pendaftaran Driver"
                                                  data-confirm-label="Ya, Tolak"
                                                  data-confirm-variant="danger">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="ditolak">
                                                <input type="hidden" name="redirect_to" value="list">
                                                <button type="submit" class="adm-btn adm-btn-danger-soft adm-btn-sm">Tolak</button>
                                            </form>
                                        <?php endif ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php adm_partial('pagination', ['data' => $hasil, 'baseUrl' => 'adm/driver']); ?>
        <?php endif ?>
    </div>
</div>

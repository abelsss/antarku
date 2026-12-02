<?php
$st = $drv['status_verifikasi'];
$isAkunAktif = ($drv['status_akun'] ?? 'aktif') === 'aktif';
$badgeCls = [
    'menunggu'      => 'adm-badge-warn',
    'terverifikasi' => 'adm-badge-ok',
    'ditolak'       => 'adm-badge-bad',
    'ditangguhkan'  => 'adm-badge-muted',
][$st] ?? 'adm-badge-muted';
?>
<div>
    <a class="adm-back-link" href="<?= url('adm/driver') ?>">← Kembali ke Daftar Driver</a>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Informasi Driver</h2>
                <p class="adm-card-sub">Kode Driver <?= e($drv['kode_driver']) ?></p>
            </div>
            <span class="adm-badge <?= $badgeCls ?>"><?= e(verif_label($st)) ?></span>
        </div>
        <div class="adm-card-body">
            <div class="adm-kv-grid">
                <div class="adm-kv"><small>Nama Lengkap</small><strong><?= e($drv['nama']) ?></strong></div>
                <div class="adm-kv"><small>Kode Driver</small><strong><?= e($drv['kode_driver']) ?></strong></div>
                <div class="adm-kv"><small>Email</small><strong><?= e($drv['email']) ?></strong></div>
                <div class="adm-kv"><small>Nomor Telepon</small><strong><?= e($drv['no_telp']) ?></strong></div>
                <div class="adm-kv">
                    <small>Status Akun</small>
                    <span class="adm-badge <?= $isAkunAktif ? 'adm-badge-ok' : 'adm-badge-bad' ?>">
                        <?= $isAkunAktif ? 'Aktif' : 'Belum Aktif' ?>
                    </span>
                </div>
                <div class="adm-kv"><small>Tanggal Pendaftaran</small><strong><?= e(tanggal($drv['dibuat_pada'])) ?></strong></div>
                <div class="adm-kv"><small>Terakhir Diperbarui</small><strong><?= e(tanggal($drv['diperbarui_pada'])) ?></strong></div>
                <div class="adm-kv"><small>Rating &amp; Perjalanan</small><strong><?= e(bintang($drv['rating_rata'], $drv['jumlah_ulasan'])) ?> · <?= (int)$drv['statistik']['selesai'] ?> selesai</strong></div>
                <div class="adm-kv"><small>Saldo Driver Tercatat</small><strong class="adm-money"><?= rupiah($drv['saldo']) ?></strong></div>
            </div>

            <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--line); display:flex; gap:10px; flex-wrap:wrap;">
                <?php if ($st !== 'terverifikasi'): ?>
                    <form method="post" action="<?= url('adm/driver/' . (int)$drv['id_driver'] . '/verifikasi') ?>"
                          data-confirm="Setujui verifikasi driver <?= e($drv['nama']) ?> (<?= e($drv['kode_driver']) ?>)? Akun ini akan langsung diizinkan login dan menerima pesanan."
                          data-confirm-title="Setujui Driver"
                          data-confirm-label="Ya, Setujui"
                          data-confirm-variant="primary">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="terverifikasi">
                        <button type="submit" class="adm-btn adm-btn-primary">Setujui Verifikasi</button>
                    </form>
                <?php endif ?>

                <?php if (!in_array($st, ['terverifikasi', 'ditolak'], true)): ?>
                    <form method="post" action="<?= url('adm/driver/' . (int)$drv['id_driver'] . '/verifikasi') ?>"
                          data-confirm="Tolak pendaftaran driver <?= e($drv['nama']) ?> (<?= e($drv['kode_driver']) ?>)? Driver tidak dapat masuk ke aplikasi."
                          data-confirm-title="Tolak Pendaftaran Driver"
                          data-confirm-label="Ya, Tolak"
                          data-confirm-variant="danger">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="ditolak">
                        <button type="submit" class="adm-btn adm-btn-danger-soft">Tolak Pendaftaran</button>
                    </form>
                <?php endif ?>

                <?php if ($st === 'terverifikasi'): ?>
                    <form method="post" action="<?= url('adm/driver/' . (int)$drv['id_driver'] . '/verifikasi') ?>"
                          data-confirm="Tangguhkan sementara akun driver <?= e($drv['nama']) ?> (<?= e($drv['kode_driver']) ?>)? Driver akan langsung offline dan akses login ditolak."
                          data-confirm-title="Tangguhkan Driver"
                          data-confirm-label="Ya, Tangguhkan"
                          data-confirm-variant="danger">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="ditangguhkan">
                        <button type="submit" class="adm-btn adm-btn-warn-soft">Tangguhkan Driver</button>
                    </form>
                <?php endif ?>

                <a class="adm-btn adm-btn-outline" href="<?= url('adm/pengguna/' . (int)$drv['id_user']) ?>">Kelola Akun Pengguna</a>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Informasi Kendaraan</h2>
                <p class="adm-card-sub">Data kendaraan yang terdaftar pada akun driver</p>
            </div>
        </div>
        <div class="adm-card-body">
            <?php if (!$drv['kendaraan']): ?>
                <div class="adm-alert adm-alert-warn">
                    Driver ini belum memiliki data kendaraan terdaftar di database.
                </div>
            <?php else: ?>
                <div class="adm-list">
                    <?php foreach ($drv['kendaraan'] as $k): ?>
                        <div class="adm-list-row">
                            <div>
                                <span class="adm-cell-main"><?= e($k['merek_model']) ?> · <?= e($k['warna']) ?></span>
                                <span class="adm-cell-sub">Nomor Polisi: <strong><?= e($k['plat_nomor']) ?></strong> · Kapasitas <?= (int)$k['kapasitas'] ?> penumpang</span>
                            </div>
                            <span class="adm-badge <?= $k['aktif'] ? 'adm-badge-ok' : 'adm-badge-muted' ?>"><?= $k['aktif'] ? 'Kendaraan Aktif' : 'Nonaktif' ?></span>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

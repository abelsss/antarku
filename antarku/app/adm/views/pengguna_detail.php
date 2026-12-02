<?php
$isAktif = ($u['status'] ?? 'aktif') === 'aktif';
$isOnline = (int)($u['is_online'] ?? 0) === 1;
$isSelf = (int)$u['id_user'] === (int)($_SESSION['adm']['id_user'] ?? 0);
?>
<div>
    <a class="adm-back-link" href="<?= url('adm/pengguna') ?>">← Kembali ke Daftar Pengguna</a>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Informasi Akun</h2>
                <p class="adm-card-sub">ID User #<?= (int)$u['id_user'] ?></p>
            </div>
            <div class="adm-actions">
                <span class="adm-badge <?= $isAktif ? 'adm-badge-ok' : 'adm-badge-bad' ?>">
                    Akun: <?= $isAktif ? 'Aktif' : 'Tidak Aktif' ?>
                </span>
                <span class="adm-badge <?= $isOnline ? 'adm-badge-info' : 'adm-badge-muted' ?>">
                    <?= $isOnline ? 'Online' : 'Offline' ?>
                </span>
            </div>
        </div>
        <div class="adm-card-body">
            <div class="adm-kv-grid">
                <div class="adm-kv"><small>Nama Lengkap</small><strong><?= e($u['nama']) ?></strong></div>
                <div class="adm-kv"><small>Peran (Role)</small><strong><?= e(ucfirst($u['role'])) ?></strong></div>
                <div class="adm-kv"><small>Email</small><strong><?= e($u['email']) ?></strong></div>
                <div class="adm-kv"><small>Nomor Telepon</small><strong><?= e($u['no_telp']) ?></strong></div>
                <div class="adm-kv"><small>Status Akun</small><strong><?= $isAktif ? 'Aktif' : 'Tidak Aktif' ?></strong></div>
                <div class="adm-kv">
                    <small>Status Online</small>
                    <strong><?= $isOnline ? 'Online' : 'Offline' ?></strong>
                    <?php if ($u['role'] !== 'driver' && !empty($u['terakhir_aktif'])): ?>
                        <span class="adm-cell-sub">Terakhir aktif: <?= e(tanggal($u['terakhir_aktif'])) ?></span>
                    <?php endif ?>
                </div>
                <div class="adm-kv"><small>Username</small><strong><?= e($u['username'] ?: '-') ?></strong></div>
                <div class="adm-kv"><small>Tanggal Terdaftar</small><strong><?= e(tanggal($u['dibuat_pada'])) ?></strong></div>
                <div class="adm-kv"><small>Rating Pengguna</small><strong><?= e(bintang($u['rating_rata'], $u['jumlah_ulasan'])) ?></strong></div>
                <div class="adm-kv">
                    <small>Ringkasan Pesanan</small>
                    <strong><?= (int)$u['ringkas_pesanan']['total'] ?> total (<?= (int)$u['ringkas_pesanan']['selesai'] ?> selesai, <?= (int)$u['ringkas_pesanan']['batal'] ?> batal)</strong>
                </div>
            </div>

            <?php
            $belumVerifDriver = !empty($u['id_driver']) && ($u['status_verifikasi'] ?? '') !== 'terverifikasi';
            if (!$isSelf): ?>
                <?php if ($belumVerifDriver && !$isAktif): ?>
                    <div class="adm-alert adm-alert-warn" style="margin-top:18px;">
                        <span>Akun driver ini berstatus <strong>Tidak Aktif</strong> karena verifikasi driver masih <strong><?= e(verif_label((string)$u['status_verifikasi'])) ?></strong>. Setujui verifikasi driver terlebih dahulu agar akun menjadi aktif.</span>
                    </div>
                    <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                        <a class="adm-btn adm-btn-primary" href="<?= url('adm/driver/' . (int)$u['id_driver']) ?>">Proses Verifikasi Driver →</a>
                    </div>
                <?php else: ?>
                    <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--line); display:flex; gap:10px; flex-wrap:wrap;">
                        <form method="post" action="<?= url('adm/pengguna/' . (int)$u['id_user'] . '/status') ?>"
                              data-confirm="<?= $isAktif ? 'Nonaktifkan akun ' . e($u['nama']) . '? Pengguna ini akan ditolak saat login dan akses aktifnya dihentikan.' : 'Aktifkan kembali akun ' . e($u['nama']) . '?' ?>"
                              data-confirm-title="<?= $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>"
                              data-confirm-label="<?= $isAktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' ?>"
                              data-confirm-variant="<?= $isAktif ? 'danger' : 'primary' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= $isAktif ? 'nonaktif' : 'aktif' ?>">
                            <input type="hidden" name="redirect_to" value="detail">
                            <button type="submit" class="adm-btn <?= $isAktif ? 'adm-btn-danger-soft' : 'adm-btn-primary' ?>">
                                <?= $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>
                            </button>
                        </form>
                        <?php if ($u['id_driver']): ?>
                            <a class="adm-btn adm-btn-soft" href="<?= url('adm/driver/' . (int)$u['id_driver']) ?>">Lihat Profil Verifikasi Driver →</a>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            <?php endif ?>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2><?= $u['id_driver'] ? 'Profil Mitra Driver & Kendaraan' : 'Riwayat Pesanan Terakhir' ?></h2>
                <p class="adm-card-sub"><?= $u['id_driver'] ? 'Data driver dan kendaraan dari database' : '5 pesanan terbaru pengguna ini' ?></p>
            </div>
        </div>
        <div class="adm-card-body">
            <?php if ($u['id_driver']): ?>
                <div class="adm-kv-grid" style="margin-bottom:16px;">
                    <div class="adm-kv"><small>Kode Driver</small><strong><?= e($u['kode_driver']) ?></strong></div>
                    <div class="adm-kv"><small>Status Verifikasi</small><strong><?= e(verif_label($u['status_verifikasi'])) ?></strong></div>
                    <div class="adm-kv"><small>Saldo Tercatat</small><strong class="adm-money"><?= rupiah($u['saldo_driver']) ?></strong></div>
                </div>
                <h4 style="font-size:13px; color:var(--muted); margin-bottom:8px;">Kendaraan Terdaftar</h4>
                <?php if (!$u['kendaraan']): ?>
                    <p class="adm-text-muted">Belum ada kendaraan terdaftar.</p>
                <?php else: ?>
                    <div class="adm-list">
                        <?php foreach ($u['kendaraan'] as $k): ?>
                            <div class="adm-list-row">
                                <div>
                                    <span class="adm-cell-main"><?= e($k['merek_model']) ?> (<?= e($k['warna']) ?>)</span>
                                    <span class="adm-cell-sub">Plat <?= e($k['plat_nomor']) ?> · Kapasitas <?= (int)$k['kapasitas'] ?> orang</span>
                                </div>
                                <span class="adm-badge <?= $k['aktif'] ? 'adm-badge-ok' : 'adm-badge-muted' ?>"><?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
                            </div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            <?php else: ?>
                <?php if (!$u['pesanan_terakhir']): ?>
                    <div class="adm-empty">Pengguna ini belum memiliki riwayat pesanan.</div>
                <?php else: ?>
                    <div class="adm-list">
                        <?php foreach ($u['pesanan_terakhir'] as $p): ?>
                            <a class="adm-list-row" href="<?= url('adm/pesanan/' . (int)$p['id_pesanan']) ?>">
                                <div>
                                    <span class="adm-cell-main">#<?= (int)$p['id_pesanan'] ?> · <?= e($p['jemput_nama']) ?> → <?= e($p['tujuan_nama']) ?></span>
                                    <span class="adm-cell-sub"><?= e(tanggal($p['dibuat_pada'])) ?> · <?= e(status_label($p['status'])) ?></span>
                                </div>
                                <strong class="adm-money"><?= rupiah($p['harga_disepakati'] ?: $p['tawaran_awal']) ?></strong>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            <?php endif ?>
        </div>
    </div>
</div>

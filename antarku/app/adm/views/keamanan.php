<section class="adm-stats-grid-4">
    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Total Login Gagal</div>
            <div class="adm-stat-val"><?= (int)$ringkasan['total_gagal'] ?></div>
            <div class="adm-stat-sub">Tercatat di tabel <code>percobaan_login</code></div>
        </div>
        <div class="adm-stat-icon is-bad">
            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
    </div>

    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Gagal Login (24 Jam)</div>
            <div class="adm-stat-val"><?= (int)$ringkasan['gagal_24j'] ?></div>
            <div class="adm-stat-sub"><?= (int)$ringkasan['gagal_15m'] ?> dalam 15 menit terakhir (limiter aktif)</div>
        </div>
        <div class="adm-stat-icon is-warn">
            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><circle cx="12" cy="17" r=".5"/></svg>
        </div>
    </div>

    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Login Berhasil Tercatat</div>
            <div class="adm-stat-val"><?= (int)$ringkasan['total_berhasil'] ?></div>
            <div class="adm-stat-sub">Dari penumpang, driver, dan admin</div>
        </div>
        <div class="adm-stat-icon">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
        </div>
    </div>

    <div class="adm-stat-card">
        <div>
            <div class="adm-stat-label">Log Aktivitas Admin</div>
            <div class="adm-stat-val"><?= (int)$ringkasan['total_aktivitas'] ?></div>
            <div class="adm-stat-sub">Tindakan penting admin tercatat</div>
        </div>
        <div class="adm-stat-icon is-info">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
        </div>
    </div>
</section>

<!-- Riwayat Percobaan Login -->
<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Riwayat Percobaan Login</h2>
            <p class="adm-card-sub">Data aktual dari tabel <code>percobaan_login</code> · Password tidak pernah disimpan</p>
        </div>
    </div>
    <div class="adm-card-body">
        <form method="get" action="<?= url('adm/keamanan') ?>" class="adm-filter-bar">
            <div class="adm-filter-item is-search">
                <label for="q">Cari Akun / Identitas atau IP Address</label>
                <input class="adm-input" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Email, username, kode driver, atau IP...">
            </div>
            <div class="adm-filter-item">
                <label for="status">Status Percobaan</label>
                <select class="adm-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="gagal" <?= $filter['status'] === 'gagal' ? 'selected' : '' ?>>Gagal</option>
                    <option value="berhasil" <?= $filter['status'] === 'berhasil' ? 'selected' : '' ?>>Berhasil</option>
                </select>
            </div>
            <div class="adm-filter-item">
                <label for="peran">Peran Login</label>
                <select class="adm-select" id="peran" name="peran">
                    <option value="">Semua Peran</option>
                    <option value="penumpang" <?= $filter['peran'] === 'penumpang' ? 'selected' : '' ?>>Penumpang</option>
                    <option value="driver" <?= $filter['peran'] === 'driver' ? 'selected' : '' ?>>Driver</option>
                    <option value="admin" <?= $filter['peran'] === 'admin' ? 'selected' : '' ?>>Admin</option>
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
                <a class="adm-btn adm-btn-outline" href="<?= url('adm/keamanan') ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$percobaan['items']): ?>
            <div class="adm-empty">Belum ada catatan percobaan login yang sesuai dengan filter.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Akun / Identitas Dicoba</th>
                            <th>Peran</th>
                            <th>Alamat IP</th>
                            <th>Status</th>
                            <th>Waktu Percobaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($percobaan['items'] as $p):
                            $isGagal = ($p['status'] ?? 'gagal') === 'gagal';
                            $akunLabel = $p['identitas']
                                ? $p['identitas']
                                : ('Tercatat (hash: ' . substr((string)$p['kunci'], 0, 12) . '…)');
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main"><?= e($akunLabel) ?></span>
                                    <span class="adm-cell-sub">ID #<?= (int)$p['id_percobaan'] ?><?= $p['aktif_limiter'] && $isGagal ? ' · Dihitung limiter' : '' ?></span>
                                </td>
                                <td><?= $p['peran'] ? e(ucfirst($p['peran'])) : '<span class="adm-text-muted">Tidak tercatat</span>' ?></td>
                                <td><code><?= e($p['ip_address'] ?: '-') ?></code></td>
                                <td>
                                    <span class="adm-badge <?= $isGagal ? 'adm-badge-bad' : 'adm-badge-ok' ?>">
                                        <?= $isGagal ? 'Gagal' : 'Berhasil' ?>
                                    </span>
                                </td>
                                <td><span class="adm-cell-sub"><?= e(tanggal($p['dibuat_pada'])) ?> (<?= e($p['dibuat_pada']) ?>)</span></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php adm_partial('pagination', ['data' => $percobaan, 'baseUrl' => 'adm/keamanan']); ?>
        <?php endif ?>
    </div>
</div>

<!-- Aktivitas Admin & Aktivitas Sistem Terbaru -->
<section class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Log Aktivitas Admin</h2>
                <p class="adm-card-sub">Perubahan status pengguna, verifikasi driver, layanan, dan autentikasi admin</p>
            </div>
        </div>
        <div class="adm-card-body is-flush">
            <?php if (!$aktivitasAdmin['items']): ?>
                <div class="adm-empty">Belum ada log aktivitas admin.</div>
            <?php else: ?>
                <div class="adm-table-wrap">
                    <table class="adm-table" style="min-width: 500px;">
                        <thead>
                            <tr>
                                <th>Aksi &amp; Detail</th>
                                <th>Admin</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($aktivitasAdmin['items'] as $a): ?>
                                <tr>
                                    <td>
                                        <span class="adm-cell-main"><?= e($a['aksi']) ?><?= $a['target'] ? ' · ' . e($a['target']) : '' ?></span>
                                        <span class="adm-cell-sub"><?= e($a['detail'] ?: '-') ?></span>
                                    </td>
                                    <td>
                                        <span class="adm-cell-main"><?= e($a['nama_admin']) ?></span>
                                        <span class="adm-cell-sub"><?= e($a['ip_address'] ?: '-') ?></span>
                                    </td>
                                    <td><span class="adm-cell-sub"><?= e(tanggal($a['dibuat_pada'])) ?></span></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
                <?php adm_partial('pagination', ['data' => $aktivitasAdmin, 'baseUrl' => 'adm/keamanan', 'paramName' => 'page_akt']); ?>
            <?php endif ?>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Aktivitas Pesanan Sistem Terbaru</h2>
                <p class="adm-card-sub">Perubahan status perjalanan &amp; pembatalan terbaru dari database</p>
            </div>
        </div>
        <div class="adm-card-body">
            <?php if (!$aktivitasSistem): ?>
                <div class="adm-empty">Belum ada aktivitas pesanan tercatat.</div>
            <?php else: ?>
                <div class="adm-list">
                    <?php foreach ($aktivitasSistem as $s): ?>
                        <a class="adm-list-row" href="<?= url('adm/pesanan/' . (int)$s['id_pesanan']) ?>">
                            <div>
                                <span class="adm-cell-main">
                                    Pesanan #<?= (int)$s['id_pesanan'] ?> · <?= e(status_label($s['status'])) ?>
                                </span>
                                <span class="adm-cell-sub">
                                    <?= e($s['nama_penumpang']) ?>
                                    <?= $s['nama_driver'] ? ' · Driver: ' . e($s['nama_driver']) : '' ?>
                                    <?= $s['status'] === 'dibatalkan' && $s['dibatalkan_oleh'] ? ' · Dibatalkan oleh ' . e($s['dibatalkan_oleh']) : '' ?>
                                </span>
                            </div>
                            <small class="adm-text-muted" style="white-space:nowrap"><?= e(tanggal($s['selesai_pada'] ?: $s['dibuat_pada'])) ?></small>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</section>

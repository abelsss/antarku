<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Daftar Pengguna</h2>
            <p class="adm-card-sub">Total <?= (int)$hasil['total'] ?> pengguna ditemukan</p>
        </div>
    </div>
    <div class="adm-card-body">
        <form method="get" action="<?= url('adm/pengguna') ?>" class="adm-filter-bar">
            <div class="adm-filter-item is-search">
                <label for="q">Cari Nama, Email, No. Telepon, atau Kode Driver</label>
                <input class="adm-input" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Contoh: Nadia, budi@example.com, 0812...">
            </div>
            <div class="adm-filter-item">
                <label for="role">Jenis Pengguna</label>
                <select class="adm-select" id="role" name="role">
                    <option value="">Semua Peran</option>
                    <option value="penumpang" <?= $filter['role'] === 'penumpang' ? 'selected' : '' ?>>Penumpang</option>
                    <option value="driver" <?= $filter['role'] === 'driver' ? 'selected' : '' ?>>Driver</option>
                    <option value="admin" <?= $filter['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="adm-filter-item">
                <label for="status">Status Akun</label>
                <select class="adm-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $filter['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $filter['status'] === 'nonaktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                </select>
            </div>
            <div class="adm-filter-item">
                <label for="online">Status Online</label>
                <select class="adm-select" id="online" name="online">
                    <option value="">Semua Aktivitas</option>
                    <option value="online" <?= ($filter['online'] ?? '') === 'online' ? 'selected' : '' ?>>Online</option>
                    <option value="offline" <?= ($filter['online'] ?? '') === 'offline' ? 'selected' : '' ?>>Offline</option>
                </select>
            </div>
            <div class="adm-filter-actions">
                <button type="submit" class="adm-btn adm-btn-primary">Terapkan</button>
                <a class="adm-btn adm-btn-outline" href="<?= url('adm/pengguna') ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$hasil['items']): ?>
            <div class="adm-empty">Tidak ada pengguna yang sesuai dengan filter pencarian.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Kontak</th>
                            <th>Peran</th>
                            <th>Status Akun</th>
                            <th>Status Online</th>
                            <th>Terdaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['items'] as $u):
                            $roleBadge = [
                                'admin'     => ['adm-badge-info', 'Admin'],
                                'driver'    => ['adm-badge-ok', 'Driver'],
                                'penumpang' => ['adm-badge-muted', 'Penumpang'],
                            ][$u['role']] ?? ['adm-badge-muted', $u['role']];
                            $isAktif = ($u['status'] ?? 'aktif') === 'aktif';
                            $isOnline = (int)($u['is_online'] ?? 0) === 1;
                            $isSelf = (int)$u['id_user'] === (int)($_SESSION['adm']['id_user'] ?? 0);
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main"><?= e($u['nama']) ?></span>
                                    <span class="adm-cell-sub">
                                        ID #<?= (int)$u['id_user'] ?>
                                        <?= $u['username'] ? ' · @' . e($u['username']) : '' ?>
                                        <?= $u['kode_driver'] ? ' · ' . e($u['kode_driver']) : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="adm-cell-main"><?= e($u['email']) ?></span>
                                    <span class="adm-cell-sub"><?= e($u['no_telp']) ?></span>
                                </td>
                                <td>
                                    <span class="adm-badge <?= $roleBadge[0] ?>"><?= e($roleBadge[1]) ?></span>
                                    <?php if ($u['role'] === 'driver' && $u['status_verifikasi']): ?>
                                        <span class="adm-cell-sub" style="margin-top:4px"><?= e(verif_label($u['status_verifikasi'])) ?></span>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <span class="adm-badge <?= $isAktif ? 'adm-badge-ok' : 'adm-badge-bad' ?>">
                                        <?= $isAktif ? 'Aktif' : 'Tidak Aktif' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="adm-badge <?= $isOnline ? 'adm-badge-info' : 'adm-badge-muted' ?>">
                                        <?= $isOnline ? 'Online' : 'Offline' ?>
                                    </span>
                                    <?php if ($u['role'] !== 'driver' && !empty($u['terakhir_aktif'])): ?>
                                        <span class="adm-cell-sub" style="margin-top:4px"><?= e(tanggal($u['terakhir_aktif'])) ?></span>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <span class="adm-cell-sub"><?= e(tanggal($u['dibuat_pada'])) ?></span>
                                </td>
                                <td>
                                    <div class="adm-actions">
                                        <a class="adm-btn adm-btn-outline adm-btn-sm" href="<?= url('adm/pengguna/' . (int)$u['id_user']) ?>">Detail</a>
                                        <?php
                                        $belumVerifDriver = !empty($u['id_driver']) && ($u['status_verifikasi'] ?? '') !== 'terverifikasi';
                                        if (!$isSelf):
                                            if ($belumVerifDriver && !$isAktif): ?>
                                                <a class="adm-btn adm-btn-warn-soft adm-btn-sm" href="<?= url('adm/driver/' . (int)$u['id_driver']) ?>">Verifikasi Dulu</a>
                                            <?php else: ?>
                                                <form method="post" action="<?= url('adm/pengguna/' . (int)$u['id_user'] . '/status') ?>"
                                                      data-confirm="<?= $isAktif ? 'Nonaktifkan akun ' . e($u['nama']) . '? Pengguna ini tidak akan dapat masuk ke aplikasi.' : 'Aktifkan kembali akun ' . e($u['nama']) . '?' ?>"
                                                      data-confirm-title="<?= $isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>"
                                                      data-confirm-label="<?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                                      data-confirm-variant="<?= $isAktif ? 'danger' : 'primary' ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status" value="<?= $isAktif ? 'nonaktif' : 'aktif' ?>">
                                                    <button type="submit" class="adm-btn adm-btn-sm <?= $isAktif ? 'adm-btn-danger-soft' : 'adm-btn-soft' ?>">
                                                        <?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php endif;
                                        endif ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php adm_partial('pagination', ['data' => $hasil, 'baseUrl' => 'adm/pengguna']); ?>
        <?php endif ?>
    </div>
</div>

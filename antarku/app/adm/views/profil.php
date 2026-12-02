<?php
$isAktif = ($admin['status'] ?? 'aktif') === 'aktif';
?>

<div style="max-width: 680px; width: 100%;">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Profil Saya</h2>
                <p class="adm-card-sub">Informasi akun administrator yang sedang login</p>
            </div>
            <span class="adm-badge <?= $isAktif ? 'adm-badge-ok' : 'adm-badge-bad' ?>">
                <?= $isAktif ? 'Aktif' : 'Tidak Aktif' ?>
            </span>
        </div>
        <div class="adm-card-body">
            <div class="adm-kv-grid" style="margin-bottom:20px; padding-bottom:18px; border-bottom:1px solid var(--line);">
                <div class="adm-kv"><small>Username</small><strong><?= e($admin['username'] ?: '-') ?></strong></div>
                <div class="adm-kv"><small>Email</small><strong><?= e($admin['email']) ?></strong></div>
                <div class="adm-kv"><small>Role / Hak Akses</small><strong>Administrator (<?= e($admin['role']) ?>)</strong></div>
                <div class="adm-kv"><small>Status Akun</small><strong><?= $isAktif ? 'Aktif' : 'Tidak Aktif' ?></strong></div>
            </div>

            <form method="post" action="<?= url('adm/profil') ?>" class="adm-form">
                <?= csrf_field() ?>
                <div class="adm-field">
                    <label for="nama">Nama Lengkap</label>
                    <input class="adm-input" id="nama" name="nama" value="<?= old('nama', $admin['nama']) ?>"
                           minlength="2" maxlength="100" required>
                </div>
                <div class="adm-field">
                    <label for="username">Username</label>
                    <input class="adm-input" id="username" name="username" value="<?= old('username', $admin['username'] ?? '') ?>"
                           minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]+" required>
                </div>
                <div class="adm-field">
                    <label for="email">Email</label>
                    <input class="adm-input" type="email" id="email" name="email" value="<?= old('email', $admin['email']) ?>"
                           maxlength="100" required>
                </div>
                <p class="adm-cell-sub">Role dan status akun dikelola oleh sistem dan tidak dapat diubah melalui halaman profil.</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="adm-btn adm-btn-primary">Simpan Perubahan Profil</button>
                    <a class="adm-btn adm-btn-outline" href="<?= url('adm/password') ?>">Ubah Password →</a>
                </div>
            </form>
        </div>
    </div>
</div>

<div style="max-width: 560px; width: 100%;">
    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2>Ubah Password</h2>
                <p class="adm-card-sub">Akun: <?= e($admin['nama']) ?> (<?= e($admin['email']) ?>)</p>
            </div>
        </div>
        <div class="adm-card-body">
            <form method="post" action="<?= url('adm/password') ?>" class="adm-form">
                <?= csrf_field() ?>
                <div class="adm-field">
                    <label for="password_lama">Password Lama</label>
                    <div class="adm-pass-wrap">
                        <input class="adm-input" type="password" id="password_lama" name="password_lama"
                               autocomplete="current-password" placeholder="Masukkan password lama" autofocus required>
                        <button type="button" class="adm-pass-toggle" data-toggle-pass="password_lama" aria-label="Tampilkan password lama">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="adm-field">
                    <label for="password_baru">Password Baru</label>
                    <div class="adm-pass-wrap">
                        <input class="adm-input" type="password" id="password_baru" name="password_baru"
                               minlength="8" maxlength="72" autocomplete="new-password"
                               placeholder="Minimal 8 karakter" required>
                        <button type="button" class="adm-pass-toggle" data-toggle-pass="password_baru" aria-label="Tampilkan password baru">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="adm-field">
                    <label for="password_konfirmasi">Konfirmasi Password Baru</label>
                    <div class="adm-pass-wrap">
                        <input class="adm-input" type="password" id="password_konfirmasi" name="password_konfirmasi"
                               minlength="8" maxlength="72" autocomplete="new-password"
                               placeholder="Ulangi password baru" required>
                        <button type="button" class="adm-pass-toggle" data-toggle-pass="password_konfirmasi" aria-label="Tampilkan konfirmasi password">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <p class="adm-cell-sub">Password disimpan dengan enkripsi bcrypt yang aman.</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="adm-btn adm-btn-primary">Simpan Password Baru</button>
                    <a class="adm-btn adm-btn-outline" href="<?= url('adm/profil') ?>">← Kembali ke Profil Saya</a>
                </div>
            </form>
        </div>
    </div>
</div>

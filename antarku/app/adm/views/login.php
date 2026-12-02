<div class="adm-auth-shell">
    <aside class="adm-auth-brand">
        <div class="adm-auth-brand-top">
            <div class="adm-auth-brand-bar">
                <span class="adm-pill-badge">PORTAL ADMINISTRATOR</span>
                <div class="adm-brand-lockup adm-brand-logo-mobile">
                    <img src="<?= asset('img/logo.png') ?>" alt="ANTARKU" class="adm-brand-logo">
                </div>
            </div>
            <h1>Pusat Kendali Operasional ANTARKU</h1>
            <p>Kelola pengguna, verifikasi mitra driver, tarif layanan, perjalanan, transaksi, dan keamanan sistem dalam satu panel terpadu.</p>
        </div>
        <div class="adm-auth-brand-meta">
            <div class="adm-auth-note">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                <div>
                    <strong>Akses Terbatas</strong>
                    <span>Hanya akun berhak akses Admin yang dapat masuk melalui portal ini.</span>
                </div>
            </div>
        </div>
    </aside>

    <main class="adm-auth-form-pane">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                <div class="adm-auth-card-logo">
                    <img src="<?= asset('img/logo.png') ?>" alt="ANTARKU">
                </div>
                <span class="adm-auth-kicker">ANTARKU · ADMIN</span>
                <h2>Masuk ke Dashboard</h2>
                <p>Gunakan email atau username akun administrator Anda.</p>
            </div>

            <?php if ($m = flash('error')): ?>
                <div class="adm-alert adm-alert-error" role="alert"><?= e($m) ?></div>
            <?php endif ?>
            <?php if ($m = flash('ok')): ?>
                <div class="adm-alert adm-alert-ok" role="status"><?= e($m) ?></div>
            <?php endif ?>

            <form method="post" action="<?= url('adm') ?>" class="adm-form">
                <?= csrf_field() ?>
                <div class="adm-field">
                    <label for="identitas">Email atau Username</label>
                    <input class="adm-input" id="identitas" name="identitas" value="<?= old('identitas') ?>"
                           placeholder="admin@antarku.test atau admin" autocomplete="username" autofocus required>
                </div>
                <div class="adm-field">
                    <label for="password">Password</label>
                    <div class="adm-pass-wrap">
                        <input class="adm-input" type="password" id="password" name="password"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                        <button type="button" class="adm-pass-toggle" data-toggle-pass="password" aria-label="Tampilkan password">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary adm-btn-block">Masuk ke Panel Admin</button>
            </form>

            <div class="adm-auth-foot">
                <span>Akun admin dikelola melalui database.</span>
                <a href="<?= url('') ?>">← Kembali ke halaman utama</a>
            </div>
        </div>

        <div class="adm-auth-note-mobile">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
            <div>
                <strong>Akses Terbatas</strong>
                <span>Hanya akun berhak akses Admin yang dapat masuk melalui portal ini.</span>
            </div>
        </div>
    </main>
</div>

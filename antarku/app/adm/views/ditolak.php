<div class="adm-deny-wrap">
    <div class="adm-deny-card">
        <div class="adm-deny-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M4.93 4.93l14.14 14.14"/></svg>
        </div>
        <span class="adm-badge adm-badge-bad">HTTP 403 · AKSES DITOLAK</span>
        <h1>Halaman Khusus Administrator</h1>
        <p>Anda sedang masuk sebagai <strong><?= e(ucfirst($_SESSION['role'] ?? 'pengguna')) ?></strong> (<?= e($_SESSION['nama'] ?? '-') ?>) dan tidak memiliki hak akses ke panel Admin ANTARKU.</p>
        <div class="adm-deny-actions">
            <?php $home = ($_SESSION['role'] ?? '') === 'driver' ? 'driver' : (($_SESSION['role'] ?? '') === 'penumpang' ? 'penumpang' : ''); ?>
            <a class="adm-btn adm-btn-primary" href="<?= url($home) ?>">Kembali ke Beranda Saya</a>
        </div>
    </div>
</div>

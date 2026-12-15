<?php
$active = $active ?? 'dashboard';
$pageSubtitle = $pageSubtitle ?? 'Panel Kendali Administrator ANTARKU';
$pendingDriver = $pendingDriver ?? (int)(new Admin())->hitungVerifikasiDriver()['menunggu'];
$admSess = $_SESSION['adm'] ?? [];
$namaAdmin = $admSess['nama'] ?? 'Administrator';
$emailAdmin = $admSess['email'] ?? '';
$inisial = strtoupper(potong(trim($namaAdmin), 2));
$flashOk = flash('ok');
$flashErr = flash('error');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? 'Admin') ?> · ANTARKU Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link
    rel="stylesheet"
    href="<?= adm_asset('css/admin.css') ?>?v=<?= filemtime(
        ROOT . '/public/assets/adm/css/admin.css'
    ) ?>"
>
</head>
<body>
<div class="adm-shell">
    <div class="adm-backdrop" id="admBackdrop"></div>

    <aside class="adm-sidebar" id="admSidebar" aria-label="Navigasi Admin">
        <div class="adm-side-top">
            <div class="adm-side-brand">
                <div class="adm-side-logo-box">
                    <img src="<?= asset('img/logo.png') ?>" alt="ANTARKU">
                </div>
                <div>
                    <span class="adm-side-tag">ADMIN PANEL</span>
                    <span class="adm-side-sub">Operasional</span>
                </div>
            </div>
            <button type="button" class="adm-side-close" id="admCloseBtn" aria-label="Tutup menu">
                <svg viewBox="0 0 24 24"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="adm-nav">
            <span class="adm-nav-label">Menu Utama</span>
            <a class="adm-nav-link <?= $active === 'dashboard' ? 'is-active' : '' ?>" href="<?= url('adm/dashboard') ?>">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>Dashboard</span>
            </a>
            <a class="adm-nav-link <?= $active === 'pengguna' ? 'is-active' : '' ?>" href="<?= url('adm/pengguna') ?>">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Manajemen Pengguna</span>
            </a>
            <a class="adm-nav-link <?= $active === 'driver' ? 'is-active' : '' ?>" href="<?= url('adm/driver') ?>">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                <span>Verifikasi Driver</span>
                <?php if ($pendingDriver > 0): ?>
                    <span class="adm-nav-count"><?= $pendingDriver ?></span>
                <?php endif ?>
            </a>
            <a class="adm-nav-link <?= $active === 'layanan' ? 'is-active' : '' ?>" href="<?= url('adm/layanan') ?>">
                <svg viewBox="0 0 24 24"><path d="M5 16l1.6-5.2A2 2 0 0 1 8.5 9.4h7a2 2 0 0 1 1.9 1.4L19 16"/><rect x="3" y="16" width="18" height="4" rx="1.5"/><circle cx="7" cy="18" r="1"/><circle cx="17" cy="18" r="1"/></svg>
                <span>Manajemen Layanan</span>
            </a>
            <a class="adm-nav-link <?= $active === 'pesanan' ? 'is-active' : '' ?>" href="<?= url('adm/pesanan') ?>">
                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
                <span>Manajemen Pesanan</span>
            </a>
            <a class="adm-nav-link <?= $active === 'transaksi' ? 'is-active' : '' ?>" href="<?= url('adm/transaksi') ?>">
                <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                <span>Manajemen Transaksi</span>
            </a>
            <a class="adm-nav-link <?= $active === 'keamanan' ? 'is-active' : '' ?>" href="<?= url('adm/keamanan') ?>">
                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Keamanan &amp; Aktivitas</span>
            </a>
            <a
    class="adm-nav-link <?= $active === 'pengembalian' ? 'is-active' : '' ?>"
    href="<?= url('adm/pengembalian') ?>"
>
    <svg viewBox="0 0 24 24">
        <path d="M9 10H4V5"/>
        <path d="M4 10a8 8 0 1 1 0 7"/>
    </svg>

    <span>Pengembalian Dana</span>
</a>
        </nav>
    </aside>

    <div class="adm-main">
        <header class="adm-header">
            <div class="adm-header-left">
                <button type="button" class="adm-menu-btn" id="admMenuBtn" aria-label="Buka navigasi">
                    <svg viewBox="0 0 24 24"><path d="M3 12h18"/><path d="M3 6h18"/><path d="M3 18h18"/></svg>
                </button>
                <div class="adm-header-title">
                    <h1><?= e($title ?? 'Dashboard') ?></h1>
                    <p><?= e($pageSubtitle) ?></p>
                </div>
            </div>
            <div class="adm-profile-menu" id="admProfileMenu">
                <button type="button" class="adm-profile-chip" id="admProfileBtn"
                        title="<?= e($emailAdmin) ?>" aria-expanded="false" aria-haspopup="true">
                    <div class="adm-avatar"><?= e($inisial) ?></div>
                    <div class="adm-profile-info">
                        <strong><?= e($namaAdmin) ?></strong>
                        <small>Administrator</small>
                    </div>
                    <svg class="adm-profile-caret" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div class="adm-profile-dropdown" id="admProfileDropdown" role="menu" aria-label="Menu Profil Admin">
                    <div class="adm-pd-head">
                        <strong><?= e($namaAdmin) ?></strong>
                        <small><?= e($emailAdmin) ?></small>
                    </div>
                    <a class="adm-pd-item" role="menuitem" href="<?= url('adm/profil') ?>">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <span>Profil Saya</span>
                    </a>
                    <a class="adm-pd-item" role="menuitem" href="<?= url('adm/password') ?>">
                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Ubah Password</span>
                    </a>
                    <div class="adm-pd-sep"></div>
                    <form method="post" action="<?= url('adm/keluar') ?>"
                          data-confirm="Apakah Anda yakin ingin keluar dari sesi Administrator?"
                          data-confirm-title="Konfirmasi Logout"
                          data-confirm-label="Ya, Logout"
                          data-confirm-variant="danger">
                        <?= csrf_field() ?>
                        <button type="submit" class="adm-pd-item is-danger" role="menuitem">
                            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="adm-content">
            <?php if ($flashOk): ?>
                <div class="adm-alert adm-alert-ok"><?= e($flashOk) ?></div>
            <?php endif ?>
            <?php if ($flashErr): ?>
                <div class="adm-alert adm-alert-error"><?= e($flashErr) ?></div>
            <?php endif ?>

            <?= $content ?>
        </main>
    </div>
</div>

<?php if ($flashOk || $flashErr): ?>
<div class="adm-toast-wrap" aria-live="polite">
    <?php if ($flashOk): ?>
        <div class="adm-toast is-ok">
            <span><?= e($flashOk) ?></span>
            <button type="button" data-toast-close aria-label="Tutup">✕</button>
        </div>
    <?php endif ?>
    <?php if ($flashErr): ?>
        <div class="adm-toast is-error">
            <span><?= e($flashErr) ?></span>
            <button type="button" data-toast-close aria-label="Tutup">✕</button>
        </div>
    <?php endif ?>
</div>
<?php endif ?>

<!-- Modal Konfirmasi Global -->
<div class="adm-modal-backdrop" id="admConfirmModal" role="dialog" aria-modal="true" aria-labelledby="admConfirmTitle">
    <div class="adm-modal">
        <div class="adm-modal-head">
            <h3 id="admConfirmTitle">Konfirmasi Tindakan</h3>
            <button type="button" class="adm-modal-close" data-modal-close aria-label="Tutup">✕</button>
        </div>
        <div class="adm-modal-body">
            <p id="admConfirmText">Lanjutkan tindakan ini?</p>
        </div>
        <div class="adm-modal-foot">
            <button type="button" class="adm-btn adm-btn-outline" data-modal-close>Batal</button>
            <button type="button" class="adm-btn adm-btn-primary" id="admConfirmOk">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script src="<?= adm_asset('js/admin.js') ?>"></script>
</body>
</html>

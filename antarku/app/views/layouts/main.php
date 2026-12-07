<?php
$map = $map ?? false;
$nav = $nav ?? null;
$active = $active ?? '';
$logout = $logout ?? false;
$topTitle = $topTitle ?? ($title ?? '');

$hasNav = in_array($nav, ['driver', 'penumpang'], true);
$roleLabel = $nav === 'driver' ? 'Driver Partner' : 'Penumpang';

$namaAkun = (string)($_SESSION['nama'] ?? 'Pengguna');
$inisialAkun = mb_strtoupper(
    mb_substr(trim($namaAkun), 0, 1)
);

$mapData = array_merge([
    'center' => cfg('app.peta_pusat'),
    'zoom' => cfg('app.peta_zoom'),
], $mapData ?? []);

$pesanFlash = [];

foreach (['ok', 'error'] as $k) {
    if ($m = flash($k)) {
        $pesanFlash[] = [$k, $m];
    }
}

$driverOnline = isset($drv) && !empty($drv['status_online']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <title><?= e($title ?? 'ANTARKU') ?> · ANTARKU</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <?php if ($map): ?>
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"
        >
    <?php endif ?>

    <link
    rel="stylesheet"
    href="<?= asset('css/app.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/app.css') ?>"
>

    <?php if ($hasNav): ?>
        <link
    rel="stylesheet"
    href="<?= asset('css/desktop.css') ?>?v=<?= filemtime(
        ROOT . '/public/assets/css/desktop.css'
    ) ?>"
>
    <?php endif ?>
</head>

<body
    class="<?= $map ? 'has-map' : 'no-map' ?><?= $hasNav ? ' desktop-app' : '' ?>"
    data-base="<?= e(url('')) ?>"

    <?php if ($hasNav): ?>
        data-notif-url="<?= e(url('api/notifikasi')) ?>"

        <?php if ($nav === 'penumpang'): ?>
            data-heartbeat-url="<?= e(url('api/heartbeat')) ?>"
        <?php endif ?>
    <?php endif ?>

    <?php if ($driverOnline): ?>
        data-driver-online="1"
        data-posisi-url="<?= e(url('driver/posisi')) ?>"
    <?php endif ?>
>
    <div class="layout <?= $map ? 'map-layout' : 'narrow' ?>">
        <header class="top">
            <?php if ($hasNav): ?>
                <button
                    type="button"
                    class="icon-btn desktop-menu"
                    aria-label="Buka sidebar"
                    aria-controls="app-sidebar"
                    aria-expanded="true"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            <?php endif ?>

            <div class="desktop-title">
                <?php if ($hasNav): ?>
                    <small class="desktop-eyebrow">
                        ANTARKU / <?= e($roleLabel) ?>
                    </small>
                <?php endif ?>

                <h1><?= e($topTitle) ?></h1>
            </div>

            <?php if ($hasNav): ?>
                <?php partial('lonceng'); ?>
            <?php endif ?>

            <?php if ($logout): ?>
                <form method="post" action="<?= url('keluar') ?>">
                    <?= csrf_field() ?>

                    <button
                        class="icon-btn"
                        title="Keluar"
                        aria-label="Keluar"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"
                            />
                            <path d="M16 17l5-5-5-5M21 12H9"/>
                        </svg>
                    </button>
                </form>
            <?php endif ?>
        </header>

        <?php if ($map): ?>
            <div class="map-col">
                <div
                    id="map"
                    data-map="<?= e(json_encode($mapData)) ?>"
                ></div>

                <div
                    class="route-chip"
                    id="routeChip"
                    hidden
                ></div>
            </div>
        <?php endif ?>

        <main class="<?= $map ? 'sheet' : 'page' ?>">
            <?php if ($map): ?>
                <div class="grip"></div>
            <?php endif ?>

            <?php foreach ($pesanFlash as [$k, $m]): ?>
                <div class="alert alert-<?= e($k) ?>">
                    <?= e($m) ?>
                </div>
            <?php endforeach ?>

            <?= $content ?>
        </main>
    </div>

    <?php if ($hasNav): ?>
        <aside
            class="app-sidebar"
            id="app-sidebar"
            aria-label="Menu <?= e($roleLabel) ?>"
        >
            <div class="desktop-sidebar-head">
                <a
    class="desktop-brand"
    href="<?= url($nav) ?>"
    aria-label="Beranda ANTARKU"
>
    <img
        src="<?= asset('img/logo.png') ?>"
        alt="ANTARKU — Perjalanan Lebih Dekat"
    >
</a>

                <button
                    type="button"
                    class="icon-btn desktop-close"
                    aria-label="Tutup sidebar"
                    aria-controls="app-sidebar"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>

                <small><?= e($roleLabel) ?></small>
            </div>

            <?php
            require APP_PATH . "/views/layouts/nav_$nav.php";
            ?>

            <a
                class="desktop-profile"
                href="<?= url($nav . '/profil') ?>"
            >
                <span class="desktop-avatar" aria-hidden="true">
                    <?= e($inisialAkun) ?>
                </span>

                <span>
                    <strong><?= e($namaAkun) ?></strong>
                    <small>Lihat profil saya</small>
                </span>
            </a>
        </aside>
    <?php endif ?>

    <?= $poll ?? '' ?>

    <?php if ($map): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
        <script src="<?= asset('js/map.js') ?>?v=<?= filemtime(ROOT . '/public/assets/js/map.js') ?>"></script>
    <?php endif ?>

    <script src="<?= asset('js/app.js') ?>?v=<?= filemtime(ROOT . '/public/assets/js/app.js') ?>"></script>

    <?php if (!empty($mapData['interactive'])): ?>
        <script src="<?= asset('js/pesan.js') ?>"></script>
    <?php endif ?>

    <?php if (!empty($chatJs)): ?>
        <script src="<?= asset('js/chat.js') ?>"></script>
    <?php endif ?>

    <?php if ($hasNav): ?>
        <script src="<?= asset('js/desktop.js') ?>?v=1"></script>
    <?php endif ?>
</body>
</html>
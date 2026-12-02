<?php
$map = $map ?? false; $nav = $nav ?? null; $active = $active ?? ''; $logout = $logout ?? false;
$topTitle = $topTitle ?? ($title ?? '');
$mapData = array_merge(['center' => cfg('app.peta_pusat'), 'zoom' => cfg('app.peta_zoom')], $mapData ?? []);
$pesanFlash = [];
foreach (['ok', 'error'] as $k) { if ($m = flash($k)) { $pesanFlash[] = [$k, $m]; } }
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
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<?php if ($map): ?><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"><?php endif ?>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="<?= $map ? 'has-map' : 'no-map' ?>" data-base="<?= e(url('')) ?>"<?= $nav ? ' data-notif-url="' . e(url('api/notifikasi')) . '"' . ($nav === 'penumpang' ? ' data-heartbeat-url="' . e(url('api/heartbeat')) . '"' : '') : '' ?>
      <?= $driverOnline ? 'data-driver-online="1" data-posisi-url="' . e(url('driver/posisi')) . '"' : '' ?>>
<?php if ($map): ?>
<div class="layout map-layout">
    <header class="top">
        <h1><?= e($topTitle) ?></h1>
        <?php if ($nav) { partial('lonceng'); } ?>
        <?php if ($logout): ?>
        <form method="post" action="<?= url('keluar') ?>"><?= csrf_field() ?>
            <button class="icon-btn" title="Keluar" aria-label="Keluar">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            </button>
        </form>
        <?php endif ?>
    </header>
    <div class="map-col">
        <div id="map" data-map="<?= e(json_encode($mapData)) ?>"></div>
        <div class="route-chip" id="routeChip" hidden></div>
    </div>
    <main class="sheet">
        <div class="grip"></div>
        <?php foreach ($pesanFlash as [$k, $m]): ?><div class="alert alert-<?= $k ?>"><?= e($m) ?></div><?php endforeach ?>
        <?= $content ?>
    </main>
</div>
<?php else: ?>
<div class="layout narrow">
    <header class="top">
        <h1><?= e($topTitle) ?></h1>
        <?php if ($nav) { partial('lonceng'); } ?>
        <?php if ($logout): ?>
        <form method="post" action="<?= url('keluar') ?>"><?= csrf_field() ?>
            <button class="icon-btn" title="Keluar" aria-label="Keluar"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg></button>
        </form>
        <?php endif ?>
    </header>
    <main class="page">
        <?php foreach ($pesanFlash as [$k, $m]): ?><div class="alert alert-<?= $k ?>"><?= e($m) ?></div><?php endforeach ?>
        <?= $content ?>
    </main>
</div>
<?php endif ?>
<?php if ($nav) { require APP_PATH . "/views/layouts/nav_$nav.php"; } ?>
<?= $poll ?? '' ?>
<?php if ($map): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script src="<?= asset('js/map.js') ?>"></script><?php endif ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($mapData['interactive'])): ?><script src="<?= asset('js/pesan.js') ?>"></script><?php endif ?>
<?php if (!empty($chatJs)): ?><script src="<?= asset('js/chat.js') ?>"></script><?php endif ?>
</body>
</html>

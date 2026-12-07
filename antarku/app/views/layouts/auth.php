<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <meta
        name="csrf-token"
        content="<?= e(csrf_token()) ?>"
    >

    <title><?= e($title ?? 'Masuk') ?> · ANTARKU</title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >
    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= asset('css/app.css') ?>?v=<?= filemtime(
            ROOT . '/public/assets/css/app.css'
        ) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= asset('css/auth.css') ?>?v=<?= filemtime(
            ROOT . '/public/assets/css/auth.css'
        ) ?>"
    >
</head>

<body class="auth auth-refresh">
    <div class="auth-shell">
        <aside class="auth-story">
            <a
                class="auth-brand"
                href="<?= e(url('')) ?>"
                aria-label="Beranda ANTARKU"
            >
                <img
                    src="<?= asset('img/logo.png') ?>"
                    alt="ANTARKU"
                >
            </a>

            <div>
                <span class="auth-kicker">
                    PERJALANAN LEBIH DEKAT
                </span>

                <h2>
                    Mulai perjalanan,<br>
                    lebih nyaman.
                </h2>

                <p>
                    Tentukan tujuan, sepakati tarif,
                    dan terhubung dengan partner perjalananmu.
                </p>
            </div>

            <div class="auth-route" aria-hidden="true">
                <div class="auth-route-stop">
                    <small>TITIK AWAL</small>
                    <strong>Lokasi penjemputan</strong>
                </div>

                <div class="auth-route-stop">
                    <small>PERJALANANMU</small>
                    <strong>Tujuan pilihanmu</strong>
                </div>
            </div>

            <p class="auth-story-foot">
                Satu platform untuk penumpang,
                mitra driver, dan pengelola ANTARKU.
            </p>
        </aside>

        <main class="auth-panel">
            <div class="auth-content">
                <?php if ($m = flash('error')): ?>
                    <div
                        class="alert alert-error"
                        role="alert"
                    >
                        <?= e($m) ?>
                    </div>
                <?php endif ?>

                <?php if ($m = flash('ok')): ?>
                    <div
                        class="alert alert-ok"
                        role="status"
                    >
                        <?= e($m) ?>
                    </div>
                <?php endif ?>

                <?= $content ?>
            </div>
        </main>
    </div>

    <script src="<?= asset('js/app.js') ?>?v=<?= filemtime(
        ROOT . '/public/assets/js/app.js'
    ) ?>"></script>

    <script>
    document.querySelectorAll(
        '[data-auth-password]'
    ).forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(
                button.dataset.authPassword
            );

            if (!input) return;

            var show = input.type === 'password';

            input.type = show ? 'text' : 'password';

            button.textContent = show
                ? 'Sembunyikan'
                : 'Lihat';

            button.setAttribute(
                'aria-pressed',
                String(show)
            );

            button.setAttribute(
                'aria-label',
                show
                    ? 'Sembunyikan password'
                    : 'Tampilkan password'
            );
        });
    });
    </script>
</body>
</html>
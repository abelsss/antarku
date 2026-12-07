<?php
$pilihanPeran = [
    [
        'nama' => 'Penumpang',
        'url' => 'login/penumpang',
        'teks' => 'Pesan mobil dan sepakati tarif perjalanan.',
        'ikon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21a8 8 0 0 1 16 0',
    ],
    [
        'nama' => 'Driver',
        'url' => 'login/driver',
        'teks' => 'Temukan pesanan dan kelola perjalananmu.',
        'ikon' => 'M5 16l2-7h10l2 7M3 16h18v4H3zM7 20v2M17 20v2',
    ],
    [
        'nama' => 'Admin',
        'url' => 'adm',
        'teks' => 'Kelola pengguna, driver, dan operasional.',
        'ikon' => 'M12 3l8 3v6c0 5-8 9-8 9S4 17 4 12V6l8-3M9 12l2 2 4-4',
    ],
];
?>

<span class="auth-kicker">
    SELAMAT DATANG DI ANTARKU
</span>

<h1 class="h1">Masuk sebagai siapa?</h1>

<p class="muted">
    Pilih peran untuk melanjutkan ke halaman masuk.
</p>

<div class="auth-role-list">
    <?php foreach ($pilihanPeran as $item): ?>
        <a
            class="auth-role-card"
            href="<?= e(url($item['url'])) ?>"
        >
            <span class="auth-role-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="<?= e($item['ikon']) ?>"/>
                </svg>
            </span>

            <span>
                <strong><?= e($item['nama']) ?></strong>
                <small><?= e($item['teks']) ?></small>
            </span>

            <span class="auth-role-arrow" aria-hidden="true">
                →
            </span>
        </a>
    <?php endforeach ?>
</div>

<p class="auth-foot">
    Belum punya akun penumpang?
    <a class="link" href="<?= e(url('daftar')) ?>">
        Daftar sekarang
    </a>
</p>
<?php
$isDriver = ($peranLogin ?? '') === 'driver';

$roleKey = $isDriver ? 'driver' : 'penumpang';
$roleName = $isDriver ? 'Driver' : 'Penumpang';

$inputName = $isDriver ? 'kode_driver' : 'identitas';

$labelIdentitas = $isDriver
    ? 'ID Driver'
    : 'Email atau nomor telepon';

$placeholder = $isDriver
    ? 'Contoh: DR-SBY-0001'
    : 'Email atau nomor telepon terdaftar';
?>

<nav class="auth-role-tabs" aria-label="Pilihan peran login">
    <a
        href="<?= e(url('login/penumpang')) ?>"
        <?= !$isDriver ? 'aria-current="page"' : '' ?>
    >
        Penumpang
    </a>

    <a
        href="<?= e(url('login/driver')) ?>"
        <?= $isDriver ? 'aria-current="page"' : '' ?>
    >
        Driver
    </a>

    <a href="<?= e(url('adm')) ?>">
        Admin
    </a>
</nav>

<div class="auth-heading">
    <span class="auth-kicker">
        AKUN <?= e(mb_strtoupper($roleName)) ?>
    </span>

    <h1 class="h1">Selamat datang kembali.</h1>

    <p class="muted">
        <?= $isDriver
            ? 'Masuk untuk mulai menerima pesanan.'
            : 'Masuk dan lanjutkan perjalananmu.' ?>
    </p>
</div>

<form
    method="post"
    action="<?= e(url('login/' . $roleKey)) ?>"
    class="stack"
>
    <?= csrf_field() ?>

    <div class="field">
        <label for="login-identitas">
            <?= e($labelIdentitas) ?>
        </label>

        <input
            class="input"
            id="login-identitas"
            name="<?= e($inputName) ?>"
            value="<?= old($inputName) ?>"
            placeholder="<?= e($placeholder) ?>"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            required
        >
    </div>

    <div class="field">
        <label for="login-password">Password</label>

        <div class="auth-password">
            <input
                class="input"
                type="password"
                id="login-password"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >

            <button
                type="button"
                class="auth-eye"
                data-auth-password="login-password"
                aria-controls="login-password"
                aria-pressed="false"
                aria-label="Tampilkan password"
            >
                Lihat
            </button>
        </div>
    </div>

    <a
        class="link auth-forgot"
        href="<?= e(
            url('lupa-password') . '?peran=' . $roleKey
        ) ?>"
    >
        Lupa password?
    </a>

    <button type="submit" class="btn btn-primary">
        Masuk sebagai <?= e($roleName) ?>
    </button>
</form>

<?php if (!$isDriver): ?>
    <p class="auth-foot">
        Belum punya akun?
        <a class="link" href="<?= e(url('daftar')) ?>">
            Daftar sekarang
        </a>
    </p>
<?php else: ?>
    <p class="auth-foot">
        Ingin bergabung menjadi mitra driver?
        <a class="link" href="<?= e(url('daftar/driver')) ?>">
            Daftar Driver
        </a>
    </p>
<?php endif ?>

<a class="auth-back" href="<?= e(url('')) ?>">
    ← Kembali ke pilihan peran
</a>
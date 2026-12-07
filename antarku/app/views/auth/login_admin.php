<nav class="auth-role-tabs" aria-label="Pilihan peran login">
    <a href="<?= e(url('login/penumpang')) ?>">
        Penumpang
    </a>

    <a href="<?= e(url('login/driver')) ?>">
        Driver
    </a>

    <a
        href="<?= e(url('adm')) ?>"
        aria-current="page"
    >
        Admin
    </a>
</nav>

<div class="auth-heading">
    <span class="auth-kicker">AKUN ADMIN</span>

    <h1 class="h1">Selamat datang kembali.</h1>

    <p class="muted">
        Masuk untuk mengelola operasional ANTARKU.
    </p>
</div>

<form
    method="post"
    action="<?= e(url('adm')) ?>"
    class="stack"
>
    <?= csrf_field() ?>

    <div class="field">
        <label for="login-identitas">
            Email atau username
        </label>

        <input
            class="input"
            id="login-identitas"
            name="identitas"
            value="<?= old('identitas') ?>"
            placeholder="Email atau username admin"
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

    <button type="submit" class="btn btn-primary">
        Masuk sebagai Admin
    </button>
</form>

<p class="auth-foot">
    Gunakan akun administrator yang sudah terdaftar.
</p>

<a class="auth-back" href="<?= e(url('')) ?>">
    ← Kembali ke pilihan peran
</a>
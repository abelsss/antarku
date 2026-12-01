<h1 class="h1">Selamat datang kembali</h1>
<p class="muted">Masuk untuk melanjutkan perjalananmu.</p>
<form method="post" action="<?= url('login/penumpang') ?>" class="stack">
    <?= csrf_field() ?>
    <div class="field"><label for="identitas">Email atau nomor telepon</label>
        <input class="input" id="identitas" name="identitas" value="<?= old('identitas') ?>" placeholder="nama@email.com" autocomplete="username" required></div>
    <div class="field"><label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" autocomplete="current-password" required></div>
    <a class="link right" href="<?= url('lupa-password') ?>?peran=penumpang">Lupa password?</a>
    <button class="btn btn-primary btn-block">Masuk</button>
</form>
<p class="center muted">Belum punya akun? <a class="link" href="<?= url('daftar') ?>">Daftar sekarang</a></p>
<p class="muted small">Dengan masuk, kamu menyetujui Syarat Layanan dan Kebijakan Privasi ANTARKU.</p>
<a class="link" href="<?= url('login/driver') ?>">Masuk sebagai Driver</a>

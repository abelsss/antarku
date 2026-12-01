<h1 class="h1">Selamat datang kembali</h1>
<p class="muted">Masuk untuk melanjutkan perjalananmu.</p>
<form method="post" action="<?= url('login/driver') ?>" class="stack">
    <?= csrf_field() ?>
    <div class="field"><label for="kode">ID Driver</label>
        <input class="input" id="kode" name="kode_driver" value="<?= old('kode_driver') ?>" placeholder="Contoh: DR-SBY-0001" autocomplete="username" required></div>
    <div class="field"><label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" autocomplete="current-password" required></div>
    <a class="link right" href="<?= url('lupa-password') ?>?peran=driver">Lupa password?</a>
    <button class="btn btn-primary btn-block">Masuk</button>
</form>
<p class="center muted">Belum punya akun? <a class="link" href="mailto:admin@antarku.test">Hubungi admin</a></p>
<p class="muted small">Dengan masuk, kamu menyetujui Syarat Layanan dan Kebijakan Privasi ANTARKU.</p>
<a class="link" href="<?= url('login/penumpang') ?>">Masuk sebagai Penumpang</a>

<?php $driver = $peran === 'driver'; ?>
<h1 class="h1">Lupa password?</h1>
<p class="muted">Masukkan <?= $driver ? 'ID Driver' : 'email atau nomor telepon' ?> akunmu. Kami akan membuat tautan untuk mengatur ulang password.</p>

<?php if ($tautan): ?>
    <div class="card-soft">
        <span class="chip chip-warn">MODE PENGEMBANGAN</span>
        <small>Email belum diaktifkan, jadi tautan reset ditampilkan di sini. Berlaku sekali pakai.</small>
        <a class="btn btn-primary" href="<?= e($tautan) ?>">Atur ulang password</a>
    </div>
<?php endif ?>

<form method="post" action="<?= url('lupa-password') ?>" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="peran" value="<?= $driver ? 'driver' : 'penumpang' ?>">
    <div class="field"><label for="identitas"><?= $driver ? 'ID Driver' : 'Email atau nomor telepon' ?></label>
        <input class="input" id="identitas" name="identitas" placeholder="<?= $driver ? 'Contoh: DR-SBY-0001' : 'nama@email.com' ?>" autocomplete="username" required></div>
    <button class="btn btn-primary btn-block">Buat tautan reset</button>
</form>
<a class="link center" href="<?= url($driver ? 'login/driver' : 'login/penumpang') ?>">← Kembali ke halaman masuk</a>

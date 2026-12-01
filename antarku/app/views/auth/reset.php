<?php if (!$valid): ?>
    <h1 class="h1">Tautan tidak berlaku</h1>
    <p class="muted">Tautan ini tidak valid, sudah dipakai, atau sudah kedaluwarsa.</p>
    <a class="btn btn-primary" href="<?= url('lupa-password') ?>?peran=<?= e($peran) ?>">Minta tautan baru</a>
<?php else: ?>
    <h1 class="h1">Buat password baru</h1>
    <p class="muted">Gunakan password yang belum pernah kamu pakai di tempat lain.</p>
    <form method="post" action="<?= url('reset-password') ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field"><label for="password">Password baru</label>
            <input class="input" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
            <small class="muted">Minimal 8 karakter.</small></div>
        <div class="field"><label for="konfirmasi">Ulangi password baru</label>
            <input class="input" type="password" id="konfirmasi" name="konfirmasi" minlength="8" autocomplete="new-password" required></div>
        <button class="btn btn-primary btn-block">Simpan password</button>
    </form>
<?php endif ?>

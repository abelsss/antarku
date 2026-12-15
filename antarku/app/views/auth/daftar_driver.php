<div class="auth-heading">
    <span class="auth-kicker">PENDAFTARAN MITRA</span>
    <h1 class="h1">Daftar Driver</h1>
    <p class="muted">Lengkapi data pribadi, layanan, dan informasi kendaraan untuk mendaftar sebagai mitra driver ANTARKU.</p>
</div>

<form method="post" action="<?= e(url('daftar/driver')) ?>" class="stack">
    <?= csrf_field() ?>

    <div class="field">
        <label for="kode-driver-preview">Kode Driver</label>
        <input
            class="input auth-readonly"
            id="kode-driver-preview"
            value="<?= e($kodePreview) ?>"
            readonly
            tabindex="-1"
        >
        <small class="muted">Dibuat otomatis oleh sistem.</small>
    </div>

    <div class="auth-section-label">Data Pribadi</div>

    <div class="field">
        <label for="driver-nama">Nama Lengkap</label>
        <input
            class="input"
            id="driver-nama"
            name="nama"
            value="<?= old('nama') ?>"
            placeholder="Masukkan nama lengkap"
            autocomplete="name"
            minlength="2"
            maxlength="100"
            required
        >
    </div>

    <div class="auth-field-grid">
        <div class="field">
            <label for="driver-email">Email</label>
            <input
                class="input"
                type="email"
                id="driver-email"
                name="email"
                value="<?= old('email') ?>"
                placeholder="nama@email.com"
                autocomplete="email"
                maxlength="100"
                required
            >
        </div>

        <div class="field">
            <label for="driver-telp">Nomor Telepon</label>
            <input
                class="input"
                type="tel"
                id="driver-telp"
                name="no_telp"
                value="<?= old('no_telp') ?>"
                placeholder="08xxxxxxxxxx"
                autocomplete="tel"
                required
            >
        </div>
    </div>

    <div class="field">
        <label for="driver-password">Password</label>
        <div class="auth-password">
            <input
                class="input"
                type="password"
                id="driver-password"
                name="password"
                placeholder="Minimal 8 karakter"
                minlength="8"
                autocomplete="new-password"
                required
            >
            <button
                type="button"
                class="auth-eye"
                data-auth-password="driver-password"
                aria-controls="driver-password"
                aria-pressed="false"
                aria-label="Tampilkan password"
            >
                Lihat
            </button>
        </div>
        <small class="muted">Digunakan bersama Kode Driver untuk masuk setelah diverifikasi Admin.</small>
    </div>

    <div class="auth-section-label">Layanan &amp; Informasi Kendaraan</div>

    <div class="field">
        <label for="driver-layanan">Jenis Layanan</label>
        <?php
        $layananTerpilih = (string)(old('id_layanan') !== '' ? old('id_layanan') : (count($layanan) === 1 ? $layanan[0]['id_layanan'] : ''));
        ?>
        <select class="input" id="driver-layanan" name="id_layanan" required <?= empty($layanan) ? 'disabled' : '' ?>>
            <?php if (empty($layanan)): ?>
                <option value="">Belum ada layanan aktif tersedia</option>
            <?php else: ?>
                <?php if (count($layanan) > 1): ?>
                    <option value="">-- Pilih Jenis Layanan --</option>
                <?php endif ?>
                <?php foreach ($layanan as $l): ?>
                    <option
                        value="<?= (int)$l['id_layanan'] ?>"
                        <?= $layananTerpilih === (string)$l['id_layanan'] ? 'selected' : '' ?>
                    >
                        <?= e($l['nama']) ?> (Kapasitas <?= (int)$l['kapasitas'] ?> penumpang)
                    </option>
                <?php endforeach ?>
            <?php endif ?>
        </select>
    </div>

    <div class="field">
        <label for="driver-plat">Nomor Polisi</label>
        <input
            class="input"
            id="driver-plat"
            name="plat_nomor"
            value="<?= old('plat_nomor') ?>"
            placeholder="Contoh: L 1234 AB"
            minlength="3"
            maxlength="15"
            autocapitalize="characters"
            required
        >
    </div>

    <div class="auth-field-grid">
        <div class="field">
            <label for="driver-merek">Merek / Model Kendaraan</label>
            <input
                class="input"
                id="driver-merek"
                name="merek_model"
                value="<?= old('merek_model') ?>"
                placeholder="Opsional, mis. Honda Beat / Avanza"
                maxlength="60"
            >
        </div>

        <div class="field">
            <label for="driver-warna">Warna Kendaraan</label>
            <input
                class="input"
                id="driver-warna"
                name="warna"
                value="<?= old('warna') ?>"
                placeholder="Opsional, mis. Hitam"
                maxlength="30"
            >
        </div>
    </div>

    <button type="submit" class="btn btn-primary" <?= empty($layanan) ? 'disabled' : '' ?>>
        Kirim Pendaftaran Driver
    </button>
</form>

<p class="auth-foot">
    Setelah dikirim, status akun Anda adalah <strong>Belum Aktif</strong> sampai disetujui oleh Admin.
</p>

<p class="auth-foot">
    Sudah punya akun driver?
    <a class="link" href="<?= e(url('login/driver')) ?>">Masuk di sini</a>
</p>

<a class="auth-back" href="<?= e(url('')) ?>">
    ← Kembali ke pilihan peran
</a>

<?php
// View profil bersama (driver & penumpang)
// Data dari controller: $role ('driver'|'penumpang'), $user (nama, email, no_telp), $kode (ID driver, null untuk penumpang)
$kata = preg_split('/\s+/', trim($user['nama']));
$inisial = mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1) . (count($kata) > 1 ? mb_substr(end($kata), 0, 1) : ''));
$peran = $role === 'driver' ? 'Driver' : 'Penumpang';
$adaKode = $role === 'driver' && !empty($kode);
$idLabel = $adaKode ? 'ID Driver' : 'Email';
$idNilai = $adaKode ? $kode : $user['email'];
// Kalau simpan gagal dan form dikembalikan dengan isian lama, sheet langsung terbuka lagi
$bukaEdit = !empty(old('nama')) || !empty(old('no_telp'));
?>
<link rel="stylesheet" href="<?= asset('css/profil.css') ?>">

<div class="pf">
    <!-- Kartu identitas -->
    <section class="pf-kartu" aria-label="Identitas">
        <div class="pf-kartu-atas">
            <div class="pf-avatar" aria-hidden="true"><?= e($inisial) ?></div>
            <div>
                <h2 class="pf-nama"><?= e($user['nama']) ?></h2>
                <p class="pf-peran"><?= $peran ?></p>
                <span class="pf-status">Akun Aktif</span>
            </div>
        </div>
        <div class="pf-kartu-id">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <circle cx="9" cy="11" r="2" />
                <path d="M6.5 16c.4-1.4 1.4-2 2.5-2s2.1.6 2.5 2M14 10h4M14 13.5h3" />
            </svg>
            <span><?= $idLabel ?></span>
            <strong><?= e($idNilai) ?></strong>
        </div>
    </section>

    <!-- Informasi akun -->
    <h3 class="pf-judul">Informasi Akun</h3>
    <div class="pf-daftar">
        <div class="pf-baris">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21c1-4 4-6 8-6s7 2 8 6" />
            </svg>
            <span class="label">Nama Lengkap</span>
            <span class="nilai"><?= e($user['nama']) ?></span>
        </div>
        <div class="pf-baris">
            <svg viewBox="0 0 24 24">
                <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z" />
            </svg>
            <span class="label">Nomor Telepon</span>
            <span class="nilai"><?= e($user['no_telp']) ?></span>
        </div>
    </div>
    <button type="button" class="pf-btn pf-btn-garis" data-pf-buka="sheetEdit">
        <svg viewBox="0 0 24 24">
            <path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z" />
            <path d="M14 6l4 4" />
        </svg>
        Edit Profil
    </button>

    <!-- Keamanan akun -->
    <h3 class="pf-judul">Keamanan Akun</h3>
    <div class="pf-daftar">
        <button type="button" class="pf-pilih" data-pf-buka="sheetSandi">
            <svg viewBox="0 0 24 24">
                <rect x="5" y="11" width="14" height="9" rx="2" />
                <path d="M8 11V8a4 4 0 0 1 8 0v3" />
            </svg>
            <span><b>Password</b><small>Perbarui password akun secara berkala</small></span>
            <svg viewBox="0 0 24 24">
                <path d="M9 6l6 6-6 6" />
            </svg>
        </button>
    </div>

    <form method="post" action="<?= url('keluar') ?>"><?= csrf_field() ?>
        <button class="pf-keluar" type="submit">
            <svg viewBox="0 0 24 24">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <path d="M16 17l5-5-5-5" />
                <path d="M21 12H9" />
            </svg>
            Keluar dari akun
        </button>
    </form>
</div>

<div class="pf-backdrop" id="pfBackdrop"></div>

<!-- Sheet: Edit Profil -->
<section class="pf-sheet pf" id="sheetEdit" role="dialog" aria-modal="true" aria-labelledby="judulEdit">
    <div class="pf-grip"></div>
    <div class="pf-sheet-kepala">
        <h2 id="judulEdit">Edit Profil</h2>
        <button type="button" class="pf-tutup" data-pf-tutup aria-label="Tutup">
            <svg viewBox="0 0 24 24">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>
    <form method="post" action="<?= url($role . '/profil') ?>" class="pf-form"><?= csrf_field() ?>
        <div class="pf-field">
            <label for="kunci"><?= $idLabel ?></label>
            <div class="pf-kunci">
                <svg viewBox="0 0 24 24">
                    <rect x="5" y="11" width="14" height="9" rx="2" />
                    <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                </svg>
                <input id="kunci" value="<?= e($idNilai) ?>" readonly disabled>
            </div>
            <p class="pf-hint"><?= $idLabel ?> tidak dapat diubah</p>
        </div>
        <div class="pf-field">
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" value="<?= old('nama') ?: e($user['nama']) ?>" autocomplete="name" required>
        </div>
        <div class="pf-field">
            <label for="no_telp">Nomor Telepon</label>
            <input id="no_telp" name="no_telp" inputmode="tel" value="<?= old('no_telp') ?: e($user['no_telp']) ?>" autocomplete="tel" required>
        </div>
        <button class="pf-btn pf-btn-isi" type="submit">
            <svg viewBox="0 0 24 24">
                <path d="M5 4h11l3 3v13H5z" />
                <path d="M8 4v5h7V4M8 20v-6h8v6" />
            </svg>
            Simpan Perubahan
        </button>
    </form>
</section>

<!-- Sheet: Ganti password -->
<section class="pf-sheet pf" id="sheetSandi" role="dialog" aria-modal="true" aria-labelledby="judulSandi">
    <div class="pf-grip"></div>
    <div class="pf-sheet-kepala">
        <h2 id="judulSandi">Ganti Password</h2>
        <button type="button" class="pf-tutup" data-pf-tutup aria-label="Tutup">
            <svg viewBox="0 0 24 24">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>
    <form method="post" action="<?= url($role . '/profil/sandi') ?>" class="pf-form"><?= csrf_field() ?>
        <div class="pf-field">
            <label for="password_lama">Password lama</label>
            <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required>
        </div>
        <div class="pf-field">
            <label for="password_baru">Password baru</label>
            <input type="password" id="password_baru" name="password_baru" minlength="8" autocomplete="new-password" required>
            <p class="pf-hint">Minimal 8 karakter</p>
        </div>
        <div class="pf-field">
            <label for="password_ulang">Ulangi password baru</label>
            <input type="password" id="password_ulang" name="password_ulang" minlength="8" autocomplete="new-password" required>
        </div>
        <button class="pf-btn pf-btn-isi" type="submit">
            <svg viewBox="0 0 24 24">
                <path d="M5 4h11l3 3v13H5z" />
                <path d="M8 4v5h7V4M8 20v-6h8v6" />
            </svg>
            Ganti Password
        </button>
    </form>
</section>

<script>
    (function() {
        var bd = document.getElementById('pfBackdrop'),
            terbuka = null;

        function tutup() {
            if (!terbuka) return;
            terbuka.classList.remove('is-open');
            bd.classList.remove('is-open');
            document.body.classList.remove('pf-lock');
            terbuka = null;
        }

        function buka(id) {
            var s = document.getElementById(id);
            if (!s) return;
            tutup();
            s.classList.add('is-open');
            bd.classList.add('is-open');
            document.body.classList.add('pf-lock');
            terbuka = s;
            var f = s.querySelector('input:not([disabled])');
            if (f) setTimeout(function() {
                f.focus();
            }, 300);
        }
        document.querySelectorAll('[data-pf-buka]').forEach(function(b) {
            b.addEventListener('click', function() {
                buka(b.dataset.pfBuka);
            });
        });
        document.querySelectorAll('[data-pf-tutup]').forEach(function(b) {
            b.addEventListener('click', tutup);
        });
        bd.addEventListener('click', tutup);
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') tutup();
        });
        <?php if ($bukaEdit): ?>buka('sheetEdit');
    <?php endif ?>
    })();
</script>
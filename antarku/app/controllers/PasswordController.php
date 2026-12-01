<?php
class PasswordController extends Controller {
    private function sudahLogin(): void {
        if (!empty($_SESSION['user_id'])) { redirect($_SESSION['role'] === 'driver' ? 'driver' : 'penumpang'); }
    }
    private function peran(): string {
        return (($_POST['peran'] ?? $_GET['peran'] ?? '') === 'driver') ? 'driver' : 'penumpang';
    }

    // Halaman: minta tautan reset
    public function lupa(): void {
        $this->sudahLogin();
        $tautan = $_SESSION['reset_tautan'] ?? null;   // hanya terisi saat mode pengembangan
        unset($_SESSION['reset_tautan']);
        $this->render('auth/lupa', ['title' => 'Lupa password', 'layout' => 'auth', 'peran' => $this->peran(), 'tautan' => $tautan]);
    }

    public function kirim(): void {
        $this->sudahLogin();
        $peran = $this->peran();
        $input = trim($_POST['identitas'] ?? '');
        $um = new User();
        $u = $input === '' ? null : ($peran === 'driver' ? $um->cariDriver(strtoupper($input)) : $um->cariPenumpang($input));

        if ($u) {
            $rp = new ResetPassword();
            if (!$rp->terlaluBanyak((int)$u['id_user'])) {
                $token = bin2hex(random_bytes(32));
                $rp->buat((int)$u['id_user'], $peran, hash('sha256', $token), (int)cfg('app.reset_berlaku_menit', 30));
                $this->salurkan($u, url('reset-password') . '?token=' . $token);
            }
        }
        // Pesan sama untuk semua kasus agar tidak membocorkan akun mana yang terdaftar
        flash('ok', 'Jika akun ditemukan, tautan untuk mengatur ulang password sudah dibuat dan berlaku ' . (int)cfg('app.reset_berlaku_menit', 30) . ' menit.');
        redirect('lupa-password?peran=' . $peran);
    }

    // Penyaluran tautan. Mode pengembangan: ditampilkan di layar.
    // Untuk produksi, ganti isi fungsi ini dengan pengiriman email (mis. PHPMailer) ke $u['email'].
    private function salurkan(array $u, string $tautan): void {
        if (cfg('app.reset_tampilkan_tautan', false)) { $_SESSION['reset_tautan'] = $tautan; }
    }

    // Halaman: isi password baru lewat tautan
    public function formReset(): void {
        $this->sudahLogin();
        header('Referrer-Policy: no-referrer');
        $token = (string)($_GET['token'] ?? '');
        $r = $token === '' ? null : (new ResetPassword())->cari(hash('sha256', $token));
        $this->render('auth/reset', ['title' => 'Password baru', 'layout' => 'auth', 'token' => $token, 'valid' => (bool)$r, 'peran' => $r['peran'] ?? 'penumpang']);
    }

    public function prosesReset(): void {
        $this->sudahLogin();
        $token = (string)($_POST['token'] ?? '');
        $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['konfirmasi'] ?? '');
        $rp = new ResetPassword();
        $r = $token === '' ? null : $rp->cari(hash('sha256', $token));
        if (!$r) { $this->back('lupa-password', 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.'); }

        $balik = 'reset-password?token=' . rawurlencode($token);
        if (strlen($p1) < 8)              { $this->back($balik, 'Password minimal 8 karakter.'); }
        if (!hash_equals($p1, $p2))       { $this->back($balik, 'Konfirmasi password tidak sama.'); }
        if (password_verify($p1, $rp->hashSekarang((int)$r['id_user']))) {
            $this->back($balik, 'Password baru tidak boleh sama dengan password sebelumnya.');
        }
        if (!$rp->gunakan($r, password_hash($p1, PASSWORD_DEFAULT))) {
            $this->back('lupa-password', 'Tautan sudah dipakai. Minta tautan baru.');
        }
        flash('ok', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        redirect('login/' . $r['peran']);
    }
}

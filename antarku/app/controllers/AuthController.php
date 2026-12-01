<?php
class AuthController extends Controller {
    private const MAKS_GAGAL    = 5;   // per akun/ID
    private const MAKS_GAGAL_IP = 20;  // per alamat IP
    private const JENDELA_MENIT = 15;  // lama jendela hitung & kunci

    private function sudahLogin(): void {
        if (!empty($_SESSION['user_id'])) { redirect($_SESSION['role'] === 'driver' ? 'driver' : 'penumpang'); }
    }
    public function peran(): void {
        $this->sudahLogin();
        $this->render('auth/peran', ['title' => 'Pilih peran', 'layout' => 'auth']);
    }
    public function loginPenumpang(): void {
        $this->sudahLogin();
        $this->render('auth/login_penumpang', ['title' => 'Masuk', 'layout' => 'auth']);
    }
    public function loginDriver(): void {
        $this->sudahLogin();
        $this->render('auth/login_driver', ['title' => 'Masuk Driver', 'layout' => 'auth']);
    }
    public function daftar(): void {
        $this->sudahLogin();
        $this->render('auth/daftar', ['title' => 'Daftar', 'layout' => 'auth']);
    }

    public function prosesLoginPenumpang(): void {
        $identitas = trim($_POST['identitas'] ?? '');
        $kId = $this->kunciLogin('penumpang', $identitas);
        $this->pastikanBolehCoba('login/penumpang', $kId);
        $u = (new User())->cariPenumpang($identitas);
        if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $this->gagalLogin('login/penumpang', $kId, 'Email/nomor telepon atau password salah.');
    }
        (new LoginLimiter())->hapus($kId);
        $this->masuk($u, 'penumpang');
    }
    public function prosesLoginDriver(): void {
        $kode = strtoupper(trim($_POST['kode_driver'] ?? ''));
        $kId = $this->kunciLogin('driver', $kode);
        $this->pastikanBolehCoba('login/driver', $kId);
        $u = (new User())->cariDriver($kode);
        if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $this->gagalLogin('login/driver', $kId, 'ID Driver atau password salah.');
    }
        if ($u['status_verifikasi'] !== 'terverifikasi') {
            $this->withOld('login/driver', 'Akun driver belum terverifikasi. Hubungi admin.');
        }
        (new LoginLimiter())->hapus($kId);
        $this->masuk($u, 'driver');
    }

    public function prosesDaftar(): void {
        $nama  = trim($_POST['nama'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $telp  = preg_replace('/[\s\-]/', '', trim($_POST['no_telp'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $user  = new User();

        if (panjang($nama) < 2 || panjang($nama) > 100)         { $this->withOld('daftar', 'Nama minimal 2 karakter.'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))             { $this->withOld('daftar', 'Format email tidak valid.'); }
        if (!preg_match('/^\+?\d{9,15}$/', $telp))                  { $this->withOld('daftar', 'Nomor telepon harus 9–15 digit.'); }
        if (strlen($pass) < 8)                                      { $this->withOld('daftar', 'Password minimal 8 karakter.'); }
        if ($user->emailAda($email))                                { $this->withOld('daftar', 'Email sudah terdaftar.'); }
        if ($user->telpAda($telp))                                  { $this->withOld('daftar', 'Nomor telepon sudah terdaftar.'); }

        $ids = $user->buatPenumpang($nama, $email, $telp, $pass);
        $this->masuk(['id_user' => $ids['id_user'], 'nama' => $nama, 'id_penumpang' => $ids['id_penumpang']], 'penumpang');
    }

    public function keluar(): void {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('/');
    }

    // Pembatasan Percobaan Login
    private function kunciLogin(string $role, string $identitas): string {
        return hash('sha256', $role . '|' . mb_strtolower($identitas));
    }
    private function kunciIp(): string {
        return hash('sha256', 'ip|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    }
    // Dipakai sebelum memriksa password agar akun terkunci tidak bisa dipakai
    private function pastikanBolehCoba(string $path, string $kId): void {
        $lim  = new LoginLimiter();
        $sisa = max(
            $lim->sisaDetik($kId, self::MAKS_GAGAL, self::JENDELA_MENIT),
            $lim->sisaDetik($this->kunciIp(), self::MAKS_GAGAL_IP, self::JENDELA_MENIT)
        );
        if ($sisa > 0) {
            $menit = (int)ceil($sisa / 60);
            $this->withOld($path, "Terlalu banyak percobaan gagal. Coba lagi dalam {$menit} menit.");
        }
    }

    private function gagalLogin(string $path, string $kId, string $pesan): void {
        (new LoginLimiter())->catat($kId, $this->kunciIp());
        $this->withOld($path, $pesan);
    }

    private function masuk(array $u, string $role): void {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id_user'];
        $_SESSION['role']    = $role;
        $_SESSION['nama']    = $u['nama'];
        if ($role === 'penumpang') { $_SESSION['penumpang_id'] = (int)$u['id_penumpang']; }
        else                       { $_SESSION['driver_id']    = (int)$u['id_driver']; }
        redirect($role);
    }
}

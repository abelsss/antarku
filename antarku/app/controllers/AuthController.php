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
    public function daftarDriver(): void {
        $this->sudahLogin();
        $layanan = (new Layanan())->semuaAktif();
        $kodePreview = (new User())->kodeDriverBerikutnya();
        $this->render('auth/daftar_driver', [
            'title'       => 'Daftar Driver',
            'layout'      => 'auth',
            'layanan'     => $layanan,
            'kodePreview' => $kodePreview,
        ]);
    }

    public function prosesLoginPenumpang(): void {
        $identitas = trim($_POST['identitas'] ?? '');
        $kId = $this->kunciLogin('penumpang', $identitas);
        $this->pastikanBolehCoba('login/penumpang', $kId);
        $u = (new User())->cariPenumpang($identitas);
        if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            $this->gagalLogin('login/penumpang', $kId, 'penumpang', $identitas, 'Email/nomor telepon atau password salah.');
        }
        if (($u['status'] ?? 'aktif') !== 'aktif') {
            $this->gagalLogin('login/penumpang', $kId, 'penumpang', $identitas, 'Akun Anda sedang dinonaktifkan. Hubungi admin.');
        }
        $lim = new LoginLimiter();
        $lim->hapus($kId);
        $lim->catatDetail($kId, $this->kunciIp(), 'penumpang', $identitas, true);
        $this->masuk($u, 'penumpang');
    }
    public function prosesLoginDriver(): void {
        $kode = strtoupper(trim($_POST['kode_driver'] ?? ''));
        $kId = $this->kunciLogin('driver', $kode);
        $this->pastikanBolehCoba('login/driver', $kId);
        $u = (new User())->cariDriver($kode);
        if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            $this->gagalLogin('login/driver', $kId, 'driver', $kode, 'ID Driver atau password salah.');
        }
        if ($u['status_verifikasi'] !== 'terverifikasi') {
            $pesanVerif = [
                'menunggu'     => 'Akun driver masih menunggu verifikasi admin.',
                'ditolak'      => 'Pendaftaran akun driver ditolak oleh admin.',
                'ditangguhkan' => 'Akun driver sedang ditangguhkan. Hubungi admin.',
            ][$u['status_verifikasi']] ?? 'Akun driver belum terverifikasi. Hubungi admin.';
            $this->withOld('login/driver', $pesanVerif);
        }
        if (($u['status'] ?? 'aktif') !== 'aktif') {
            $this->gagalLogin('login/driver', $kId, 'driver', $kode, 'Akun Anda sedang dinonaktifkan. Hubungi admin.');
        }
        $lim = new LoginLimiter();
        $lim->hapus($kId);
        $lim->catatDetail($kId, $this->kunciIp(), 'driver', $kode, true);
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

    public function prosesDaftarDriver(): void {
        $this->sudahLogin();
        $nama      = trim($_POST['nama'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $telp      = preg_replace('/[\s\-]/', '', trim($_POST['no_telp'] ?? ''));
        $pass      = $_POST['password'] ?? '';
        $idLayanan = (int)($_POST['id_layanan'] ?? 0);
        $plat      = strtoupper(preg_replace('/\s+/', ' ', trim($_POST['plat_nomor'] ?? '')));
        $merek     = trim($_POST['merek_model'] ?? '');
        $warna     = trim($_POST['warna'] ?? '');
        $user      = new User();
        $layananM  = new Layanan();

        if (panjang($nama) < 2 || panjang($nama) > 100)            { $this->withOld('daftar/driver', 'Nama lengkap harus 2–100 karakter.'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $this->withOld('daftar/driver', 'Format email tidak valid.');
        }
        if (!preg_match('/^\+?\d{9,15}$/', $telp))                 { $this->withOld('daftar/driver', 'Nomor telepon harus 9–15 digit.'); }
        if (strlen($pass) < 8)                                     { $this->withOld('daftar/driver', 'Password minimal 8 karakter.'); }

        $layanan = $layananM->findAktif($idLayanan);
        if (!$layanan)                                             { $this->withOld('daftar/driver', 'Pilih jenis layanan yang tersedia.'); }

        $kapasitas = (int)($layanan['kapasitas'] ?? 0);
        if ($kapasitas < 1 || $kapasitas > 20)                     { $this->withOld('daftar/driver', 'Kapasitas layanan tidak valid.'); }

        if (panjang($plat) < 3 || panjang($plat) > 15 || !preg_match('/^[A-Z0-9\s\-]{3,15}$/', $plat)) {
            $this->withOld('daftar/driver', 'Nomor polisi harus 3–15 karakter huruf/angka.');
        }
        if (panjang($merek) > 60)                                  { $this->withOld('daftar/driver', 'Merek/model kendaraan maksimal 60 karakter.'); }
        if (panjang($warna) > 30)                                  { $this->withOld('daftar/driver', 'Warna kendaraan maksimal 30 karakter.'); }

        if ($user->emailAda($email))                               { $this->withOld('daftar/driver', 'Email sudah terdaftar.'); }
        if ($user->telpAda($telp))                                 { $this->withOld('daftar/driver', 'Nomor telepon sudah terdaftar.'); }
        if ($user->platAda($plat))                                 { $this->withOld('daftar/driver', 'Nomor polisi kendaraan sudah terdaftar.'); }

        $merekFix = $merek !== '' ? $merek : $layanan['nama'];
        $warnaFix = $warna !== '' ? $warna : '-';
        $waktuDaftar = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        try {
            $hasil = $user->buatDriver($nama, $email, $telp, $pass, (int)$layanan['id_layanan'], $plat, $kapasitas, $merekFix, $warnaFix, $waktuDaftar);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->withOld('daftar/driver', 'Data email, nomor telepon, atau nomor polisi sudah terdaftar.');
            }
            throw $e;
        }

        $this->back(
            'login/driver',
            'Pendaftaran driver berhasil dikirim (Kode Driver: ' . $hasil['kode_driver'] . '). Akun Anda berstatus Belum Aktif dan menunggu verifikasi Admin.',
            'ok'
        );
    }

    public function keluar(): void {
        if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'penumpang') {
            (new User())->setOffline((int)$_SESSION['user_id']);
        }
        $adm = $_SESSION['adm'] ?? null;
        $_SESSION = $adm !== null ? ['adm' => $adm] : [];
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

    private function gagalLogin(string $path, string $kId, string $role, string $identitas, string $pesan): void {
        (new LoginLimiter())->catatDetail($kId, $this->kunciIp(), $role, $identitas, false);
        $this->withOld($path, $pesan);
    }

    private function masuk(array $u, string $role): void {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id_user'];
        $_SESSION['role']    = $role;
        $_SESSION['nama']    = $u['nama'];
        if ($role === 'penumpang') {
            $_SESSION['penumpang_id'] = (int)$u['id_penumpang'];
            (new User())->setOnline((int)$u['id_user']);
        } else {
            $_SESSION['driver_id'] = (int)$u['id_driver'];
        }
        redirect($role);
    }
}

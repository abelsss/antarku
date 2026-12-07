<?php
class AdminAuthController extends AdmController {
    private const MAKS_GAGAL    = 5;
    private const MAKS_GAGAL_IP = 20;
    private const JENDELA_MENIT = 15;

    public function login(): void
{
    if ($this->adminId() > 0) {
        redirect('adm/dashboard');
    }

    if ($this->hasNonAdminUserSession()) {
        $this->tolak();
        return;
    }

    // Menggunakan layout login yang sama
    // dengan Penumpang dan Driver.
    $this->render('auth/login_admin', [
        'title' => 'Masuk Admin',
        'layout' => 'auth',
    ]);
}

    public function prosesLogin(): void {
        if ($this->adminId() > 0) {
            redirect('adm/dashboard');
        }
        if ($this->hasNonAdminUserSession()) {
            $this->tolak();
            return;
        }

        $identitas = trim((string)($_POST['identitas'] ?? ''));
        $password  = (string)($_POST['password'] ?? '');

        if ($identitas === '' || $password === '') {
            $this->withOld('adm', 'Email/username dan password wajib diisi.');
        }

        $kId = $this->kunciLogin($identitas);
        $kIp = $this->kunciIp();
        $lim = new LoginLimiter();

        $sisa = max(
            $lim->sisaDetik($kId, self::MAKS_GAGAL, self::JENDELA_MENIT),
            $lim->sisaDetik($kIp, self::MAKS_GAGAL_IP, self::JENDELA_MENIT)
        );
        if ($sisa > 0) {
            $menit = (int)ceil($sisa / 60);
            $this->withOld('adm', "Terlalu banyak percobaan gagal. Coba lagi dalam {$menit} menit.");
        }

        $u = (new AdmAuth())->cariAdmin($identitas);
        if (!$u || !password_verify($password, $u['password_hash'])) {
            $lim->catatDetail($kId, $kIp, 'admin', $identitas, false);
            $this->withOld('adm', 'Email/username atau password salah.');
        }

        if (($u['role'] ?? '') !== 'admin') {
            $lim->catatDetail($kId, $kIp, 'admin', $identitas, false);
            $this->withOld('adm', 'Akses ditolak. Akun ini tidak memiliki role admin.');
        }

        if (($u['status'] ?? 'nonaktif') !== 'aktif') {
            $lim->catatDetail($kId, $kIp, 'admin', $identitas, false);
            $this->withOld('adm', 'Akun admin sedang dinonaktifkan.');
        }

        $lim->hapus($kId);
        $lim->catatDetail($kId, $kIp, 'admin', $identitas, true);

        session_regenerate_id(true);
        // Simpan sesi admin di namespace terpisah tanpa menimpa sesi Penumpang/Driver
        $_SESSION['adm'] = [
            'id_user'  => (int)$u['id_user'],
            'nama'     => $u['nama'],
            'username' => $u['username'] ?? '',
            'email'    => $u['email'],
        ];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        (new AdmAuth())->setOnline((int)$u['id_user']);
        (new Admin())->catatAktivitas((int)$u['id_user'], 'Login Admin', $u['email'], 'Admin masuk ke dashboard');
        flash('ok', 'Selamat datang kembali, ' . $u['nama'] . '.');
        redirect('adm/dashboard');
    }

    public function keluar(): void {
        if ($this->adminId() > 0) {
            $adm = $this->adminSession();
            (new AdmAuth())->setOffline($this->adminId());
            (new Admin())->catatAktivitas($this->adminId(), 'Logout Admin', $adm['email'] ?? '', 'Admin keluar dari sistem');
        }
        unset($_SESSION['adm']);
        if (empty($_SESSION['user_id'])) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            session_start();
        }
        session_regenerate_id(true);
        flash('ok', 'Anda telah keluar dari panel admin.');
        redirect('adm');
    }

    public function tolak(): void {
        http_response_code(403);
        $this->renderAdm('ditolak', ['title' => 'Akses Ditolak'], 'adm_auth');
    }

    public function tidakDitemukan(): void {
        if ($this->adminId() <= 0) {
            if ($this->hasNonAdminUserSession()) {
                $this->tolak();
                return;
            }
            redirect('adm');
        }
        $this->guardAdmin();
        http_response_code(404);
        $this->renderAdm('tidak_ditemukan', [
            'title'        => 'Halaman Tidak Ditemukan',
            'pageSubtitle' => 'Rute modul Admin tidak ditemukan',
            'active'       => '',
        ]);
    }

    private function kunciLogin(string $identitas): string {
        return hash('sha256', 'admin|' . mb_strtolower($identitas));
    }

    private function kunciIp(): string {
        return hash('sha256', 'ip|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    }
}

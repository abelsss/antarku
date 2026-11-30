<?php
// Edit profil (nama, telepon) dan ganti sandi, dipakai bersama oleh penumpang & driver.
class ProfilController extends Controller {
    private const TIPE_SUKSES   = 'ok'; // layout hanya menampilkan flash bertipe 'ok' dan 'error'
    private const MAKS_GAGAL    = 5;
    private const JENDELA_MENIT = 15;

    // Pembungkus tipis per peran (satu route = satu method)
    public function tampilPenumpang(): void { $this->tampil('penumpang'); }
    public function tampilDriver(): void    { $this->tampil('driver'); }
    public function simpanPenumpang(): void { $this->simpan('penumpang'); }
    public function simpanDriver(): void    { $this->simpan('driver'); }
    public function sandiPenumpang(): void  { $this->sandi('penumpang'); }
    public function sandiDriver(): void     { $this->sandi('driver'); }

    private function tampil(string $role): void {
        $this->guard($role);
        $data = [
            'title'  => 'Profil',
            'nav'    => $role,      // memuat layouts/nav_penumpang.php / nav_driver.php
            'active' => 'profil',
            'logout' => true,
            'role'   => $role,
            'user'   => (new User())->find((int)$_SESSION['user_id']),
            'kode'   => null,
        ];
        if ($role === 'driver') {
            $drv = (new Driver())->profil((int)$_SESSION['driver_id']);
            $data['drv']  = $drv;   // dipakai layout agar posisi GPS tetap dikirim saat online
            $data['kode'] = $drv['kode_driver'] ?? null;
        }
        $this->render('profil', $data);
    }

    private function simpan(string $role): void {
        $this->guard($role);
        $path   = $role . '/profil';
        $idUser = (int)$_SESSION['user_id'];
        $nama   = trim($_POST['nama'] ?? '');
        $telp   = preg_replace('/[\s\-]/', '', trim($_POST['no_telp'] ?? ''));
        $user   = new User();

        if (panjang($nama) < 2 || panjang($nama) > 100) { $this->withOld($path, 'Nama minimal 2 karakter.'); }
        if (!preg_match('/^\+?\d{9,15}$/', $telp))      { $this->withOld($path, 'Nomor telepon harus 9–15 digit.'); }
        if ($user->telpAdaUntukLain($telp, $idUser))    { $this->withOld($path, 'Nomor telepon sudah dipakai akun lain.'); }

        $user->ubahProfil($idUser, $nama, $telp);
        $_SESSION['nama'] = $nama; // supaya nama di header ikut berubah
        $this->back($path, 'Profil berhasil diperbarui.', self::TIPE_SUKSES);
    }

    private function sandi(string $role): void {
        $this->guard($role);
        $path   = $role . '/profil';
        $idUser = (int)$_SESSION['user_id'];
        $lama   = $_POST['password_lama'] ?? '';
        $baru   = $_POST['password_baru'] ?? '';
        $ulang  = $_POST['password_ulang'] ?? '';

        // Verifikasi sandi lama juga dibatasi, supaya sesi yang dibajak
        // tidak bisa dipakai menebak sandi.
        $lim   = new LoginLimiter();
        $kunci = hash('sha256', 'sandi|' . $idUser);
        $sisa  = $lim->sisaDetik($kunci, self::MAKS_GAGAL, self::JENDELA_MENIT);
        if ($sisa > 0) {
            $this->back($path, 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)ceil($sisa / 60) . ' menit.');
        }

        $user = new User();
        $row  = $user->find($idUser);
        if (!$row || !password_verify($lama, $row['password_hash'])) {
            $lim->catat($kunci);
            $this->back($path, 'Password lama salah.');
        }
        if (strlen($baru) < 8)  { $this->back($path, 'Password baru minimal 8 karakter.'); }
        if (strlen($baru) > 72) { $this->back($path, 'Password baru maksimal 72 karakter.'); }
        if ($baru !== $ulang)   { $this->back($path, 'Konfirmasi password tidak sama.'); }

        $user->ubahSandi($idUser, $baru);
        $lim->hapus($kunci);
        session_regenerate_id(true);
        $this->back($path, 'Password berhasil diganti.', self::TIPE_SUKSES);
    }
}
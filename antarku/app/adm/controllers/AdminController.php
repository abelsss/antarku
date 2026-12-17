<?php
class AdminController extends AdmController {
    private Admin $adm;

    public function __construct() {
        $this->adm = new Admin();
    }

    // -----------------------------------------------------------------
    // 1. Dashboard Admin
    // -----------------------------------------------------------------
    public function dashboard(): void {
        $this->guardAdmin();
        $periode = in_array($_GET['periode'] ?? '', ['7hari', '30hari', '12bulan'], true)
            ? $_GET['periode']
            : '7hari';

        $this->renderAdm('dashboard', [
            'title'            => 'Dashboard',
            'pageSubtitle'     => 'Ringkasan operasional dan statistik ANTARKU secara real-time',
            'active'           => 'dashboard',
            'stat'             => $this->adm->statDashboard(),
            'periode'          => $periode,
            'grafik'           => $this->adm->grafikPesanan($periode),
            'aktivitas'        => $this->adm->aktivitasTerbaru(6),
            'driverTerbaru'    => $this->adm->driverTerbaru(5),
            'transaksiTerbaru' => $this->adm->transaksiTerbaru(6),
        ]);
    }

    // -----------------------------------------------------------------
    // 2. Manajemen Pengguna
    // -----------------------------------------------------------------
    public function pengguna(): void {
        $this->guardAdmin();
        $filter = [
            'q'      => trim((string)($_GET['q'] ?? '')),
            'role'   => (string)($_GET['role'] ?? ''),
            'status' => (string)($_GET['status'] ?? ''),
            'online' => (string)($_GET['online'] ?? ''),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $data = $this->adm->daftarPengguna($filter, $page, 10);

        $this->renderAdm('pengguna', [
            'title'        => 'Manajemen Pengguna',
            'pageSubtitle' => 'Kelola akun penumpang, driver, dan administrator terdaftar',
            'active'       => 'pengguna',
            'filter'       => $filter,
            'hasil'        => $data,
        ]);
    }

    public function penggunaDetail(int $id): void {
        $this->guardAdmin();
        $u = $this->adm->detailPengguna($id);
        if (!$u) {
            $this->back('adm/pengguna', 'Data pengguna tidak ditemukan.');
        }

        $this->renderAdm('pengguna_detail', [
            'title'        => 'Detail Pengguna',
            'pageSubtitle' => 'Informasi akun dan riwayat aktivitas pengguna',
            'active'       => 'pengguna',
            'u'            => $u,
        ]);
    }

    public function penggunaStatus(int $id): void {
        $this->guardAdmin();
        $u = $this->adm->detailPengguna($id);
        if (!$u) {
            $this->back('adm/pengguna', 'Pengguna tidak ditemukan.');
        }
        if ($id === $this->adminId()) {
            $this->back('adm/pengguna/' . $id, 'Anda tidak dapat menonaktifkan akun admin yang sedang digunakan.');
        }

        $statusBaru = ($_POST['status'] ?? '') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $kembali = ($_POST['redirect_to'] ?? '') === 'detail' ? 'adm/pengguna/' . $id : 'adm/pengguna';
        if ($statusBaru === 'aktif' && !empty($u['id_driver']) && ($u['status_verifikasi'] ?? '') !== 'terverifikasi') {
            $this->back(
                $kembali,
                'Akun driver dengan status verifikasi ' . verif_label((string)$u['status_verifikasi']) . ' tidak dapat diaktifkan sebelum disetujui di Verifikasi Driver.'
            );
        }

        $statusLabel = $statusBaru === 'aktif' ? 'Aktif' : 'Tidak Aktif';
        $this->adm->ubahStatusPengguna($id, $statusBaru);
        $this->adm->catatAktivitas(
            $this->adminId(),
            'Ubah Status Akun Pengguna',
            $u['nama'] . ' (' . $u['email'] . ')',
            'Status akun diubah menjadi ' . $statusLabel
        );

        $this->back($kembali, 'Status akun ' . $u['nama'] . ' diperbarui menjadi ' . $statusLabel . '.', 'ok');
    }

    // -----------------------------------------------------------------
    // 3. Verifikasi Driver
    // -----------------------------------------------------------------
    public function driver(): void {
        $this->guardAdmin();
        $counts = $this->adm->hitungVerifikasiDriver();
        $validStatus = ['semua', 'menunggu', 'terverifikasi', 'ditolak', 'ditangguhkan'];
        $status = in_array($_GET['status'] ?? '', $validStatus, true) ? $_GET['status'] : 'semua';
        $q = trim((string)($_GET['q'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));

        $this->renderAdm('driver', [
            'title'        => 'Verifikasi Driver',
            'pageSubtitle' => 'Tinjau pendaftaran mitra driver, kendaraan, dan status verifikasi',
            'active'       => 'driver',
            'status'       => $status,
            'q'            => $q,
            'counts'       => $counts,
            'hasil'        => $this->adm->daftarDriver($status, $q, $page, 10),
        ]);
    }

    public function driverDetail(int $id): void {
        $this->guardAdmin();
        $d = $this->adm->detailDriver($id);
        if (!$d) {
            $this->back('adm/driver', 'Data driver tidak ditemukan.');
        }

        $this->renderAdm('driver_detail', [
            'title'        => 'Detail Driver · ' . $d['kode_driver'],
            'pageSubtitle' => 'Pemeriksaan informasi driver dan data kendaraan terdaftar',
            'active'       => 'driver',
            'drv'          => $d,
        ]);
    }

    public function driverVerifikasi(int $id): void {
        $this->guardAdmin();
        $d = $this->adm->detailDriver($id);
        if (!$d) {
            $this->back('adm/driver', 'Data driver tidak ditemukan.');
        }

        $statusLama = (string)$d['status_verifikasi'];
        $akunAktif  = ($d['status_akun'] ?? 'nonaktif') === 'aktif';
        $statusBaru = (string)($_POST['status'] ?? '');
        $kembali    = ($_POST['redirect_to'] ?? '') === 'list' ? 'adm/driver' : 'adm/driver/' . $id;

        if (!in_array($statusBaru, ['terverifikasi', 'ditolak', 'ditangguhkan', 'menunggu'], true)) {
            $this->back($kembali, 'Status verifikasi tidak valid.');
        }

        $transisiValid = [
            'menunggu'      => ['terverifikasi', 'ditolak'],
            'terverifikasi' => $akunAktif ? ['ditangguhkan'] : ['ditangguhkan', 'terverifikasi'],
            'ditangguhkan'  => ['terverifikasi'],
            'ditolak'       => ['menunggu'],
        ];
        if (!in_array($statusBaru, $transisiValid[$statusLama] ?? [], true)) {
            $this->back($kembali, 'Tindakan tidak sesuai dengan status driver saat ini.');
        }

        $this->adm->verifikasiDriver($id, $statusBaru);

        $label = verif_label($statusBaru);
        if ($statusBaru === 'terverifikasi' && ($statusLama === 'ditangguhkan' || $statusLama === 'terverifikasi')) {
            $aksiLog     = 'Aktifkan Kembali Akun Driver';
            $detailLog   = 'Akun driver diaktifkan kembali dari status ' . verif_label($statusLama) . ' menjadi Disetujui (Akun Aktif)';
            $notif       = ['Akun Driver Diaktifkan Kembali', 'Akun driver ' . $d['kode_driver'] . ' telah diaktifkan kembali oleh admin dan dapat digunakan kembali.'];
            $pesanSukses = 'Akun driver ' . $d['nama'] . ' (' . $d['kode_driver'] . ') berhasil diaktifkan kembali.';
        } elseif ($statusBaru === 'terverifikasi') {
            $aksiLog     = 'Setujui Pendaftaran Driver';
            $detailLog   = 'Pendaftaran disetujui (status verifikasi: ' . verif_label($statusLama) . ' -> ' . $label . ', akun Aktif)';
            $notif       = ['Pendaftaran Driver Disetujui', 'Selamat! Akun driver ' . $d['kode_driver'] . ' telah diverifikasi dan siap menerima pesanan.'];
            $pesanSukses = 'Pendaftaran driver ' . $d['nama'] . ' (' . $d['kode_driver'] . ') disetujui.';
        } elseif ($statusBaru === 'ditolak') {
            $aksiLog     = 'Tolak Pendaftaran Driver';
            $detailLog   = 'Pendaftaran ditolak (status verifikasi: ' . verif_label($statusLama) . ' -> ' . $label . ', akun Tidak Aktif)';
            $notif       = ['Pendaftaran Driver Ditolak', 'Maaf, pendaftaran akun driver ' . $d['kode_driver'] . ' belum disetujui admin.'];
            $pesanSukses = 'Pendaftaran driver ' . $d['nama'] . ' (' . $d['kode_driver'] . ') ditolak.';
        } elseif ($statusBaru === 'ditangguhkan') {
            $aksiLog     = 'Tangguhkan Akun Driver';
            $detailLog   = 'Akun driver ditangguhkan (status verifikasi: ' . $label . ', akun Tidak Aktif)';
            $notif       = ['Akun Driver Ditangguhkan', 'Akun driver ' . $d['kode_driver'] . ' sementara ditangguhkan oleh admin.'];
            $pesanSukses = 'Akun driver ' . $d['nama'] . ' (' . $d['kode_driver'] . ') ditangguhkan.';
        } else {
            $aksiLog     = 'Tinjau Ulang Pendaftaran Driver';
            $detailLog   = 'Status verifikasi dikembalikan dari Ditolak menjadi ' . $label . ' (akun tetap Tidak Aktif)';
            $notif       = ['Pendaftaran Driver Ditinjau Ulang', 'Pendaftaran akun driver ' . $d['kode_driver'] . ' sedang ditinjau ulang oleh admin.'];
            $pesanSukses = 'Pendaftaran driver ' . $d['nama'] . ' (' . $d['kode_driver'] . ') dikembalikan ke Menunggu Verifikasi.';
        }

        $this->adm->catatAktivitas(
            $this->adminId(),
            $aksiLog,
            $d['kode_driver'] . ' · ' . $d['nama'],
            $detailLog
        );

        (new Notifikasi())->kirim((int)$d['id_user'], 'status', $notif[0], $notif[1], 'driver');

        $this->back($kembali, $pesanSukses, 'ok');
    }

    // -----------------------------------------------------------------
    // 4. Manajemen Layanan
    // -----------------------------------------------------------------
    public function layanan(): void {
        $this->guardAdmin();
        $this->renderAdm('layanan', [
            'title'        => 'Manajemen Layanan',
            'pageSubtitle' => 'Atur jenis layanan kendaraan, kapasitas penumpang, dan rentang tarif',
            'active'       => 'layanan',
            'daftar'       => (new AdmLayanan())->semua(),
        ]);
    }

    public function layananTambah(): void {
        $this->guardAdmin();
        $lm = new AdmLayanan();
        $d = $this->validasiLayanan();
        if ($lm->namaAda($d['nama'])) {
            $this->back('adm/layanan', 'Nama layanan "' . $d['nama'] . '" sudah digunakan.');
        }

        $lm->tambah($d);
        $this->adm->catatAktivitas(
            $this->adminId(),
            'Tambah Layanan',
            $d['nama'],
            'Kapasitas ' . $d['kapasitas'] . ' · Dasar ' . rupiah($d['tarif_dasar']) . ' · ' . rupiah($d['tarif_per_km_min']) . '-' . rupiah($d['tarif_per_km_maks']) . '/km'
        );
        $this->back('adm/layanan', 'Layanan "' . $d['nama'] . '" berhasil ditambahkan.', 'ok');
    }

    public function layananUbah(int $id): void {
        $this->guardAdmin();
        $lm = new AdmLayanan();
        $lama = $lm->find($id);
        if (!$lama) {
            $this->back('adm/layanan', 'Layanan tidak ditemukan.');
        }

        $d = $this->validasiLayanan();
        if ($lm->namaAda($d['nama'], $id)) {
            $this->back('adm/layanan', 'Nama layanan "' . $d['nama'] . '" sudah digunakan layanan lain.');
        }

        $lm->ubah($id, $d);
        $this->adm->catatAktivitas(
            $this->adminId(),
            'Edit Layanan',
            $d['nama'],
            'Tarif dasar ' . rupiah($d['tarif_dasar']) . ', kapasitas ' . $d['kapasitas'] . ', tarif/km ' . rupiah($d['tarif_per_km_min']) . '-' . rupiah($d['tarif_per_km_maks'])
        );
        $this->back('adm/layanan', 'Layanan "' . $d['nama'] . '" berhasil diperbarui.', 'ok');
    }

    public function layananStatus(int $id): void {
        $this->guardAdmin();
        $lm = new AdmLayanan();
        $l = $lm->find($id);
        if (!$l) {
            $this->back('adm/layanan', 'Layanan tidak ditemukan.');
        }

        $aktif = ($_POST['aktif'] ?? '0') === '1';
        $lm->setAktif($id, $aktif);
        $this->adm->catatAktivitas(
            $this->adminId(),
            $aktif ? 'Aktifkan Layanan' : 'Nonaktifkan Layanan',
            $l['nama'],
            'Status layanan diubah menjadi ' . ($aktif ? 'Aktif' : 'Nonaktif')
        );
        $this->back('adm/layanan', 'Layanan "' . $l['nama'] . '" ' . ($aktif ? 'diaktifkan' : 'dinonaktifkan') . '.', 'ok');
    }

    private function validasiLayanan(): array {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $kap = (int)($_POST['kapasitas'] ?? 0);
        $dasar = ke_int($_POST['tarif_dasar'] ?? '');
        $min = ke_int($_POST['tarif_per_km_min'] ?? '');
        $maks = ke_int($_POST['tarif_per_km_maks'] ?? '');
        $aktif = isset($_POST['aktif']) ? (($_POST['aktif'] === '1') ? 1 : 0) : 1;

        if (panjang($nama) < 2 || panjang($nama) > 50) {
            $this->back('adm/layanan', 'Nama layanan harus 2–50 karakter.');
        }
        if ($kap < 1 || $kap > 20) {
            $this->back('adm/layanan', 'Kapasitas kendaraan harus antara 1 sampai 20 penumpang.');
        }
        if ($dasar < 0 || $dasar > 1000000) {
            $this->back('adm/layanan', 'Tarif dasar tidak valid.');
        }
        if ($min < 500 || $maks < $min || $maks > 1000000) {
            $this->back('adm/layanan', 'Tarif per km minimal harus >= Rp500 dan tidak melebihi tarif per km maksimal.');
        }

        return [
            'nama'              => $nama,
            'kapasitas'         => $kap,
            'tarif_dasar'       => $dasar,
            'tarif_per_km_min'  => $min,
            'tarif_per_km_maks' => $maks,
            'aktif'             => $aktif,
        ];
    }

    // -----------------------------------------------------------------
    // 5. Manajemen Pesanan
    // -----------------------------------------------------------------
    public function pesanan(): void {
        $this->guardAdmin();
        $filter = [
            'q'      => trim((string)($_GET['q'] ?? '')),
            'status' => (string)($_GET['status'] ?? ''),
            'dari'   => $this->validTanggal($_GET['dari'] ?? ''),
            'sampai' => $this->validTanggal($_GET['sampai'] ?? ''),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        $this->renderAdm('pesanan', [
            'title'        => 'Manajemen Pesanan',
            'pageSubtitle' => 'Pantau seluruh aktivitas pemesanan kendaraan dan status negosiasi tarif',
            'active'       => 'pesanan',
            'filter'       => $filter,
            'counts'       => $this->adm->hitungPesananStatus(),
            'hasil'        => $this->adm->daftarPesanan($filter, $page, 12),
        ]);
    }

    public function pesananDetail(int $id): void {
        $this->guardAdmin();
        $p = $this->adm->detailPesanan($id);
        if (!$p) {
            $this->back('adm/pesanan', 'Pesanan #' . $id . ' tidak ditemukan.');
        }

        $this->renderAdm('pesanan_detail', [
            'title'        => 'Detail Pesanan #' . $id,
            'pageSubtitle' => 'Rincian rute, penumpang, driver, negosiasi tarif, dan pembayaran',
            'active'       => 'pesanan',
            'p'            => $p,
        ]);
    }

    // -----------------------------------------------------------------
    // 6. Manajemen Transaksi
    // -----------------------------------------------------------------
    public function transaksi(): void {
        $this->guardAdmin();
        $tab = in_array($_GET['tab'] ?? '', ['pembayaran', 'saldo', 'penarikan'], true)
            ? $_GET['tab']
            : 'pembayaran';

        $filter = [
            'q'      => trim((string)($_GET['q'] ?? '')),
            'metode' => (string)($_GET['metode'] ?? ''),
            'status' => (string)($_GET['status'] ?? ''),
            'jenis'  => $tab === 'penarikan' ? 'penarikan' : (string)($_GET['jenis'] ?? ''),
            'dari'   => $this->validTanggal($_GET['dari'] ?? ''),
            'sampai' => $this->validTanggal($_GET['sampai'] ?? ''),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        $hasil = $tab === 'pembayaran'
            ? $this->adm->daftarPembayaran($filter, $page, 12)
            : $this->adm->daftarMutasiSaldo($filter, $page, 12);

        $this->renderAdm('transaksi', [
            'title'        => 'Manajemen Transaksi',
            'pageSubtitle' => 'Pantau pencatatan pembayaran pesanan, mutasi saldo, dan penarikan driver',
            'active'       => 'transaksi',
            'tab'          => $tab,
            'filter'       => $filter,
            'ringkasan'    => $this->adm->ringkasanTransaksi(),
            'hasil'        => $hasil,
            'pengajuanSaldo' => $tab === 'penarikan'
    ? (new Saldo())->pengajuanAdmin()
    : [],
        ]);
    }

    public function prosesPenarikanSaldo(int $id): void
{
    $this->guardAdmin();

    $tujuanKembali = 'adm/transaksi?tab=penarikan';
    $aksi = $_POST['aksi'] ?? '';
    $teks = $_POST['teks'] ?? '';

    if (!is_string($aksi) || !is_string($teks)) {
        $this->back($tujuanKembali, 'Data pemrosesan tidak valid.');
    }

    if (
        $aksi === 'selesai' &&
        ($_POST['konfirmasi'] ?? '') !== '1'
    ) {
        $this->back($tujuanKembali, 'Centang konfirmasi simulasi terlebih dahulu.');
    }

    try {
        (new Saldo())->prosesPenarikan(
            $id,
            $this->adminId(),
            $aksi,
            $teks
        );
    } catch (DomainException $e) {
        $this->back($tujuanKembali, $e->getMessage());
    } catch (Throwable $e) {
        error_log('Admin proses penarikan #' . $id . ': ' . $e->getMessage());
        $this->back($tujuanKembali, 'Pengajuan belum dapat diproses.');
    }

    $this->adm->catatAktivitas(
        $this->adminId(),
        'Proses penarikan saldo',
        'Pengajuan #' . $id,
        'Hasil: ' . $aksi
    );

    $this->back(
        $tujuanKembali,
        $aksi === 'selesai'
            ? 'Simulasi selesai. Mutasi penarikan sudah dicatat.'
            : 'Pengajuan ditolak. Saldo yang ditahan kembali tersedia.',
        'ok'
    );
}

    // -----------------------------------------------------------------
    // 7. Keamanan dan Aktivitas
    // -----------------------------------------------------------------
    public function keamanan(): void {
        $this->guardAdmin();
        $filter = [
            'q'      => trim((string)($_GET['q'] ?? '')),
            'status' => (string)($_GET['status'] ?? ''),
            'peran'  => (string)($_GET['peran'] ?? ''),
            'dari'   => $this->validTanggal($_GET['dari'] ?? ''),
            'sampai' => $this->validTanggal($_GET['sampai'] ?? ''),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $pageAkt = max(1, (int)($_GET['page_akt'] ?? 1));

        $this->renderAdm('keamanan', [
            'title'            => 'Keamanan & Aktivitas',
            'pageSubtitle'     => 'Pantau percobaan login, kegagalan autentikasi, dan log aktivitas penting sistem',
            'active'           => 'keamanan',
            'filter'           => $filter,
            'ringkasan'        => $this->adm->ringkasanKeamanan(),
            'percobaan'        => $this->adm->daftarPercobaanLogin($filter, $page, 12),
            'aktivitasAdmin'   => $this->adm->daftarAktivitasAdmin($pageAkt, 10),
            'aktivitasSistem'  => $this->adm->aktivitasSistemTerbaru(8),
        ]);
    }

    // -----------------------------------------------------------------
    // 8. Profil Admin & Ubah Password (Halaman Terpisah)
    // -----------------------------------------------------------------
    public function profil(): void {
        $this->guardAdmin();
        $admin = (new AdmAuth())->profilAdmin($this->adminId());
        if (!$admin) {
            $this->back('adm/dashboard', 'Data profil admin tidak ditemukan.');
        }

        $this->renderAdm('profil', [
            'title'        => 'Profil Saya',
            'pageSubtitle' => 'Informasi dan pengelolaan data akun administrator yang sedang login',
            'active'       => '',
            'admin'        => $admin,
        ]);
    }

    public function password(): void {
        $this->guardAdmin();
        $admin = (new AdmAuth())->profilAdmin($this->adminId());
        if (!$admin) {
            $this->back('adm/dashboard', 'Data profil admin tidak ditemukan.');
        }

        $this->renderAdm('ubah_password', [
            'title'        => 'Ubah Password',
            'pageSubtitle' => 'Perbarui kata sandi akun administrator Anda',
            'active'       => '',
            'admin'        => $admin,
        ]);
    }

    public function profilSimpan(): void {
        $this->guardAdmin();
        $id = $this->adminId();
        $nama = trim((string)($_POST['nama'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));

        if (panjang($nama) < 2 || panjang($nama) > 100) {
            $this->withOld('adm/profil', 'Nama lengkap harus 2–100 karakter.');
        }
        if (panjang($username) < 3 || panjang($username) > 50 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
            $this->withOld('adm/profil', 'Username harus 3–50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $this->withOld('adm/profil', 'Format email tidak valid.');
        }

        $auth = new AdmAuth();
        if ($auth->usernameAda($username, $id)) {
            $this->withOld('adm/profil', 'Username sudah digunakan akun lain.');
        }
        if ($auth->emailAda($email, $id)) {
            $this->withOld('adm/profil', 'Email sudah digunakan akun lain.');
        }

        // Hanya memperbarui nama, username, dan email; role dan status tidak dapat diubah lewat profil
        $auth->ubahProfilAdmin($id, $nama, $username, $email);
        $_SESSION['adm']['nama'] = $nama;
        $_SESSION['adm']['username'] = $username;
        $_SESSION['adm']['email'] = $email;

        $this->adm->catatAktivitas($id, 'Edit Profil Admin', $email, 'Memperbarui nama/username/email profil administrator');
        $this->back('adm/profil', 'Profil administrator berhasil diperbarui.', 'ok');
    }

    public function profilPassword(): void {
        $this->guardAdmin();
        $id = $this->adminId();
        $lama = (string)($_POST['password_lama'] ?? '');
        $baru = (string)($_POST['password_baru'] ?? '');
        $konf = (string)($_POST['password_konfirmasi'] ?? '');
        $balik = 'adm/password';

        $lim = new LoginLimiter();
        $kunci = hash('sha256', 'adm_sandi|' . $id);
        $sisa = $lim->sisaDetik($kunci, 5, 15);
        if ($sisa > 0) {
            $this->back($balik, 'Terlalu banyak percobaan password lama gagal. Coba lagi dalam ' . (int)ceil($sisa / 60) . ' menit.');
        }

        $auth = new AdmAuth();
        $admin = $auth->profilAdmin($id);
        if (!$admin || !password_verify($lama, $admin['password_hash'])) {
            $lim->catat($kunci);
            $this->back($balik, 'Password lama tidak sesuai.');
        }
        if (strlen($baru) < 8) {
            $this->back($balik, 'Password baru minimal 8 karakter.');
        }
        if (strlen($baru) > 72) {
            $this->back($balik, 'Password baru maksimal 72 karakter.');
        }
        if (!hash_equals($baru, $konf)) {
            $this->back($balik, 'Konfirmasi password baru tidak sama.');
        }

        $auth->ubahPasswordAdmin($id, $baru);
        $lim->hapus($kunci);
        session_regenerate_id(true);

        $this->adm->catatAktivitas($id, 'Ubah Password Admin', $admin['email'], 'Administrator memperbarui password akun');
        $this->back($balik, 'Password administrator berhasil diperbarui.', 'ok');
    }

    private function validTanggal(string $v): string {
        $v = trim($v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }
}

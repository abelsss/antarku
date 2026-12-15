<?php
class App {
    private array $routes = [
        // Auth
        ['GET',  '',                 'AuthController@peran'],
        ['GET',  'login/penumpang',  'AuthController@loginPenumpang'],
        ['POST', 'login/penumpang',  'AuthController@prosesLoginPenumpang'],
        ['GET',  'login/driver',     'AuthController@loginDriver'],
        ['POST', 'login/driver',     'AuthController@prosesLoginDriver'],
        ['GET',  'daftar',           'AuthController@daftar'],
        ['POST', 'daftar',           'AuthController@prosesDaftar'],
        ['GET',  'daftar/driver',    'AuthController@daftarDriver'],
        ['POST', 'daftar/driver',    'AuthController@prosesDaftarDriver'],
        ['POST', 'keluar',           'AuthController@keluar'],
        ['GET',  'lupa-password',    'PasswordController@lupa'],
        ['POST', 'lupa-password',    'PasswordController@kirim'],
        ['GET',  'reset-password',   'PasswordController@formReset'],
        ['POST', 'reset-password',   'PasswordController@prosesReset'],
        // Penumpang
        ['GET',  'penumpang',                         'PenumpangController@beranda'],
        ['GET',  'penumpang/pesan',                   'PenumpangController@pesan'],
        ['POST', 'penumpang/pesan',                   'PenumpangController@simpanPesanan'],
        ['GET',  'penumpang/pesanan/{id}',            'PenumpangController@pesanan'],
        ['POST', 'penumpang/pesanan/{id}/batal',      'PenumpangController@batal'],
        ['POST', 'penumpang/pesanan/{id}/ulasan',     'PenumpangController@ulasan'],
        ['POST', 'penumpang/penawaran/{id}/terima',   'PenumpangController@terimaPenawaran'],
        ['POST', 'penumpang/penawaran/{id}/tolak',    'PenumpangController@tolakPenawaran'],
        ['GET',  'penumpang/penawaran/{id}/baru',     'PenumpangController@formTawarBalik'],
        ['POST', 'penumpang/penawaran/{id}/baru',     'PenumpangController@kirimTawarBalik'],
        ['GET',  'penumpang/riwayat',                 'PenumpangController@riwayat'],
        ['GET',  'penumpang/bantuan',                 'PenumpangController@bantuan'],
        // Driver
        ['GET',  'driver',                            'DriverController@beranda'],
        ['POST', 'driver/status',                     'DriverController@status'],
        ['POST', 'driver/posisi',                     'DriverController@posisi'],
        ['GET',  'driver/pesanan',                    'DriverController@daftarPesanan'],
        ['GET',  'driver/pesanan/{id}',               'DriverController@pesanan'],
        ['POST', 'driver/pesanan/{id}/terima',        'DriverController@terima'],
        ['POST', 'driver/pesanan/{id}/abaikan',       'DriverController@abaikan'],
        ['GET',  'driver/pesanan/{id}/tawar',         'DriverController@formTawar'],
        ['POST', 'driver/pesanan/{id}/tawar',         'DriverController@kirimTawar'],
        ['POST', 'driver/pesanan/{id}/tiba',          'DriverController@tiba'],
        ['POST', 'driver/pesanan/{id}/selesai',       'DriverController@selesai'],
        ['POST', 'driver/pesanan/{id}/batal',         'DriverController@batal'],
        ['POST', 'driver/pesanan/{id}/ulasan',        'DriverController@ulasan'],
        ['POST', 'driver/penawaran/{id}/sepakat',     'DriverController@sepakat'],
        ['POST', 'driver/penawaran/{id}/tolak',       'DriverController@tolak'],
        ['GET',  'driver/riwayat',                    'DriverController@riwayat'],
        ['GET',  'driver/saldo',                      'DriverController@saldo'],
        ['POST', 'driver/saldo/tarik',                'DriverController@tarik'],
        // Profil
        ['GET',  'penumpang/profil',       'ProfilController@tampilPenumpang'],
        ['POST', 'penumpang/profil',       'ProfilController@simpanPenumpang'],
        ['POST', 'penumpang/profil/sandi', 'ProfilController@sandiPenumpang'],
        ['GET',  'driver/profil',          'ProfilController@tampilDriver'],
        ['POST', 'driver/profil',          'ProfilController@simpanDriver'],
        ['POST', 'driver/profil/sandi',    'ProfilController@sandiDriver'],
        // API polling & heartbeat
        ['GET',  'api/pesanan/{id}/posisi-driver',    'ApiController@posisiDriver'],
        ['GET',  'api/pesanan/{id}/sig',              'ApiController@pesananSig'],
        ['GET',  'api/driver/sig',                    'ApiController@driverSig'],
        ['GET',  'api/riwayat/sig',                   'ApiController@riwayatSig'],
        ['POST', 'api/heartbeat',                     'ApiController@heartbeat'],
        // Obrolan & notifikasi
        ['GET',  'penumpang/pesanan/{id}/chat',       'ChatController@halaman'],
        ['GET',  'driver/pesanan/{id}/chat',          'ChatController@halaman'],
        ['GET',  'api/pesanan/{id}/chat',             'ChatController@ambil'],
        ['POST', 'api/pesanan/{id}/chat',             'ChatController@kirim'],
        ['GET',  'notifikasi',                        'NotifikasiController@daftar'],
        ['GET',  'api/notifikasi',                    'NotifikasiController@ringkas'],
        // Pembayaran
[
    'POST',
    'penumpang/pesanan/{id}/bayar',
    'PembayaranController@bayar'
],
[
    'POST',
    'penumpang/pesanan/{id}/cek-pembayaran',
    'PembayaranController@cek'
],
[
    'POST',
    'pembayaran/notifikasi',
    'PembayaranController@notifikasi'
],
[
    'POST',
    'penumpang/pesanan/{id}/tujuan-refund',
    'PembayaranController@tujuanRefund'
],
    ];

    public function run(): void {
        $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        if (BASE_URL !== '' && strpos($path, BASE_URL) === 0) { $path = substr($path, strlen(BASE_URL)); }
        $path   = trim(preg_replace('#^/public#', '', $path), '/');
        $method = $_SERVER['REQUEST_METHOD'];

        if ($path === 'adm' || strpos($path, 'adm/') === 0) {
            $admHelpers = APP_PATH . '/adm/helpers.php';
            $admRoutes  = APP_PATH . '/adm/routes.php';
            if (is_file($admHelpers)) { require_once $admHelpers; }
            $routes = is_file($admRoutes) ? require $admRoutes : [];
            if ($this->matchAndDispatch($routes, $method, $path)) { return; }
            (new AdminAuthController())->tidakDitemukan();
            return;
        }

        if ($this->matchAndDispatch($this->routes, $method, $path)) { return; }
        http_response_code(404);
        (new ErrorController())->galat('Halaman tidak ditemukan.');
    }

    private function matchAndDispatch(array $routes, string $method, string $path): bool {
        foreach ($routes as [$m, $pattern, $handler]) {
            if ($m !== $method) { continue; }
            $re = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $pattern) . '$#';
            if (preg_match($re, $path, $match)) {
                array_shift($match);
                if (
    $method === 'POST' &&
    $path !== 'pembayaran/notifikasi'
) {
    $this->cekCsrf();
}
                [$class, $action] = explode('@', $handler);
                try {
                    (new $class())->$action(...array_map('intval', $match));
                } catch (PDOException $ex) {
    http_response_code(500);

    // Sementara untuk melihat penyebab error di localhost.
    echo '<pre>';
    echo htmlspecialchars(
        $ex->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';

    exit;
}
                return true;
            }
        }
        return false;
    }

    private function cekCsrf(): void {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sesi = (string)($_SESSION['csrf'] ?? '');
        if ($sesi === '' || !hash_equals($sesi, (string)$token)) {
            http_response_code(403);
            (new ErrorController())->galat('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
            exit;
        }
    }
}

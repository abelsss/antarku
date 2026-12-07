<?php
class ApiController extends Controller {
    private function cekAktif(?string $role = null): int {
        if (empty($_SESSION['user_id'])) { $this->json(['error' => 'unauthorized'], 401); }
        if ($role !== null && ($_SESSION['role'] ?? '') !== $role) { $this->json(['error' => 'unauthorized'], 401); }
        $um = new User();
        $u = $um->find((int)$_SESSION['user_id']);
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif') {
            if ($u) { $um->setOffline((int)$u['id_user']); }
            $adm = $_SESSION['adm'] ?? null;
            $_SESSION = $adm !== null ? ['adm' => $adm] : [];
            $this->json(['error' => 'inactive'], 401);
        }
        if (($_SESSION['role'] ?? '') === 'penumpang') {
            $um->sentuhAktivitas((int)$u['id_user']);
        }
        return (int)$u['id_user'];
    }

    // Heartbeat aktivitas pengguna agar status online tetap terpantau secara otomatis
    public function heartbeat(): void {
        $this->cekAktif();
        $this->json(['ok' => true]);
    }

    // Tanda perubahan pesanan, dipakai browser untuk memuat ulang halaman bila status berubah
    public function pesananSig(int $id): void {
        $this->cekAktif();
        $pm = new Pesanan();
        if (($_SESSION['role'] ?? '') === 'penumpang') {
            $p = $pm->detail($id);
            if (!$p || (int)$p['id_penumpang'] !== (int)$_SESSION['penumpang_id']) { $this->json(['error' => 'forbidden'], 403); }
        }
        $this->json(['sig' => $pm->sig($id)]);
    }
    public function driverSig(): void {
        $this->cekAktif('driver');
        $this->json(['sig' => (new Pesanan())->sigDriver((int)$_SESSION['driver_id'])]);
    }
    public function riwayatSig(): void {
        $this->cekAktif('penumpang');
        $this->json(['sig' => (new Pesanan())->sigPenumpang((int)$_SESSION['penumpang_id'])]);
    }
    public function posisiDriver(int $id): void
{
    $this->cekAktif('penumpang');

    header('Cache-Control: no-store');

    $p = (new Pesanan())->detail($id);

    if (
        !$p ||
        (int)$p['id_penumpang'] !==
            (int)$_SESSION['penumpang_id']
    ) {
        $this->json(['error' => 'forbidden'], 403);
    }

    $aktif = in_array(
        $p['status'],
        ['menuju_jemput', 'dalam_perjalanan'],
        true
    );

    if (!$aktif || empty($p['id_driver'])) {
        $this->json([
            'lat' => null,
            'lng' => null,
            'usia_detik' => null,
            'status' => $p['status'],
        ]);
    }

    $pos = (new Driver())->posisiTerakhir(
        (int)$p['id_driver']
    );

    $this->json([
        'lat' => isset($pos['lat_terakhir'])
            ? (float)$pos['lat_terakhir']
            : null,

        'lng' => isset($pos['lng_terakhir'])
            ? (float)$pos['lng_terakhir']
            : null,

        'usia_detik' => isset($pos['usia_detik'])
            ? max(0, (int)$pos['usia_detik'])
            : null,

        'status' => $p['status'],
    ]);
}
}

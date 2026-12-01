<?php
class ApiController extends Controller {
    // Tanda perubahan pesanan, dipakai browser untuk memuat ulang halaman bila status berubah
    public function pesananSig(int $id): void {
        if (empty($_SESSION['user_id'])) { $this->json(['error' => 'unauthorized'], 401); }
        $pm = new Pesanan();
        if ($_SESSION['role'] === 'penumpang') {
            $p = $pm->detail($id);
            if (!$p || (int)$p['id_penumpang'] !== (int)$_SESSION['penumpang_id']) { $this->json(['error' => 'forbidden'], 403); }
        }
        $this->json(['sig' => $pm->sig($id)]);
    }
    public function driverSig(): void {
        if (($_SESSION['role'] ?? '') !== 'driver') { $this->json(['error' => 'unauthorized'], 401); }
        $this->json(['sig' => (new Pesanan())->sigDriver((int)$_SESSION['driver_id'])]);
    }
    public function riwayatSig(): void
    {
        if (($_SESSION['role'] ?? '') !== 'penumpang') {
            $this->json(['error' => 'unauthorized'], 401);
        }
        $this->json(['sig' => (new Pesanan())->sigPenumpang((int)$_SESSION['penumpang_id'])]);
    }
        public function posisiDriver(int $id): void {
        if (($_SESSION['role'] ?? '') !== 'penumpang') { $this->json(['error' => 'unauthorized'], 401); }

        $p = (new Pesanan())->detail($id);
        if (!$p || (int)$p['id_penumpang'] !== (int)$_SESSION['penumpang_id']) {
            $this->json(['error' => 'forbidden'], 403);
        }

        $aktif = in_array($p['status'], ['menuju_jemput', 'dalam_perjalanan'], true);
        if (!$aktif || empty($p['id_driver'])) {
            $this->json(['lat' => null, 'lng' => null, 'status' => $p['status']]);
        }

        $pos = (new Driver())->posisiTerakhir((int)$p['id_driver']);
        $this->json([
            'lat'    => isset($pos['lat_terakhir']) ? (float)$pos['lat_terakhir'] : null,
            'lng'    => isset($pos['lng_terakhir']) ? (float)$pos['lng_terakhir'] : null,
            'status' => $p['status'],
        ]);
    }
}

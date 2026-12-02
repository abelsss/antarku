<?php
class ChatController extends Controller {
    // Pastikan pengguna adalah penumpang/driver pemilik pesanan yang sudah punya driver
    private function konteks(int $id, bool $json): array {
        $role = $_SESSION['role'] ?? '';
        if (empty($_SESSION['user_id']) || !in_array($role, ['penumpang', 'driver'], true)) {
            $json ? $this->json(['error' => 'unauthorized'], 401) : redirect('/');
        }
        $um = new User();
        $u = $um->find((int)$_SESSION['user_id']);
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif') {
            if ($u) { $um->setOffline((int)$u['id_user']); }
            $_SESSION = isset($_SESSION['adm']) ? ['adm' => $_SESSION['adm']] : [];
            $json ? $this->json(['error' => 'inactive'], 401) : redirect('/');
        }
        if ($role === 'penumpang') { $um->sentuhAktivitas((int)$u['id_user']); }
        $p = (new Pesanan())->detail($id);
        $milik = $p && $p['id_driver'] && (
            ($role === 'penumpang' && (int)$p['id_penumpang'] === (int)($_SESSION['penumpang_id'] ?? 0)) ||
            ($role === 'driver'    && (int)$p['id_driver']    === (int)($_SESSION['driver_id'] ?? 0)));
        if (!$milik) {
            $json ? $this->json(['error' => 'forbidden'], 403) : $this->back($role, 'Obrolan tidak tersedia untuk pesanan ini.');
        }
        $lawan = $role === 'penumpang'
            ? ['id' => (int)$p['user_driver'],    'nama' => $p['nama_driver'],    'telp' => $p['telp_driver'],    'peran' => 'Driver']
            : ['id' => (int)$p['user_penumpang'], 'nama' => $p['nama_penumpang'], 'telp' => $p['telp_penumpang'], 'peran' => 'Penumpang'];
        return [$p, $role, $lawan];
    }
    // Obrolan hanya bisa dikirim selama perjalanan berlangsung; setelah selesai hanya bisa dibaca
    private function aktif(array $p): bool {
        return in_array($p['status'], ['menuju_jemput', 'dalam_perjalanan'], true);
    }

    public function halaman(int $id): void {
        [$p, $role, $lawan] = $this->konteks($id, false);
        $uid = (int)$_SESSION['user_id'];
        $cm = new Chat();
        $pesan = array_map(fn($r) => Chat::bentuk($r, $uid), $cm->daftar($id));
        $cm->tandaiDibaca($id, $uid);
        (new Notifikasi())->tandaiChat($uid, $id);
        $this->render('chat/obrolan', [
            'title' => 'Obrolan', 'topTitle' => 'Obrolan', 'nav' => $role, 'active' => $role === 'driver' ? 'pesanan' : 'pesan',
            'chatJs' => true, 'p' => $p, 'role' => $role, 'lawan' => $lawan, 'pesan' => $pesan, 'aktif' => $this->aktif($p),
            'apiUrl' => url('api/pesanan/' . $id . '/chat'), 'kembali' => url($role . '/pesanan/' . $id),
        ]);
    }

    public function ambil(int $id): void {
        [$p, , ] = $this->konteks($id, true);
        $uid = (int)$_SESSION['user_id'];
        $cm = new Chat();
        $rows = $cm->daftar($id, max(0, (int)($_GET['setelah'] ?? 0)), 100);
        $cm->tandaiDibaca($id, $uid);
        if ($rows) { (new Notifikasi())->tandaiChat($uid, $id); }
        header('Cache-Control: no-store');
        $this->json(['aktif' => $this->aktif($p), 'pesan' => array_map(fn($r) => Chat::bentuk($r, $uid), $rows)]);
    }

    public function kirim(int $id): void {
        [$p, $role, $lawan] = $this->konteks($id, true);
        if (!$this->aktif($p)) { $this->json(['error' => 'ditutup'], 409); }
        $uid = (int)$_SESSION['user_id'];
        $isi = trim(preg_replace('/\s+/u', ' ', (string)($_POST['isi'] ?? '')));
        if ($isi === '' || panjang($isi) > 500) { $this->json(['error' => 'isi_tidak_valid'], 422); }
        $cm = new Chat();
        if ($cm->terlaluCepat($uid)) { $this->json(['error' => 'terlalu_cepat'], 429); }
        $idPesan = $cm->kirim($id, $uid, $isi);
        (new Notifikasi())->kirim($lawan['id'], 'chat', 'Pesan dari ' . $_SESSION['nama'], potong($isi, 80),
            ($role === 'penumpang' ? 'driver' : 'penumpang') . '/pesanan/' . $id . '/chat', $id);
        $this->json(['pesan' => [['id' => $idPesan, 'saya' => true, 'isi' => $isi, 'waktu' => date('H:i')]]]);
    }
}

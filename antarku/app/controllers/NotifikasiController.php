<?php
class NotifikasiController extends Controller {
    public function daftar(): void {
        if (empty($_SESSION['user_id'])) { redirect('/'); }
        $uid = (int)$_SESSION['user_id'];
        $um = new User();
        $u = $um->find($uid);
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif') {
            if ($u) { $um->setOffline($uid); }
            $_SESSION = isset($_SESSION['adm']) ? ['adm' => $_SESSION['adm']] : [];
            redirect('/');
        }
        if (($_SESSION['role'] ?? '') === 'penumpang') { $um->sentuhAktivitas($uid); }
        $n = new Notifikasi();
        $rows = $n->daftar($uid, 50);   // diambil dulu agar penanda "baru" masih terlihat
        $n->tandaiSemua($uid);
        $this->render('notifikasi/daftar', ['title' => 'Notifikasi', 'topTitle' => 'Notifikasi', 'nav' => $_SESSION['role'], 'active' => '', 'daftar' => $rows]);
    }
    // Ringkasan untuk lonceng: jumlah belum dibaca dan notifikasi terbaru (untuk toast)
    public function ringkas(): void {
        if (empty($_SESSION['user_id'])) { $this->json(['error' => 'unauthorized'], 401); }
        $uid = (int)$_SESSION['user_id'];
        $um = new User();
        $u = $um->find($uid);
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif') {
            if ($u) { $um->setOffline($uid); }
            $_SESSION = isset($_SESSION['adm']) ? ['adm' => $_SESSION['adm']] : [];
            $this->json(['error' => 'inactive'], 401);
        }
        if (($_SESSION['role'] ?? '') === 'penumpang') { $um->sentuhAktivitas($uid); }
        $n = new Notifikasi();
        $jumlah = $n->belumDibaca($uid);
        $t = $jumlah ? $n->terbaruBelumDibaca($uid) : null;
        header('Cache-Control: no-store');
        $this->json(['jumlah' => $jumlah, 'terbaru' => $t ? [
            'key' => $t['id_notifikasi'] . '|' . $t['dibuat_pada'], 'judul' => $t['judul'], 'isi' => $t['isi'],
            'tautan' => $t['tautan'] ? url($t['tautan']) : url('notifikasi'),
        ] : null]);
    }
}

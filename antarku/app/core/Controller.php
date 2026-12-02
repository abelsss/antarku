<?php
abstract class Controller {
    protected function render(string $view, array $d = []): void {
        $layout = $d['layout'] ?? 'main';
        $this->renderPaths(APP_PATH . "/views/$view.php", APP_PATH . "/views/layouts/$layout.php", $d);
    }
    protected function renderPaths(string $viewFile, string $layoutFile, array $data = []): void {
        $GLOBALS['old'] = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = ob_get_clean();
        require $layoutFile;
    }
    protected function json($data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }
    // Pastikan pengguna login dengan peran yang benar dan akun masih aktif
    protected function guard(string $role): void {
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== $role) {
            redirect('/');
        }
        $um = new User();
        $u = $um->find((int)$_SESSION['user_id']);
        if (!$u || ($u['status'] ?? 'aktif') !== 'aktif' || ($u['role'] ?? $role) !== $role) {
            if ($u) { $um->setOffline((int)$u['id_user']); }
            $adm = $_SESSION['adm'] ?? null;
            $_SESSION = $adm !== null ? ['adm' => $adm] : [];
            session_regenerate_id(true);
            flash('error', 'Akun Anda tidak aktif atau tidak memiliki akses.');
            redirect('/');
        }
        if ($role === 'driver') {
            $d = (new Driver())->find((int)($_SESSION['driver_id'] ?? 0));
            if (!$d || $d['status_verifikasi'] !== 'terverifikasi') {
                $um->setOffline((int)$u['id_user']);
                $adm = $_SESSION['adm'] ?? null;
                $_SESSION = $adm !== null ? ['adm' => $adm] : [];
                session_regenerate_id(true);
                flash('error', 'Status verifikasi driver tidak aktif. Hubungi admin.');
                redirect('login/driver');
            }
        }
        if ($role === 'penumpang') {
            $um->sentuhAktivitas((int)$u['id_user']);
        }
    }
    protected function back(string $path, string $pesan, string $tipe = 'error'): void {
        flash($tipe, $pesan);
        redirect($path);
    }
    protected function withOld(string $path, string $pesan): void {
        $old = $_POST;
        unset($old['password'], $old['_csrf']);
        $_SESSION['old'] = $old;
        $this->back($path, $pesan);
    }
}

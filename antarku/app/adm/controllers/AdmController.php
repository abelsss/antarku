<?php
// Base controller khusus modul Admin dengan namespace session terpisah ($_SESSION['adm'])
abstract class AdmController extends Controller {
    protected function adminId(): int {
        return (int)($_SESSION['adm']['id_user'] ?? 0);
    }

    protected function adminSession(): array {
        return is_array($_SESSION['adm'] ?? null) ? $_SESSION['adm'] : [];
    }

    protected function hasNonAdminUserSession(): bool {
        return !empty($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['penumpang', 'driver'], true);
    }

    protected function renderAdm(string $view, array $data = [], string $layout = 'adm'): void {
        if ($layout === 'adm' && !isset($data['pendingDriver'])) {
            $data['pendingDriver'] = (int)(new Admin())->hitungVerifikasiDriver()['menunggu'];
        }
        $this->renderPaths(
            APP_PATH . "/adm/views/$view.php",
            APP_PATH . "/adm/views/layouts/$layout.php",
            $data
        );
    }

    // Middleware otorisasi Admin (terisolasi dari session Penumpang/Driver)
    protected function guardAdmin(): void {
        if ($this->adminId() <= 0) {
            if ($this->hasNonAdminUserSession()) {
                http_response_code(403);
                $this->renderAdm('ditolak', ['title' => 'Akses Ditolak'], 'adm_auth');
                exit;
            }
            redirect('adm');
        }

        $auth = new AdmAuth();
        $u = $auth->findAdminById($this->adminId());
        if (!$u || ($u['role'] ?? '') !== 'admin' || ($u['status'] ?? 'nonaktif') !== 'aktif') {
            if ($u) { $auth->setOffline((int)$u['id_user']); }
            unset($_SESSION['adm']);
            session_regenerate_id(true);
            flash('error', 'Sesi admin tidak valid atau akun dinonaktifkan.');
            redirect('adm');
        }
        $auth->sentuhAktivitas((int)$u['id_user']);
    }
}

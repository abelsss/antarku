<?php
class AdmAuth extends Model {
    public function cariAdmin(string $identitas): ?array {
        return $this->one(
            "SELECT id_user, nama, username, email, role, status, password_hash
             FROM users WHERE email = ? OR username = ? LIMIT 1",
            [$identitas, $identitas]
        );
    }

    public function findAdminById(int $idUser): ?array {
        return $this->one(
            "SELECT id_user, nama, username, email, role, status
             FROM users WHERE id_user = ? LIMIT 1",
            [$idUser]
        );
    }

    public function profilAdmin(int $idUser): ?array {
        return $this->one(
            "SELECT id_user, nama, username, email, role, status, status_online, terakhir_aktif, dibuat_pada, password_hash
             FROM users WHERE id_user = ? AND role = 'admin' LIMIT 1",
            [$idUser]
        );
    }

    public function usernameAda(string $username, int $kecualiId): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM users WHERE username = ? AND id_user <> ?", [$username, $kecualiId]);
    }

    public function emailAda(string $email, int $kecualiId): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM users WHERE email = ? AND id_user <> ?", [$email, $kecualiId]);
    }

    public function ubahProfilAdmin(int $idUser, string $nama, string $username, string $email): bool {
        return $this->run(
            "UPDATE users SET nama = ?, username = ?, email = ? WHERE id_user = ? AND role = 'admin'",
            [$nama, $username, $email, $idUser]
        ) >= 0;
    }

    public function ubahPasswordAdmin(int $idUser, string $passwordBaru): bool {
        return $this->run(
            "UPDATE users SET password_hash = ? WHERE id_user = ? AND role = 'admin'",
            [password_hash($passwordBaru, PASSWORD_DEFAULT), $idUser]
        ) > 0;
    }

    public function setOnline(int $idUser): void {
        $this->run("UPDATE users SET status_online = 1, terakhir_aktif = ? WHERE id_user = ?", [date('Y-m-d H:i:s'), $idUser]);
    }

    public function setOffline(int $idUser): void {
        $this->run("UPDATE users SET status_online = 0 WHERE id_user = ?", [$idUser]);
    }

    public function sentuhAktivitas(int $idUser): void {
        $this->run("UPDATE users SET status_online = 1, terakhir_aktif = ? WHERE id_user = ? AND status = 'aktif'", [date('Y-m-d H:i:s'), $idUser]);
    }
}

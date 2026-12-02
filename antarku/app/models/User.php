<?php
class User extends Model {
    public function cariPenumpang(string $identitas): ?array {
        return $this->one("SELECT u.*, pn.id_penumpang FROM users u
            JOIN penumpang pn ON pn.id_user = u.id_user
            WHERE (u.email = ? OR u.no_telp = ?) AND u.role = 'penumpang' LIMIT 1", [$identitas, $identitas]);
    }
    public function cariDriver(string $kode): ?array {
        return $this->one("SELECT u.*, d.id_driver, d.status_verifikasi FROM users u
            JOIN driver d ON d.id_user = u.id_user
            WHERE d.kode_driver = ? AND u.role = 'driver' LIMIT 1", [$kode]);
    }
    public function emailAda(string $email): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM users WHERE email = ?", [$email]);
    }
    public function telpAda(string $telp): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM users WHERE no_telp = ?", [$telp]);
    }
    public function find(int $idUser): ?array {
        return $this->one("SELECT id_user, nama, username, email, no_telp, role, status, status_online, terakhir_aktif, password_hash, dibuat_pada FROM users WHERE id_user = ?", [$idUser]);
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
    // Sama seperti telpAda, tapi mengabaikan pengguna itu sendiri untuk edit profil
    public function telpAdaUntukLain(string $telp, int $idUser): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM users WHERE no_telp = ? AND id_user <> ?", [$telp, $idUser]);
    }
    public function ubahProfil(int $idUser, string $nama, string $telp): void {
        $this->run("UPDATE users SET nama = ?, no_telp = ? WHERE id_user = ?", [$nama, $telp, $idUser]);
    }
    public function ubahSandi(int $idUser, string $passwordBaru): void {
        $this->run("UPDATE users SET password_hash = ? WHERE id_user = ?",
            [password_hash($passwordBaru, PASSWORD_DEFAULT), $idUser]);
    }
    // Membuat akun + profil penumpang dalam satu transaksi
    public function buatPenumpang(string $nama, string $email, string $telp, string $password): array {
        $this->db->beginTransaction();
        try {
            $idUser = $this->insert("INSERT INTO users (nama, email, no_telp, password_hash, dibuat_pada) VALUES (?,?,?,?,?)",
                [$nama, $email, $telp, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
            $idPenumpang = $this->insert("INSERT INTO penumpang (id_user) VALUES (?)", [$idUser]);
            $this->db->commit();
            return ['id_user' => $idUser, 'id_penumpang' => $idPenumpang];
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
}

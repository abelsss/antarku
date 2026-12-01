<?php
class ResetPassword extends Model {
    const MAKS_PER_JAM = 5;   // batas permintaan reset per akun per jam

    public function terlaluBanyak(int $idUser): bool {
        $batas = date('Y-m-d H:i:s', time() - 3600);
        return (int)$this->val("SELECT COUNT(*) FROM reset_password WHERE id_user = ? AND dibuat_pada > ?", [$idUser, $batas]) >= self::MAKS_PER_JAM;
    }
    // Simpan token baru; token lama yang belum dipakai dinonaktifkan
    public function buat(int $idUser, string $peran, string $tokenHash, int $menit): void {
        $this->run("UPDATE reset_password SET terpakai = 1 WHERE id_user = ? AND terpakai = 0", [$idUser]);
        $this->run("INSERT INTO reset_password (id_user, peran, token_hash, kedaluwarsa, terpakai, dibuat_pada) VALUES (?,?,?,?,0,?)",
            [$idUser, $peran, $tokenHash, date('Y-m-d H:i:s', time() + 60 * $menit), date('Y-m-d H:i:s')]);
    }
    // Token yang masih berlaku (belum dipakai dan belum kedaluwarsa)
    public function cari(string $tokenHash): ?array {
        return $this->one("SELECT * FROM reset_password WHERE token_hash = ? AND terpakai = 0 AND kedaluwarsa > ?",
            [$tokenHash, date('Y-m-d H:i:s')]);
    }
    // Password yang sedang berlaku (untuk mencegah password baru sama dengan yang lama)
    public function hashSekarang(int $idUser): string {
        return (string)$this->val("SELECT password_hash FROM users WHERE id_user = ?", [$idUser]);
    }
    // Ganti password dan hanguskan token dalam satu transaksi
    public function gunakan(array $r, string $passwordHash): bool {
        $this->db->beginTransaction();
        try {
            if ($this->run("UPDATE reset_password SET terpakai = 1 WHERE id_reset = ? AND terpakai = 0", [$r['id_reset']]) !== 1) {
                $this->db->rollBack(); return false;
            }
            $this->run("UPDATE users SET password_hash = ? WHERE id_user = ?", [$passwordHash, $r['id_user']]);
            $this->run("UPDATE reset_password SET terpakai = 1 WHERE id_user = ?", [$r['id_user']]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
}

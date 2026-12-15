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

    public function platAda(string $platNomor): bool {
        return (bool)$this->val("SELECT COUNT(*) FROM kendaraan WHERE plat_nomor = ?", [$platNomor]);
    }

    public function kodeDriverBerikutnya(): string {
        $row = $this->one(
            "SELECT COUNT(*) AS jml,
                    COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_driver, '-', -1) AS UNSIGNED)), 0) AS maks
             FROM driver"
        );
        $urutan = max((int)($row['jml'] ?? 0), (int)($row['maks'] ?? 0)) + 1;
        return sprintf('DR-SBY-%04d', $urutan);
    }

    // Membuat akun user (nonaktif), profil driver (menunggu verifikasi), dan kendaraan dalam satu transaksi
    public function buatDriver(
        string $nama,
        string $email,
        string $telp,
        string $password,
        int $idLayanan,
        string $platNomor,
        int $kapasitas,
        string $merekModel,
        string $warna,
        string $dibuatPada
    ): array {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        for ($percobaan = 0; $percobaan < 5; $percobaan++) {
            $this->db->beginTransaction();
            try {
                $row = $this->one(
                    "SELECT COUNT(*) AS jml,
                            COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_driver, '-', -1) AS UNSIGNED)), 0) AS maks
                     FROM driver FOR UPDATE"
                );
                $urutan = max((int)($row['jml'] ?? 0), (int)($row['maks'] ?? 0)) + 1 + $percobaan;
                $kodeDriver = sprintf('DR-SBY-%04d', $urutan);

                $idUser = $this->insert(
                    "INSERT INTO users (nama, email, no_telp, role, status, status_online, password_hash, dibuat_pada)
                     VALUES (?, ?, ?, 'driver', 'nonaktif', 0, ?, ?)",
                    [$nama, $email, $telp, $hash, $dibuatPada]
                );

                $idDriver = $this->insert(
                    "INSERT INTO driver (id_user, kode_driver, status_verifikasi, status_online, diperbarui_pada)
                     VALUES (?, ?, 'menunggu', 0, ?)",
                    [$idUser, $kodeDriver, $dibuatPada]
                );

                $idKendaraan = $this->insert(
                    "INSERT INTO kendaraan (id_driver, id_layanan, merek_model, warna, plat_nomor, kapasitas, aktif)
                     VALUES (?, ?, ?, ?, ?, ?, 1)",
                    [$idDriver, $idLayanan, $merekModel, $warna, $platNomor, $kapasitas]
                );

                $this->db->commit();
                return [
                    'id_user'      => $idUser,
                    'id_driver'    => $idDriver,
                    'id_kendaraan' => $idKendaraan,
                    'kode_driver'  => $kodeDriver,
                    'dibuat_pada'  => $dibuatPada,
                ];
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $msg = $e->getMessage();
                $isKodeDuplikat = $e->getCode() === '23000'
                    && (str_contains($msg, 'uq_driver_kode') || str_contains($msg, 'kode_driver'));
                if ($isKodeDuplikat && $percobaan < 4) {
                    continue;
                }
                throw $e;
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        }

        throw new RuntimeException('Gagal menghasilkan kode driver unik.');
    }
}

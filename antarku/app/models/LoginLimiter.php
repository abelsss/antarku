<?php
// Mencatat percobaan login (gagal/berhasil) dan menghitung sisa waktu kunci.
// Kunci selalu di-hash di pemanggil, sedangkan metadata peran/identitas/IP dipakai untuk audit admin (tanpa password).
class LoginLimiter extends Model {
    // Sisa detik sampai boleh mencoba lagi. 0 = boleh mencoba.
    public function sisaDetik(string $kunci, int $maks, int $menit): int {
        $batas = date('Y-m-d H:i:s', time() - $menit * 60);
        $r = $this->one(
            "SELECT COUNT(*) AS n, MIN(dibuat_pada) AS tertua
             FROM percobaan_login
             WHERE kunci = ? AND status = 'gagal' AND aktif_limiter = 1 AND dibuat_pada > ?",
            [$kunci, $batas]
        );
        if (!$r || (int)$r['n'] < $maks) { return 0; }
        return max(0, strtotime($r['tertua']) + $menit * 60 - time());
    }

    // Catat satu kegagalan untuk tiap kunci yang diberikan (kompatibel dengan ProfilController).
    public function catat(string ...$kunci): void {
        $sekarang = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        foreach ($kunci as $idx => $k) {
            $tipe = $idx === 1 ? 'ip' : 'akun';
            $this->run(
                "INSERT INTO percobaan_login (kunci, tipe, ip_address, status, aktif_limiter, dibuat_pada) VALUES (?, ?, ?, 'gagal', 1, ?)",
                [$k, $tipe, $ip, $sekarang]
            );
        }
        $this->bersihkanLama();
    }

    // Catat percobaan login lengkap untuk limiter sekaligus audit keamanan admin.
    public function catatDetail(string $kId, string $kIp, string $peran, string $identitas, bool $berhasil): void {
        $sekarang = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $identitasBersih = potong(trim($identitas), 120);
        $status = $berhasil ? 'berhasil' : 'gagal';
        $aktif = $berhasil ? 0 : 1;

        $this->run(
            "INSERT INTO percobaan_login (kunci, tipe, peran, identitas, ip_address, status, aktif_limiter, dibuat_pada) VALUES (?, 'akun', ?, ?, ?, ?, ?, ?)",
            [$kId, $peran, $identitasBersih !== '' ? $identitasBersih : '-', $ip, $status, $aktif, $sekarang]
        );

        if (!$berhasil) {
            $this->run(
                "INSERT INTO percobaan_login (kunci, tipe, peran, identitas, ip_address, status, aktif_limiter, dibuat_pada) VALUES (?, 'ip', ?, NULL, ?, 'gagal', 1, ?)",
                [$kIp, $peran, $ip, $sekarang]
            );
        }
        $this->bersihkanLama();
    }

    // Dipanggil saat berhasil: nonaktifkan hitungan kegagalan untuk limiter tanpa menghapus riwayat audit.
    public function hapus(string $kunci): void {
        $this->run("UPDATE percobaan_login SET aktif_limiter = 0 WHERE kunci = ? AND aktif_limiter = 1", [$kunci]);
    }

    private function bersihkanLama(): void {
        if (random_int(1, 50) === 1) {
            $this->run("DELETE FROM percobaan_login WHERE dibuat_pada < ?", [date('Y-m-d H:i:s', time() - 30 * 86400)]);
        }
    }
}
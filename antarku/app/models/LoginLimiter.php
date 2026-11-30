<?php
// Mencatat percobaan gagal (login / ganti sandi) dan menghitung sisa waktu kunci.
// Kunci selalu di-hash di pemanggil, jadi input pengguna tidak pernah disimpan mentah.
class LoginLimiter extends Model {
    // Sisa detik sampai boleh mencoba lagi. 0 = boleh mencoba.
    public function sisaDetik(string $kunci, int $maks, int $menit): int {
        $batas = date('Y-m-d H:i:s', time() - $menit * 60);
        $r = $this->one(
            "SELECT COUNT(*) AS n, MIN(dibuat_pada) AS tertua
             FROM percobaan_login WHERE kunci = ? AND dibuat_pada > ?",
            [$kunci, $batas]
        );
        if (!$r || (int)$r['n'] < $maks) { return 0; }
        return max(0, strtotime($r['tertua']) + $menit * 60 - time());
    }

    // Catat satu kegagalan untuk tiap kunci yang diberikan.
    public function catat(string ...$kunci): void {
        $sekarang = date('Y-m-d H:i:s');
        foreach ($kunci as $k) {
            $this->run("INSERT INTO percobaan_login (kunci, dibuat_pada) VALUES (?, ?)", [$k, $sekarang]);
        }
        // Bersihkan data lama sesekali supaya tabel tidak membengkak.
        if (random_int(1, 50) === 1) {
            $this->run("DELETE FROM percobaan_login WHERE dibuat_pada < ?",
                [date('Y-m-d H:i:s', time() - 86400)]);
        }
    }

    // Dipanggil saat berhasil: hapus hitungan kegagalan untuk kunci tsb.
    public function hapus(string $kunci): void {
        $this->run("DELETE FROM percobaan_login WHERE kunci = ?", [$kunci]);
    }
}
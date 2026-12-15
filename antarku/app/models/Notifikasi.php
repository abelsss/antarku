<?php
class Notifikasi extends Model {
    // Kegagalan notifikasi (mis. migrasi belum dijalankan) tidak boleh menghentikan alur pemesanan
    public function kirim(int $idUser, string $jenis, string $judul, string $isi, ?string $tautan = null, ?int $idPesanan = null): void {
        try {
            $sekarang = date('Y-m-d H:i:s');
            $judul = potong($judul, 100); $isi = potong($isi, 255);
            // Chat beruntun pada pesanan yang sama digabung menjadi satu notifikasi belum dibaca
            if ($jenis === 'chat' && $idPesanan !== null) {
                $n = $this->run("UPDATE notifikasi SET judul = ?, isi = ?, dibuat_pada = ? WHERE id_user = ? AND jenis = 'chat' AND id_pesanan = ? AND dibaca_pada IS NULL",
                    [$judul, $isi, $sekarang, $idUser, $idPesanan]);
                if ($n > 0) { return; }
            }
            $this->run("INSERT INTO notifikasi (id_user, jenis, judul, isi, tautan, id_pesanan, dibuat_pada) VALUES (?,?,?,?,?,?,?)",
                [$idUser, $jenis, $judul, $isi, $tautan, $idPesanan, $sekarang]);
        } catch (Throwable $e) { error_log('Notifikasi::kirim: ' . $e->getMessage()); }
    }
    public function belumDibaca(int $idUser): int {
        try {
            return (int)$this->val("SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND dibaca_pada IS NULL", [$idUser]);
        } catch (Throwable $e) { error_log('Notifikasi::belumDibaca: ' . $e->getMessage()); return 0; }
    }
    public function daftar(int $idUser, int $limit = 50): array {
        $limit = max(1, $limit);
        return $this->all("SELECT * FROM notifikasi WHERE id_user = ? ORDER BY id_notifikasi DESC LIMIT $limit", [$idUser]);
    }
    public function terbaruBelumDibaca(int $idUser): ?array {
        return $this->one("SELECT * FROM notifikasi WHERE id_user = ? AND dibaca_pada IS NULL ORDER BY dibuat_pada DESC, id_notifikasi DESC LIMIT 1", [$idUser]);
    }
    public function tandaiSemua(int $idUser): void {
        $this->run("UPDATE notifikasi SET dibaca_pada = ? WHERE id_user = ? AND dibaca_pada IS NULL", [date('Y-m-d H:i:s'), $idUser]);
    }
    public function tandaiChat(int $idUser, int $idPesanan): void {
        try {
            $this->run("UPDATE notifikasi SET dibaca_pada = ? WHERE id_user = ? AND jenis = 'chat' AND id_pesanan = ? AND dibaca_pada IS NULL",
                [date('Y-m-d H:i:s'), $idUser, $idPesanan]);
        } catch (Throwable $e) { error_log('Notifikasi::tandaiChat: ' . $e->getMessage()); }
    }

    public function kirimSekali(
    int $idUser,
    string $event,
    string $judul,
    string $isi,
    string $tautan,
    int $idPesanan
): void {
    if ($event === '' || strlen($event) > 80) {
        throw new InvalidArgumentException(
            'Kode event notifikasi tidak valid.'
        );
    }

    $this->run(
        "INSERT INTO notifikasi
         (
             id_user,
             jenis,
             judul,
             isi,
             tautan,
             id_pesanan,
             kunci_event,
             dibuat_pada
         )
         VALUES (?, 'status', ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
             id_notifikasi = id_notifikasi",
        [
            $idUser,
            potong($judul, 100),
            potong($isi, 255),
            $tautan,
            $idPesanan,
            $event,
        ]
    );
}
}

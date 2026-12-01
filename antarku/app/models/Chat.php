<?php
class Chat extends Model {
    const MAKS_PER_MENIT = 20;

    // Pesan dengan id > $setelah, urut lama ke baru (batas $limit pesan terbaru)
    public function daftar(int $idPesanan, int $setelah = 0, int $limit = 200): array {
        $limit = max(1, $limit);
        return $this->all("SELECT * FROM (SELECT id_pesan, id_pengirim, isi, dibuat_pada FROM pesan_chat
            WHERE id_pesanan = ? AND id_pesan > ? ORDER BY id_pesan DESC LIMIT $limit) t ORDER BY id_pesan ASC", [$idPesanan, $setelah]);
    }
    public function kirim(int $idPesanan, int $idPengirim, string $isi): int {
        return $this->insert("INSERT INTO pesan_chat (id_pesanan, id_pengirim, isi, dibuat_pada) VALUES (?,?,?,?)",
            [$idPesanan, $idPengirim, $isi, date('Y-m-d H:i:s')]);
    }
    public function tandaiDibaca(int $idPesanan, int $idPenerima): void {
        $this->run("UPDATE pesan_chat SET dibaca_pada = ? WHERE id_pesanan = ? AND id_pengirim <> ? AND dibaca_pada IS NULL",
            [date('Y-m-d H:i:s'), $idPesanan, $idPenerima]);
    }
    public function belumDibaca(int $idPesanan, int $idUser): int {
        try {
            return (int)$this->val("SELECT COUNT(*) FROM pesan_chat WHERE id_pesanan = ? AND id_pengirim <> ? AND dibaca_pada IS NULL", [$idPesanan, $idUser]);
        } catch (Throwable $e) { error_log('Chat::belumDibaca: ' . $e->getMessage()); return 0; }
    }
    public function terlaluCepat(int $idUser): bool {
        $batas = date('Y-m-d H:i:s', time() - 60);
        return (int)$this->val("SELECT COUNT(*) FROM pesan_chat WHERE id_pengirim = ? AND dibuat_pada > ?", [$idUser, $batas]) >= self::MAKS_PER_MENIT;
    }
    // Bentuk data untuk JSON/tampilan
    public static function bentuk(array $r, int $idSaya): array {
        return ['id' => (int)$r['id_pesan'], 'saya' => (int)$r['id_pengirim'] === $idSaya,
                'isi' => $r['isi'], 'waktu' => date('H:i', strtotime($r['dibuat_pada']))];
    }
}

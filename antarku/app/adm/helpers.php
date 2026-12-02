<?php
// Helper khusus modul Admin ANTARKU
function verif_label(string $s): string {
    return ['menunggu' => 'Menunggu', 'terverifikasi' => 'Disetujui', 'ditolak' => 'Ditolak', 'ditangguhkan' => 'Ditangguhkan'][$s] ?? $s;
}
function pembayaran_label(string $s): string {
    return ['menunggu' => 'Menunggu', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal'][$s] ?? $s;
}
function adm_qs(array $override = []): string {
    $q = array_merge($_GET, $override);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return $q ? '?' . http_build_query($q) : '';
}
function adm_asset(string $p): string {
    return ASSET_URL . '/assets/adm/' . ltrim($p, '/');
}
function adm_partial(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    require APP_PATH . "/adm/views/partials/$name.php";
}

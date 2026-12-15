<?php
function cfg(string $key, $default = null) {
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) { return $default; }
        $v = $v[$k];
    }
    return $v;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function asset(string $p): string { return ASSET_URL . '/assets/' . ltrim($p, '/'); }
function redirect(string $path) { header('Location: ' . url($path)); exit; }
function rupiah($n): string { return 'Rp' . number_format((int)$n, 0, ',', '.'); }
function angka($n, int $d = 1): string { return number_format((float)$n, $d, ',', '.'); }

function tanggal(?string $dt): string {
    if (!$dt) { return '-'; }
    $t = strtotime($dt);
    $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    if (date('Y-m-d', $t) === date('Y-m-d')) { return 'Hari ini, ' . date('H:i', $t); }
    return date('j', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y, H:i', $t);
}

function flash(string $k, $v = null) {
    if ($v !== null) { $_SESSION['flash'][$k] = $v; return null; }
    $x = $_SESSION['flash'][$k] ?? null;
    unset($_SESSION['flash'][$k]);
    return $x;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function old(string $k, $d = ''): string { return e($GLOBALS['old'][$k] ?? $d); }

function jarak_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = 6371;
    $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}
// Perkiraan waktu tiba (menit) dengan kecepatan rata-rata 25 km/jam
function eta_menit(?float $km): ?int { return $km === null ? null : max(1, (int)round($km / 25 * 60)); }

function bintang($rating, $jumlah = null): string {
    if ($rating === null || $rating === '') { return 'Baru'; }
    $s = '★ ' . angka($rating, 1);
    return $jumlah === null ? $s : $s . ' · ' . angka($jumlah, 0) . ' perjalanan';
}
function nama_depan(string $nama): string { return explode(' ', trim($nama))[0]; }
function status_label(string $s): string {
    return ['mencari_driver' => 'Mencari driver', 'negosiasi' => 'Negosiasi', 'diterima' => 'Menunggu pembayaran',
            'menuju_jemput' => 'Menuju jemput', 'dalam_perjalanan' => 'Dalam perjalanan',
            'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'][$s] ?? $s;
}
function poll_tag(string $endpoint, string $sig): string {
    return '<div id="poll" hidden data-url="' . e(url($endpoint)) . '" data-sig="' . e($sig) . '"></div>';
}
function partial(string $name, array $vars = []): void {
    extract($vars);
    require APP_PATH . "/views/partials/$name.php";
}
// Angka dari input berformat (mis. "35.000") menjadi integer
function ke_int($v): int { return (int)preg_replace('/\D/', '', (string)$v); }
function koordinat_valid($lat, $lng): bool {
    return is_numeric($lat) && is_numeric($lng) && abs((float)$lat) <= 90 && abs((float)$lng) <= 180;
}
// Pengganti mb_strlen / mb_substr agar tidak bergantung pada ekstensi mbstring
function panjang(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : (preg_match_all('/./su', $s) ?: 0); }
function potong(string $s, int $n): string {
    if (function_exists('mb_substr')) { return mb_substr($s, 0, $n); }
    preg_match('/^.{0,' . $n . '}/su', $s, $m); return $m[0] ?? '';
}

<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya dapat dijalankan melalui terminal.');
}

require dirname(__DIR__) . '/app/core/bootstrap.php';

echo "Pemeriksaan pembayaran berjalan. Tekan Ctrl+C untuk berhenti.\n";

while (true) {
    try {
        (new PembayaranOnline())->rawat();
    } catch (Throwable $e) {
        error_log('Proses pembayaran: ' . $e->getMessage());
        echo "Pemeriksaan gagal. Periksa log PHP.\n";
    }

    sleep(10);
}
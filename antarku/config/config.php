<?php
// Konfigurasi aplikasi ANTARKU. Sesuaikan dengan lingkungan Anda.
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'dbAntarku',
        'user'    => 'root',
        'pass'    => '',          // XAMPP default: kosong
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'nama'       => 'ANTARKU',
        'timezone'   => 'Asia/Jakarta',
        'komisi'     => 0.10,                // potongan platform dari tarif (10%)
        'peta_pusat' => [-7.2575, 112.7521], // titik awal peta (Surabaya)
        'peta_zoom'  => 13,
        'tawaran_min' => 5000,               // batas tawaran terendah (Rp)
        'pesanan_kedaluwarsa_menit' => 15,   // pesanan tanpa driver dibatalkan otomatis
        'reset_berlaku_menit' => 30,         // masa berlaku tautan reset password
        'reset_tampilkan_tautan' => true,    // true = tautan reset tampil di layar (pengembangan). WAJIB false di produksi
    ],
];

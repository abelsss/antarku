<?php
// Pengelompokan routing khusus modul Admin (prefix /adm)
return [
    ['GET',  'adm',                        'AdminAuthController@login'],
    ['POST', 'adm',                        'AdminAuthController@prosesLogin'],
    ['POST', 'adm/keluar',                 'AdminAuthController@keluar'],
    ['GET',  'adm/dashboard',              'AdminController@dashboard'],
    ['GET',  'adm/pengguna',               'AdminController@pengguna'],
    ['GET',  'adm/pengguna/{id}',          'AdminController@penggunaDetail'],
    ['POST', 'adm/pengguna/{id}/status',   'AdminController@penggunaStatus'],
    ['GET',  'adm/driver',                 'AdminController@driver'],
    ['GET',  'adm/driver/{id}',            'AdminController@driverDetail'],
    ['POST', 'adm/driver/{id}/verifikasi', 'AdminController@driverVerifikasi'],
    ['GET',  'adm/layanan',                'AdminController@layanan'],
    ['POST', 'adm/layanan',                'AdminController@layananTambah'],
    ['POST', 'adm/layanan/{id}/ubah',      'AdminController@layananUbah'],
    ['POST', 'adm/layanan/{id}/status',    'AdminController@layananStatus'],
    ['GET',  'adm/pesanan',                'AdminController@pesanan'],
    ['GET',  'adm/pesanan/{id}',           'AdminController@pesananDetail'],
    ['GET',  'adm/transaksi',              'AdminController@transaksi'],
    ['GET',  'adm/keamanan',               'AdminController@keamanan'],
    ['GET',  'adm/profil',                 'AdminController@profil'],
    ['POST', 'adm/profil',                 'AdminController@profilSimpan'],
    ['GET',  'adm/password',               'AdminController@password'],
    ['POST', 'adm/password',               'AdminController@profilPassword'],
    [
    'GET',
    'adm/pengembalian',
    'PengembalianController@index'
],
[
    'POST',
    'adm/pengembalian/{id}/selesai',
    'PengembalianController@selesai'
],
['POST', 'adm/transaksi/penarikan/{id}/proses', 'AdminController@prosesPenarikanSaldo'],
    ];

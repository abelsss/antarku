<?php
class PenumpangController extends Controller {
    private function pid(): int { return (int)$_SESSION['penumpang_id']; }

    // Ambil pesanan milik penumpang yang sedang login
    private function milik(int $id): array {
        $p = (new Pesanan())->detail($id);
        if (!$p || (int)$p['id_penumpang'] !== $this->pid()) { $this->back('penumpang', 'Pesanan tidak ditemukan.'); }
        return $p;
    }
    private function petaPesanan(array $p): array
{
    $m = [
        'status' => $p['status'],

        'jemput' => [
            'lat' => (float)$p['jemput_lat'],
            'lng' => (float)$p['jemput_lng'],
            'nama' => $p['jemput_nama'],
        ],

        'tujuan' => [
            'lat' => (float)$p['tujuan_lat'],
            'lng' => (float)$p['tujuan_lng'],
            'nama' => $p['tujuan_nama'],
        ],
    ];

    if (
        $p['driver_lat'] !== null &&
        in_array(
            $p['status'],
            ['menuju_jemput', 'dalam_perjalanan'],
            true
        )
    ) {
        $m['driver'] = [
            'lat' => (float)$p['driver_lat'],
            'lng' => (float)$p['driver_lng'],
        ];
    }

    return $m;
}

    public function beranda(): void {
        $this->guard('penumpang');
        $m = new Pesanan();
        $this->render('penumpang/beranda', [
            'title' => 'Beranda', 'nav' => 'penumpang', 'active' => 'beranda', 'map' => true,
            'mapData' => ['locate' => true], 'topTitle' => 'Halo, ' . nama_depan($_SESSION['nama']) . ' 👋', 'logout' => true,
            'aktif' => $m->aktifPenumpang($this->pid()), 'terakhir' => $m->tujuanTerakhir($this->pid(), 3),
        ]);
    }

    public function pesan(): void {
        $this->guard('penumpang');
        if ($a = (new Pesanan())->aktifPenumpang($this->pid())) { redirect('penumpang/pesanan/' . $a['id_pesanan']); }
        $l = (new Layanan())->utama();
        if (!$l) { $this->back('penumpang', 'Layanan pemesanan sedang tidak tersedia saat ini.'); }
        $prefill = null;
        if (koordinat_valid($_GET['lat'] ?? null, $_GET['lng'] ?? null) && !empty($_GET['nama'])) {
            $prefill = ['nama' => (string)$_GET['nama'], 'lat' => (float)$_GET['lat'], 'lng' => (float)$_GET['lng']];
        }
        $this->render('penumpang/pesan', [
            'title' => 'Pemesanan', 'nav' => 'penumpang', 'active' => 'pesan', 'map' => true, 'l' => $l,
            'mapData' => ['interactive' => true, 'prefillTujuan' => $prefill,
                          'layanan' => ['dasar' => (int)$l['tarif_dasar'], 'min' => (int)$l['tarif_per_km_min'], 'maks' => (int)$l['tarif_per_km_maks']]],
        ]);
    }

    public function simpanPesanan(): void {
        $this->guard('penumpang');
        $m = new Pesanan();
        if ($a = $m->aktifPenumpang($this->pid())) { redirect('penumpang/pesanan/' . $a['id_pesanan']); }

        $jn = trim($_POST['jemput_nama'] ?? '');  $tn = trim($_POST['tujuan_nama'] ?? '');
        if ($jn === '' || $tn === '' || panjang($jn) > 150 || panjang($tn) > 150
            || !koordinat_valid($_POST['jemput_lat'] ?? null, $_POST['jemput_lng'] ?? null)
            || !koordinat_valid($_POST['tujuan_lat'] ?? null, $_POST['tujuan_lng'] ?? null)) {
            $this->back('penumpang/pesan', 'Tentukan lokasi jemput dan tujuan pada peta atau kolom pencarian.');
        }
        [$jl, $jg, $tl, $tg] = array_map('floatval', [$_POST['jemput_lat'], $_POST['jemput_lng'], $_POST['tujuan_lat'], $_POST['tujuan_lng']]);
        $lurus = jarak_km($jl, $jg, $tl, $tg);
        if ($lurus < 0.05) { $this->back('penumpang/pesan', 'Lokasi jemput dan tujuan tidak boleh sama.'); }

        $jarak = (float)($_POST['jarak_km'] ?? 0);
        if ($jarak <= 0 || $jarak > 500) { $jarak = round($lurus * 1.3, 1); }
        $est = (int)($_POST['estimasi_menit'] ?? 0);
        if ($est <= 0 || $est > 600) { $est = max(1, (int)round($jarak * 2.5)); }
        $tawar = ke_int($_POST['tawaran'] ?? '');
        $min = (int)cfg('app.tawaran_min', 5000);
        if ($tawar < $min || $tawar > 10000000) { $this->back('penumpang/pesan', 'Tawaran minimal ' . rupiah($min) . '.'); }
        $metode = in_array($_POST['metode'] ?? '', ['tunai', 'non_tunai'], true) ? $_POST['metode'] : 'tunai';

        $layanan = (new Layanan())->utama();
        if (!$layanan) { $this->back('penumpang', 'Layanan pemesanan sedang tidak tersedia saat ini.'); }
        $id = $m->buat([
            'id_penumpang' => $this->pid(), 'id_layanan' => (int)$layanan['id_layanan'],
            'jemput_nama' => $jn, 'jemput_lat' => $jl, 'jemput_lng' => $jg,
            'tujuan_nama' => $tn, 'tujuan_lat' => $tl, 'tujuan_lng' => $tg,
            'jarak_km' => round($jarak, 1), 'estimasi_menit' => $est, 'tawaran_awal' => $tawar, 'metode_pembayaran' => $metode,
        ]);
        redirect('penumpang/pesanan/' . $id);
    }

    public function pesanan(int $id): void {
        $this->guard('penumpang');
        $p = $this->milik($id);
        $pm = new Pesanan(); $pw = new Penawaran(); $dr = new Driver();
        $d = ['title' => 'Pesanan', 'nav' => 'penumpang', 'active' => 'pesan', 'map' => true, 'p' => $p,
              'mapData' => $this->petaPesanan($p), 'poll' => poll_tag('api/pesanan/' . $id . '/sig', $pm->sig($id)),
              'tawaran' => [], 'menunggu' => [], 'driver' => null, 'sudahUlasan' => false];

        $judul = ['mencari_driver' => 'Mencari driver', 'negosiasi' => 'Negosiasi', 'menuju_jemput' => 'Perjalanan diterima',
                  'dalam_perjalanan' => 'Perjalanan aktif', 'selesai' => 'Perjalanan selesai', 'dibatalkan' => 'Pesanan dibatalkan'];
        $d['topTitle'] = $judul[$p['status']] ?? 'Pesanan';

        if (in_array($p['status'], ['mencari_driver', 'negosiasi'], true)) {
            foreach ($pw->menunggu($id, 'driver') as $t) {
                $t['driver'] = $dr->profil((int)$t['id_driver']);
                $km = $t['driver']['lat_terakhir'] !== null
                    ? jarak_km((float)$t['driver']['lat_terakhir'], (float)$t['driver']['lng_terakhir'], (float)$p['jemput_lat'], (float)$p['jemput_lng']) : null;
                $t['eta'] = eta_menit($km);
                $d['tawaran'][] = $t;
            }
            foreach ($pw->menunggu($id, 'penumpang') as $t) {
                $t['driver'] = $dr->profil((int)$t['id_driver']);
                $d['menunggu'][] = $t;
            }
        } elseif ($p['id_driver']) {
            $d['driver'] = $dr->profil((int)$p['id_driver']);
            if ($d['driver']['lat_terakhir'] !== null && $p['status'] === 'menuju_jemput') {
                $d['eta'] = eta_menit(jarak_km((float)$d['driver']['lat_terakhir'], (float)$d['driver']['lng_terakhir'], (float)$p['jemput_lat'], (float)$p['jemput_lng']));
            }
            if ($p['status'] === 'selesai') { $d['sudahUlasan'] = (new Ulasan())->sudahAda($id, (int)$_SESSION['user_id']); }
        }
        $this->render('penumpang/pesanan', $d);
    }

    public function batal(int $id): void {
        $this->guard('penumpang');
        $p = $this->milik($id);
        $ok = (new Pesanan())->batal($id, 'penumpang', 'Dibatalkan penumpang', ['mencari_driver', 'negosiasi', 'menuju_jemput']);
        if ($ok && $p['user_driver']) {
            (new Notifikasi())->kirim((int)$p['user_driver'], 'status', 'Pesanan dibatalkan', 'Penumpang membatalkan perjalanan ke ' . $p['tujuan_nama'] . '.', 'driver/pesanan/' . $id, $id);
        }
        $this->back('penumpang/pesanan/' . $id, $ok ? 'Pesanan dibatalkan.' : 'Pesanan tidak dapat dibatalkan lagi.', $ok ? 'ok' : 'error');
    }

    public function terimaPenawaran(int $id): void {
        $this->guard('penumpang');
        $pw = new Penawaran(); $t = $pw->find($id);
        if (!$t) { $this->back('penumpang', 'Penawaran tidak ditemukan.'); }
        $p = $this->milik((int)$t['id_pesanan']);
        if (!$t || $t['pengaju'] !== 'driver' || $t['status'] !== 'menunggu') { $this->back('penumpang', 'Penawaran tidak berlaku lagi.'); }
        $drv = (new Driver())->profil((int)$t['id_driver']);
        if ((new Pesanan())->aktifDriver((int)$t['id_driver'])) {
            $pw->setStatus($id, 'kedaluwarsa');
            $this->back('penumpang/pesanan/' . $p['id_pesanan'], 'Driver sedang menjalani perjalanan lain.');
        }
        $ok = (new Pesanan())->finalisasi((int)$p['id_pesanan'], (int)$t['id_driver'], $drv['id_kendaraan'] ? (int)$drv['id_kendaraan'] : null, (int)$t['nominal'], $id);
        if ($ok) {
            (new Notifikasi())->kirim((int)$drv['id_user'], 'penawaran', 'Penawaran disetujui', 'Penumpang menyetujui harga ' . rupiah($t['nominal']) . '. Jemput sekarang.',
                'driver/pesanan/' . $p['id_pesanan'], (int)$p['id_pesanan']);
        }
        $this->back('penumpang/pesanan/' . $p['id_pesanan'], $ok ? 'Harga disepakati. Driver menuju lokasi jemput.' : 'Pesanan sudah tidak tersedia.', $ok ? 'ok' : 'error');
    }

    public function tolakPenawaran(int $id): void {
        $this->guard('penumpang');
        $pw = new Penawaran(); $t = $pw->find($id);
        if (!$t) { $this->back('penumpang', 'Penawaran tidak ditemukan.'); }
        $p = $this->milik((int)$t['id_pesanan']);
        if ($t['pengaju'] === 'driver' && $t['status'] === 'menunggu') { $pw->setStatus($id, 'ditolak'); }
        redirect('penumpang/pesanan/' . $p['id_pesanan']);
    }

    public function formTawarBalik(int $id): void {
        $this->guard('penumpang');
        $t = (new Penawaran())->find($id);
        if (!$t) { $this->back('penumpang', 'Penawaran tidak ditemukan.'); }
        $p = $this->milik((int)$t['id_pesanan']);
        if (!$t || $t['pengaju'] !== 'driver' || $t['status'] !== 'menunggu') { $this->back('penumpang', 'Penawaran tidak berlaku lagi.'); }
        $this->render('penumpang/tawar_balik', [
            'title' => 'Penawaran baru', 'topTitle' => 'Penawaran baru', 'nav' => 'penumpang', 'active' => 'pesan', 'map' => true,
            'p' => $p, 't' => $t, 'drvT' => (new Driver())->profil((int)$t['id_driver']), 'mapData' => $this->petaPesanan($p),
        ]);
    }

    public function kirimTawarBalik(int $id): void {
        $this->guard('penumpang');
        $pw = new Penawaran(); $t = $pw->find($id);
        if (!$t) { $this->back('penumpang', 'Penawaran tidak ditemukan.'); }
        $p = $this->milik((int)$t['id_pesanan']);
        if (!$t || $t['pengaju'] !== 'driver' || $t['status'] !== 'menunggu') { $this->back('penumpang', 'Penawaran tidak berlaku lagi.'); }
        $nominal = ke_int($_POST['nominal'] ?? '');
        $min = (int)cfg('app.tawaran_min', 5000);
        if ($nominal < $min || $nominal > 10000000) { $this->back('penumpang/penawaran/' . $id . '/baru', 'Tawaran minimal ' . rupiah($min) . '.'); }
        $pw->kirim((int)$p['id_pesanan'], (int)$t['id_driver'], 'penumpang', $nominal);
        $drvU = (new Driver())->profil((int)$t['id_driver']);
        (new Notifikasi())->kirim((int)$drvU['id_user'], 'penawaran', 'Tawaran balik dari penumpang', $_SESSION['nama'] . ' menawar ' . rupiah($nominal) . '.',
            'driver/pesanan/' . $p['id_pesanan'], (int)$p['id_pesanan']);
        $this->back('penumpang/pesanan/' . $p['id_pesanan'], 'Penawaran ' . rupiah($nominal) . ' terkirim ke driver.', 'ok');
    }

    public function ulasan(int $id): void {
        $this->guard('penumpang');
        $p = $this->milik($id);
        $skor = (int)($_POST['skor'] ?? 0);
        $uls = new Ulasan();
        if ($p['status'] === 'selesai' && $p['user_driver'] && $skor >= 1 && $skor <= 5 && !$uls->sudahAda($id, (int)$_SESSION['user_id'])) {
            $uls->simpan($id, (int)$_SESSION['user_id'], (int)$p['user_driver'], $skor, potong(trim($_POST['komentar'] ?? ''), 255));
            flash('ok', 'Terima kasih atas penilaianmu.');
        }
        redirect('penumpang/pesanan/' . $id);
    }

    public function riwayat(): void
    {
        $this->guard('penumpang');
        $f = in_array($_GET['filter'] ?? '', ['selesai', 'dibatalkan'], true) ? $_GET['filter'] : 'semua';
        $m = new Pesanan();
        $this->render('penumpang/riwayat', [
            'title' => 'Riwayat',
            'topTitle' => 'Riwayat',
            'nav' => 'penumpang',
            'active' => 'riwayat',
            'filter' => $f,
            'poll' => poll_tag('api/riwayat/sig', $m->sigPenumpang($this->pid())),
            'daftar' => $m->riwayatPenumpang($this->pid(), $f),
            'bulanIni' => $m->jumlahBulanIni($this->pid()),
        ]);
    }

    public function bantuan(): void {
        $this->guard('penumpang');
        $this->render('penumpang/bantuan', ['title' => 'Bantuan', 'topTitle' => 'Bantuan', 'nav' => 'penumpang', 'active' => 'bantuan']);
    }
}

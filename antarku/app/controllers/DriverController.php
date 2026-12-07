<?php
class DriverController extends Controller {
    private function did(): int { return (int)$_SESSION['driver_id']; }

    private function petaPesanan(array $p): array
{
    return [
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
}

    // Pesanan terbuka, tanpa yang diabaikan, diurutkan dari yang terdekat bila posisi driver diketahui
    private function terbukaUntuk(array $drv): array {
        $abaikan = $_SESSION['abaikan'] ?? [];
        $out = [];
        foreach ((new Pesanan())->terbuka(20) as $p) {
            if (in_array((int)$p['id_pesanan'], $abaikan, true)) { continue; }
            $p['jarak_jemput'] = $drv['lat_terakhir'] !== null
                ? jarak_km((float)$drv['lat_terakhir'], (float)$drv['lng_terakhir'], (float)$p['jemput_lat'], (float)$p['jemput_lng']) : null;
            $out[] = $p;
        }
        if ($drv['lat_terakhir'] !== null) { usort($out, fn($a, $b) => $a['jarak_jemput'] <=> $b['jarak_jemput']); }
        return $out;
    }

    public function beranda(): void {
        $this->guard('driver');
        $pm = new Pesanan(); $drv = (new Driver())->profil($this->did());
        $this->render('driver/beranda', [
            'title' => 'Beranda', 'topTitle' => 'Halo, ' . nama_depan($_SESSION['nama']) . '!', 'logout' => true,
            'nav' => 'driver', 'active' => 'beranda', 'map' => true,
            'mapData' => ['locate' => true], 'drv' => $drv, 'aktif' => $pm->aktifDriver($this->did()),
            'buka' => $drv['status_online'] ? $this->terbukaUntuk($drv) : [],
            'hariIni' => $pm->riwayatDriver($this->did(), 'hari'),
            'poll' => poll_tag('api/driver/sig', $pm->sigDriver($this->did())),
        ]);
    }

    public function status(): void {
        $this->guard('driver');
        $online = ($_POST['online'] ?? '0') === '1';
        $drv = (new Driver())->profil($this->did());
        if ($online && !$drv['id_kendaraan']) { $this->back('driver', 'Belum ada kendaraan aktif pada akunmu. Hubungi admin.'); }
        $lat = koordinat_valid($_POST['lat'] ?? null, $_POST['lng'] ?? null) ? (float)$_POST['lat'] : null;
        $lng = $lat !== null ? (float)$_POST['lng'] : null;
        (new Driver())->setOnline($this->did(), $online, $lat, $lng);
        redirect('driver');
    }

    public function posisi(): void {
        $this->guard('driver');
        if (!koordinat_valid($_POST['lat'] ?? null, $_POST['lng'] ?? null)) { $this->json(['ok' => false], 422); }
        (new Driver())->setPosisi($this->did(), (float)$_POST['lat'], (float)$_POST['lng']);
        $this->json(['ok' => true]);
    }

    public function daftarPesanan(): void {
        $this->guard('driver');
        $pm = new Pesanan(); $drv = (new Driver())->profil($this->did());
        $this->render('driver/daftar_pesanan', [
            'title' => 'Pesanan', 'topTitle' => 'Pesanan masuk', 'nav' => 'driver', 'active' => 'pesanan',
            'drv' => $drv, 'buka' => $drv['status_online'] ? $this->terbukaUntuk($drv) : [], 'aktif' => $pm->aktifDriver($this->did()),
            'poll' => poll_tag('api/driver/sig', $pm->sigDriver($this->did())),
        ]);
    }

    public function pesanan(int $id): void {
        $this->guard('driver');
        $pm = new Pesanan(); $pw = new Penawaran();
        $p = $pm->detail($id);
        if (!$p) { $this->back('driver/pesanan', 'Pesanan tidak ditemukan.'); }
        $drv = (new Driver())->profil($this->did());

        if ($p['id_driver'] && (int)$p['id_driver'] !== $this->did()) { $this->back('driver/pesanan', 'Pesanan sudah diambil driver lain.'); }

        $d = ['p' => $p, 'drv' => $drv, 'nav' => 'driver', 'active' => 'pesanan', 'map' => true, 'mapData' => $this->petaPesanan($p),
              'poll' => poll_tag('api/pesanan/' . $id . '/sig', $pm->sig($id)), 'penumpang' => (new Penumpang())->profil((int)$p['id_penumpang']),
              'jarakJemput' => $drv['lat_terakhir'] !== null ? jarak_km((float)$drv['lat_terakhir'], (float)$drv['lng_terakhir'], (float)$p['jemput_lat'], (float)$p['jemput_lng']) : null,
              'sudahUlasan' => false, 'last' => null, 'tawaranSaya' => null, 'catatan' => null];

        if ((int)$p['id_driver'] === $this->did()) {
            $d['mode'] = ['menuju_jemput' => 'jemput', 'dalam_perjalanan' => 'berjalan', 'selesai' => 'selesai'][$p['status']] ?? 'tutup';
            if ($p['status'] === 'selesai') { $d['sudahUlasan'] = (new Ulasan())->sudahAda($id, (int)$_SESSION['user_id']); }
        } elseif ($p['status'] === 'dibatalkan') {
            $d['mode'] = 'tutup';
        } else {
            $last = $pw->terakhir($id, $this->did());
            $d['last'] = $last;
            if ($last && $last['pengaju'] === 'penumpang' && $last['status'] === 'menunggu') {
                $d['mode'] = 'negosiasi';
                $d['tawaranSaya'] = $pw->terakhirOleh($id, $this->did(), 'driver');
            } elseif ($last && $last['pengaju'] === 'driver' && $last['status'] === 'menunggu') {
                $d['mode'] = 'menunggu';
            } else {
                $d['mode'] = 'detail';
                if ($last && $last['status'] === 'ditolak') { $d['catatan'] = 'Penumpang menolak penawaranmu sebelumnya.'; }
            }
        }
        $judul = ['detail' => 'Detail pesanan', 'negosiasi' => 'Negosiasi masuk', 'menunggu' => 'Menunggu jawaban', 'jemput' => 'Navigasi jemput',
                  'berjalan' => 'Perjalanan aktif', 'selesai' => 'Perjalanan selesai', 'tutup' => 'Pesanan ditutup'];
        $d['title'] = $d['topTitle'] = $judul[$d['mode']];
        $this->render('driver/pesanan', $d);
    }

    // Driver menerima tawaran awal penumpang apa adanya
    public function terima(int $id): void {
        $this->guard('driver');
        $pm = new Pesanan(); $p = $pm->detail($id); $drv = (new Driver())->profil($this->did());
        if (!$p || $p['id_driver'] || !in_array($p['status'], ['mencari_driver', 'negosiasi'], true)) { $this->back('driver/pesanan', 'Pesanan sudah tidak tersedia.'); }
        if ($pm->aktifDriver($this->did())) { $this->back('driver', 'Selesaikan perjalananmu saat ini terlebih dahulu.'); }
        if (!$drv['id_kendaraan']) { $this->back('driver', 'Belum ada kendaraan aktif pada akunmu.'); }
        $idTawar = (new Penawaran())->kirim($id, $this->did(), 'penumpang', (int)$p['tawaran_awal']);
        $ok = $pm->finalisasi($id, $this->did(), (int)$drv['id_kendaraan'], (int)$p['tawaran_awal'], $idTawar);
        if (!$ok) { $this->back('driver/pesanan', 'Pesanan sudah diambil driver lain.'); }
        (new Notifikasi())->kirim((int)$p['user_penumpang'], 'status', 'Driver menerima pesananmu', $_SESSION['nama'] . ' menjemputmu dengan harga ' . rupiah($p['tawaran_awal']) . '.',
            'penumpang/pesanan/' . $id, $id);
        $this->back('driver/pesanan/' . $id, 'Pesanan diterima. Jemput penumpang sekarang.', 'ok');
    }

    // Driver menyepakati tawaran balik dari penumpang
    public function sepakat(int $id): void {
        $this->guard('driver');
        $pw = new Penawaran(); $pm = new Pesanan(); $t = $pw->find($id); $drv = (new Driver())->profil($this->did());
        if (!$t || (int)$t['id_driver'] !== $this->did() || $t['pengaju'] !== 'penumpang' || $t['status'] !== 'menunggu') {
            $this->back('driver/pesanan', 'Penawaran tidak berlaku lagi.');
        }
        if ($pm->aktifDriver($this->did())) { $this->back('driver', 'Selesaikan perjalananmu saat ini terlebih dahulu.'); }
        $ok = $pm->finalisasi((int)$t['id_pesanan'], $this->did(), $drv['id_kendaraan'] ? (int)$drv['id_kendaraan'] : null, (int)$t['nominal'], $id);
        if ($ok) {
            $pp = $pm->detail((int)$t['id_pesanan']);
            (new Notifikasi())->kirim((int)$pp['user_penumpang'], 'status', 'Harga disepakati', $_SESSION['nama'] . ' menyetujui ' . rupiah($t['nominal']) . ' dan menuju lokasi jemput.',
                'penumpang/pesanan/' . $t['id_pesanan'], (int)$t['id_pesanan']);
        }
        $this->back($ok ? 'driver/pesanan/' . $t['id_pesanan'] : 'driver/pesanan', $ok ? 'Harga disepakati. Jemput penumpang sekarang.' : 'Pesanan sudah tidak tersedia.', $ok ? 'ok' : 'error');
    }

    // Driver menolak penawaran balik penumpang dan melewati pesanan itu.
    public function tolak(int $id): void {
        $this->guard('driver');
        $pw = new Penawaran(); $t = $pw->find($id);
        if (!$t || (int)$t['id_driver'] !== $this->did() || $t['pengaju'] !== 'penumpang' || $t['status'] !== 'menunggu') {
            $this->back('driver/pesanan', 'Penawaran tidak berlaku lagi.');
        }
        $pw->setStatus($id, 'kedaluwarsa');
        $_SESSION['abaikan'][] = (int)$t['id_pesanan'];
        $this->back('driver/pesanan', 'Penawaran balik ditolak. Pesanan dilewati.', 'ok');
    }

    public function abaikan(int $id): void {
        $this->guard('driver');
        $_SESSION['abaikan'][] = $id;
        redirect('driver/pesanan');
    }

    public function formTawar(int $id): void {
        $this->guard('driver');
        $p = (new Pesanan())->detail($id);
        if (!$p || $p['id_driver'] || !in_array($p['status'], ['mencari_driver', 'negosiasi'], true)) { $this->back('driver/pesanan', 'Pesanan sudah tidak tersedia.'); }
        $last = (new Penawaran())->terakhir($id, $this->did());
        $awal = ($last && $last['pengaju'] === 'penumpang') ? (int)$last['nominal'] : (int)$p['tawaran_awal'];
        $this->render('driver/tawar', [
            'title' => 'Penawaran harga', 'topTitle' => 'Penawaran harga', 'nav' => 'driver', 'active' => 'pesanan', 'map' => true,
            'p' => $p, 'tawaranPenumpang' => $awal, 'mapData' => $this->petaPesanan($p),
        ]);
    }

    public function kirimTawar(int $id): void {
        $this->guard('driver');
        $p = (new Pesanan())->detail($id);
        if (!$p || $p['id_driver'] || !in_array($p['status'], ['mencari_driver', 'negosiasi'], true)) { $this->back('driver/pesanan', 'Pesanan sudah tidak tersedia.'); }
        $nominal = ke_int($_POST['nominal'] ?? '');
        $min = (int)cfg('app.tawaran_min', 5000);
        if ($nominal < $min || $nominal > 10000000) { $this->back('driver/pesanan/' . $id . '/tawar', 'Penawaran minimal ' . rupiah($min) . '.'); }
        (new Penawaran())->kirim($id, $this->did(), 'driver', $nominal);
        (new Notifikasi())->kirim((int)$p['user_penumpang'], 'penawaran', 'Penawaran baru dari driver', $_SESSION['nama'] . ' menawar ' . rupiah($nominal) . '.',
            'penumpang/pesanan/' . $id, $id);
        $this->back('driver/pesanan/' . $id, 'Penawaran ' . rupiah($nominal) . ' terkirim ke penumpang.', 'ok');
    }

    public function tiba(int $id): void {
        $this->guard('driver');
        $ok = (new Pesanan())->mulaiPerjalanan($id, $this->did());
        if ($ok && ($pp = (new Pesanan())->detail($id))) {
            (new Notifikasi())->kirim((int)$pp['user_penumpang'], 'status', 'Driver sudah tiba', 'Perjalanan ke ' . $pp['tujuan_nama'] . ' dimulai.', 'penumpang/pesanan/' . $id, $id);
        }
        $this->back('driver/pesanan/' . $id, $ok ? 'Perjalanan dimulai.' : 'Status pesanan tidak dapat diubah.', $ok ? 'ok' : 'error');
    }

    public function selesai(int $id): void {
        $this->guard('driver');
        $ok = (new Pesanan())->selesaikan($id, $this->did());
        if ($ok && ($pp = (new Pesanan())->detail($id))) {
            (new Notifikasi())->kirim((int)$pp['user_penumpang'], 'status', 'Perjalanan selesai', 'Terima kasih sudah naik ANTARKU. Beri penilaian untuk driver.', 'penumpang/pesanan/' . $id, $id);
        }
        $this->back('driver/pesanan/' . $id, $ok ? 'Perjalanan selesai. Pembayaran non-tunai menunggu verifikasi; pembayaran tunai dicatat sebagai diterima langsung.' : 'Status pesanan tidak dapat diubah.', $ok ? 'ok' : 'error');
    }

    public function batal(int $id): void {
        $this->guard('driver');
        if ((new Pesanan())->batalOlehDriver($id, $this->did())) {
            $_SESSION['abaikan'][] = $id;
            $this->back('driver/pesanan', 'Penjemputan dibatalkan. Pesanan dikembalikan ke pencarian driver.', 'ok');
        }
        $this->back('driver/pesanan/' . $id, 'Pesanan tidak dapat dibatalkan pada tahap ini.');
    }

    public function ulasan(int $id): void {
        $this->guard('driver');
        $p = (new Pesanan())->detail($id);
        $skor = (int)($_POST['skor'] ?? 0);
        $uls = new Ulasan();
        if ($p && (int)$p['id_driver'] === $this->did() && $p['status'] === 'selesai' && $skor >= 1 && $skor <= 5 && !$uls->sudahAda($id, (int)$_SESSION['user_id'])) {
            $uls->simpan($id, (int)$_SESSION['user_id'], (int)$p['user_penumpang'], $skor, potong(trim($_POST['komentar'] ?? ''), 255));
            flash('ok', 'Penilaian tersimpan.');
        }
        redirect('driver/pesanan/' . $id);
    }

    public function riwayat(): void {
        $this->guard('driver');
        $periode = in_array($_GET['periode'] ?? '', ['hari', 'minggu', 'bulan'], true) ? $_GET['periode'] : 'hari';
        $this->render('driver/riwayat', [
            'title' => 'Riwayat', 'topTitle' => 'Riwayat', 'nav' => 'driver', 'active' => 'riwayat',
            'periode' => $periode, 'r' => (new Pesanan())->riwayatDriver($this->did(), $periode),
        ]);
    }

    public function saldo(): void {
        $this->guard('driver');
        $s = new Saldo();
        $this->render('driver/saldo', [
            'title' => 'Saldo', 'topTitle' => 'Saldo', 'nav' => 'driver', 'active' => 'saldo',
            'saldo' => $s->saldo($this->did()), 'mutasi' => $s->mutasi($this->did()),
        ]);
    }

    public function tarik(): void
{
    $this->guard('driver');

    $this->back(
        'driver/saldo',
        'Penarikan belum tersedia. Integrasi transfer ke rekening driver belum diaktifkan.'
    );
}
}

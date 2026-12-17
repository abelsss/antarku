<?php

class DriverController extends Controller
{
    private function did(): int
    {
        return (int)($_SESSION['driver_id'] ?? 0);
    }

    private function teks($nilai): string
    {
        return is_scalar($nilai)
            ? trim((string)$nilai)
            : '';
    }

    private function profilDriver(): array
    {
        $drv = (new Driver())->profil($this->did());

        if (!$drv) {
            $this->back(
                'login/driver',
                'Profil driver tidak ditemukan. Silakan masuk kembali.'
            );
        }

        return $drv;
    }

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

    private function jarakJemput(
        array $drv,
        array $p
    ): ?float {
        if (
            !koordinat_valid(
                $drv['lat_terakhir'] ?? null,
                $drv['lng_terakhir'] ?? null
            )
        ) {
            return null;
        }

        return jarak_km(
            (float)$drv['lat_terakhir'],
            (float)$drv['lng_terakhir'],
            (float)$p['jemput_lat'],
            (float)$p['jemput_lng']
        );
    }

    private function pesananTerbuka(int $id): array
    {
        $pm = new Pesanan();
        $pm->kedaluwarsa();

        $p = $pm->detail($id);

        if (
            !$p ||
            !empty($p['id_driver']) ||
            !in_array(
                $p['status'],
                ['mencari_driver', 'negosiasi'],
                true
            )
        ) {
            $this->back(
                'driver/pesanan',
                'Pesanan sudah tidak tersedia.'
            );
        }

        return $p;
    }

    private function milik(int $id): array
    {
        $p = (new Pesanan())->detail($id);

        if (
            !$p ||
            (int)($p['id_driver'] ?? 0) !== $this->did()
        ) {
            $this->back(
                'driver/pesanan',
                'Pesanan tidak ditemukan atau bukan milikmu.'
            );
        }

        return $p;
    }

    private function siapMenerima(): array
    {
        $drv = $this->profilDriver();

        if (empty($drv['status_online'])) {
            $this->back(
                'driver',
                'Aktifkan status online untuk menerima atau menawar pesanan.'
            );
        }

        if (empty($drv['id_kendaraan'])) {
            $this->back(
                'driver',
                'Belum ada kendaraan aktif pada akunmu. Hubungi admin.'
            );
        }

        if (
            (new Pesanan())->aktifDriver($this->did())
        ) {
            $this->back(
                'driver',
                'Selesaikan pesanan aktifmu terlebih dahulu.'
            );
        }

        return $drv;
    }

    private function penawaranAktif(int $id): array
    {
        (new Pesanan())->kedaluwarsa();

        $pw = new Penawaran();
        $t = $pw->find($id);

        if (
            !$t ||
            (int)$t['id_driver'] !== $this->did() ||
            $t['pengaju'] !== 'penumpang' ||
            $t['status'] !== 'menunggu'
        ) {
            $this->back(
                'driver/pesanan',
                'Penawaran tidak berlaku lagi.'
            );
        }

        $p = $this->pesananTerbuka(
            (int)$t['id_pesanan']
        );

        $last = $pw->terakhir(
            (int)$p['id_pesanan'],
            $this->did()
        );

        if (
            !$last ||
            (int)$last['id_penawaran'] !== $id
        ) {
            $this->back(
                'driver/pesanan/' . $p['id_pesanan'],
                'Penawaran sudah digantikan.'
            );
        }

        return [$p, $t, $pw];
    }

    private function kabariDeal(
        array $p,
        int $nominal
    ): string {
        $online = $p['metode_pembayaran'] === 'non_tunai';

        $isi = ($_SESSION['nama'] ?? 'Driver') .
            ' menyetujui harga ' .
            rupiah($nominal) . '. ';

        $isi .= $online
            ? 'Selesaikan pembayaran agar driver dapat berangkat menjemput.'
            : 'Driver dapat menuju lokasi jemput. Bayar tunai setelah perjalanan selesai.';

        (new Notifikasi())->kirim(
            (int)$p['user_penumpang'],
            'status',
            'Harga disepakati',
            $isi,
            'penumpang/pesanan/' . $p['id_pesanan'],
            (int)$p['id_pesanan']
        );

        return $online
            ? 'Harga disepakati. Tunggu pembayaran terkonfirmasi sebelum menjemput.'
            : 'Harga disepakati. Silakan menuju lokasi penjemputan.';
    }

    private function pastikanPembayaran(array $p): void
    {
        if ($p['metode_pembayaran'] === 'tunai') {
            return;
        }

        $info = (new PembayaranOnline())->info(
            (int)$p['id_pesanan']
        );

        $b = $info['bayar'] ?? null;

        if (
            !$b ||
            $b['status'] !== 'berhasil' ||
            empty($b['gateway_lunas'])
        ) {
            $this->back(
                'driver/pesanan/' . $p['id_pesanan'],
                'Pembayaran belum terkonfirmasi. Perjalanan belum dapat dilanjutkan.'
            );
        }
    }

    private function terbukaUntuk(array $drv): array
    {
        $abaikan = array_map(
            'intval',
            (array)($_SESSION['abaikan'] ?? [])
        );

        $out = [];

        foreach ((new Pesanan())->terbuka(20) as $p) {
            if (
                in_array(
                    (int)$p['id_pesanan'],
                    $abaikan,
                    true
                )
            ) {
                continue;
            }

            $p['jarak_jemput'] = $this->jarakJemput(
                $drv,
                $p
            );

            $out[] = $p;
        }

        if (
            koordinat_valid(
                $drv['lat_terakhir'] ?? null,
                $drv['lng_terakhir'] ?? null
            )
        ) {
            usort(
                $out,
                fn($a, $b) =>
                    $a['jarak_jemput'] <=> $b['jarak_jemput']
            );
        }

        return $out;
    }

    public function beranda(): void
    {
        $this->guard('driver');

        $pm = new Pesanan();
        $drv = $this->profilDriver();

        $sig = $pm->sigDriver($this->did());
        $aktif = $pm->aktifDriver($this->did());

        $this->render('driver/beranda', [
            'title' => 'Beranda',

            'topTitle' => 'Halo, ' . nama_depan(
                $_SESSION['nama'] ?? 'Driver'
            ) . '!',

            'logout' => true,
            'nav' => 'driver',
            'active' => 'beranda',
            'map' => true,
            'mapData' => ['locate' => true],

            'drv' => $drv,
            'aktif' => $aktif,

            'buka' => $drv['status_online']
                ? $this->terbukaUntuk($drv)
                : [],

            'hariIni' => $pm->riwayatDriver(
                $this->did(),
                'hari'
            ),

            'poll' => poll_tag(
                'api/driver/sig',
                $sig
            ),
        ]);
    }

    public function status(): void
    {
        $this->guard('driver');

        $online = ($_POST['online'] ?? '0') === '1';
        $drv = $this->profilDriver();

        if ($online && empty($drv['id_kendaraan'])) {
            $this->back(
                'driver',
                'Belum ada kendaraan aktif pada akunmu. Hubungi admin.'
            );
        }

        $valid = koordinat_valid(
            $_POST['lat'] ?? null,
            $_POST['lng'] ?? null
        );

        (new Driver())->setOnline(
            $this->did(),
            $online,
            $valid ? (float)$_POST['lat'] : null,
            $valid ? (float)$_POST['lng'] : null
        );

        redirect('driver');
    }

    public function posisi(): void
    {
        $this->guard('driver');

        if (
            !koordinat_valid(
                $_POST['lat'] ?? null,
                $_POST['lng'] ?? null
            )
        ) {
            $this->json([
                'ok' => false,
                'pesan' => 'Koordinat tidak valid.',
            ], 422);
        }

        (new Driver())->setPosisi(
            $this->did(),
            (float)$_POST['lat'],
            (float)$_POST['lng']
        );

        $this->json(['ok' => true]);
    }

    public function daftarPesanan(): void
    {
        $this->guard('driver');

        $pm = new Pesanan();
        $drv = $this->profilDriver();
        $sig = $pm->sigDriver($this->did());

        $this->render('driver/daftar_pesanan', [
            'title' => 'Pesanan',
            'topTitle' => 'Pesanan masuk',
            'nav' => 'driver',
            'active' => 'pesanan',
            'drv' => $drv,

            'buka' => $drv['status_online']
                ? $this->terbukaUntuk($drv)
                : [],

            'aktif' => $pm->aktifDriver(
                $this->did()
            ),

            'poll' => poll_tag(
                'api/driver/sig',
                $sig
            ),
        ]);
    }

    public function pesanan(int $id): void
    {
        $this->guard('driver');

        $pm = new Pesanan();
        $pw = new Penawaran();

        $pm->kedaluwarsa();

        $sig = $pm->sig($id);
        $p = $pm->detail($id);

        if (!$p) {
            $this->back(
                'driver/pesanan',
                'Pesanan tidak ditemukan.'
            );
        }

        $idDriver = (int)($p['id_driver'] ?? 0);

        if (
            $idDriver !== 0 &&
            $idDriver !== $this->did()
        ) {
            $this->back(
                'driver/pesanan',
                'Pesanan sudah diambil driver lain.'
            );
        }

        $drv = $this->profilDriver();

        $penumpang = (new Penumpang())->profil(
            (int)$p['id_penumpang']
        );

        if (!$penumpang) {
            $this->back(
                'driver/pesanan',
                'Data penumpang tidak ditemukan.'
            );
        }

        $d = [
            'p' => $p,
            'drv' => $drv,
            'penumpang' => $penumpang,

            'nav' => 'driver',
            'active' => 'pesanan',
            'map' => true,
            'mapData' => $this->petaPesanan($p),

            'poll' => poll_tag(
                'api/pesanan/' . $id . '/sig',
                $sig
            ),

            'jarakJemput' => $this->jarakJemput(
                $drv,
                $p
            ),

            'sudahUlasan' => false,
            'last' => null,
            'tawaranSaya' => null,
            'catatan' => null,
            'mode' => 'tutup',
        ];

        if ($idDriver === $this->did()) {
            $d['mode'] = [
                'diterima' => 'bayar',
                'menuju_jemput' => 'jemput',
                'dalam_perjalanan' => 'berjalan',
                'selesai' => 'selesai',
            ][$p['status']] ?? 'tutup';

            if ($p['status'] === 'selesai') {
                $d['sudahUlasan'] = (new Ulasan())->sudahAda(
                    $id,
                    (int)$_SESSION['user_id']
                );
            }
        } elseif (
            in_array(
                $p['status'],
                ['mencari_driver', 'negosiasi'],
                true
            )
        ) {
            $last = $pw->terakhir(
                $id,
                $this->did()
            );

            $d['last'] = $last;

            if ($last && $last['status'] === 'menunggu') {
                $d['mode'] = $last['pengaju'] === 'penumpang'
                    ? 'negosiasi'
                    : 'menunggu';

                $d['tawaranSaya'] = $pw->terakhirOleh(
                    $id,
                    $this->did(),
                    'driver'
                );
            } else {
                $d['mode'] = 'detail';

                if ($last && $last['status'] === 'ditolak') {
                    $d['catatan'] =
                        'Penumpang menolak penawaranmu sebelumnya.';
                }
            }
        }

        $judul = [
            'detail' => 'Detail pesanan',
            'negosiasi' => 'Negosiasi masuk',
            'menunggu' => 'Menunggu jawaban',
            'bayar' => 'Menunggu pembayaran',
            'jemput' => 'Navigasi jemput',
            'berjalan' => 'Perjalanan aktif',
            'selesai' => 'Perjalanan selesai',
            'tutup' => 'Pesanan ditutup',
        ];

        $d['title'] = $d['topTitle'] =
            $judul[$d['mode']];

        $this->render('driver/pesanan', $d);
    }

    public function terima(int $id): void
    {
        $this->guard('driver');

        $drv = $this->siapMenerima();
        $p = $this->pesananTerbuka($id);

        $idTawar = (new Penawaran())->kirim(
            $id,
            $this->did(),
            'penumpang',
            (int)$p['tawaran_awal']
        );

        $ok = (new Pesanan())->finalisasi(
            $id,
            $this->did(),
            (int)$drv['id_kendaraan'],
            (int)$p['tawaran_awal'],
            $idTawar
        );

        if (!$ok) {
            $this->back(
                'driver/pesanan',
                'Pesanan sudah tidak tersedia.'
            );
        }

        $pesan = $this->kabariDeal(
            $p,
            (int)$p['tawaran_awal']
        );

        $this->back(
            'driver/pesanan/' . $id,
            $pesan,
            'ok'
        );
    }

    public function sepakat(int $id): void
    {
        $this->guard('driver');

        $drv = $this->siapMenerima();

        [$p, $t] = $this->penawaranAktif($id);

        $ok = (new Pesanan())->finalisasi(
            (int)$p['id_pesanan'],
            $this->did(),
            (int)$drv['id_kendaraan'],
            (int)$t['nominal'],
            $id
        );

        if (!$ok) {
            $this->back(
                'driver/pesanan',
                'Pesanan sudah tidak tersedia.'
            );
        }

        $pesan = $this->kabariDeal(
            $p,
            (int)$t['nominal']
        );

        $this->back(
            'driver/pesanan/' . $p['id_pesanan'],
            $pesan,
            'ok'
        );
    }

    public function tolak(int $id): void
    {
        $this->guard('driver');

        [$p, $t, $pw] = $this->penawaranAktif($id);

        $pw->setStatus($id, 'ditolak');

        $abaikan = array_map(
            'intval',
            (array)($_SESSION['abaikan'] ?? [])
        );

        $abaikan[] = (int)$p['id_pesanan'];

        $_SESSION['abaikan'] = array_values(
            array_unique($abaikan)
        );

        $this->back(
            'driver/pesanan',
            'Penawaran balik ditolak. Pesanan dilewati.',
            'ok'
        );
    }

    public function abaikan(int $id): void
    {
        $this->guard('driver');

        $this->pesananTerbuka($id);

        $abaikan = array_map(
            'intval',
            (array)($_SESSION['abaikan'] ?? [])
        );

        $abaikan[] = $id;

        $_SESSION['abaikan'] = array_values(
            array_unique($abaikan)
        );

        redirect('driver/pesanan');
    }

    public function formTawar(int $id): void
    {
        $this->guard('driver');

        $this->siapMenerima();

        $p = $this->pesananTerbuka($id);

        $last = (new Penawaran())->terakhir(
            $id,
            $this->did()
        );

        $awal = $last && $last['pengaju'] === 'penumpang'
            ? (int)$last['nominal']
            : (int)$p['tawaran_awal'];

        $this->render('driver/tawar', [
            'title' => 'Penawaran harga',
            'topTitle' => 'Penawaran harga',
            'nav' => 'driver',
            'active' => 'pesanan',
            'map' => true,

            'p' => $p,
            'tawaranPenumpang' => $awal,
            'mapData' => $this->petaPesanan($p),
        ]);
    }

    public function kirimTawar(int $id): void
    {
        $this->guard('driver');

        $this->siapMenerima();

        $p = $this->pesananTerbuka($id);

        $raw = $this->teks(
            $_POST['nominal'] ?? ''
        );

        $nominal = ke_int($raw);
        $min = (int)cfg('app.tawaran_min', 5000);

        if (
            str_contains($raw, '-') ||
            $nominal < $min ||
            $nominal > 10000000
        ) {
            $this->back(
                'driver/pesanan/' . $id . '/tawar',
                'Penawaran minimal ' . rupiah($min) .
                ' dan maksimal Rp10.000.000.'
            );
        }

        (new Penawaran())->kirim(
            $id,
            $this->did(),
            'driver',
            $nominal
        );

        (new Notifikasi())->kirim(
            (int)$p['user_penumpang'],
            'penawaran',
            'Penawaran baru dari driver',
            ($_SESSION['nama'] ?? 'Driver') .
                ' menawar ' . rupiah($nominal) . '.',
            'penumpang/pesanan/' . $id,
            $id
        );

        $this->back(
            'driver/pesanan/' . $id,
            'Penawaran ' . rupiah($nominal) .
                ' terkirim ke penumpang.',
            'ok'
        );
    }

    // Endpoint tetap /tiba agar sesuai dengan route yang sudah ada.
    // Tindakan ini dijalankan melalui tombol "Mulai perjalanan".
    public function tiba(int $id): void
    {
        $this->guard('driver');

        $p = $this->milik($id);

        if ($p['status'] !== 'menuju_jemput') {
            $this->back(
                'driver/pesanan/' . $id,
                'Perjalanan belum dapat dimulai.'
            );
        }

        $this->pastikanPembayaran($p);

        $ok = (new Pesanan())->mulaiPerjalanan(
            $id,
            $this->did()
        );

        if ($ok) {
            (new Notifikasi())->kirim(
                (int)$p['user_penumpang'],
                'status',
                'Perjalanan dimulai',
                'Perjalanan ke ' . $p['tujuan_nama'] .
                    ' dimulai.',
                'penumpang/pesanan/' . $id,
                $id
            );
        }

        $this->back(
            'driver/pesanan/' . $id,
            $ok
                ? 'Perjalanan dimulai.'
                : 'Status pesanan sudah berubah.',
            $ok ? 'ok' : 'error'
        );
    }

    public function selesai(int $id): void
    {
        $this->guard('driver');

        $p = $this->milik($id);

        if ($p['status'] !== 'dalam_perjalanan') {
            $this->back(
                'driver/pesanan/' . $id,
                'Perjalanan belum dapat diselesaikan.'
            );
        }

        $this->pastikanPembayaran($p);

        $ok = (new Pesanan())->selesaikan(
            $id,
            $this->did()
        );

        if ($ok) {
            (new Notifikasi())->kirim(
                (int)$p['user_penumpang'],
                'status',
                'Perjalanan selesai',
                'Terima kasih sudah naik ANTARKU. Beri penilaian untuk driver.',
                'penumpang/pesanan/' . $id,
                $id
            );
        }

        $pesan = $p['metode_pembayaran'] === 'tunai'
            ? 'Perjalanan selesai. Pembayaran tunai dicatat diterima langsung.'
            : 'Perjalanan selesai. Pendapatan dicatat sesuai ketentuan komisi.';

        $this->back(
            'driver/pesanan/' . $id,
            $ok
                ? $pesan
                : 'Status pesanan sudah berubah.',
            $ok ? 'ok' : 'error'
        );
    }

    public function batal(int $id): void
    {
        $this->guard('driver');

        $p = $this->milik($id);

        $ok = (new Pesanan())->batalOlehDriver(
            $id,
            $this->did()
        );

        $pesan = $p['metode_pembayaran'] === 'tunai'
            ? 'Penjemputan dibatalkan. Pesanan akan dicarikan driver lain.'
            : 'Pesanan dibatalkan. Jika pembayaran sudah masuk, pengembalian dana diproses admin.';

        $this->back(
            $ok
                ? 'driver/pesanan'
                : 'driver/pesanan/' . $id,
            $ok
                ? $pesan
                : 'Pesanan tidak dapat dibatalkan pada tahap ini.',
            $ok ? 'ok' : 'error'
        );
    }

    public function ulasan(int $id): void
    {
        $this->guard('driver');

        $p = $this->milik($id);

        $skor = $this->teks(
            $_POST['skor'] ?? ''
        );

        if (
            $p['status'] !== 'selesai' ||
            !in_array(
                $skor,
                ['1', '2', '3', '4', '5'],
                true
            )
        ) {
            $this->back(
                'driver/pesanan/' . $id,
                'Penilaian belum dapat dikirim atau skor tidak valid.'
            );
        }

        $uls = new Ulasan();

        if (
            !$uls->sudahAda(
                $id,
                (int)$_SESSION['user_id']
            )
        ) {
            $uls->simpan(
                $id,
                (int)$_SESSION['user_id'],
                (int)$p['user_penumpang'],
                (int)$skor,
                potong(
                    $this->teks(
                        $_POST['komentar'] ?? ''
                    ),
                    255
                )
            );

            flash('ok', 'Penilaian tersimpan.');
        }

        redirect('driver/pesanan/' . $id);
    }

    public function riwayat(): void
    {
        $this->guard('driver');

        $periode = $this->teks(
            $_GET['periode'] ?? ''
        );

        $periode = in_array(
            $periode,
            ['hari', 'minggu', 'bulan'],
            true
        ) ? $periode : 'hari';

        $this->render('driver/riwayat', [
            'title' => 'Riwayat',
            'topTitle' => 'Riwayat',
            'nav' => 'driver',
            'active' => 'riwayat',

            'periode' => $periode,

            'r' => (new Pesanan())->riwayatDriver(
                $this->did(),
                $periode
            ),
        ]);
    }

    public function saldo(): void
{
    $this->guard('driver');

    $idDriver = $this->did();
    $s = new Saldo();

    $this->render('driver/saldo', $s->ringkasPenarikan($idDriver) + [
        'title' => 'Saldo',
        'topTitle' => 'Saldo',
        'nav' => 'driver',
        'active' => 'saldo',
        'mutasi' => $s->mutasi($idDriver),
        'pengajuan' => $s->pengajuanDriver($idDriver),
    ]);
}

public function tarik(): void
{
    $this->guard('driver');

    $jumlah = $_POST['jumlah'] ?? '';
    $tujuan = $_POST['tujuan'] ?? '';

    if (
        !is_string($jumlah) ||
        !preg_match('/\A[1-9][0-9]{0,9}\z/', trim($jumlah)) ||
        !is_string($tujuan)
    ) {
        $this->back('driver/saldo', 'Isi nominal dan tujuan penarikan yang valid.');
    }

    try {
        $id = (new Saldo())->ajukanPenarikan(
            $this->did(),
            (int)$jumlah,
            $tujuan
        );
    } catch (DomainException $e) {
        $this->back('driver/saldo', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Pengajuan penarikan: ' . $e->getMessage());
        $this->back('driver/saldo', 'Pengajuan belum dapat disimpan.');
    }

    $this->back(
        'driver/saldo',
        'Pengajuan #' . $id . ' dikirim. Saldo ditahan sampai admin memprosesnya.',
        'ok'
    );
}
}
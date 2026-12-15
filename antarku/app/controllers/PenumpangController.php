<?php

class PenumpangController extends Controller
{
    private function pid(): int
    {
        return (int)($_SESSION['penumpang_id'] ?? 0);
    }

    private function teks($nilai): string
    {
        return is_scalar($nilai)
            ? trim((string)$nilai)
            : '';
    }

    // Memastikan pesanan milik penumpang yang sedang login.
    private function milik(int $id): array
    {
        $p = (new Pesanan())->detail($id);

        if (
            !$p ||
            (int)$p['id_penumpang'] !== $this->pid()
        ) {
            $this->back(
                'penumpang',
                'Pesanan tidak ditemukan.'
            );
        }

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
            in_array(
                $p['status'],
                ['menuju_jemput', 'dalam_perjalanan'],
                true
            ) &&
            koordinat_valid(
                $p['driver_lat'] ?? null,
                $p['driver_lng'] ?? null
            )
        ) {
            $m['driver'] = [
                'lat' => (float)$p['driver_lat'],
                'lng' => (float)$p['driver_lng'],
            ];
        }

        return $m;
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

    // Memeriksa kepemilikan, status, dan penawaran terbaru.
    private function penawaranAktif(int $id): array
    {
        (new Pesanan())->kedaluwarsa();

        $pw = new Penawaran();
        $t = $pw->find($id);

        if (!$t) {
            $this->back(
                'penumpang',
                'Penawaran tidak ditemukan.'
            );
        }

        $p = $this->milik((int)$t['id_pesanan']);

        $last = $pw->terakhir(
            (int)$p['id_pesanan'],
            (int)$t['id_driver']
        );

        if (
            $t['pengaju'] !== 'driver' ||
            $t['status'] !== 'menunggu' ||
            !empty($p['id_driver']) ||
            !in_array(
                $p['status'],
                ['mencari_driver', 'negosiasi'],
                true
            ) ||
            !$last ||
            (int)$last['id_penawaran'] !== $id
        ) {
            $this->back(
                'penumpang/pesanan/' . $p['id_pesanan'],
                'Penawaran tidak berlaku lagi.'
            );
        }

        return [$p, $t, $pw];
    }

    public function beranda(): void
    {
        $this->guard('penumpang');

        $m = new Pesanan();

        $this->render('penumpang/beranda', [
            'title' => 'Beranda',
            'nav' => 'penumpang',
            'active' => 'beranda',
            'map' => true,
            'mapData' => ['locate' => true],

            'topTitle' => 'Halo, ' . nama_depan(
                $_SESSION['nama'] ?? 'Penumpang'
            ) . ' 👋',

            'logout' => true,

            'aktif' => $m->aktifPenumpang(
                $this->pid()
            ),

            'terakhir' => $m->tujuanTerakhir(
                $this->pid(),
                3
            ),
        ]);
    }

    public function pesan(): void
    {
        $this->guard('penumpang');

        $aktif = (new Pesanan())->aktifPenumpang(
            $this->pid()
        );

        if ($aktif) {
            redirect(
                'penumpang/pesanan/' .
                $aktif['id_pesanan']
            );
        }

        $l = (new Layanan())->utama();

        if (!$l) {
            $this->back(
                'penumpang',
                'Layanan pemesanan sedang tidak tersedia.'
            );
        }

        $prefill = null;
        $nama = $this->teks($_GET['nama'] ?? '');

        if (
            $nama !== '' &&
            panjang($nama) <= 150 &&
            koordinat_valid(
                $_GET['lat'] ?? null,
                $_GET['lng'] ?? null
            )
        ) {
            $prefill = [
                'nama' => $nama,
                'lat' => (float)$_GET['lat'],
                'lng' => (float)$_GET['lng'],
            ];
        }

        $this->render('penumpang/pesan', [
            'title' => 'Pemesanan',
            'topTitle' => 'Pesan perjalanan',
            'nav' => 'penumpang',
            'active' => 'pesan',
            'map' => true,
            'l' => $l,

            'mapData' => [
                'interactive' => true,
                'prefillTujuan' => $prefill,

                'layanan' => [
                    'dasar' => (int)$l['tarif_dasar'],
                    'min' => (int)$l['tarif_per_km_min'],
                    'maks' => (int)$l['tarif_per_km_maks'],
                ],
            ],
        ]);
    }

    public function simpanPesanan(): void
    {
        $this->guard('penumpang');

        $m = new Pesanan();
        $aktif = $m->aktifPenumpang($this->pid());

        if ($aktif) {
            redirect(
                'penumpang/pesanan/' .
                $aktif['id_pesanan']
            );
        }

        $jn = $this->teks(
            $_POST['jemput_nama'] ?? ''
        );

        $tn = $this->teks(
            $_POST['tujuan_nama'] ?? ''
        );

        if (
            $jn === '' ||
            $tn === '' ||
            panjang($jn) > 150 ||
            panjang($tn) > 150 ||
            !koordinat_valid(
                $_POST['jemput_lat'] ?? null,
                $_POST['jemput_lng'] ?? null
            ) ||
            !koordinat_valid(
                $_POST['tujuan_lat'] ?? null,
                $_POST['tujuan_lng'] ?? null
            )
        ) {
            $this->back(
                'penumpang/pesan',
                'Tentukan lokasi jemput dan tujuan yang valid.'
            );
        }

        $jl = (float)$_POST['jemput_lat'];
        $jg = (float)$_POST['jemput_lng'];
        $tl = (float)$_POST['tujuan_lat'];
        $tg = (float)$_POST['tujuan_lng'];

        $lurus = jarak_km($jl, $jg, $tl, $tg);

        if ($lurus < 0.05) {
            $this->back(
                'penumpang/pesan',
                'Lokasi jemput dan tujuan tidak boleh sama.'
            );
        }

        if ($lurus > 500) {
            $this->back(
                'penumpang/pesan',
                'Jarak perjalanan melebihi batas layanan.'
            );
        }

        $jarak = (float)$this->teks(
            $_POST['jarak_km'] ?? ''
        );

        if (
            !is_finite($jarak) ||
            $jarak < $lurus ||
            $jarak > 500
        ) {
            $jarak = round($lurus * 1.3, 1);
        }

        if ($jarak > 500) {
            $this->back(
                'penumpang/pesan',
                'Jarak perjalanan melebihi batas layanan.'
            );
        }

        $est = (int)$this->teks(
            $_POST['estimasi_menit'] ?? ''
        );

        if ($est <= 0 || $est > 600) {
            $est = max(
                1,
                min(600, (int)round($jarak * 2.5))
            );
        }

        $raw = $this->teks(
            $_POST['tawaran'] ?? ''
        );

        $tawar = ke_int($raw);
        $min = (int)cfg('app.tawaran_min', 5000);

        if (
            str_contains($raw, '-') ||
            $tawar < $min ||
            $tawar > 10000000
        ) {
            $this->back(
                'penumpang/pesan',
                'Tawaran minimal ' . rupiah($min) .
                ' dan maksimal Rp10.000.000.'
            );
        }

        $metode = $this->teks(
            $_POST['metode'] ?? ''
        );

        if (
            !in_array(
                $metode,
                ['tunai', 'non_tunai'],
                true
            )
        ) {
            $this->back(
                'penumpang/pesan',
                'Pilih metode pembayaran yang tersedia.'
            );
        }

        $l = (new Layanan())->utama();

        if (!$l) {
            $this->back(
                'penumpang',
                'Layanan pemesanan sedang tidak tersedia.'
            );
        }

        $id = $m->buat([
            'id_penumpang' => $this->pid(),
            'id_layanan' => (int)$l['id_layanan'],

            'jemput_nama' => $jn,
            'jemput_lat' => $jl,
            'jemput_lng' => $jg,

            'tujuan_nama' => $tn,
            'tujuan_lat' => $tl,
            'tujuan_lng' => $tg,

            'jarak_km' => round($jarak, 1),
            'estimasi_menit' => $est,
            'tawaran_awal' => $tawar,
            'metode_pembayaran' => $metode,
        ]);

        redirect('penumpang/pesanan/' . $id);
    }

    public function pesanan(int $id): void
    {
        $this->guard('penumpang');

        $pm = new Pesanan();
        $pm->kedaluwarsa();

        // Ambil signature sebelum snapshot detail pesanan.
        $sig = $pm->sig($id);

        $p = $this->milik($id);

        $pw = new Penawaran();
        $dr = new Driver();

        $judul = [
            'mencari_driver' => 'Mencari driver',
            'negosiasi' => 'Negosiasi',
            'diterima' => 'Menunggu pembayaran',
            'menuju_jemput' => 'Driver menuju jemput',
            'dalam_perjalanan' => 'Perjalanan aktif',
            'selesai' => 'Perjalanan selesai',
            'dibatalkan' => 'Pesanan dibatalkan',
        ];

        $d = [
            'title' => $judul[$p['status']] ?? 'Pesanan',
            'topTitle' => $judul[$p['status']] ?? 'Pesanan',

            'nav' => 'penumpang',
            'active' => 'pesan',
            'map' => true,

            'p' => $p,
            'mapData' => $this->petaPesanan($p),

            'poll' => poll_tag(
                'api/pesanan/' . $id . '/sig',
                $sig
            ),

            'tawaran' => [],
            'menunggu' => [],
            'driver' => null,
            'eta' => null,
            'sudahUlasan' => false,
        ];

        if (
            in_array(
                $p['status'],
                ['mencari_driver', 'negosiasi'],
                true
            )
        ) {
            $kelompok = [
                'driver' => 'tawaran',
                'penumpang' => 'menunggu',
            ];

            foreach ($kelompok as $pengaju => $kolom) {
                foreach ($pw->menunggu($id, $pengaju) as $t) {
                    $drv = $dr->profil(
                        (int)$t['id_driver']
                    );

                    if (!$drv) {
                        continue;
                    }

                    $t['driver'] = $drv;

                    $t['eta'] = eta_menit(
                        $this->jarakJemput($drv, $p)
                    );

                    $d[$kolom][] = $t;
                }
            }
        } elseif (!empty($p['id_driver'])) {
            $d['driver'] = $dr->profil(
                (int)$p['id_driver']
            );

            if (
                $d['driver'] &&
                $p['status'] === 'menuju_jemput'
            ) {
                $d['eta'] = eta_menit(
                    $this->jarakJemput(
                        $d['driver'],
                        $p
                    )
                );
            }

            if ($p['status'] === 'selesai') {
                $d['sudahUlasan'] = (new Ulasan())->sudahAda(
                    $id,
                    (int)$_SESSION['user_id']
                );
            }
        }

        $this->render('penumpang/pesanan', $d);
    }

    public function batal(int $id): void
    {
        $this->guard('penumpang');

        $p = $this->milik($id);

        $ok = (new Pesanan())->batal(
            $id,
            'penumpang',
            'Dibatalkan penumpang',
            [
                'mencari_driver',
                'negosiasi',
                'diterima',
                'menuju_jemput',
            ]
        );

        if ($ok && !empty($p['user_driver'])) {
            (new Notifikasi())->kirim(
                (int)$p['user_driver'],
                'status',
                'Pesanan dibatalkan',
                'Penumpang membatalkan perjalanan ke ' .
                    $p['tujuan_nama'] . '.',
                'driver/pesanan/' . $id,
                $id
            );
        }

        $pesan = 'Pesanan dibatalkan.';

        if ($p['metode_pembayaran'] === 'non_tunai') {
            $pesan .=
                ' Jika pembayaran sudah masuk, ' .
                'pengembalian dana diproses admin.';
        }

        $this->back(
            'penumpang/pesanan/' . $id,
            $ok
                ? $pesan
                : 'Pesanan tidak dapat dibatalkan pada tahap ini.',
            $ok ? 'ok' : 'error'
        );
    }

    public function terimaPenawaran(int $id): void
    {
        $this->guard('penumpang');

        [$p, $t, $pw] = $this->penawaranAktif($id);

        $pm = new Pesanan();

        $drv = (new Driver())->profil(
            (int)$t['id_driver']
        );

        if (!$drv || empty($drv['id_kendaraan'])) {
            $this->back(
                'penumpang/pesanan/' . $p['id_pesanan'],
                'Driver atau kendaraan tidak tersedia.'
            );
        }

        if ($pm->aktifDriver((int)$t['id_driver'])) {
            $pw->setStatus($id, 'kedaluwarsa');

            $this->back(
                'penumpang/pesanan/' . $p['id_pesanan'],
                'Driver sedang menangani pesanan lain.'
            );
        }

        $ok = $pm->finalisasi(
            (int)$p['id_pesanan'],
            (int)$t['id_driver'],
            (int)$drv['id_kendaraan'],
            (int)$t['nominal'],
            $id
        );

        $online = $p['metode_pembayaran'] === 'non_tunai';

        if ($ok) {
            $isi = 'Penumpang menyetujui harga ' .
                rupiah($t['nominal']) . '. ';

            $isi .= $online
                ? 'Tunggu pembayaran terkonfirmasi sebelum berangkat menjemput.'
                : 'Silakan menuju lokasi jemput. Pembayaran tunai setelah perjalanan selesai.';

            (new Notifikasi())->kirim(
                (int)$drv['id_user'],
                'penawaran',
                'Harga disepakati',
                $isi,
                'driver/pesanan/' . $p['id_pesanan'],
                (int)$p['id_pesanan']
            );
        }

        $pesan = $online
            ? 'Harga disepakati. Selesaikan pembayaran pada detail pesanan.'
            : 'Harga disepakati. Driver dapat menuju lokasi jemput.';

        $this->back(
            'penumpang/pesanan/' . $p['id_pesanan'],
            $ok
                ? $pesan
                : 'Pesanan sudah tidak tersedia.',
            $ok ? 'ok' : 'error'
        );
    }

    public function tolakPenawaran(int $id): void
    {
        $this->guard('penumpang');

        [$p, $t, $pw] = $this->penawaranAktif($id);

        $pw->setStatus($id, 'ditolak');

        redirect(
            'penumpang/pesanan/' . $p['id_pesanan']
        );
    }

    public function formTawarBalik(int $id): void
    {
        $this->guard('penumpang');

        [$p, $t] = $this->penawaranAktif($id);

        $drv = (new Driver())->profil(
            (int)$t['id_driver']
        );

        if (!$drv) {
            $this->back(
                'penumpang/pesanan/' . $p['id_pesanan'],
                'Driver tidak tersedia.'
            );
        }

        $this->render('penumpang/tawar_balik', [
            'title' => 'Penawaran baru',
            'topTitle' => 'Penawaran baru',
            'nav' => 'penumpang',
            'active' => 'pesan',
            'map' => true,

            'p' => $p,
            't' => $t,
            'drvT' => $drv,
            'mapData' => $this->petaPesanan($p),
        ]);
    }

    public function kirimTawarBalik(int $id): void
    {
        $this->guard('penumpang');

        [$p, $t, $pw] = $this->penawaranAktif($id);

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
                'penumpang/penawaran/' . $id . '/baru',
                'Tawaran minimal ' . rupiah($min) .
                ' dan maksimal Rp10.000.000.'
            );
        }

        $drv = (new Driver())->profil(
            (int)$t['id_driver']
        );

        if (
            !$drv ||
            (new Pesanan())->aktifDriver(
                (int)$t['id_driver']
            )
        ) {
            $this->back(
                'penumpang/pesanan/' . $p['id_pesanan'],
                'Driver tidak tersedia untuk negosiasi.'
            );
        }

        $pw->kirim(
            (int)$p['id_pesanan'],
            (int)$t['id_driver'],
            'penumpang',
            $nominal
        );

        (new Notifikasi())->kirim(
            (int)$drv['id_user'],
            'penawaran',
            'Tawaran balik dari penumpang',
            ($_SESSION['nama'] ?? 'Penumpang') .
                ' menawar ' . rupiah($nominal) . '.',
            'driver/pesanan/' . $p['id_pesanan'],
            (int)$p['id_pesanan']
        );

        $this->back(
            'penumpang/pesanan/' . $p['id_pesanan'],
            'Penawaran ' . rupiah($nominal) .
                ' terkirim ke driver.',
            'ok'
        );
    }

    public function ulasan(int $id): void
    {
        $this->guard('penumpang');

        $p = $this->milik($id);

        $skor = $this->teks(
            $_POST['skor'] ?? ''
        );

        $uls = new Ulasan();

        if (
            $p['status'] !== 'selesai' ||
            empty($p['user_driver']) ||
            !in_array(
                $skor,
                ['1', '2', '3', '4', '5'],
                true
            )
        ) {
            $this->back(
                'penumpang/pesanan/' . $id,
                'Penilaian belum dapat dikirim atau skor tidak valid.'
            );
        }

        if (
            !$uls->sudahAda(
                $id,
                (int)$_SESSION['user_id']
            )
        ) {
            $uls->simpan(
                $id,
                (int)$_SESSION['user_id'],
                (int)$p['user_driver'],
                (int)$skor,
                potong(
                    $this->teks(
                        $_POST['komentar'] ?? ''
                    ),
                    255
                )
            );

            flash(
                'ok',
                'Terima kasih atas penilaianmu.'
            );
        }

        redirect('penumpang/pesanan/' . $id);
    }

    public function riwayat(): void
    {
        $this->guard('penumpang');

        $f = $this->teks(
            $_GET['filter'] ?? ''
        );

        $f = in_array(
            $f,
            ['selesai', 'dibatalkan'],
            true
        ) ? $f : 'semua';

        $m = new Pesanan();

        $this->render('penumpang/riwayat', [
            'title' => 'Riwayat',
            'topTitle' => 'Riwayat',
            'nav' => 'penumpang',
            'active' => 'riwayat',
            'filter' => $f,

            'poll' => poll_tag(
                'api/riwayat/sig',
                $m->sigPenumpang($this->pid())
            ),

            'daftar' => $m->riwayatPenumpang(
                $this->pid(),
                $f
            ),

            'bulanIni' => $m->jumlahBulanIni(
                $this->pid()
            ),
        ]);
    }

    public function bantuan(): void
    {
        $this->guard('penumpang');

        $this->render('penumpang/bantuan', [
            'title' => 'Bantuan',
            'topTitle' => 'Bantuan',
            'nav' => 'penumpang',
            'active' => 'bantuan',
        ]);
    }
}
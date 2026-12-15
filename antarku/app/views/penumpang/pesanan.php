<?php
$st = $p['status'];

$tawaran = $tawaran ?? [];
$menunggu = $menunggu ?? [];
$driver = $driver ?? [];
$sudahUlasan = $sudahUlasan ?? false;

$isTunai = $p['metode_pembayaran'] === 'tunai';

$rute = [
    'jemput' => $p['jemput_nama'],
    'tujuan' => $p['tujuan_nama'],
    'infoT' => angka($p['jarak_km']) . ' km',
];
?>

<?php if (in_array($st, ['mencari_driver', 'negosiasi'], true)): ?>

    <?php if ((int)($p['driver_batal'] ?? 0) > 0): ?>
        <div class="card-soft">
            <small class="muted">DRIVER MEMBATALKAN</small>

            <strong>
                Driver sebelumnya membatalkan.
                Kami sedang mencarikan driver lain untukmu.
            </strong>
        </div>
    <?php endif ?>

    <?php if (!$tawaran): ?>

        <div class="searching">
            <div class="spinner"></div>

            <h2 class="h2">
                <?= $menunggu
                    ? 'Menunggu jawaban driver'
                    : 'Mencari driver terdekat…' ?>
            </h2>

            <p class="muted">
                Tawaranmu <?= rupiah($p['tawaran_awal']) ?>
                · Rute <?= angka($p['jarak_km']) ?> km
            </p>
        </div>

    <?php else: ?>

        <?php foreach ($tawaran as $t): ?>
            <?php $dv = $t['driver'] ?? []; ?>

            <div class="offer">
                <span class="chip chip-warn">PENAWARAN MASUK</span>

                <h2 class="h2">Sepakati harga terbaik</h2>

                <p class="muted">
                    Tawaranmu <?= rupiah($p['tawaran_awal']) ?>
                    · Rute <?= angka($p['jarak_km']) ?> km
                </p>

                <div class="card">
                    <strong><?= e($dv['nama'] ?? 'Driver') ?></strong>

                    <small>
                        <?= e(bintang(
                            $dv['rating'] ?? null,
                            $dv['total'] ?? 0
                        )) ?>
                    </small>

                    <small>
                        <?= e(trim(
                            ($dv['merek_model'] ?? '') . ' · ' .
                            ($dv['plat_nomor'] ?? ''),
                            ' ·'
                        )) ?>
                    </small>

                    <?php if (!empty($t['eta'])): ?>
                        <small class="ok">
                            Estimasi jemput <?= (int)$t['eta'] ?> menit
                        </small>
                    <?php endif ?>

                    <div class="price-lg">
                        <?= rupiah($t['nominal']) ?>
                    </div>
                </div>

                <form
                    method="post"
                    action="<?= url('penumpang/penawaran/' . (int)$t['id_penawaran'] . '/terima') ?>"
                >
                    <?= csrf_field() ?>

                    <button type="submit" class="btn btn-primary btn-block">
                        Terima · <?= rupiah($t['nominal']) ?>
                    </button>
                </form>

                <a
                    class="btn btn-soft btn-block"
                    href="<?= url('penumpang/penawaran/' . (int)$t['id_penawaran'] . '/baru') ?>"
                >
                    Ajukan harga baru
                </a>

                <form
                    method="post"
                    action="<?= url('penumpang/penawaran/' . (int)$t['id_penawaran'] . '/tolak') ?>"
                >
                    <?= csrf_field() ?>

                    <button type="submit" class="btn btn-outline btn-block">
                        Tolak penawaran
                    </button>
                </form>
            </div>
        <?php endforeach ?>

    <?php endif ?>

    <?php foreach ($menunggu as $t): ?>
        <div class="card-soft">
            <small class="muted">MENUNGGU JAWABAN</small>

            <strong>
                <?= e($t['driver']['nama'] ?? 'Driver') ?>
                sedang meninjau penawaranmu
                <?= rupiah($t['nominal']) ?>
            </strong>
        </div>
    <?php endforeach ?>

    <?php partial('rute', $rute) ?>

    <form
        method="post"
        action="<?= url('penumpang/pesanan/' . (int)$p['id_pesanan'] . '/batal') ?>"
        onsubmit="return confirm('Batalkan pesanan ini?')"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Batalkan pesanan
        </button>
    </form>

<?php elseif ($st === 'diterima'): ?>

    <span class="chip chip-warn">MENUNGGU PEMBAYARAN</span>

    <h2 class="h2">Harga sudah disepakati</h2>

    <p class="muted">
        Selesaikan pembayaran agar driver dapat berangkat menjemputmu.
    </p>

    <div class="price-lg">
        <?= rupiah($p['harga_disepakati']) ?>
    </div>

    <?php partial('rute', $rute) ?>

    <form
        method="post"
        action="<?= url('penumpang/pesanan/' . (int)$p['id_pesanan'] . '/batal') ?>"
        onsubmit="return confirm('Batalkan pesanan ini? Jika pembayaran sudah masuk, pengembalian dana diproses admin.')"
    >
        <?= csrf_field() ?>

        <button type="submit" class="btn btn-outline btn-block">
            Batalkan pesanan
        </button>
    </form>

<?php elseif (in_array($st, ['menuju_jemput', 'dalam_perjalanan'], true)): ?>

    <?php $dv = $driver; ?>

    <span class="chip">
        <?= $st === 'menuju_jemput'
            ? 'DRIVER MENUJU JEMPUT'
            : 'DALAM PERJALANAN' ?>
    </span>

    <?php if ($st === 'menuju_jemput'): ?>
        <h2 class="h2">
            <?= e(nama_depan($dv['nama'] ?? 'Driver')) ?>

            <?= !empty($eta)
                ? 'tiba dalam ' . (int)$eta . ' menit'
                : 'sedang menuju lokasimu' ?>
        </h2>
    <?php else: ?>
        <h2 class="h2">Menuju <?= e($p['tujuan_nama']) ?></h2>

        <p class="muted">
            Estimasi <?= (int)$p['estimasi_menit'] ?>
            menit dari titik jemput
        </p>
    <?php endif ?>

    <p class="ok">
        <strong>
            Harga disepakati · <?= rupiah($p['harga_disepakati']) ?>
        </strong>

        · <?= $isTunai ? 'Tunai' : 'Non-tunai' ?>
    </p>

    <div class="card card-row">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M5 16l1.6-5.2A2 2 0 0 1 8.5 9.4h7a2 2 0 0 1 1.9 1.4L19 16"/>
            <rect x="3" y="16" width="18" height="4" rx="1.5"/>
        </svg>

        <div>
            <strong>
                <?= e($dv['nama'] ?? 'Driver') ?>

                <span class="ok">
                    ★ <?= isset($dv['rating'])
                        ? angka($dv['rating'])
                        : 'Baru' ?>
                </span>
            </strong>

            <small>
                <?= e(trim(
                    ($p['merek_model'] ?? '') . ' · ' .
                    ($p['warna'] ?? ''),
                    ' ·'
                )) ?>
            </small>
        </div>

        <strong class="plat">
            <?= e($p['plat_nomor'] ?? '') ?>
        </strong>
    </div>

    <?php partial('rute', $rute) ?>

    <p id="statusPelacakan" class="card-soft small" role="status">
        Menunggu lokasi terbaru dari driver…
    </p>

    <script>
    window.addEventListener('load', function () {
        var ak = window.AK;
        var info = document.getElementById('statusPelacakan');

        if (!ak || !ak.map || typeof ak.pin !== 'function') {
            if (info) {
                info.textContent =
                    'Peta belum tersedia. Muat ulang halaman untuk mencoba lagi.';
            }
            return;
        }

        var urlPosisi = <?= json_encode(
            url(
                'api/pesanan/' .
                (int)$p['id_pesanan'] .
                '/posisi-driver'
            ),
            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT
        ) ?>;

        var statusAwal = <?= json_encode($st) ?>;
        var animasi = 0;
        var timer = 0;
        var selesai = false;
        var permintaan = null;

        function pesan(teks) {
            if (info) {
                info.textContent = teks;
            }
        }

        function perbaruiRute(posisi, status) {
            if (typeof ak.perbaruiRuteDriver !== 'function') {
                return;
            }

            try {
                Promise.resolve(
                    ak.perbaruiRuteDriver(posisi, status)
                ).catch(function () {
                    // Pembaruan marker tetap berjalan jika rute gagal.
                });
            } catch (_) {
                // Kesalahan fungsi rute tidak menghentikan pelacakan.
            }
        }

        function hapusPin() {
            cancelAnimationFrame(animasi);

            if (ak.driverPin) {
                ak.map.removeLayer(ak.driverPin);
                ak.driverPin = null;
            }
        }

        function geser(ll) {
            cancelAnimationFrame(animasi);

            if (!ak.driverPin) {
                ak.driverPin = ak.pin(ll, 'pin-driver');
                return;
            }

            ak.driverPin.setOpacity(1);

            if (
                window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches
            ) {
                ak.driverPin.setLatLng(ll);
                return;
            }

            var pin = ak.driverPin;
            var awal = pin.getLatLng();
            var mulai = performance.now();

            function langkah(now) {
                if (selesai || ak.driverPin !== pin) {
                    return;
                }

                var t = Math.min((now - mulai) / 900, 1);

                pin.setLatLng([
                    awal.lat + (ll[0] - awal.lat) * t,
                    awal.lng + (ll[1] - awal.lng) * t
                ]);

                if (t < 1) {
                    animasi = requestAnimationFrame(langkah);
                }
            }

            animasi = requestAnimationFrame(langkah);
        }

        if (ak.driverPin) {
            ak.driverPin.setOpacity(0.4);
        }

        async function perbarui() {
            if (selesai) {
                return;
            }

            if (document.hidden) {
                timer = setTimeout(perbarui, 3000);
                return;
            }

            var abort = new AbortController();
            permintaan = abort;

            var batas = setTimeout(function () {
                abort.abort();
            }, 8000);

            try {
                var res = await fetch(urlPosisi, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json'
                    },
                    signal: abort.signal
                });

                if (!res.ok || res.redirected) {
                    throw new Error('Gagal mengambil posisi');
                }

                var d = await res.json();

                if (!d || typeof d.status !== 'string') {
                    throw new Error('Respons tidak valid');
                }

                if (selesai) {
                    return;
                }

                if (
                    ![
                        'menuju_jemput',
                        'dalam_perjalanan'
                    ].includes(d.status)
                ) {
                    selesai = true;
                    hapusPin();
                    perbaruiRute(null, d.status);

                    pesan('Status pesanan berubah. Memuat informasi terbaru…');

                    window.location.reload();
                    return;
                }

                if (
                    d.lat == null ||
                    d.lng == null ||
                    d.usia_detik == null ||
                    d.lat === '' ||
                    d.lng === '' ||
                    d.usia_detik === ''
                ) {
                    hapusPin();
                    perbaruiRute(null, d.status);
                    pesan('Menunggu lokasi terbaru dari driver.');
                    return;
                }

                var lat = Number(d.lat);
                var lng = Number(d.lng);
                var usia = Number(d.usia_detik);

                if (
                    !Number.isFinite(lat) ||
                    !Number.isFinite(lng) ||
                    !Number.isFinite(usia) ||
                    Math.abs(lat) > 90 ||
                    Math.abs(lng) > 180 ||
                    usia < 0
                ) {
                    throw new Error('Posisi tidak valid');
                }

                if (usia > 30) {
                    cancelAnimationFrame(animasi);

                    if (ak.driverPin) {
                        ak.driverPin.setOpacity(0.4);
                    }

                    perbaruiRute(null, d.status);

                    pesan(
                        'Lokasi belum diperbarui. ' +
                        'Marker menunjukkan posisi terakhir.'
                    );

                    return;
                }

                geser([lat, lng]);

                perbaruiRute({
                    lat: lat,
                    lng: lng
                }, d.status);

                pesan('Lokasi driver diperbarui otomatis.');

                if (d.status !== statusAwal) {
                    selesai = true;
                    window.location.reload();
                }
            } catch (_) {
                if (selesai) {
                    return;
                }

                cancelAnimationFrame(animasi);

                if (ak.driverPin) {
                    ak.driverPin.setOpacity(0.4);
                }

                perbaruiRute(null, statusAwal);

                pesan(
                    'Belum dapat memperbarui lokasi. ' +
                    'Posisi terakhir belum terkonfirmasi.'
                );
            } finally {
                clearTimeout(batas);
                permintaan = null;

                if (!selesai) {
                    timer = setTimeout(perbarui, 3000);
                }
            }
        }

        window.addEventListener('pagehide', function () {
            selesai = true;

            clearTimeout(timer);
            cancelAnimationFrame(animasi);

            if (permintaan) {
                permintaan.abort();
            }
        }, {once: true});

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        perbarui();
    });
    </script>

    <?php
    partial('aksi_hubungi', [
        'idPesanan' => $p['id_pesanan'],
        'telp' => $p['telp_driver'] ?? '',
    ]);
    ?>

    <?php if ($st === 'menuju_jemput'): ?>
        <form
            method="post"
            action="<?= url('penumpang/pesanan/' . (int)$p['id_pesanan'] . '/batal') ?>"
            onsubmit="return confirm('Batalkan perjalanan ini? Jika pembayaran sudah masuk, pengembalian dana diproses admin.')"
        >
            <?= csrf_field() ?>

            <button type="submit" class="btn btn-outline btn-block">
                Batalkan perjalanan
            </button>
        </form>
    <?php endif ?>

<?php elseif ($st === 'selesai'): ?>

    <span class="chip">SELESAI</span>

    <h2 class="h2">Perjalanan selesai</h2>

    <p class="muted">
        <?= e(tanggal($p['selesai_pada'])) ?>
        · <?= $isTunai ? 'Tunai' : 'Non-tunai' ?>
    </p>

    <div class="price-lg">
        <?= rupiah($p['harga_disepakati']) ?>
    </div>

    <?php partial('rute', $rute) ?>

    <?php if (!$sudahUlasan): ?>
        <form
            method="post"
            action="<?= url('penumpang/pesanan/' . (int)$p['id_pesanan'] . '/ulasan') ?>"
            class="stack card-soft"
        >
            <?= csrf_field() ?>

            <strong>
                Beri nilai untuk <?= e($driver['nama'] ?? 'driver') ?>
            </strong>

            <div class="stars">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input
                        type="radio"
                        id="penumpang-skor-<?= $i ?>"
                        name="skor"
                        value="<?= $i ?>"
                        <?= $i === 5 ? 'checked' : '' ?>
                        required
                    >
                    <label for="penumpang-skor-<?= $i ?>">★</label>
                <?php endfor ?>
            </div>

            <input
                class="input"
                name="komentar"
                maxlength="255"
                placeholder="Komentar (opsional)"
            >

            <button type="submit" class="btn btn-primary btn-block">
                Kirim penilaian
            </button>
        </form>
    <?php endif ?>

    <a class="btn btn-soft btn-block" href="<?= url('penumpang/pesan') ?>">
        Pesan perjalanan lagi
    </a>

<?php elseif ($st === 'dibatalkan'): ?>

    <span class="chip chip-bad">DIBATALKAN</span>

    <h2 class="h2">Pesanan dibatalkan</h2>

    <p class="muted">
        <?= e(($p['alasan_batal'] ?? '') ?: 'Pesanan tidak dilanjutkan.') ?>
    </p>

    <?php partial('rute', $rute) ?>

    <a class="btn btn-primary btn-block" href="<?= url('penumpang/pesan') ?>">
        Pesan lagi
    </a>

<?php else: ?>

    <div class="card-soft">
        <strong>Status pesanan belum dapat ditampilkan.</strong>
        <p class="muted">Muat ulang halaman atau kembali ke beranda.</p>
    </div>

    <a class="btn btn-outline btn-block" href="<?= url('penumpang') ?>">
        Kembali ke beranda
    </a>

<?php endif ?>

<?php
if (
    !$isTunai &&
    !in_array(
        $st,
        ['mencari_driver', 'negosiasi', 'selesai'],
        true
    )
) {
    partial('status_pembayaran', [
        'p' => $p,
        'isPenumpang' => true,
    ]);
}
?>
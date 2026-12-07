<?php $st = $p['status'];
$rute = ['jemput' => $p['jemput_nama'], 'tujuan' => $p['tujuan_nama'], 'infoT' => angka($p['jarak_km']) . ' km']; ?>

<?php if (in_array($st, ['mencari_driver', 'negosiasi'], true)): ?>

    <?php if ((int)($p['driver_batal'] ?? 0) > 0): ?>
        <div class="card-soft"><small class="muted">DRIVER MEMBATALKAN</small>
            <strong>Driver sebelumnya membatalkan. Kami sedang mencarikan driver lain untukmu.</strong></div>
    <?php endif ?>

    <?php if (!$tawaran): ?>
        <div class="searching">
            <div class="spinner"></div>
            <h2 class="h2">Mencari driver terdekat…</h2>
            <p class="muted">Tawaranmu <?= rupiah($p['tawaran_awal']) ?> · Rute <?= angka($p['jarak_km']) ?> km</p>
        </div>
    <?php else: ?>
        <?php foreach ($tawaran as $t): $dv = $t['driver']; ?>
            <div class="offer">
                <span class="chip chip-warn">PENAWARAN MASUK</span>
                <h2 class="h2">Sepakati harga terbaik</h2>
                <p class="muted">Tawaranmu <?= rupiah($p['tawaran_awal']) ?> · Rute <?= angka($p['jarak_km']) ?> km</p>
                <div class="card">
                    <strong><?= e($dv['nama']) ?></strong>
                    <small><?= e(bintang($dv['rating'], $dv['total'])) ?></small>
                    <small><?= e(trim(($dv['merek_model'] ?? '') . ' · ' . ($dv['plat_nomor'] ?? ''), ' ·')) ?></small>
                    <?php if ($t['eta']): ?><small class="ok">Tiba <?= (int)$t['eta'] ?> menit</small><?php endif ?>
                    <div class="price-lg"><?= rupiah($t['nominal']) ?></div>
                </div>
                <form method="post" action="<?= url('penumpang/penawaran/' . $t['id_penawaran'] . '/terima') ?>"><?= csrf_field() ?>
                    <button class="btn btn-primary btn-block">Terima · <?= rupiah($t['nominal']) ?></button>
                </form>
                <a class="btn btn-soft btn-block" href="<?= url('penumpang/penawaran/' . $t['id_penawaran'] . '/baru') ?>">Ajukan harga baru</a>
                <form method="post" action="<?= url('penumpang/penawaran/' . $t['id_penawaran'] . '/tolak') ?>"><?= csrf_field() ?>
                    <button class="btn btn-outline btn-block">Tolak penawaran</button>
                </form>
            </div>
        <?php endforeach ?>
    <?php endif ?>

    <?php foreach ($menunggu as $t): ?>
        <div class="card-soft"><small class="muted">MENUNGGU JAWABAN</small>
            <strong><?= e($t['driver']['nama']) ?> sedang meninjau penawaranmu <?= rupiah($t['nominal']) ?></strong>
        </div>
    <?php endforeach ?>

    <?php partial('rute', $rute) ?>
    <form method="post" action="<?= url('penumpang/pesanan/' . $p['id_pesanan'] . '/batal') ?>"
        onsubmit="return confirm('Batalkan pesanan ini?')"><?= csrf_field() ?>
        <button class="btn btn-outline btn-block">Batalkan pesanan</button>
    </form>

<?php elseif (in_array($st, ['menuju_jemput', 'dalam_perjalanan'], true)): $dv = $driver; ?>

    <span class="chip"><?= $st === 'menuju_jemput' ? 'DRIVER MENUJU JEMPUT' : 'DALAM PERJALANAN' ?></span>
    <?php if ($st === 'menuju_jemput'): ?>
        <h2 class="h2"><?= e(nama_depan($dv['nama'])) ?> <?= !empty($eta) ? 'tiba dalam ' . (int)$eta . ' menit' : 'sedang menuju lokasimu' ?></h2>
    <?php else: ?>
        <h2 class="h2">Menuju <?= e($p['tujuan_nama']) ?></h2>
        <p class="muted">Estimasi <?= (int)$p['estimasi_menit'] ?> menit dari titik jemput</p>
    <?php endif ?>
    <p class="ok"><strong>Harga disepakati · <?= rupiah($p['harga_disepakati']) ?></strong> · <?= $p['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></p>
    <div class="card card-row">
        <svg viewBox="0 0 24 24">
            <path d="M5 16l1.6-5.2A2 2 0 0 1 8.5 9.4h7a2 2 0 0 1 1.9 1.4L19 16" />
            <rect x="3" y="16" width="18" height="4" rx="1.5" />
        </svg>
        <div><strong><?= e($dv['nama']) ?> <span class="ok">★ <?= $dv['rating'] !== null ? angka($dv['rating']) : 'Baru' ?></span></strong>
            <small><?= e(($p['merek_model'] ?? '') . ' · ' . ($p['warna'] ?? '')) ?></small>
        </div>
        <strong class="plat"><?= e($p['plat_nomor'] ?? '') ?></strong>
    </div>
    <?php partial('rute', $rute) ?>
    <p
    id="statusPelacakan"
    class="card-soft small"
    role="status"
>
    Menunggu lokasi terbaru dari driver…
</p>

<script>
window.addEventListener('load', function () {
    if (!window.AK) return;

    var urlPosisi = <?= json_encode(
        url(
            'api/pesanan/' .
            (int)$p['id_pesanan'] .
            '/posisi-driver'
        )
    ) ?>;

    var info = document.getElementById('statusPelacakan');
    var animasi;
    var selesai = false;

    // Lokasi awal belum dikonfirmasi oleh pemeriksaan terbaru.
    if (AK.driverPin) {
        AK.driverPin.setOpacity(0.4);
    }

    function pesan(teks) {
        if (info && info.textContent !== teks) {
            info.textContent = teks;
        }
    }

    function geser(ll) {
        cancelAnimationFrame(animasi);

        if (!AK.driverPin) {
            AK.driverPin = AK.pin(ll, 'pin-driver');
            AK.map.panTo(ll);
            return;
        }

        AK.driverPin.setOpacity(1);

        if (
            matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches
        ) {
            AK.driverPin.setLatLng(ll);
            return;
        }

        var awal = AK.driverPin.getLatLng();
        var mulai = performance.now();

        function langkah(now) {
            var t = Math.min((now - mulai) / 900, 1);

            AK.driverPin.setLatLng([
                awal.lat + (ll[0] - awal.lat) * t,
                awal.lng + (ll[1] - awal.lng) * t
            ]);

            if (t < 1) {
                animasi = requestAnimationFrame(langkah);
            }
        }

        animasi = requestAnimationFrame(langkah);
    }

    async function perbarui() {
    if (selesai) return;

    if (document.hidden) {
        setTimeout(perbarui, 3000);
        return;
    }

    var abort = new AbortController();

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

        // 1. Hentikan rute ketika perjalanan sudah berakhir.
        if (
            ![
                'menuju_jemput',
                'dalam_perjalanan'
            ].includes(d.status)
        ) {
            AK.perbaruiRuteDriver(null, d.status);

            selesai = true;
            cancelAnimationFrame(animasi);

            if (AK.driverPin) {
                AK.map.removeLayer(AK.driverPin);
                AK.driverPin = null;
            }

            pesan('Pelacakan perjalanan sudah berakhir.');
            return;
        }

        // 2. Hapus rute ketika lokasi belum tersedia.
        if (
            d.lat === null ||
            d.lng === null ||
            d.usia_detik === null
        ) {
            AK.perbaruiRuteDriver(null, d.status);

            cancelAnimationFrame(animasi);

            if (AK.driverPin) {
                AK.map.removeLayer(AK.driverPin);
                AK.driverPin = null;
            }

            pesan('Menunggu lokasi terbaru dari driver.');
            return;
        }

        // 3. Hapus rute ketika lokasi sudah terlalu lama.
        if (d.usia_detik > 30) {
            AK.perbaruiRuteDriver(null, d.status);

            cancelAnimationFrame(animasi);

            if (AK.driverPin) {
                AK.driverPin.setOpacity(0.4);
            }

            pesan(
                'Lokasi driver belum diperbarui. Marker menunjukkan posisi terakhir.'
            );
            return;
        }

        var lat = Number(d.lat);
        var lng = Number(d.lng);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lng)
        ) {
            throw new Error('Posisi tidak valid');
        }

        // Perbarui posisi marker.
        geser([lat, lng]);

        // Hitung ulang rute dari posisi driver terbaru.
        AK.perbaruiRuteDriver({
            lat: lat,
            lng: lng
        }, d.status);

        pesan('Lokasi driver diperbarui otomatis.');
    } catch (_) {
        cancelAnimationFrame(animasi);

        if (AK.driverPin) {
            AK.driverPin.setOpacity(0.4);
        }

        pesan(
            'Belum dapat memperbarui lokasi. Menampilkan posisi terakhir.'
        );
    } finally {
        clearTimeout(batas);

        if (!selesai) {
            setTimeout(perbarui, 3000);
        }
    }
}

    perbarui();
});
</script>
    <?php partial('aksi_hubungi', ['idPesanan' => $p['id_pesanan'], 'telp' => $p['telp_driver']]) ?>
    <?php if ($st === 'menuju_jemput'): ?>
        <form method="post" action="<?= url('penumpang/pesanan/' . $p['id_pesanan'] . '/batal') ?>"
            onsubmit="return confirm('Batalkan perjalanan ini?')"><?= csrf_field() ?>
            <button class="btn btn-outline btn-block">Batalkan perjalanan</button>
        </form>
    <?php endif ?>

<?php elseif ($st === 'selesai'): ?>

    <span class="chip">SELESAI</span>
    <h2 class="h2">Perjalanan selesai</h2>
    <p class="muted"><?= e(tanggal($p['selesai_pada'])) ?> · <?= $p['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Non-tunai' ?></p>
    <div class="price-lg"><?= rupiah($p['harga_disepakati']) ?></div>
    <?php partial('rute', $rute) ?>
    <?php if (!$sudahUlasan): ?>
        <form method="post" action="<?= url('penumpang/pesanan/' . $p['id_pesanan'] . '/ulasan') ?>" class="stack card-soft"><?= csrf_field() ?>
            <strong>Beri nilai untuk <?= e($driver['nama'] ?? 'driver') ?></strong>
            <div class="stars"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= $i ?>" name="skor" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="s<?= $i ?>">★</label><?php endfor ?></div>
            <input class="input" name="komentar" maxlength="255" placeholder="Komentar (opsional)">
            <button class="btn btn-primary btn-block">Kirim penilaian</button>
        </form>
    <?php endif ?>
    <a class="btn btn-soft btn-block" href="<?= url('penumpang/pesan') ?>">Pesan perjalanan lagi</a>

<?php else: ?>

    <span class="chip chip-bad">DIBATALKAN</span>
    <h2 class="h2">Pesanan dibatalkan</h2>
    <p class="muted"><?= e($p['alasan_batal'] ?: 'Pesanan tidak dilanjutkan.') ?> · Tidak dikenakan biaya</p>
    <?php partial('rute', $rute) ?>
    <a class="btn btn-primary btn-block" href="<?= url('penumpang/pesan') ?>">Pesan lagi</a>

<?php endif ?>

<?php if (
    $p['status'] === 'selesai' &&
    $p['metode_pembayaran'] === 'non_tunai'
): ?>
    <?php
    $stmt = Database::pdo()->prepare(
        "SELECT status, jumlah
         FROM pembayaran
         WHERE id_pesanan = ?"
    );

    $stmt->execute([(int)$p['id_pesanan']]);
    $bayar = $stmt->fetch();
    ?>

    <div class="card stack">
        <h3 class="h3">Pembayaran perjalanan</h3>

        <strong class="price-lg">
            <?= rupiah($p['harga_disepakati']) ?>
        </strong>

        <?php if (
            $bayar &&
            $bayar['status'] === 'berhasil'
        ): ?>
            <span class="chip">Pembayaran lunas</span>

            <p class="muted">
                Pembayaran sudah diverifikasi.
                Terima kasih sudah menggunakan ANTARKU.
            </p>
        <?php elseif ($bayar): ?>
            <p class="muted">
                Selesaikan pembayaran melalui Midtrans.
                Setelah membayar, kembali ke halaman ini
                dan klik Periksa pembayaran.
            </p>

            <form
                method="post"
                action="<?= url(
                    'penumpang/pesanan/' .
                    (int)$p['id_pesanan'] .
                    '/bayar'
                ) ?>"
            >
                <?= csrf_field() ?>

                <button class="btn btn-primary btn-block">
                    Bayar online
                </button>
            </form>

            <form
                method="post"
                action="<?= url(
                    'penumpang/pesanan/' .
                    (int)$p['id_pesanan'] .
                    '/cek-pembayaran'
                ) ?>"
            >
                <?= csrf_field() ?>

                <button class="btn btn-outline btn-block">
                    Periksa pembayaran
                </button>
            </form>
        <?php else: ?>
            <p class="muted">
                Data pembayaran belum tersedia.
            </p>
        <?php endif ?>
    </div>
<?php endif ?>
/* Halaman pemesanan: pilih jemput/tujuan (cari atau ketuk peta), rute, dan rekomendasi tarif */
(function () {
    if (!window.AK) { return; }
    var AK = window.AK, map = AK.map, svc = AK.cfg.layanan;
    var form = document.getElementById('formPesan');
    var $ = function (id) { return document.getElementById(id); };
    var state = {
        jemput: null,
        tujuan: null,
        aktif: 'jemput',
        pin: {},
        ruteSiap: false,
        menghitung: false,
        versiRute: 0
    };
    var NOM = 'https://nominatim.openstreetmap.org/';

    function tawaranNilai() { return parseInt(($('tawaran').value || '').replace(/\D/g, ''), 10) || 0; }
    function perbaruiTombol() {
        var nominal = tawaranNilai();
        var minimum = Number(form.dataset.minTawaran) || 5000;

        var siap =
            state.jemput &&
            state.tujuan &&
            state.ruteSiap;

        var ok =
            siap &&
            nominal >= minimum &&
            nominal <= 10000000;

        var b = $('btnCari');

        b.disabled = !ok;

        b.textContent = state.menghitung
            ? 'Menghitung tarif…'
            : 'Cari driver' + (
                siap && nominal
                    ? ' · ' + AK.rp(nominal)
                    : ''
            );
    }
    function singkat(nama) { return nama.split(',').slice(0, 2).join(',').trim(); }

    function setTitik(jenis, lat, lng, nama) {
        state[jenis] = { lat: lat, lng: lng };
        $(jenis + '_lat').value = lat.toFixed(6); $(jenis + '_lng').value = lng.toFixed(6);
        $(jenis + '_nama').value = nama;
        if (state.pin[jenis]) { map.removeLayer(state.pin[jenis]); }
        state.pin[jenis] = AK.pin([lat, lng], jenis === 'jemput' ? 'pin-jemput' : 'pin-tujuan');
        if (jenis === 'jemput' && !state.tujuan) { state.aktif = 'tujuan'; }
        hitung();
    }
    async function hitung() {
        var versi = ++state.versiRute;

        state.ruteSiap = false;
        state.menghitung = false;

        // Hapus nominal dan informasi dari rute sebelumnya.
        $('tawaran').value = '';
        $('jarak_km').value = '';
        $('estimasi_menit').value = '';

        $('rekom').textContent = 'Pilih lokasi jemput dan tujuan.';
        $('ringkas').textContent = '4 penumpang';

        if (!(state.jemput && state.tujuan)) {
            var titik = state.jemput || state.tujuan;

            if (titik) {
                map.setView([titik.lat, titik.lng], 15);
            }

            perbaruiTombol();
            return;
        }

        state.menghitung = true;

        $('rekom').textContent =
            'Menghitung rekomendasi tarif…';

        perbaruiTombol();

        try {
            var r = await AK.gambarRute(
                state.jemput,
                state.tujuan
            );

            // Abaikan hasil lama jika lokasi sudah berubah lagi.
            if (versi !== state.versiRute) {
                return;
            }

            var km = Number(r.km);
            var menit = Number(r.menit);

            var dasar = Number(svc.dasar);
            var tarifMin = Number(svc.min);
            var tarifMaks = Number(svc.maks);

            var minimum =
                Number(form.dataset.minTawaran) || 5000;

            if (
                ![
                    km,
                    menit,
                    dasar,
                    tarifMin,
                    tarifMaks
                ].every(Number.isFinite) ||
                km <= 0 ||
                menit < 0 ||
                dasar < 0 ||
                tarifMin < 0 ||
                tarifMaks < tarifMin
            ) {
                throw new Error('Data rute atau tarif tidak valid');
            }

            var lo = Math.max(
                minimum,
                Math.round(
                    (dasar + km * tarifMin) / 1000
                ) * 1000
            );

            var hi = Math.max(
                lo,
                Math.round(
                    (dasar + km * tarifMaks) / 1000
                ) * 1000
            );

            if (
                km > 500 ||
                lo > 10000000 ||
                hi > 10000000
            ) {
                throw new Error(
                    'Rute atau tarif melebihi batas layanan'
                );
            }

            var estimasi = Math.max(
                1,
                Math.round(menit)
            );

            $('jarak_km').value = km.toFixed(1);
            $('estimasi_menit').value = estimasi;

            $('ringkas').textContent =
                '4 penumpang · ' +
                km.toFixed(1).replace('.', ',') +
                ' km · ±' +
                estimasi +
                ' mnt';

            $('rekom').textContent =
                'Rekomendasi ' +
                AK.rp(lo) +
                '–' +
                AK.rp(hi);

            // Selalu isi tawaran dengan rekomendasi rute terbaru.
            $('tawaran').value =
                lo.toLocaleString('id-ID');

            state.ruteSiap = true;
        } catch (_) {
            if (versi !== state.versiRute) {
                return;
            }

            $('rekom').textContent =
                'Tarif belum dapat dihitung. ' +
                'Pilih ulang lokasi untuk mencoba lagi.';
        } finally {
            if (versi === state.versiRute) {
                state.menghitung = false;
                perbaruiTombol();
            }
        }
    }

    function balik(lat, lng) {
        return fetch(NOM + 'reverse?format=jsonv2&zoom=17&lat=' + lat + '&lon=' + lng).then(function (r) { return r.json(); })
            .then(function (j) { return j.display_name ? singkat(j.display_name) : 'Titik di peta'; }).catch(function () { return 'Titik di peta'; });
    }

    // Klik peta mengisi kolom yang sedang aktif
    map.on('click', function (e) {
        var jenis = state.aktif;
        balik(e.latlng.lat, e.latlng.lng).then(function (nama) { setTitik(jenis, e.latlng.lat, e.latlng.lng, nama); });
    });

    // Autocomplete Nominatim (OpenStreetMap)
    ['jemput', 'tujuan'].forEach(function (jenis) {
        var input = $(jenis + '_nama'), list = input.parentNode.querySelector('.ac-list'), timer;
        input.addEventListener('focus', function () { state.aktif = jenis; });
        input.addEventListener('input', function () {
            state[jenis] = null; $(jenis + '_lat').value = ''; $(jenis + '_lng').value = '';
            if (state.pin[jenis]) {
                map.removeLayer(state.pin[jenis]);
                state.pin[jenis] = null;
            }

            hitung();
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 3) { list.hidden = true; return; }
            timer = setTimeout(function () {
                var b = map.getBounds();
                var vb = [b.getWest(), b.getNorth(), b.getEast(), b.getSouth()].join(',');
                fetch(NOM + 'search?format=jsonv2&limit=5&countrycodes=id&viewbox=' + vb + '&q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); }).then(function (hasil) {
                        list.innerHTML = '';
                        if (!hasil.length) { list.innerHTML = '<li class="kosong">Tidak ditemukan. Coba ketuk peta.</li>'; }
                        hasil.forEach(function (h) {
                            var li = document.createElement('li'); li.textContent = h.display_name;
                            li.addEventListener('mousedown', function (ev) {
                                ev.preventDefault(); list.hidden = true;
                                setTitik(jenis, parseFloat(h.lat), parseFloat(h.lon), singkat(h.display_name));
                            });
                            list.appendChild(li);
                        });
                        list.hidden = false;
                    }).catch(function () { list.hidden = true; });
            }, 500);
        });
        input.addEventListener('blur', function () { setTimeout(function () { list.hidden = true; }, 150); });
    });

    $('btnLokasiku').addEventListener('click', function () {
        if (!navigator.geolocation) { alert('Peramban tidak mendukung lokasi.'); return; }
        navigator.geolocation.getCurrentPosition(function (p) {
            balik(p.coords.latitude, p.coords.longitude).then(function (nama) { setTitik('jemput', p.coords.latitude, p.coords.longitude, nama); });
        }, function () { alert('Lokasi tidak dapat diakses. Izinkan akses lokasi atau ketuk peta.'); }, { timeout: 8000 });
    });

    $('tawaran').addEventListener('input', perbaruiTombol);
    form.addEventListener('submit', function (e) {
        var minimum =
            Number(form.dataset.minTawaran) || 5000;

        var nominal = tawaranNilai();

        if (
            !state.jemput ||
            !state.tujuan ||
            !state.ruteSiap ||
            state.menghitung
        ) {
            e.preventDefault();

            alert(
                'Pilih lokasi jemput dan tujuan dari daftar saran ' +
                'atau peta, lalu tunggu perhitungan tarif selesai.'
            );

            return;
        }

        if (
            nominal < minimum ||
            nominal > 10000000
        ) {
            e.preventDefault();

            alert(
                'Tawaran minimal ' +
                AK.rp(minimum) +
                ' dan maksimal Rp10.000.000.'
            );
        }
    });

    if (AK.cfg.prefillTujuan) { var t = AK.cfg.prefillTujuan; setTitik('tujuan', t.lat, t.lng, t.nama); state.aktif = 'jemput'; }
    perbaruiTombol();
})();

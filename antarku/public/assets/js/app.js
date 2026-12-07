/* Perilaku umum: format rupiah, polling status, status online driver */
(function () {
    var token = (document.querySelector('meta[name=csrf-token]') || {}).content || '';

    // Kolom nominal: tampil 35.000, dikirim sebagai angka
    document.querySelectorAll('.money input').forEach(function (i) {
        var fmt = function () {
            var d = i.value.replace(/\D/g, '');
            i.value = d ? Number(d).toLocaleString('id-ID') : '';
            var t = i.dataset.labelTarget && document.querySelector(i.dataset.labelTarget);
            if (t) { t.textContent = t.dataset.label + (d ? ' · Rp' + i.value : ''); }
        };
        i.addEventListener('input', fmt); fmt();
    });

    // Polling: muat ulang halaman bila status pesanan berubah
    var poll = document.getElementById('poll');
    if (poll) {
        setInterval(function () {
            if (document.hidden) { return; }
            var a = document.activeElement;
            if (a && a.tagName === 'INPUT' && a.value) { return; }
            fetch(poll.dataset.url, { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) { if (j && j.sig && j.sig !== poll.dataset.sig) { location.reload(); } })
                .catch(function () { });
        }, 4000);
    }

    // Saat driver mulai online, kirim lokasi awal bersama formulir
    document.querySelectorAll('.form-status').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            var online = f.elements.online.value === '1';
            if (!online || !navigator.geolocation || f.dataset.siap) { return; }
            e.preventDefault();
            var kirim = function (lat, lng) { f.elements.lat.value = lat; f.elements.lng.value = lng; f.dataset.siap = 1; f.submit(); };
            navigator.geolocation.getCurrentPosition(
                function (p) { kirim(p.coords.latitude, p.coords.longitude); },
                function () { f.dataset.siap = 1; f.submit(); }, { timeout: 6000 });
        });
    });

    // Selama online, perbarui posisi driver tiap 20 detik
    // Pantau GPS dan kirim posisi terbaru selama driver online.
    var b = document.body;

    if (b.dataset.driverOnline === '1' && b.dataset.posisiUrl) {
        var tempatGPS = document.querySelector('.sheet, .page');
        var infoGPS = document.createElement('p');

        infoGPS.className = 'card-soft small';
        infoGPS.setAttribute('role', 'status');

        if (tempatGPS) {
            tempatGPS.prepend(infoGPS);
        }

        var pesanGPS = function (pesan) {
            if (infoGPS.textContent !== pesan) {
                infoGPS.textContent = pesan;
            }
        };

        if (!window.isSecureContext || !navigator.geolocation) {
            pesanGPS(
                'Lokasi membutuhkan HTTPS atau localhost dan izin akses lokasi.'
            );
        } else {
            var terbaru = null;
            var terkirim = 0;
            var sibukGPS = false;
            var terakhirCoba = 0;
            var berhentiGPS = false;

            var kirimGPS = async function () {
                if (berhentiGPS || sibukGPS || !terbaru) return;

                if (Date.now() - terbaru.timestamp > 15000) {
                    pesanGPS(
                        'Menunggu pembaruan GPS. Posisi terakhir mungkin sudah lama.'
                    );
                    return;
                }

                if (
                    terbaru.timestamp === terkirim ||
                    Date.now() - terakhirCoba < 5000
                ) {
                    return;
                }

                var titik = terbaru;

                sibukGPS = true;
                terakhirCoba = Date.now();

                var controllerGPS = new AbortController();

                var batasGPS = setTimeout(function () {
                    controllerGPS.abort();
                }, 8000);

                try {
                    var fd = new FormData();

                    fd.append('lat', titik.coords.latitude);
                    fd.append('lng', titik.coords.longitude);

                    var r = await fetch(b.dataset.posisiUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-Token': token,
                            'Accept': 'application/json'
                        },
                        body: fd,
                        signal: controllerGPS.signal
                    });

                    if (!r.ok || r.redirected) {
                        throw new Error('Gagal mengirim lokasi');
                    }

                    var j = await r.json();

                    if (!j.ok) {
                        throw new Error('Lokasi tidak tersimpan');
                    }

                    terkirim = titik.timestamp;

                    pesanGPS(
                        'Lokasi aktif. Posisi dibagikan ke penumpang pesananmu.'
                    );
                } catch (_) {
                    pesanGPS(
                        'Lokasi belum terkirim. Periksa koneksi dan status online.'
                    );
                } finally {
                    clearTimeout(batasGPS);
                    sibukGPS = false;
                }
            };

            pesanGPS('Menunggu izin dan posisi GPS…');

            navigator.geolocation.watchPosition(
                function (p) {
                    if (p.coords.accuracy > 200) {
                        pesanGPS(
                            'Lokasi belum cukup akurat. Aktifkan GPS perangkat.'
                        );
                        return;
                    }

                    terbaru = p;

                    // Perbarui marker pada peta driver juga.
                    if (window.AK) {
                        var ll = [
                            p.coords.latitude,
                            p.coords.longitude
                        ];

                        if (AK.driverPin) {
                            AK.driverPin.setLatLng(ll);
                        } else {
                            AK.driverPin = AK.pin(ll, 'pin-driver');
                            AK.driverPin.bindTooltip('Posisi driver');
                        }
                        if (
                            AK.perbaruiRuteDriver &&
                            [
                                'menuju_jemput',
                                'dalam_perjalanan'
                            ].includes(AK.cfg.status)
                        ) {
                            AK.perbaruiRuteDriver({
                                lat: p.coords.latitude,
                                lng: p.coords.longitude
                            }, AK.cfg.status);
                        }

                        // Sesuaikan tampilan jika posisi driver berada di luar layar.
                        if (!AK.map.getBounds().contains(ll)) {
                            var titikTerlihat = [ll];

                            if (AK.cfg.jemput) {
                                titikTerlihat.push([
                                    AK.cfg.jemput.lat,
                                    AK.cfg.jemput.lng
                                ]);
                            }

                            if (AK.cfg.tujuan) {
                                titikTerlihat.push([
                                    AK.cfg.tujuan.lat,
                                    AK.cfg.tujuan.lng
                                ]);
                            }

                            AK.map.fitBounds(titikTerlihat, {
                                padding: [40, 40],
                                maxZoom: 16
                            });
                        }
                    }

                    kirimGPS();
                },
                function (e) {
                    terbaru = null;

                    pesanGPS(
                        e.code === 1
                            ? 'Izin lokasi ditolak. Izinkan akses lokasi lewat pengaturan browser.'
                            : 'GPS belum tersedia. Periksa lokasi perangkat.'
                    );

                    if (e.code === 1) {
                        berhentiGPS = true;
                    }
                },
                {
                    enableHighAccuracy: true,
                    maximumAge: 0,
                    timeout: 15000
                }
            );

            setInterval(kirimGPS, 5000);
        }
    }

    // Heartbeat aktivitas pengguna: menjaga status online tetap terbarui selama tab aktif
    var hbUrl = document.body.dataset.heartbeatUrl;
    if (hbUrl && token) {
        var kirimHeartbeat = function () {
            if (document.hidden) { return; }
            fetch(hbUrl, { method: 'POST', headers: { 'X-CSRF-Token': token }, credentials: 'same-origin' })
                .then(function (r) { if (r.status === 401) { location.reload(); } })
                .catch(function () { });
        };
        setInterval(kirimHeartbeat, 30000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { kirimHeartbeat(); }
        });
    }

    // Lonceng notifikasi: perbarui lencana tiap 8 detik dan tampilkan toast untuk notifikasi baru
    var nurl = document.body.dataset.notifUrl, badge = document.getElementById('notifBadge');
    if (nurl && badge) {
        var terakhir = null, awal = true;
        var toast = function (t) {
            var el = document.createElement('a');
            el.className = 'toast'; el.href = t.tautan;
            var a = document.createElement('strong'); a.textContent = t.judul;
            var b = document.createElement('small'); b.textContent = t.isi;
            el.appendChild(a); el.appendChild(b); document.body.appendChild(el);
            setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 5000);
        };
        var cekNotif = function () {
            if (document.hidden) { return; }
            fetch(nurl, { credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { if (r.status === 401) { location.reload(); return null; } return r.ok ? r.json() : null; })
                .then(function (j) {
                    if (!j) { return; }
                    badge.textContent = j.jumlah > 99 ? '99+' : j.jumlah; badge.hidden = !j.jumlah;
                    var t = j.terbaru;
                    if (t && t.key !== terakhir) {
                        // lewati toast pada pengecekan pertama dan bila pengguna sudah berada di halaman tujuan
                        var sama = new URL(t.tautan, location.href).pathname === location.pathname;
                        if (!awal && !sama) { toast(t); }
                    }
                    terakhir = t ? t.key : null; awal = false;
                }).catch(function () { });
        };
        cekNotif(); setInterval(cekNotif, 8000);
    }
})();

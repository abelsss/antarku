/* Peta Leaflet: marker, rute (OSRM), dan lokasi pengguna */
(function () {
    var el = document.getElementById('map');
    if (!el || !window.L) { return; }
    var cfg = JSON.parse(el.dataset.map || '{}');
    var map = L.map(el, { zoomControl: false }).setView(cfg.center || [-7.2575, 112.7521], cfg.zoom || 13);
    L.control.zoom({ position: 'topright' }).addTo(map);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    var AK = window.AK = { map: map, cfg: cfg, line: null };

    AK.pin = function (ll, cls) {
        return L.marker(ll, { icon: L.divIcon({ className: '', html: '<div class="pin ' + cls + '"></div>', iconSize: [20, 20], iconAnchor: [10, 10] }) }).addTo(map);
    };
    AK.rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
    AK.haversine = function (a, b) {
        var r = 6371, d = Math.PI / 180, dLat = (b.lat - a.lat) * d, dLng = (b.lng - a.lng) * d;
        var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * d) * Math.cos(b.lat * d) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return r * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
    };

    // Hitung rute lewat OSRM; bila gagal, pakai garis lurus x 1,3
    AK.hitungRute = function (a, b) {
        var u = 'https://router.project-osrm.org/route/v1/driving/' + a.lng + ',' + a.lat + ';' + b.lng + ',' + b.lat + '?overview=full&geometries=geojson';
        return fetch(u).then(function (r) { return r.json(); }).then(function (j) {
            var r = j.routes && j.routes[0];
            if (!r) { throw new Error('no route'); }
            return { coords: r.geometry.coordinates.map(function (c) { return [c[1], c[0]]; }), km: r.distance / 1000, menit: Math.max(1, Math.round(r.duration / 60)) };
        }).catch(function () {
            var km = AK.haversine(a, b) * 1.3;
            return { coords: [[a.lat, a.lng], [b.lat, b.lng]], km: km, menit: Math.max(1, Math.round(km * 2.5)) };
        });
    };
    AK.gambarRute = function (a, b) {
        return AK.hitungRute(a, b).then(function (r) {
            if (AK.line) { map.removeLayer(AK.line); }
            AK.line = L.polyline(r.coords, { color: '#087f5b', weight: 5, opacity: .9 }).addTo(map);
            var batas = AK.line.getBounds();
            if (AK.driverPin) { batas.extend(AK.driverPin.getLatLng()); }
            map.fitBounds(batas, { paddingTopLeft: [40, 40], paddingBottomRight: [40, 70] });
            var chip = document.getElementById('routeChip');
            if (chip) { chip.hidden = false; chip.textContent = r.menit + ' mnt · ' + r.km.toFixed(1).replace('.', ',') + ' km'; }
            return r;
        });
    };

    // Tampilan statis (halaman pesanan): jemput, tujuan, rute, posisi driver
    // Pengelolaan rute dari posisi driver terbaru.
    var liveRoute = {
        latest: null,
        key: null,
        version: 0,
        busy: false,
        timer: null,
        abort: null,
        lastTry: 0,
        lastGood: null,
        fittedKey: null
    };

    function hapusRuteAktif() {
        if (AK.line) {
            map.removeLayer(AK.line);
            AK.line = null;
        }
    }

    function chipRute(teks) {
        var chip = document.getElementById('routeChip');

        if (chip) {
            chip.hidden = false;
            chip.textContent = teks;
        }
    }

    function jadwalkanRute() {
        if (
            !liveRoute.latest ||
            liveRoute.busy ||
            liveRoute.timer !== null
        ) {
            return;
        }

        var next = liveRoute.latest;

        // Hindari menghitung ulang karena perubahan GPS yang sangat kecil.
        if (
            liveRoute.lastGood &&
            AK.haversine(
                liveRoute.lastGood,
                next.point
            ) < 0.02
        ) {
            return;
        }

        // Maksimal sekitar satu permintaan setiap 10 detik.
        var tunggu = Math.max(
            0,
            10000 - (Date.now() - liveRoute.lastTry)
        );

        liveRoute.timer = setTimeout(
            hitungRuteAktif,
            tunggu
        );
    }

    async function hitungRuteAktif() {
        liveRoute.timer = null;

        if (!liveRoute.latest || document.hidden) return;

        var next = liveRoute.latest;

        if (Date.now() - next.received > 30000) {
            AK.perbaruiRuteDriver(null, cfg.status);
            return;
        }

        var versi = liveRoute.version;
        var controller = new AbortController();

        liveRoute.abort = controller;
        liveRoute.busy = true;
        liveRoute.lastTry = Date.now();

        var timeout = setTimeout(function () {
            controller.abort();
        }, 8000);

        try {
            var a = next.point;
            var b = next.target;

            var u =
                'https://router.project-osrm.org/route/v1/driving/' +
                a.lng + ',' + a.lat + ';' +
                b.lng + ',' + b.lat +
                '?overview=full&geometries=geojson';

            var res = await fetch(u, {
                signal: controller.signal
            });

            if (!res.ok) {
                throw new Error('Routing gagal');
            }

            var j = await res.json();
            var r = j.routes && j.routes[0];

            if (
                j.code !== 'Ok' ||
                !r ||
                !r.geometry ||
                !r.geometry.coordinates.length
            ) {
                throw new Error('Rute tidak ditemukan');
            }

            // Abaikan respons lama jika tahap perjalanan sudah berubah.
            if (
                versi !== liveRoute.version ||
                !liveRoute.latest
            ) {
                return;
            }

            var coords = r.geometry.coordinates.map(function (c) {
                return [c[1], c[0]];
            });

            if (AK.line) {
                AK.line.setLatLngs(coords);

                AK.line.setStyle({
                    dashArray: null,
                    opacity: 0.9
                });
            } else {
                AK.line = L.polyline(coords, {
                    color: '#087f5b',
                    weight: 5,
                    opacity: 0.9
                }).addTo(map);
            }

            // Sesuaikan zoom saat rute pertama kali tampil
            // atau ketika berganti dari jemput ke tujuan.
            if (liveRoute.fittedKey !== next.key) {
                var bounds = AK.line.getBounds();

                bounds.extend([a.lat, a.lng]);
                bounds.extend([b.lat, b.lng]);

                map.fitBounds(bounds, {
                    padding: [40, 40],
                    maxZoom: 16
                });

                liveRoute.fittedKey = next.key;
            }

            liveRoute.lastGood = {
                lat: a.lat,
                lng: a.lng
            };

            chipRute(
                (
                    next.status === 'menuju_jemput'
                        ? 'Menuju jemput'
                        : 'Menuju tujuan'
                ) +
                ' · ' +
                Math.max(1, Math.round(r.duration / 60)) +
                ' mnt · ' +
                (r.distance / 1000).toFixed(1).replace('.', ',') +
                ' km'
            );
        } catch (_) {
            if (
                versi === liveRoute.version &&
                liveRoute.latest
            ) {
                if (AK.line) {
                    AK.line.setStyle({
                        dashArray: '6 8',
                        opacity: 0.45
                    });
                }

                chipRute(
                    'Rute belum diperbarui. Mencoba kembali…'
                );
            }
        } finally {
            clearTimeout(timeout);

            liveRoute.busy = false;
            liveRoute.abort = null;

            jadwalkanRute();
        }
    }

    AK.perbaruiRuteDriver = function (point, status) {
        cfg.status = status;

        var aktif = [
            'menuju_jemput',
            'dalam_perjalanan'
        ].includes(status);

        var target = status === 'menuju_jemput'
            ? cfg.jemput
            : cfg.tujuan;

        if (
            !aktif ||
            !point ||
            !target ||
            !Number.isFinite(point.lat) ||
            !Number.isFinite(point.lng)
        ) {
            liveRoute.version++;
            liveRoute.latest = null;
            liveRoute.lastGood = null;
            liveRoute.fittedKey = null;

            clearTimeout(liveRoute.timer);
            liveRoute.timer = null;

            if (liveRoute.abort) {
                liveRoute.abort.abort();
            }

            hapusRuteAktif();

            chipRute(
                aktif
                    ? 'Menunggu lokasi driver terbaru'
                    : 'Pelacakan selesai'
            );

            return;
        }

        var key =
            status + '|' +
            target.lat + '|' +
            target.lng;

        if (key !== liveRoute.key) {
            liveRoute.version++;
            liveRoute.key = key;
            liveRoute.lastGood = null;

            if (liveRoute.abort) {
                liveRoute.abort.abort();
            }

            hapusRuteAktif();
        }

        liveRoute.latest = {
            point: {
                lat: point.lat,
                lng: point.lng
            },
            target: target,
            status: status,
            key: key,
            received: Date.now()
        };

        jadwalkanRute();
    };
    if (!cfg.interactive) {
        if (cfg.jemput) { AK.pin([cfg.jemput.lat, cfg.jemput.lng], 'pin-jemput'); }
        if (cfg.tujuan) { AK.pin([cfg.tujuan.lat, cfg.tujuan.lng], 'pin-tujuan'); }
        if (cfg.driver) { AK.driverPin = AK.pin([cfg.driver.lat, cfg.driver.lng], 'pin-driver'); }
        var perjalananAktif = [
            'menuju_jemput',
            'dalam_perjalanan'
        ].includes(cfg.status);

        if (cfg.jemput && cfg.tujuan && !perjalananAktif) {
            AK.gambarRute(cfg.jemput, cfg.tujuan);
        }

        if (perjalananAktif) {
            chipRute('Menunggu lokasi driver terbaru');
        }
        if (cfg.locate && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (p) {
                var ll = [p.coords.latitude, p.coords.longitude];
                map.setView(ll, 15); AK.pin(ll, 'pin-me');
            }, function () { }, { timeout: 6000, maximumAge: 60000 });
        }
    }
    setTimeout(function () { map.invalidateSize(); }, 200);
    window.addEventListener('resize', function () { map.invalidateSize(); });
})();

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
            map.fitBounds(AK.line.getBounds(), { padding: [40, 40] });
            var chip = document.getElementById('routeChip');
            if (chip) { chip.hidden = false; chip.textContent = r.menit + ' mnt · ' + r.km.toFixed(1).replace('.', ',') + ' km'; }
            return r;
        });
    };

    // Tampilan statis (halaman pesanan): jemput, tujuan, rute, posisi driver
    if (!cfg.interactive) {
        if (cfg.jemput) { AK.pin([cfg.jemput.lat, cfg.jemput.lng], 'pin-jemput'); }
        if (cfg.tujuan) { AK.pin([cfg.tujuan.lat, cfg.tujuan.lng], 'pin-tujuan'); }
        if (cfg.driver && !cfg.track) { AK.pin([cfg.driver.lat, cfg.driver.lng], 'pin-driver'); }
        if (cfg.jemput && cfg.tujuan && !cfg.track) { AK.gambarRute(cfg.jemput, cfg.tujuan); }
        if (cfg.locate && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (p) {
                var ll = [p.coords.latitude, p.coords.longitude];
                map.setView(ll, 15); AK.pin(ll, 'pin-me');
            }, function () {}, { timeout: 6000, maximumAge: 60000 });
        }
    }
    // Pelacakan langsung (pesanan aktif): pin driver bergerak, rute ke titik berikutnya, ETA diperbarui
    if (!cfg.interactive && cfg.track && cfg.jemput && cfg.tujuan) {
        var T = cfg.track, isDriver = T.role === 'driver';
        var pinDriver = null, pinMe = null, garis = null, sudahFit = false;
        var rute = { dari: null, waktu: 0, jalan: false };
        var target = T.status === 'menuju_jemput' ? cfg.jemput : cfg.tujuan;
        var chip = document.getElementById('routeChip'), etaEl = document.getElementById('etaTeks');

        // Tampilkan ETA dan jarak ke teks halaman
        var tulisEta = function (r) {
            var km = r.km.toFixed(1).replace('.', ','), teks;
            if (T.status === 'menuju_jemput') { teks = isDriver ? r.menit + ' menit lagi · ' + km + ' km' : 'tiba dalam ' + r.menit + ' menit'; }
            else { teks = 'Sisa sekitar ' + r.menit + ' menit · ' + km + ' km'; }
            if (etaEl) { etaEl.textContent = teks; }
            if (chip) { chip.hidden = false; chip.textContent = r.menit + ' mnt · ' + km + ' km'; }
        };

        // Hitung ulang rute paling cepat tiap 10 detik dan hanya bila posisi bergeser > 40 m
        var perbaruiRute = function (ll) {
            var now = Date.now(), dari = { lat: ll[0], lng: ll[1] };
            if (rute.jalan || now - rute.waktu < 10000) { return; }
            if (rute.dari && AK.haversine(rute.dari, dari) < 0.04) { return; }
            rute.jalan = true; rute.dari = dari; rute.waktu = now;
            AK.hitungRute(dari, target).then(function (r) {
                if (garis) { garis.setLatLngs(r.coords); }
                else { garis = L.polyline(r.coords, { color: '#087f5b', weight: 5, opacity: .9 }).addTo(map); }
                tulisEta(r);
            }).then(function () { rute.jalan = false; }, function () { rute.jalan = false; });
        };

        var setDriver = function (lat, lng) {
            var ll = [lat, lng];
            if (pinDriver) { pinDriver.setLatLng(ll); } else { pinDriver = AK.pin(ll, 'pin-driver'); }
            if (!sudahFit) {
                sudahFit = true;
                map.fitBounds(L.latLngBounds([ll, [target.lat, target.lng]]), { padding: [50, 50], maxZoom: 16 });
            }
            perbaruiRute(ll);
        };

        AK.pin([cfg.jemput.lat, cfg.jemput.lng], 'pin-jemput');
        AK.pin([cfg.tujuan.lat, cfg.tujuan.lng], 'pin-tujuan');

        // GPS perangkat sendiri: titik biru (penumpang) atau posisi driver sendiri (driver)
        if (navigator.geolocation) {
            navigator.geolocation.watchPosition(function (p) {
                var lat = p.coords.latitude, lng = p.coords.longitude;
                if (isDriver) { setDriver(lat, lng); }
                else if (pinMe) { pinMe.setLatLng([lat, lng]); }
                else { pinMe = AK.pin([lat, lng], 'pin-me'); }
            }, function () {}, { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 });
        }

        if (cfg.driver) { setDriver(cfg.driver.lat, cfg.driver.lng); }

        // Penumpang: ambil posisi driver dari server tiap 3 detik
        if (!isDriver) {
            var ambil = function () {
                if (document.hidden) { return; }
                fetch(T.url, { credentials: 'same-origin', cache: 'no-store' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (j) {
                        if (!j) { return; }
                        if (j.status !== T.status) { location.reload(); return; }
                        if (j.driver) { setDriver(j.driver.lat, j.driver.lng); }
                    }).catch(function () {});
            };
            setInterval(ambil, 3000); ambil();
        }
    }
    setTimeout(function () { map.invalidateSize(); }, 200);
    window.addEventListener('resize', function () { map.invalidateSize(); });
})();

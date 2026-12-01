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
    if (!cfg.interactive) {
        if (cfg.jemput) { AK.pin([cfg.jemput.lat, cfg.jemput.lng], 'pin-jemput'); }
        if (cfg.tujuan) { AK.pin([cfg.tujuan.lat, cfg.tujuan.lng], 'pin-tujuan'); }
        if (cfg.driver) { AK.driverPin = AK.pin([cfg.driver.lat, cfg.driver.lng], 'pin-driver'); }
        if (cfg.jemput && cfg.tujuan) { AK.gambarRute(cfg.jemput, cfg.tujuan); }
        if (cfg.locate && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (p) {
                var ll = [p.coords.latitude, p.coords.longitude];
                map.setView(ll, 15); AK.pin(ll, 'pin-me');
            }, function () {}, { timeout: 6000, maximumAge: 60000 });
        }
    }
    setTimeout(function () { map.invalidateSize(); }, 200);
    window.addEventListener('resize', function () { map.invalidateSize(); });
})();

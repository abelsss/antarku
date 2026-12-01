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
                .catch(function () {});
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
    var b = document.body;
    if (b.dataset.driverOnline && navigator.geolocation) {
        var kirimPosisi = function () {
            navigator.geolocation.getCurrentPosition(function (p) {
                var fd = new FormData(); fd.append('lat', p.coords.latitude); fd.append('lng', p.coords.longitude);
                fetch(b.dataset.posisiUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': token }, credentials: 'same-origin' });
            }, function () {}, { enableHighAccuracy: true, maximumAge: 4000, timeout: 8000 });
        };
        var lacak = window.AK && AK.cfg && AK.cfg.track;
        kirimPosisi(); setInterval(kirimPosisi, lacak ? 5000 : 20000);
    }
})();

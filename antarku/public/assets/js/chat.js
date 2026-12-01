/* Obrolan penumpang-driver: kirim pesan dan ambil pesan baru tiap 2,5 detik */
(function () {
    var box = document.getElementById('chat');
    if (!box) { return; }
    var token = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
    var form = document.getElementById('chatForm'), tutupInfo = document.getElementById('chatTutup'), kosong = document.getElementById('chatKosong');
    var input = form && form.elements.isi;
    var last = parseInt(box.dataset.last || '0', 10), aktif = box.dataset.aktif === '1', sibuk = false;

    var dekat = function () { return window.innerHeight + window.scrollY >= document.body.scrollHeight - 160; };
    var turun = function () { window.scrollTo(0, document.body.scrollHeight); };

    function tambah(m) {
        if (document.getElementById('m' + m.id)) { return; }
        var d = document.createElement('div');
        d.className = 'bubble ' + (m.saya ? 'me' : 'you'); d.id = 'm' + m.id;
        d.appendChild(document.createTextNode(m.isi));     // teks biasa, bukan HTML
        var s = document.createElement('small'); s.textContent = m.waktu; d.appendChild(s);
        box.insertBefore(d, kosong || null);
        if (kosong) { kosong.hidden = true; }
        last = Math.max(last, m.id);
    }
    function tutup() {
        aktif = false;
        if (form) { form.hidden = true; }
        if (tutupInfo) { tutupInfo.hidden = false; }
    }
    function ambil() {
        if (document.hidden || sibuk) { return; }
        fetch(box.dataset.url + '?setelah=' + last, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (j) {
                if (!j) { return; }
                var bawah = dekat();
                j.pesan.forEach(tambah);
                if (j.pesan.length && bawah) { turun(); }
                if (!j.aktif && aktif) { tutup(); }
            }).catch(function () {});
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var isi = input.value.trim();
            if (!isi || sibuk || !aktif) { return; }
            sibuk = true;
            var fd = new FormData(); fd.append('isi', isi);
            fetch(box.dataset.url, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': token }, credentials: 'same-origin' })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (res) {
                    if (res.ok) { input.value = ''; res.j.pesan.forEach(tambah); turun(); }
                    else if (res.j.error === 'ditutup') { tutup(); }
                    else if (res.j.error === 'terlalu_cepat') { alert('Terlalu banyak pesan dalam satu menit. Coba lagi sebentar.'); }
                    else { alert('Pesan tidak dapat dikirim.'); }
                })
                .catch(function () { alert('Pesan gagal terkirim. Periksa koneksimu.'); })
                .then(function () { sibuk = false; input.focus(); });
        });
    }
    setInterval(ambil, 2500);
    turun();
})();

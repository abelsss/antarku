<a class="link" href="<?= e($kembali) ?>">← Kembali ke pesanan</a>
<div class="card card-row">
    <div><strong><?= e($lawan['nama']) ?></strong><small><?= e($lawan['peran']) ?> · <?= e($p['jemput_nama']) ?> → <?= e($p['tujuan_nama']) ?></small></div>
    <a class="btn btn-outline btn-inline" href="tel:<?= e($lawan['telp']) ?>">Telepon</a>
</div>

<div class="chat-wrap" id="chat" data-url="<?= e($apiUrl) ?>" data-last="<?= $pesan ? (int)end($pesan)['id'] : 0 ?>" data-aktif="<?= $aktif ? '1' : '0' ?>">
    <?php foreach ($pesan as $m): ?>
        <div class="bubble <?= $m['saya'] ? 'me' : 'you' ?>" id="m<?= (int)$m['id'] ?>"><?= e($m['isi']) ?><small><?= e($m['waktu']) ?></small></div>
    <?php endforeach ?>
    <p class="muted center small" id="chatKosong"<?= $pesan ? ' hidden' : '' ?>>Belum ada pesan. Sapa <?= e(nama_depan($lawan['nama'])) ?> untuk koordinasi jemput.</p>
</div>

<form class="chat-form" id="chatForm" autocomplete="off"<?= $aktif ? '' : ' hidden' ?>>
    <input class="input" name="isi" maxlength="500" placeholder="Tulis pesan…" aria-label="Tulis pesan" required>
    <button class="btn btn-primary btn-inline">Kirim</button>
</form>
<p class="muted center small" id="chatTutup"<?= $aktif ? ' hidden' : '' ?>>Obrolan ditutup karena perjalanan sudah selesai atau dibatalkan.</p>

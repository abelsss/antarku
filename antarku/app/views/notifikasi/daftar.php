<?php if (!$daftar): ?><p class="muted center">Belum ada notifikasi.</p><?php endif ?>
<div class="list">
    <?php foreach ($daftar as $n): $baru = $n['dibaca_pada'] === null; ?>
        <a class="list-item notif<?= $baru ? ' baru' : '' ?>" href="<?= url($n['tautan'] ?: 'notifikasi') ?>">
            <svg viewBox="0 0 24 24"><?= $n['jenis'] === 'chat'
                ? '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>'
                : '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>' ?></svg>
            <div><strong><?= e($n['judul']) ?></strong><small><?= e($n['isi']) ?></small><small><?= e(tanggal($n['dibuat_pada'])) ?></small></div>
        </a>
    <?php endforeach ?>
</div>

<?php $jumlahNotif = (new Notifikasi())->belumDibaca((int)$_SESSION['user_id']); ?>
<a class="icon-btn bell" href="<?= url('notifikasi') ?>" title="Notifikasi" aria-label="Notifikasi">
    <svg viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
    <span class="badge" id="notifBadge"<?= $jumlahNotif ? '' : ' hidden' ?>><?= $jumlahNotif > 99 ? '99+' : $jumlahNotif ?></span>
</a>

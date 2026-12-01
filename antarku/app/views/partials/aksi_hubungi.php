<?php
// Tombol Chat (dengan jumlah pesan belum dibaca) dan Telepon. Variabel: $idPesanan, $telp
$baru = (new Chat())->belumDibaca((int)$idPesanan, (int)$_SESSION['user_id']);
$tujuanChat = ($_SESSION['role'] === 'driver' ? 'driver' : 'penumpang') . '/pesanan/' . (int)$idPesanan . '/chat';
?>
<div class="btn-row">
    <a class="btn btn-soft" href="<?= url($tujuanChat) ?>">Chat<?= $baru ? ' <span class="badge-inline">' . (int)$baru . '</span>' : '' ?></a>
    <a class="btn btn-outline" href="tel:<?= e($telp) ?>">Telepon</a>
</div>

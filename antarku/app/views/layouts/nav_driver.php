<nav class="bottom-nav"><div class="bn-inner">
<a class="<?= $active === 'beranda' ? 'on' : '' ?>" href="<?= url('driver') ?>"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg><span>Beranda</span></a>
<a class="<?= $active === 'pesanan' ? 'on' : '' ?>" href="<?= url('driver/pesanan') ?>"><svg viewBox="0 0 24 24"><path d="M5 16l1.6-5.2A2 2 0 0 1 8.5 9.4h7a2 2 0 0 1 1.9 1.4L19 16"/><rect x="3" y="16" width="18" height="4" rx="1.5"/></svg><span>Pesanan</span></a>
<a class="<?= $active === 'riwayat' ? 'on' : '' ?>" href="<?= url('driver/riwayat') ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Riwayat</span></a>
<a class="<?= $active === 'saldo' ? 'on' : '' ?>" href="<?= url('driver/saldo') ?>"><svg viewBox="0 0 24 24"><path d="M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4z"/><path d="M4 7V6a2 2 0 0 1 2-2h11"/><circle cx="16" cy="13.5" r="1"/></svg><span>Saldo</span></a>
<a class="<?= $active === 'profil' ? 'on' : '' ?>" href="<?= url('driver/profil') ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
</div></nav>

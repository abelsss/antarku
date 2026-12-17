<div class="stat-dark">
    <small>SALDO TERCATAT</small>
    <strong class="big"><?= rupiah($saldo) ?></strong>
</div>

<div class="card-soft">
    <strong>Penarikan belum tersedia</strong>

    <p class="muted">
        Transfer ke rekening driver belum diaktifkan.
        Saldo dari pembayaran Sandbox merupakan data uji coba,
        bukan uang yang dapat ditarik.
    </p>
</div>

<div class="stat-dark">
    <small>SALDO TERSEDIA UNTUK SIMULASI</small>
    <strong class="big"><?= rupiah($tersedia) ?></strong>
    <small>
        Saldo tercatat: <?= rupiah($saldo) ?> ·
        Ditahan: <?= rupiah($tertahan) ?>
    </small>
</div>

<div class="card-soft stack">
    <strong>Ajukan penarikan simulasi</strong>
    <p class="muted">Gunakan data rekening contoh. Pengajuan ini tidak mentransfer uang.</p>

    <?php if ($tertahan > 0): ?>
        <p>Masih ada pengajuan yang menunggu admin.</p>
    <?php elseif ($tersedia > 0): ?>
        <form method="post" action="<?= url('driver/saldo/tarik') ?>" class="stack">
            <?= csrf_field() ?>

            <label for="jumlah">Nominal rupiah</label>
            <input
                class="input"
                id="jumlah"
                name="jumlah"
                type="number"
                min="1"
                max="<?= (int)$tersedia ?>"
                step="1"
                required
            >

            <label for="tujuan">Tujuan simulasi</label>
            <input
                class="input"
                id="tujuan"
                name="tujuan"
                minlength="6"
                maxlength="160"
                placeholder="SIMULASI - BNI, 0000000000, Budi Santoso"
                required
            >

            <button type="submit" class="btn btn-primary btn-block">
                Ajukan penarikan
            </button>
        </form>
    <?php else: ?>
        <p>Belum ada saldo tersedia untuk diajukan.</p>
    <?php endif ?>
</div>

<h3 class="h3">Riwayat pengajuan penarikan</h3>

<?php if (!$pengajuan): ?>
    <p class="muted">Belum ada pengajuan.</p>
<?php endif ?>

<div class="list">
    <?php foreach ($pengajuan as $p): ?>
        <div class="list-item">
            <div>
                <strong>
                    #<?= (int)$p['id_penarikan'] ?> ·
                    <?= rupiah($p['jumlah']) ?>
                </strong>
                <small><?= e(tanggal($p['dibuat_pada'])) ?></small>

                <?php if ($p['referensi']): ?>
                    <small>Referensi: <?= e($p['referensi']) ?></small>
                <?php endif ?>

                <?php if ($p['alasan_tolak']): ?>
                    <small>Alasan: <?= e($p['alasan_tolak']) ?></small>
                <?php endif ?>
            </div>
            <strong><?= e(ucfirst($p['status'])) ?></strong>
        </div>
    <?php endforeach ?>
</div>
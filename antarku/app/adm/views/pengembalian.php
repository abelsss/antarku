<div class="adm-alert adm-alert-error">
    Tombol pada halaman ini hanya mencatat pengembalian.
    Tombol tidak mentransfer uang secara otomatis.
    Untuk Sandbox, gunakan referensi simulasi.
</div>

<?php if (!$items): ?>
    <div class="adm-card">
        <div class="adm-card-body">
            Belum ada pengajuan pengembalian.
        </div>
    </div>
<?php endif ?>

<?php foreach ($items as $r): ?>
    <section class="adm-card">
        <div class="adm-card-head">
            <div>
                <h2><?= e($r['nama']) ?></h2>

                <p class="adm-card-sub">
                    Pesanan #<?= (int)$r['id_pesanan'] ?>
                    · <?= rupiah($r['jumlah']) ?>
                </p>
            </div>
        </div>

        <div class="adm-card-body">
            <p><?= e($r['alasan']) ?></p>

            <p>
                Tujuan:
                <?= e($r['tujuan'] ?? 'Belum diisi penumpang') ?>
            </p>

            <?php if ($r['status'] === 'selesai'): ?>
                <p>
                    Ditandai selesai.
                    Referensi: <?= e($r['referensi']) ?>
                </p>
            <?php elseif ($r['tujuan']): ?>
                <form
                    method="post"
                    action="<?= url(
                        'adm/pengembalian/' .
                        $r['id_refund'] . '/selesai'
                    ) ?>"
                    class="adm-form"
                >
                    <?= csrf_field() ?>

                    <div class="adm-field">
                        <label for="ref-<?= (int)$r['id_refund'] ?>">
                            Referensi pengembalian
                        </label>

                        <input
                            class="adm-input"
                            id="ref-<?= (int)$r['id_refund'] ?>"
                            name="referensi"
                            minlength="6"
                            maxlength="100"
                            placeholder="Referensi transfer atau SIM-REFUND-001"
                            required
                        >
                    </div>

                    <label>
                        <input
                            type="checkbox"
                            name="konfirmasi"
                            value="1"
                            required
                        >
                        Saya sudah memproses pengembalian,
                        atau menyelesaikan simulasi pengembalian
                        untuk pengujian Sandbox.
                    </label>

                    <button class="adm-btn adm-btn-primary">
                        Catat pengembalian selesai
                    </button>
                </form>
            <?php endif ?>
        </div>
    </section>
<?php endforeach ?>
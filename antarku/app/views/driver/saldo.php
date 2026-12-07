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

<h3 class="h3">Mutasi terakhir</h3>

<?php if (!$mutasi): ?>
    <p class="muted">Belum ada transaksi.</p>
<?php endif ?>

<div class="list">
    <?php foreach ($mutasi as $m): ?>
        <?php
        $plus = $m['jenis'] === 'pendapatan';

        $label = [
            'pendapatan' => 'Pendapatan perjalanan',
            'komisi'     => 'Komisi ANTARKU',
            'penarikan'  => 'Penarikan saldo',
        ][$m['jenis']] ?? 'Transaksi saldo';
        ?>

        <div class="list-item">
            <div>
                <strong><?= e($label) ?></strong>

                <small>
                    <?= e(tanggal($m['dibuat_pada'])) ?>

                    <?php if ($m['id_pesanan']): ?>
                        · Pesanan #<?= (int)$m['id_pesanan'] ?>
                    <?php endif ?>
                </small>
            </div>

            <strong class="<?= $plus ? 'ok' : 'neg' ?>">
                <?= $plus ? '+' : '−' ?><?= rupiah($m['jumlah']) ?>
            </strong>
        </div>
    <?php endforeach ?>
</div>
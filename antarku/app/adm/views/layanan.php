<div class="adm-card">
    <div class="adm-card-head">
        <div>
            <h2>Daftar Jenis Layanan Kendaraan</h2>
            <p class="adm-card-sub">Rekomendasi tarif pada aplikasi penumpang dihitung dari tarif dasar + jarak (km) × tarif per km</p>
        </div>
        <button type="button" class="adm-btn adm-btn-primary" data-open-modal="modalTambahLayanan">
            <svg viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            <span>Tambah Layanan</span>
        </button>
    </div>

    <div class="adm-card-body is-flush">
        <?php if (!$daftar): ?>
            <div class="adm-empty">Belum ada jenis layanan yang terdaftar.</div>
        <?php else: ?>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Nama Layanan</th>
                            <th>Kapasitas</th>
                            <th>Tarif Dasar</th>
                            <th>Tarif per Km (Min – Maks)</th>
                            <th>Pesanan Terkait</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $l):
                            $aktif = (int)$l['aktif'] === 1;
                        ?>
                            <tr>
                                <td>
                                    <span class="adm-cell-main"><?= e($l['nama']) ?></span>
                                    <span class="adm-cell-sub">ID Layanan #<?= (int)$l['id_layanan'] ?></span>
                                </td>
                                <td><strong><?= (int)$l['kapasitas'] ?></strong> penumpang</td>
                                <td class="adm-money"><?= rupiah($l['tarif_dasar']) ?></td>
                                <td class="adm-money"><?= rupiah($l['tarif_per_km_min']) ?> – <?= rupiah($l['tarif_per_km_maks']) ?> / km</td>
                                <td><?= (int)$l['total_pesanan'] ?> pesanan</td>
                                <td>
                                    <span class="adm-badge <?= $aktif ? 'adm-badge-ok' : 'adm-badge-muted' ?>">
                                        <?= $aktif ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="adm-actions">
                                        <button type="button" class="adm-btn adm-btn-outline adm-btn-sm"
                                                data-edit-layanan="1"
                                                data-action="<?= e(url('adm/layanan/' . (int)$l['id_layanan'] . '/ubah')) ?>"
                                                data-nama="<?= e($l['nama']) ?>"
                                                data-kapasitas="<?= (int)$l['kapasitas'] ?>"
                                                data-tarif-dasar="<?= (int)$l['tarif_dasar'] ?>"
                                                data-tarif-min="<?= (int)$l['tarif_per_km_min'] ?>"
                                                data-tarif-maks="<?= (int)$l['tarif_per_km_maks'] ?>">
                                            Edit
                                        </button>
                                        <form method="post" action="<?= url('adm/layanan/' . (int)$l['id_layanan'] . '/status') ?>"
                                              data-confirm="<?= $aktif ? 'Nonaktifkan layanan "' . e($l['nama']) . '"? Jika tidak ada layanan aktif lain, penumpang tidak dapat membuat pesanan baru.' : 'Aktifkan layanan "' . e($l['nama']) . '"?' ?>"
                                              data-confirm-title="<?= $aktif ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan' ?>"
                                              data-confirm-label="<?= $aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' ?>"
                                              data-confirm-variant="<?= $aktif ? 'danger' : 'primary' ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aktif" value="<?= $aktif ? '0' : '1' ?>">
                                            <button type="submit" class="adm-btn adm-btn-sm <?= $aktif ? 'adm-btn-danger-soft' : 'adm-btn-soft' ?>">
                                                <?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>

<!-- Modal Tambah Layanan -->
<div class="adm-modal-backdrop" id="modalTambahLayanan" role="dialog" aria-modal="true" aria-labelledby="titleTambahLayanan">
    <div class="adm-modal">
        <div class="adm-modal-head">
            <h3 id="titleTambahLayanan">Tambah Jenis Layanan</h3>
            <button type="button" class="adm-modal-close" data-modal-close aria-label="Tutup">✕</button>
        </div>
        <form method="post" action="<?= url('adm/layanan') ?>">
            <?= csrf_field() ?>
            <div class="adm-modal-body adm-form">
                <div class="adm-field">
                    <label for="addNama">Nama Layanan</label>
                    <input class="adm-input" id="addNama" name="nama" maxlength="50" placeholder="Contoh: ANTARKU XL" required>
                </div>
                <div class="adm-field">
                    <label for="addKapasitas">Kapasitas Kendaraan (penumpang)</label>
                    <input class="adm-input" type="number" id="addKapasitas" name="kapasitas" min="1" max="20" value="4" required>
                </div>
                <div class="adm-field">
                    <label for="addTarifDasar">Tarif Dasar (Rp)</label>
                    <input class="adm-input" type="number" id="addTarifDasar" name="tarif_dasar" min="0" step="500" value="5000" required>
                </div>
                <div class="adm-grid-2">
                    <div class="adm-field">
                        <label for="addTarifMin">Tarif/km Minimum (Rp)</label>
                        <input class="adm-input" type="number" id="addTarifMin" name="tarif_per_km_min" min="500" step="100" value="3200" required>
                    </div>
                    <div class="adm-field">
                        <label for="addTarifMaks">Tarif/km Maksimum (Rp)</label>
                        <input class="adm-input" type="number" id="addTarifMaks" name="tarif_per_km_maks" min="500" step="100" value="4200" required>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="addAktif">Status Awal</label>
                    <select class="adm-select" id="addAktif" name="aktif">
                        <option value="1" selected>Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="adm-modal-foot">
                <button type="button" class="adm-btn adm-btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="adm-btn adm-btn-primary">Simpan Layanan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Layanan -->
<div class="adm-modal-backdrop" id="modalEditLayanan" role="dialog" aria-modal="true" aria-labelledby="titleEditLayanan">
    <div class="adm-modal">
        <div class="adm-modal-head">
            <h3 id="titleEditLayanan">Edit Jenis Layanan</h3>
            <button type="button" class="adm-modal-close" data-modal-close aria-label="Tutup">✕</button>
        </div>
        <form method="post" id="formEditLayanan" action="">
            <?= csrf_field() ?>
            <div class="adm-modal-body adm-form">
                <div class="adm-field">
                    <label for="editNama">Nama Layanan</label>
                    <input class="adm-input" id="editNama" name="nama" maxlength="50" required>
                </div>
                <div class="adm-field">
                    <label for="editKapasitas">Kapasitas Kendaraan (penumpang)</label>
                    <input class="adm-input" type="number" id="editKapasitas" name="kapasitas" min="1" max="20" required>
                </div>
                <div class="adm-field">
                    <label for="editTarifDasar">Tarif Dasar (Rp)</label>
                    <input class="adm-input" type="number" id="editTarifDasar" name="tarif_dasar" min="0" step="500" required>
                </div>
                <div class="adm-grid-2">
                    <div class="adm-field">
                        <label for="editTarifMin">Tarif/km Minimum (Rp)</label>
                        <input class="adm-input" type="number" id="editTarifMin" name="tarif_per_km_min" min="500" step="100" required>
                    </div>
                    <div class="adm-field">
                        <label for="editTarifMaks">Tarif/km Maksimum (Rp)</label>
                        <input class="adm-input" type="number" id="editTarifMaks" name="tarif_per_km_maks" min="500" step="100" required>
                    </div>
                </div>
            </div>
            <div class="adm-modal-foot">
                <button type="button" class="adm-btn adm-btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="adm-btn adm-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

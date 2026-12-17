<?php

class Saldo extends Model
{
    public function saldo(int $idDriver): int
    {
        return (int)$this->val(
            'SELECT saldo FROM v_saldo_driver WHERE id_driver = ?',
            [$idDriver]
        );
    }

    public function mutasi(int $idDriver, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));

        return $this->all(
            "SELECT * FROM transaksi_saldo
             WHERE id_driver = ?
             ORDER BY dibuat_pada DESC, id_transaksi DESC
             LIMIT $limit",
            [$idDriver]
        );
    }

    public function ringkasPenarikan(int $idDriver): array
    {
        $saldo = $this->saldo($idDriver);

        $tertahan = (int)$this->val(
            "SELECT COALESCE(SUM(jumlah), 0)
             FROM penarikan_saldo
             WHERE id_driver = ? AND status = 'menunggu'",
            [$idDriver]
        );

        return [
            'saldo' => $saldo,
            'tertahan' => $tertahan,
            'tersedia' => max(0, $saldo - $tertahan),
        ];
    }

    public function pengajuanDriver(int $idDriver): array
    {
        return $this->all(
            'SELECT * FROM penarikan_saldo
             WHERE id_driver = ?
             ORDER BY id_penarikan DESC LIMIT 30',
            [$idDriver]
        );
    }

    public function pengajuanAdmin(): array
    {
        return $this->all(
            "SELECT p.*, d.kode_driver, u.nama
             FROM penarikan_saldo p
             JOIN driver d ON d.id_driver = p.id_driver
             JOIN users u ON u.id_user = d.id_user
             ORDER BY (p.status = 'menunggu') DESC,
                      p.id_penarikan DESC
             LIMIT 100"
        );
    }

    private function transaksiPenarikan(callable $aksi)
    {
        $this->db->beginTransaction();

        try {
            $hasil = $aksi();
            $this->db->commit();
            return $hasil;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    private function kunciDriver(int $idDriver): void
    {
        $driver = $this->one(
            'SELECT id_driver FROM driver WHERE id_driver = ? FOR UPDATE',
            [$idDriver]
        );

        if (!$driver) {
            throw new DomainException('Driver tidak ditemukan.');
        }
    }

    public function ajukanPenarikan(
        int $idDriver,
        int $jumlah,
        string $tujuan
    ): int {
        if ($jumlah < 1 || $jumlah > 4294967295) {
            throw new DomainException('Nominal penarikan tidak valid.');
        }

        $tujuan = trim($tujuan);

        if (panjang($tujuan) < 6 || panjang($tujuan) > 160) {
            throw new DomainException(
                'Isi tujuan simulasi sepanjang 6–160 karakter.'
            );
        }

        return $this->transaksiPenarikan(
            function () use ($idDriver, $jumlah, $tujuan) {
                $this->kunciDriver($idDriver);

                $menunggu = $this->val(
                    "SELECT id_penarikan FROM penarikan_saldo
                     WHERE id_driver = ? AND status = 'menunggu'
                     LIMIT 1 FOR UPDATE",
                    [$idDriver]
                );

                if ($menunggu) {
                    throw new DomainException(
                        'Masih ada pengajuan yang menunggu admin.'
                    );
                }

                if ($jumlah > $this->saldo($idDriver)) {
                    throw new DomainException(
                        'Nominal melebihi saldo tersedia.'
                    );
                }

                return $this->insert(
                    'INSERT INTO penarikan_saldo (id_driver, jumlah, tujuan)
                     VALUES (?, ?, ?)',
                    [$idDriver, $jumlah, $tujuan]
                );
            }
        );
    }

    public function prosesPenarikan(
        int $id,
        int $idAdmin,
        string $aksi,
        string $teks
    ): void {
        if (!in_array($aksi, ['selesai', 'ditolak'], true)) {
            throw new DomainException('Tindakan penarikan tidak valid.');
        }

        $teks = trim($teks);

        if (
            $aksi === 'selesai' &&
            !preg_match('/\ASIM-[A-Z0-9-]{3,76}\z/i', $teks)
        ) {
            throw new DomainException(
                'Gunakan referensi simulasi, misalnya SIM-TARIK-001.'
            );
        }

        if (
            $aksi === 'ditolak' &&
            (panjang($teks) < 3 || panjang($teks) > 255)
        ) {
            throw new DomainException(
                'Isi alasan penolakan sepanjang 3–255 karakter.'
            );
        }

        $idDriver = (int)$this->val(
            'SELECT id_driver FROM penarikan_saldo WHERE id_penarikan = ?',
            [$id]
        );

        if ($idDriver < 1) {
            throw new DomainException('Pengajuan tidak ditemukan.');
        }

        $this->transaksiPenarikan(
            function () use ($id, $idDriver, $idAdmin, $aksi, $teks) {
                // Gunakan urutan kunci yang sama dengan pengajuan.
                $this->kunciDriver($idDriver);

                $p = $this->one(
                    'SELECT * FROM penarikan_saldo
                     WHERE id_penarikan = ? FOR UPDATE',
                    [$id]
                );

                if (!$p || $p['status'] !== 'menunggu') {
                    throw new DomainException('Pengajuan sudah diproses.');
                }

                $idMutasi = null;

                if ($aksi === 'selesai') {
                    $jumlah = (int)$p['jumlah'];

                    if ($jumlah > $this->saldo($idDriver)) {
                        throw new DomainException(
                            'Saldo sudah berubah dan tidak cukup. Tinjau pengajuan.'
                        );
                    }

                    $idMutasi = $this->insert(
                        "INSERT INTO transaksi_saldo (id_driver, jenis, jumlah)
                         VALUES (?, 'penarikan', ?)",
                        [$idDriver, $jumlah]
                    );
                }

                $n = $this->run(
                    "UPDATE penarikan_saldo
                     SET status = ?, id_admin = ?, id_transaksi = ?,
                         referensi = ?, alasan_tolak = ?, diproses_pada = NOW()
                     WHERE id_penarikan = ? AND status = 'menunggu'",
                    [
                        $aksi,
                        $idAdmin,
                        $idMutasi,
                        $aksi === 'selesai' ? $teks : null,
                        $aksi === 'ditolak' ? $teks : null,
                        $id,
                    ]
                );

                if ($n !== 1) {
                    throw new DomainException('Pengajuan sudah diproses.');
                }
            }
        );
    }
}
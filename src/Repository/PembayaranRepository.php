<?php
declare(strict_types=1);

class PembayaranRepository implements PembayaranRepositoryInterface
{
    public function __construct(
        private QueryBuilder $qb,
        private PDO $pdo
    ) {
    }

    public function semua(?string $statusVerifikasi = null): array
    {
        $query = $this->qb->table('pembayaran');

        if ($statusVerifikasi !== null && trim($statusVerifikasi) !== '') {
            $query->where('status_verifikasi', '=', strtolower(trim($statusVerifikasi)));
        }

        $baris = $query
            ->orderBy('tanggal_upload', 'DESC')
            ->orderBy('id_pembayaran', 'DESC')
            ->get();

        return array_map(fn (array $row): Pembayaran => $this->keEntity($row), $baris);
    }

    public function cariById(int $id): ?Pembayaran
    {
        $row = $this->qb->table('pembayaran')
            ->where('id_pembayaran', '=', $id)
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function cariByTransaksi(int $idTransaksi): array
    {
        $baris = $this->qb->table('pembayaran')
            ->where('id_transaksi', '=', $idTransaksi)
            ->orderBy('tanggal_upload', 'DESC')
            ->orderBy('id_pembayaran', 'DESC')
            ->get();

        return array_map(fn (array $row): Pembayaran => $this->keEntity($row), $baris);
    }

    public function cariTerbaruByTransaksi(int $idTransaksi): ?Pembayaran
    {
        $row = $this->qb->table('pembayaran')
            ->where('id_transaksi', '=', $idTransaksi)
            ->orderBy('tanggal_upload', 'DESC')
            ->orderBy('id_pembayaran', 'DESC')
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function simpan(Pembayaran $pembayaran): int
    {
        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $transaksi = $this->qb->table('transaksi')
                ->select(['id_transaksi', 'status'])
                ->where('id_transaksi', '=', $pembayaran->getIdTransaksi())
                ->forUpdate()
                ->first();

            if ($transaksi === null) {
                throw new ValidationException('Transaksi tidak ditemukan.');
            }

            $statusSaatIni = (string) $transaksi['status'];
            if (in_array($statusSaatIni, [Transaksi::STATUS_SELESAI, Transaksi::STATUS_DIBATALKAN], true)) {
                throw new ValidationException(
                    'Bukti pembayaran tidak bisa diunggah untuk transaksi yang sudah selesai atau dibatalkan.'
                );
            }

            $data = $pembayaran->toArray();
            unset($data['id_pembayaran']);

            $this->qb->table('pembayaran')->insert($data);
            $idBaru = $this->qb->lastInsertId();
            $pembayaran->setIdPembayaran($idBaru);

            $this->qb->table('transaksi')
                ->where('id_transaksi', '=', $pembayaran->getIdTransaksi())
                ->update(['status' => Transaksi::STATUS_MENUNGGU_VERIFIKASI]);

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }

            return $idBaru;
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function verifikasi(
        int $idPembayaran,
        int $idPengguna,
        string $statusVerifikasi,
        ?string $catatan = null
    ): void {
        $status = strtolower(trim($statusVerifikasi));

        if (!in_array($status, [Pembayaran::STATUS_DISETUJUI, Pembayaran::STATUS_DITOLAK], true)) {
            throw new ValidationException(
                'Status verifikasi harus disetujui atau ditolak.'
            );
        }

        $pengguna = $this->qb->table('pengguna')
            ->select(['id_pengguna'])
            ->where('id_pengguna', '=', $idPengguna)
            ->first();

        if ($pengguna === null) {
            throw new ValidationException('Pengguna verifikator tidak ditemukan.');
        }

        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $row = $this->qb->table('pembayaran')
                ->where('id_pembayaran', '=', $idPembayaran)
                ->forUpdate()
                ->first();

            if ($row === null) {
                throw new ValidationException('Data pembayaran tidak ditemukan.');
            }

            if ((string) $row['status_verifikasi'] !== Pembayaran::STATUS_MENUNGGU) {
                throw new ValidationException('Pembayaran ini sudah diverifikasi sebelumnya.');
            }

            $catatanBersih = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;

            $this->qb->table('pembayaran')
                ->where('id_pembayaran', '=', $idPembayaran)
                ->update([
                    'id_pengguna'        => $idPengguna,
                    'status_verifikasi'  => $status,
                    'tanggal_verifikasi' => date(Pembayaran::FORMAT_DATETIME),
                    'catatan'            => $catatanBersih,
                ]);

            $statusTransaksiBaru = $status === Pembayaran::STATUS_DISETUJUI
                ? Transaksi::STATUS_SELESAI
                : Transaksi::STATUS_MENUNGGU_PEMBAYARAN;

            $this->qb->table('transaksi')
                ->where('id_transaksi', '=', (int) $row['id_transaksi'])
                ->update(['status' => $statusTransaksiBaru]);

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    private function keEntity(array $row): Pembayaran
    {
        return new Pembayaran(
            (int) $row['id_transaksi'],
            (string) $row['file_bukti'],
            (string) $row['status_verifikasi'],
            (string) $row['tanggal_upload'],
            $row['id_pengguna'] !== null ? (int) $row['id_pengguna'] : null,
            $row['tanggal_verifikasi'] !== null ? (string) $row['tanggal_verifikasi'] : null,
            $row['catatan'] !== null ? (string) $row['catatan'] : null,
            (int) $row['id_pembayaran']
        );
    }
}
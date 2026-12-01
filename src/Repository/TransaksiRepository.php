<?php
declare(strict_types=1);

class TransaksiRepository implements TransaksiRepositoryInterface
{
    public function __construct(
        private QueryBuilder $qb,
        private PDO $pdo
    ) {
    }

    public function semua(?string $status = null): array
    {
        $query = $this->qb->table('transaksi');

        if ($status !== null && trim($status) !== '') {
            $query->where('status', '=', strtolower(trim($status)));
        }

        $baris = $query
            ->orderBy('tanggal_transaksi', 'DESC')
            ->orderBy('id_transaksi', 'DESC')
            ->get();

        return array_map(
            fn (array $row): Transaksi => $this->bangunTransaksiDenganDetail($row),
            $baris
        );
    }

    public function daftarRingkas(?string $status = null): array
    {
        return $this->qb->getDaftarTransaksiRingkas($status);
    }

    public function riwayatLengkap(?int $idTransaksi = null, ?string $kodePesanan = null): array
    {
        $kode = $kodePesanan !== null ? strtoupper(trim($kodePesanan)) : null;

        return $this->qb->getRiwayatTransaksi($idTransaksi, $kode);
    }

    public function cariById(int $id): ?Transaksi
    {
        $row = $this->qb->table('transaksi')
            ->where('id_transaksi', '=', $id)
            ->first();

        return $row === null ? null : $this->bangunTransaksiDenganDetail($row);
    }

    public function cariByKodePesanan(string $kodePesanan): ?Transaksi
    {
        $kode = strtoupper(trim($kodePesanan));

        $row = $this->qb->table('transaksi')
            ->where('kode_pesanan', '=', $kode)
            ->first();

        return $row === null ? null : $this->bangunTransaksiDenganDetail($row);
    }

    public function simpan(Transaksi $transaksi): int
    {
        $detailList = $transaksi->getDetail();

        if ($detailList === []) {
            throw new ValidationException('Transaksi harus memiliki minimal satu produk.');
        }

        if ($this->cariByKodePesanan($transaksi->getKodePesanan()) !== null) {
            throw new ValidationException('Kode pesanan sudah terdaftar.');
        }

        $pelanggan = $this->qb->table('pelanggan')
            ->select(['id_pelanggan'])
            ->where('id_pelanggan', '=', $transaksi->getIdPelanggan())
            ->first();

        if ($pelanggan === null) {
            throw new ValidationException('Pelanggan tidak ditemukan.');
        }

        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $stokSesudah = [];

            foreach ($detailList as $item) {
                $produkRow = $this->qb->table('produk')
                    ->select(['id_produk', 'nama_produk', 'jumlah_stok', 'status_aktif'])
                    ->where('id_produk', '=', $item->getIdProduk())
                    ->forUpdate()
                    ->first();

                if ($produkRow === null) {
                    throw new ValidationException(
                        "Produk {$item->getIdProduk()} tidak ditemukan."
                    );
                }

                if ((int) $produkRow['status_aktif'] !== 1) {
                    throw new ValidationException(
                        "Produk {$produkRow['nama_produk']} sedang tidak aktif."
                    );
                }

                $stokTersedia = (int) $produkRow['jumlah_stok'];

                if ($stokTersedia < $item->getJumlah()) {
                    throw new StokTidakCukupException(
                        "Stok {$produkRow['nama_produk']} tidak mencukupi (tersedia {$stokTersedia}, diminta {$item->getJumlah()})."
                    );
                }

                $stokSesudah[$item->getIdProduk()] = $stokTersedia - $item->getJumlah();
            }

            $headerData = $transaksi->toArray();
            unset($headerData['id_transaksi']);

            $this->qb->table('transaksi')->insert($headerData);
            $idTransaksi = $this->qb->lastInsertId();
            $transaksi->setIdTransaksi($idTransaksi);

            foreach ($detailList as $item) {
                $this->qb->table('detail_transaksi')->insert($item->toArray());

                $this->qb->table('produk')
                    ->where('id_produk', '=', $item->getIdProduk())
                    ->update(['jumlah_stok' => $stokSesudah[$item->getIdProduk()]]);

                $mutasi = new MutasiStok(
                    $item->getIdProduk(),
                    MutasiStok::JENIS_KELUAR,
                    $item->getJumlah(),
                    'Penjualan ' . $transaksi->getKodePesanan(),
                    $idTransaksi,
                    $transaksi->getTanggalTransaksi()
                );

                $this->qb->table('mutasi_stok')->insert($mutasi->toArray());
            }

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }

            return $idTransaksi;
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function ubahStatus(int $idTransaksi, string $statusBaru): void
    {
        $status = strtolower(trim($statusBaru));

        if (!in_array($status, Transaksi::DAFTAR_STATUS, true)) {
            throw new ValidationException(
                'Status transaksi harus salah satu dari: '
                . implode(', ', Transaksi::DAFTAR_STATUS) . '.'
            );
        }

        if ($status === Transaksi::STATUS_DIBATALKAN) {
            $this->batalkan($idTransaksi);
            return;
        }

        $row = $this->qb->table('transaksi')
            ->select(['id_transaksi', 'status'])
            ->where('id_transaksi', '=', $idTransaksi)
            ->first();

        if ($row === null) {
            throw new ValidationException('Transaksi tidak ditemukan.');
        }

        if ((string) $row['status'] === Transaksi::STATUS_DIBATALKAN) {
            throw new ValidationException(
                'Transaksi yang sudah dibatalkan tidak bisa diubah statusnya.'
            );
        }

        $this->qb->table('transaksi')
            ->where('id_transaksi', '=', $idTransaksi)
            ->update(['status' => $status]);
    }

    public function batalkan(int $idTransaksi, string $keterangan = 'Pembatalan pesanan'): void
    {
        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $row = $this->qb->table('transaksi')
                ->where('id_transaksi', '=', $idTransaksi)
                ->forUpdate()
                ->first();

            if ($row === null) {
                throw new ValidationException('Transaksi tidak ditemukan.');
            }

            if ((string) $row['status'] === Transaksi::STATUS_DIBATALKAN) {
                throw new ValidationException('Transaksi sudah dibatalkan sebelumnya.');
            }

            $detailRows = $this->qb->table('detail_transaksi')
                ->where('id_transaksi', '=', $idTransaksi)
                ->get();

            $this->qb->table('transaksi')
                ->where('id_transaksi', '=', $idTransaksi)
                ->update(['status' => Transaksi::STATUS_DIBATALKAN]);

            $catatan = trim($keterangan) !== '' ? trim($keterangan) : 'Pembatalan pesanan';

            foreach ($detailRows as $detail) {
                $idProduk = (string) $detail['id_produk'];
                $jumlah = (int) $detail['jumlah'];

                $produkRow = $this->qb->table('produk')
                    ->select(['jumlah_stok'])
                    ->where('id_produk', '=', $idProduk)
                    ->forUpdate()
                    ->first();

                if ($produkRow !== null) {
                    $stokBaru = (int) $produkRow['jumlah_stok'] + $jumlah;

                    $this->qb->table('produk')
                        ->where('id_produk', '=', $idProduk)
                        ->update(['jumlah_stok' => $stokBaru]);

                    $mutasi = new MutasiStok(
                        $idProduk,
                        MutasiStok::JENIS_MASUK,
                        $jumlah,
                        $catatan . ' (' . $row['kode_pesanan'] . ')',
                        $idTransaksi
                    );

                    $this->qb->table('mutasi_stok')->insert($mutasi->toArray());
                }
            }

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

    public function kodePesananBerikutnya(): string
    {
        $prefix = 'DSM-' . date('Ymd') . '-';

        $terakhir = $this->qb->table('transaksi')
            ->select(['kode_pesanan'])
            ->where('kode_pesanan', 'LIKE', $prefix . '%')
            ->orderBy('kode_pesanan', 'DESC')
            ->first();

        $urut = 1;

        if ($terakhir !== null) {
            $bagianNomor = substr((string) $terakhir['kode_pesanan'], strlen($prefix));
            if (ctype_digit($bagianNomor)) {
                $urut = (int) $bagianNomor + 1;
            }
        }

        return $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    private function bangunTransaksiDenganDetail(array $row): Transaksi
    {
        $idTransaksi = (int) $row['id_transaksi'];

        $detailRows = $this->qb->table('detail_transaksi')
            ->where('id_transaksi', '=', $idTransaksi)
            ->orderBy('id_produk', 'ASC')
            ->get();

        $detailList = array_map(
            fn (array $d): DetailTransaksi => new DetailTransaksi(
                (int) $d['id_transaksi'],
                (string) $d['id_produk'],
                (int) $d['jumlah'],
                (float) $d['harga_satuan']
            ),
            $detailRows
        );

        return new Transaksi(
            (string) $row['kode_pesanan'],
            (int) $row['id_pelanggan'],
            (string) $row['tanggal_transaksi'],
            (string) $row['metode_penjualan'],
            (string) $row['status'],
            $idTransaksi,
            $detailList
        );
    }
}
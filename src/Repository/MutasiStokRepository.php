<?php
declare(strict_types=1);

class MutasiStokRepository implements MutasiStokRepositoryInterface
{
    public function __construct(
        private QueryBuilder $qb,
        private PDO $pdo
    ) {
    }

    public function semua(?string $idProduk = null): array
    {
        $query = $this->qb->table('mutasi_stok');

        if ($idProduk !== null && trim($idProduk) !== '') {
            $query->where('id_produk', '=', strtoupper(trim($idProduk)));
        }

        $baris = $query
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id_mutasi', 'DESC')
            ->get();

        return array_map(fn (array $row): MutasiStok => $this->keEntity($row), $baris);
    }

    public function cariByTransaksi(int $idTransaksi): array
    {
        $baris = $this->qb->table('mutasi_stok')
            ->where('id_transaksi', '=', $idTransaksi)
            ->orderBy('id_mutasi', 'ASC')
            ->get();

        return array_map(fn (array $row): MutasiStok => $this->keEntity($row), $baris);
    }

    public function simpan(MutasiStok $mutasi): int
    {
        $data = $mutasi->toArray();
        unset($data['id_mutasi']);

        $this->qb->table('mutasi_stok')->insert($data);
        $idBaru = $this->qb->lastInsertId();
        $mutasi->setIdMutasi($idBaru);

        return $idBaru;
    }

    public function tambahStok(string $idProduk, int $jumlah, ?string $keterangan = null): int
    {
        $idBersih = strtoupper(trim($idProduk));

        if ($jumlah <= 0) {
            throw new ValidationException('Jumlah penambahan stok harus lebih dari 0.');
        }

        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $produk = $this->qb->table('produk')
                ->select(['jumlah_stok'])
                ->where('id_produk', '=', $idBersih)
                ->forUpdate()
                ->first();

            if ($produk === null) {
                throw new ValidationException('Produk tidak ditemukan.');
            }

            $stokBaru = (int) $produk['jumlah_stok'] + $jumlah;

            $this->qb->table('produk')
                ->where('id_produk', '=', $idBersih)
                ->update(['jumlah_stok' => $stokBaru]);

            $mutasi = new MutasiStok(
                $idBersih,
                MutasiStok::JENIS_MASUK,
                $jumlah,
                $keterangan ?? 'Penambahan stok'
            );

            $idMutasi = $this->simpan($mutasi);

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }

            return $idMutasi;
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function kurangiStok(
        string $idProduk,
        int $jumlah,
        ?string $keterangan = null,
        ?int $idTransaksi = null
    ): int {
        $idBersih = strtoupper(trim($idProduk));

        if ($jumlah <= 0) {
            throw new ValidationException('Jumlah pengurangan stok harus lebih dari 0.');
        }

        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $produk = $this->qb->table('produk')
                ->select(['nama_produk', 'jumlah_stok'])
                ->where('id_produk', '=', $idBersih)
                ->forUpdate()
                ->first();

            if ($produk === null) {
                throw new ValidationException('Produk tidak ditemukan.');
            }

            $stokTersedia = (int) $produk['jumlah_stok'];
            if ($stokTersedia < $jumlah) {
                throw new StokTidakCukupException(
                    "Stok {$produk['nama_produk']} tidak mencukupi (tersedia {$stokTersedia}, diminta {$jumlah})."
                );
            }

            $this->qb->table('produk')
                ->where('id_produk', '=', $idBersih)
                ->update(['jumlah_stok' => $stokTersedia - $jumlah]);

            $mutasi = new MutasiStok(
                $idBersih,
                MutasiStok::JENIS_KELUAR,
                $jumlah,
                $keterangan ?? 'Pengurangan stok',
                $idTransaksi
            );

            $idMutasi = $this->simpan($mutasi);

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }

            return $idMutasi;
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function sesuaikanStok(string $idProduk, int $stokBaru, ?string $keterangan = null): ?int
    {
        $idBersih = strtoupper(trim($idProduk));

        if ($stokBaru < 0) {
            throw new ValidationException('Stok baru tidak boleh negatif.');
        }

        $kelolaTransaksi = !$this->pdo->inTransaction();
        if ($kelolaTransaksi) {
            $this->pdo->beginTransaction();
        }

        try {
            $produk = $this->qb->table('produk')
                ->select(['jumlah_stok'])
                ->where('id_produk', '=', $idBersih)
                ->forUpdate()
                ->first();

            if ($produk === null) {
                throw new ValidationException('Produk tidak ditemukan.');
            }

            $stokLama = (int) $produk['jumlah_stok'];
            $selisih = abs($stokBaru - $stokLama);

            if ($selisih === 0) {
                if ($kelolaTransaksi) {
                    $this->pdo->commit();
                }

                return null;
            }

            $this->qb->table('produk')
                ->where('id_produk', '=', $idBersih)
                ->update(['jumlah_stok' => $stokBaru]);

            $info = "Penyesuaian stok dari {$stokLama} ke {$stokBaru}";
            if ($keterangan !== null && trim($keterangan) !== '') {
                $info .= ' (' . trim($keterangan) . ')';
            }

            $mutasi = new MutasiStok(
                $idBersih,
                MutasiStok::JENIS_PENYESUAIAN,
                $selisih,
                $info
            );

            $idMutasi = $this->simpan($mutasi);

            if ($kelolaTransaksi) {
                $this->pdo->commit();
            }

            return $idMutasi;
        } catch (Throwable $e) {
            if ($kelolaTransaksi && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    private function keEntity(array $row): MutasiStok
    {
        return new MutasiStok(
            (string) $row['id_produk'],
            (string) $row['jenis'],
            (int) $row['jumlah'],
            $row['keterangan'] !== null ? (string) $row['keterangan'] : null,
            $row['id_transaksi'] !== null ? (int) $row['id_transaksi'] : null,
            (string) $row['tanggal'],
            (int) $row['id_mutasi']
        );
    }
}
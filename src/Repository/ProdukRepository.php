<?php
declare(strict_types=1);

class ProdukRepository implements ProdukRepositoryInterface
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function semua(bool $hanyaAktif = false): array
    {
        $baris = $this->qb->getDaftarProdukDenganStok($hanyaAktif);

        return array_map(fn (array $row): Produk => $this->keEntity($row), $baris);
    }

    public function cariById(string $id): ?Produk
    {
        $idBersih = strtoupper(trim($id));
        $row = $this->qb->getProdukDenganStok($idBersih);

        return $row === null ? null : $this->keEntity($row);
    }

    public function simpan(Produk $produk): void
    {
        if ($this->cariById($produk->getIdProduk()) !== null) {
            throw new ValidationException('ID produk sudah terdaftar.');
        }

        $this->qb->table('produk')->insert($produk->toArray());
    }

    public function ubah(Produk $produk): void
    {
        if ($this->cariById($produk->getIdProduk()) === null) {
            throw new ValidationException('Produk yang akan diubah tidak ditemukan.');
        }

        $data = $produk->toArray();
        unset($data['id_produk']);

        $this->qb->table('produk')
            ->where('id_produk', '=', $produk->getIdProduk())
            ->update($data);
    }

    public function hapus(string $id): void
    {
        $idBersih = strtoupper(trim($id));

        if ($this->cariById($idBersih) === null) {
            throw new ValidationException('Produk tidak ditemukan.');
        }

        $dipakaiTransaksi = $this->qb->table('detail_transaksi')
            ->select(['id_produk'])
            ->where('id_produk', '=', $idBersih)
            ->first();

        if ($dipakaiTransaksi !== null) {
            throw new ValidationException(
                'Produk tidak bisa dihapus karena sudah dipakai dalam transaksi. Nonaktifkan produk saja.'
            );
        }

        $dipakaiMutasi = $this->qb->table('mutasi_stok')
            ->select(['id_mutasi'])
            ->where('id_produk', '=', $idBersih)
            ->first();

        if ($dipakaiMutasi !== null) {
            throw new ValidationException(
                'Produk tidak bisa dihapus karena sudah memiliki riwayat mutasi stok. Nonaktifkan produk saja.'
            );
        }

        $this->qb->table('produk')
            ->where('id_produk', '=', $idBersih)
            ->delete();
    }

    public function idBerikutnya(): string
    {
        $baris = $this->qb->table('produk')
            ->select(['id_produk'])
            ->where('id_produk', 'LIKE', 'P%')
            ->get();

        $maks = 0;

        foreach ($baris as $row) {
            if (preg_match('/^P(\d+)$/', (string) $row['id_produk'], $match) === 1) {
                $angka = (int) $match[1];
                if ($angka > $maks) {
                    $maks = $angka;
                }
            }
        }

        return 'P' . str_pad((string) ($maks + 1), 3, '0', STR_PAD_LEFT);
    }

    private function keEntity(array $row): Produk
    {
        return new Produk(
            (string) $row['id_produk'],
            (string) $row['tanggal_input'],
            (string) $row['nama_produk'],
            (float) $row['harga'],
            (int) $row['jumlah_stok'],
            $row['deskripsi'] !== null ? (string) $row['deskripsi'] : null,
            $row['gambar'] !== null ? (string) $row['gambar'] : null,
            (bool) (int) $row['status_aktif']
        );
    }
}
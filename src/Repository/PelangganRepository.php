<?php
declare(strict_types=1);

class PelangganRepository implements PelangganRepositoryInterface
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function semua(): array
    {
        $baris = $this->qb->table('pelanggan')
            ->orderBy('nama_pelanggan', 'ASC')
            ->get();

        return array_map(fn (array $row): Pelanggan => $this->keEntity($row), $baris);
    }

    public function cariById(int $id): ?Pelanggan
    {
        $row = $this->qb->table('pelanggan')
            ->where('id_pelanggan', '=', $id)
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function cariByNama(string $nama): ?Pelanggan
    {
        $row = $this->qb->table('pelanggan')
            ->where('nama_pelanggan', '=', trim($nama))
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function cariByTelepon(string $noTelepon): ?Pelanggan
    {
        $bersih = (string) preg_replace('/[\s\-]/', '', trim($noTelepon));

        $row = $this->qb->table('pelanggan')
            ->where('no_telepon', '=', $bersih)
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function simpan(Pelanggan $pelanggan): int
    {
        $data = $pelanggan->toArray();
        unset($data['id_pelanggan']);

        $this->qb->table('pelanggan')->insert($data);
        $idBaru = $this->qb->lastInsertId();
        $pelanggan->setIdPelanggan($idBaru);

        return $idBaru;
    }

    public function ubah(Pelanggan $pelanggan): void
    {
        $id = $pelanggan->getIdPelanggan();

        if ($id === null || $this->cariById($id) === null) {
            throw new ValidationException('Pelanggan yang akan diubah tidak ditemukan.');
        }

        $data = $pelanggan->toArray();
        unset($data['id_pelanggan']);

        $this->qb->table('pelanggan')
            ->where('id_pelanggan', '=', $id)
            ->update($data);
    }

    public function hapus(int $id): void
    {
        if ($this->cariById($id) === null) {
            throw new ValidationException('Pelanggan tidak ditemukan.');
        }

        $dipakai = $this->qb->table('transaksi')
            ->select(['id_transaksi'])
            ->where('id_pelanggan', '=', $id)
            ->first();

        if ($dipakai !== null) {
            throw new ValidationException(
                'Pelanggan tidak bisa dihapus karena sudah memiliki transaksi.'
            );
        }

        $this->qb->table('pelanggan')
            ->where('id_pelanggan', '=', $id)
            ->delete();
    }

    private function keEntity(array $row): Pelanggan
    {
        return new Pelanggan(
            (string) $row['nama_pelanggan'],
            (string) $row['no_telepon'],
            (string) $row['alamat'],
            $row['email'] !== null ? (string) $row['email'] : null,
            (int) $row['id_pelanggan']
        );
    }
}
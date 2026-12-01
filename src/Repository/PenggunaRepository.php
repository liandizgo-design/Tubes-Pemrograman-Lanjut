<?php
declare(strict_types=1);

class PenggunaRepository implements PenggunaRepositoryInterface
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function semua(): array
    {
        $baris = $this->qb->table('pengguna')
            ->orderBy('nama', 'ASC')
            ->get();

        return array_map(fn (array $row): Pengguna => $this->keEntity($row), $baris);
    }

    public function cariById(int $id): ?Pengguna
    {
        $row = $this->qb->table('pengguna')
            ->where('id_pengguna', '=', $id)
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function cariByUsername(string $username): ?Pengguna
    {
        $row = $this->qb->table('pengguna')
            ->where('username', '=', trim($username))
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function simpan(Pengguna $pengguna): int
    {
        if ($this->cariByUsername($pengguna->getUsername()) !== null) {
            throw new ValidationException('Username sudah digunakan.');
        }

        $data = $pengguna->toArray();
        unset($data['id_pengguna']);

        $this->qb->table('pengguna')->insert($data);
        $idBaru = $this->qb->lastInsertId();
        $pengguna->setIdPengguna($idBaru);

        return $idBaru;
    }

    public function ubah(Pengguna $pengguna): void
    {
        $id = $pengguna->getIdPengguna();

        if ($id === null || $this->cariById($id) === null) {
            throw new ValidationException('Pengguna tidak ditemukan.');
        }

        $pemilikUsername = $this->cariByUsername($pengguna->getUsername());
        if ($pemilikUsername !== null && $pemilikUsername->getIdPengguna() !== $id) {
            throw new ValidationException('Username sudah digunakan pengguna lain.');
        }

        $data = $pengguna->toArray();
        unset($data['id_pengguna']);

        $this->qb->table('pengguna')
            ->where('id_pengguna', '=', $id)
            ->update($data);
    }

    public function hapus(int $id): void
    {
        if ($this->cariById($id) === null) {
            throw new ValidationException('Pengguna tidak ditemukan.');
        }

        $dipakai = $this->qb->table('pembayaran')
            ->select(['id_pembayaran'])
            ->where('id_pengguna', '=', $id)
            ->first();

        if ($dipakai !== null) {
            throw new ValidationException(
                'Pengguna tidak bisa dihapus karena tercatat pada riwayat verifikasi pembayaran.'
            );
        }

        $this->qb->table('pengguna')
            ->where('id_pengguna', '=', $id)
            ->delete();
    }

    private function keEntity(array $row): Pengguna
    {
        return new Pengguna(
            (string) $row['nama'],
            (string) $row['username'],
            (string) $row['password_hash'],
            (string) $row['role'],
            (int) $row['id_pengguna']
        );
    }
}
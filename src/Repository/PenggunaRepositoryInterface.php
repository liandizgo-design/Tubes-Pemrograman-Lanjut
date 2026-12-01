<?php
declare(strict_types=1);

interface PenggunaRepositoryInterface
{
    /** @return Pengguna[] */
    public function semua(): array;

    public function cariById(int $id): ?Pengguna;

    public function cariByUsername(string $username): ?Pengguna;

    public function simpan(Pengguna $pengguna): int;

    public function ubah(Pengguna $pengguna): void;

    public function hapus(int $id): void;
}
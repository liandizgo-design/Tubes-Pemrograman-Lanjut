<?php
declare(strict_types=1);

interface PelangganRepositoryInterface
{
    /** @return Pelanggan[] */
    public function semua(): array;

    public function cariById(int $id): ?Pelanggan;

    public function cariByNama(string $nama): ?Pelanggan;

    public function cariByTelepon(string $noTelepon): ?Pelanggan;

    public function simpan(Pelanggan $pelanggan): int;

    public function ubah(Pelanggan $pelanggan): void;

    public function hapus(int $id): void;
}
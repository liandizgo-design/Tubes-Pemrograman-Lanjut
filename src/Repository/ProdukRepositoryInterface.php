<?php
declare(strict_types=1);

interface ProdukRepositoryInterface
{
    /** @return Produk[] */
    public function semua(bool $hanyaAktif = false): array;

    public function cariById(string $id): ?Produk;

    public function simpan(Produk $produk): void;

    public function ubah(Produk $produk): void;

    public function hapus(string $id): void;

    public function idBerikutnya(): string;
}
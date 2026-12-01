<?php
declare(strict_types=1);

interface MutasiStokRepositoryInterface
{
    /** @return MutasiStok[] */
    public function semua(?string $idProduk = null): array;

    /** @return MutasiStok[] */
    public function cariByTransaksi(int $idTransaksi): array;

    public function simpan(MutasiStok $mutasi): int;

    public function tambahStok(string $idProduk, int $jumlah, ?string $keterangan = null): int;

    public function kurangiStok(
        string $idProduk,
        int $jumlah,
        ?string $keterangan = null,
        ?int $idTransaksi = null
    ): int;

    public function sesuaikanStok(string $idProduk, int $stokBaru, ?string $keterangan = null): ?int;
}
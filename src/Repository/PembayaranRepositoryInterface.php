<?php
declare(strict_types=1);

interface PembayaranRepositoryInterface
{
    /** @return Pembayaran[] */
    public function semua(?string $statusVerifikasi = null): array;

    public function cariById(int $id): ?Pembayaran;

    /** @return Pembayaran[] */
    public function cariByTransaksi(int $idTransaksi): array;

    public function cariTerbaruByTransaksi(int $idTransaksi): ?Pembayaran;

    public function simpan(Pembayaran $pembayaran): int;

    public function verifikasi(
        int $idPembayaran,
        int $idPengguna,
        string $statusVerifikasi,
        ?string $catatan = null
    ): void;
}
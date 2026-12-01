<?php
declare(strict_types=1);

interface TransaksiRepositoryInterface
{
    /** @return Transaksi[] */
    public function semua(?string $status = null): array;

    /** @return array<int, array<string, mixed>> */
    public function daftarRingkas(?string $status = null): array;

    /** @return array<int, array<string, mixed>> */
    public function riwayatLengkap(?int $idTransaksi = null, ?string $kodePesanan = null): array;

    public function cariById(int $id): ?Transaksi;

    public function cariByKodePesanan(string $kodePesanan): ?Transaksi;

    public function simpan(Transaksi $transaksi): int;

    public function ubahStatus(int $idTransaksi, string $statusBaru): void;

    public function batalkan(int $idTransaksi, string $keterangan = 'Pembatalan pesanan'): void;

    public function kodePesananBerikutnya(): string;
}
<?php
declare(strict_types=1);

class DetailTransaksi extends BaseEntity
{
    public const MAKS_JUMLAH = 2147483647;
    public const MAKS_HARGA = 9999999999.99;

    private ?int $idTransaksi = null;
    private string $idProduk;
    private int $jumlah;
    private float $hargaSatuan;

    public function __construct(
        ?int $idTransaksi,
        string $idProduk,
        int $jumlah,
        float $hargaSatuan
    ) {
        $this->setIdTransaksi($idTransaksi);
        $this->setIdProduk($idProduk);
        $this->setJumlah($jumlah);
        $this->setHargaSatuan($hargaSatuan);
    }

    /**
     * Membuat detail dari object Produk dengan snapshot harga satuan saat transaksi.
     */
    public static function dariProduk(?int $idTransaksi, Produk $produk, int $jumlah): self
    {
        return new self(
            $idTransaksi,
            $produk->getIdProduk(),
            $jumlah,
            $produk->getHarga()
        );
    }

    public function getIdTransaksi(): ?int
    {
        return $this->idTransaksi;
    }

    public function getIdProduk(): string
    {
        return $this->idProduk;
    }

    public function getJumlah(): int
    {
        return $this->jumlah;
    }

    public function getHargaSatuan(): float
    {
        return $this->hargaSatuan;
    }

    /** Atribut turunan (3NF): dihitung dinamis, tidak disimpan di tabel. */
    public function getSubtotal(): float
    {
        return round($this->hargaSatuan * $this->jumlah, 2);
    }

    public function setIdTransaksi(?int $idTransaksi): void
    {
        if ($idTransaksi !== null && $idTransaksi <= 0) {
            throw new ValidationException('ID transaksi harus lebih dari 0.');
        }

        $this->idTransaksi = $idTransaksi;
    }

    public function setIdProduk(string $idProduk): void
    {
        $id = strtoupper(trim($idProduk));

        if (preg_match(Produk::POLA_ID, $id) !== 1) {
            throw new ValidationException(
                'ID produk harus 2-10 karakter: diawali huruf, lalu huruf kapital atau angka.'
            );
        }

        $this->idProduk = $id;
    }

    public function setJumlah(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new ValidationException('Jumlah harus lebih dari 0.');
        }
        if ($jumlah > self::MAKS_JUMLAH) {
            throw new ValidationException('Jumlah melebihi batas yang diizinkan.');
        }

        $this->jumlah = $jumlah;
    }

    public function setHargaSatuan(float $hargaSatuan): void
    {
        if (is_nan($hargaSatuan) || is_infinite($hargaSatuan)) {
            throw new ValidationException('Harga satuan harus berupa angka yang valid.');
        }
        if ($hargaSatuan < 0) {
            throw new ValidationException('Harga satuan tidak boleh negatif.');
        }
        if ($hargaSatuan > self::MAKS_HARGA) {
            throw new ValidationException('Harga satuan melebihi batas yang diizinkan.');
        }

        $this->hargaSatuan = round($hargaSatuan, 2);
    }

    public function isValid(): bool
    {
        return ($this->idTransaksi === null || $this->idTransaksi > 0)
            && preg_match(Produk::POLA_ID, $this->idProduk) === 1
            && $this->jumlah > 0
            && $this->hargaSatuan >= 0;
    }

    public function toArray(): array
    {
        $data = [
            'id_produk'    => $this->idProduk,
            'jumlah'       => $this->jumlah,
            'harga_satuan' => $this->hargaSatuan,
        ];

        if ($this->idTransaksi !== null) {
            $data['id_transaksi'] = $this->idTransaksi;
        }

        return $data;
    }
}
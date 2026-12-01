<?php
declare(strict_types=1);

class Produk extends BaseEntity
{
    public const MAKS_NAMA = 100;
    public const MAKS_GAMBAR = 255;
    public const MAKS_HARGA = 9999999999.99;
    public const MAKS_STOK = 2147483647;
    public const FORMAT_TANGGAL = 'Y-m-d';
    public const POLA_ID = '/^[A-Z][A-Z0-9]{1,9}$/';

    private string $idProduk;
    private string $namaProduk;
    private ?string $deskripsi = null;
    private float $harga;
    private ?string $gambar = null;
    private int $jumlahStok = 0;
    private bool $statusAktif = true;
    private string $tanggalInput;

    public function __construct(
        string $idProduk,
        string $tanggalInput,
        string $namaProduk,
        float $harga,
        int $jumlahStok = 0,
        ?string $deskripsi = null,
        ?string $gambar = null,
        bool $statusAktif = true
    ) {
        $this->setIdProduk($idProduk);
        $this->setTanggalInput($tanggalInput);
        $this->setNamaProduk($namaProduk);
        $this->setHarga($harga);
        $this->setJumlahStok($jumlahStok);
        $this->setDeskripsi($deskripsi);
        $this->setGambar($gambar);
        $this->setStatusAktif($statusAktif);
    }

    public function getIdProduk(): string
    {
        return $this->idProduk;
    }

    public function getTanggalInput(): string
    {
        return $this->tanggalInput;
    }

    public function getNamaProduk(): string
    {
        return $this->namaProduk;
    }

    public function getDeskripsi(): ?string
    {
        return $this->deskripsi;
    }

    public function getHarga(): float
    {
        return $this->harga;
    }

    public function getGambar(): ?string
    {
        return $this->gambar;
    }

    public function getJumlahStok(): int
    {
        return $this->jumlahStok;
    }

    public function isStatusAktif(): bool
    {
        return $this->statusAktif;
    }

    public function setIdProduk(string $idProduk): void
    {
        $id = strtoupper(trim($idProduk));

        if (preg_match(self::POLA_ID, $id) !== 1) {
            throw new ValidationException(
                'ID produk harus 2-10 karakter: diawali huruf, lalu huruf kapital atau angka.'
            );
        }

        $this->idProduk = $id;
    }

    public function setTanggalInput(string $tanggalInput): void
    {
        $tanggal = trim($tanggalInput);
        $obj = DateTimeImmutable::createFromFormat('!' . self::FORMAT_TANGGAL, $tanggal);

        if ($obj === false || $obj->format(self::FORMAT_TANGGAL) !== $tanggal) {
            throw new ValidationException('Tanggal input harus berformat YYYY-MM-DD dan valid.');
        }

        $this->tanggalInput = $tanggal;
    }

    public function setNamaProduk(string $namaProduk): void
    {
        $nama = $this->bersihkanTeks($namaProduk);

        if ($nama === '') {
            throw new ValidationException('Nama produk tidak boleh kosong.');
        }
        if (mb_strlen($nama) > self::MAKS_NAMA) {
            throw new ValidationException(
                'Nama produk maksimal ' . self::MAKS_NAMA . ' karakter.'
            );
        }

        $this->namaProduk = $nama;
    }

    public function setDeskripsi(?string $deskripsi): void
    {
        if ($deskripsi === null || trim($deskripsi) === '') {
            $this->deskripsi = null;
            return;
        }

        $this->deskripsi = trim($deskripsi);
    }

    public function setHarga(float $harga): void
    {
        if (is_nan($harga) || is_infinite($harga)) {
            throw new ValidationException('Harga harus berupa angka yang valid.');
        }
        if ($harga < 0) {
            throw new ValidationException('Harga tidak boleh negatif.');
        }
        if ($harga > self::MAKS_HARGA) {
            throw new ValidationException('Harga melebihi batas yang diizinkan.');
        }

        $this->harga = round($harga, 2);
    }

    public function setGambar(?string $gambar): void
    {
        if ($gambar === null || trim($gambar) === '') {
            $this->gambar = null;
            return;
        }

        $bersih = trim($gambar);
        if (mb_strlen($bersih) > self::MAKS_GAMBAR) {
            throw new ValidationException(
                'Nama/path gambar maksimal ' . self::MAKS_GAMBAR . ' karakter.'
            );
        }

        $this->gambar = $bersih;
    }

    public function setJumlahStok(int $jumlahStok): void
    {
        if ($jumlahStok < 0) {
            throw new ValidationException('Jumlah stok tidak boleh negatif.');
        }
        if ($jumlahStok > self::MAKS_STOK) {
            throw new ValidationException('Jumlah stok melebihi batas yang diizinkan.');
        }

        $this->jumlahStok = $jumlahStok;
    }

    public function setStatusAktif(bool $statusAktif): void
    {
        $this->statusAktif = $statusAktif;
    }

    public function isValid(): bool
    {
        return preg_match(self::POLA_ID, $this->idProduk) === 1
            && $this->namaProduk !== ''
            && $this->harga >= 0
            && $this->jumlahStok >= 0;
    }

    public function toArray(): array
    {
        return [
            'id_produk'     => $this->idProduk,
            'nama_produk'   => $this->namaProduk,
            'deskripsi'     => $this->deskripsi,
            'harga'         => $this->harga,
            'gambar'        => $this->gambar,
            'jumlah_stok'   => $this->jumlahStok,
            'status_aktif'  => $this->statusAktif ? 1 : 0,
            'tanggal_input' => $this->tanggalInput,
        ];
    }
}
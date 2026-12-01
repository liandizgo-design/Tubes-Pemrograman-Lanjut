<?php
declare(strict_types=1);

class MutasiStok extends BaseEntity
{
    public const JENIS_MASUK       = 'masuk';
    public const JENIS_KELUAR      = 'keluar';
    public const JENIS_PENYESUAIAN = 'penyesuaian';

    public const DAFTAR_JENIS = [
        self::JENIS_MASUK,
        self::JENIS_KELUAR,
        self::JENIS_PENYESUAIAN,
    ];

    public const MAKS_JUMLAH = 2147483647;
    public const MAKS_KETERANGAN = 255;
    public const FORMAT_DATETIME = 'Y-m-d H:i:s';

    private ?int $idMutasi = null;
    private string $idProduk;
    private ?int $idTransaksi = null;
    private string $jenis;
    private int $jumlah;
    private string $tanggal;
    private ?string $keterangan = null;

    public function __construct(
        string $idProduk,
        string $jenis,
        int $jumlah,
        ?string $keterangan = null,
        ?int $idTransaksi = null,
        ?string $tanggal = null,
        ?int $idMutasi = null
    ) {
        $this->setIdMutasi($idMutasi);
        $this->setIdProduk($idProduk);
        $this->setIdTransaksi($idTransaksi);
        $this->setJenis($jenis);
        $this->setJumlah($jumlah);
        $this->setTanggal($tanggal ?? date(self::FORMAT_DATETIME));
        $this->setKeterangan($keterangan);
    }

    public function getIdMutasi(): ?int
    {
        return $this->idMutasi;
    }

    public function getIdProduk(): string
    {
        return $this->idProduk;
    }

    public function getIdTransaksi(): ?int
    {
        return $this->idTransaksi;
    }

    public function getJenis(): string
    {
        return $this->jenis;
    }

    public function getJumlah(): int
    {
        return $this->jumlah;
    }

    public function getTanggal(): string
    {
        return $this->tanggal;
    }

    public function getKeterangan(): ?string
    {
        return $this->keterangan;
    }

    public function setIdMutasi(?int $idMutasi): void
    {
        if ($idMutasi !== null && $idMutasi <= 0) {
            throw new ValidationException('ID mutasi harus lebih dari 0.');
        }

        $this->idMutasi = $idMutasi;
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

    public function setIdTransaksi(?int $idTransaksi): void
    {
        if ($idTransaksi !== null && $idTransaksi <= 0) {
            throw new ValidationException('ID transaksi harus lebih dari 0.');
        }

        $this->idTransaksi = $idTransaksi;
    }

    public function setJenis(string $jenis): void
    {
        $nilai = strtolower(trim($jenis));

        if (!in_array($nilai, self::DAFTAR_JENIS, true)) {
            throw new ValidationException(
                'Jenis mutasi harus salah satu dari: '
                . implode(', ', self::DAFTAR_JENIS) . '.'
            );
        }

        $this->jenis = $nilai;
    }

    public function setJumlah(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new ValidationException('Jumlah mutasi stok harus lebih dari 0.');
        }
        if ($jumlah > self::MAKS_JUMLAH) {
            throw new ValidationException('Jumlah mutasi stok melebihi batas yang diizinkan.');
        }

        $this->jumlah = $jumlah;
    }

    public function setTanggal(string $tanggal): void
    {
        $bersih = trim($tanggal);
        $dt = DateTimeImmutable::createFromFormat('!' . self::FORMAT_DATETIME, $bersih);

        if ($dt === false || $dt->format(self::FORMAT_DATETIME) !== $bersih) {
            throw new ValidationException(
                'Tanggal mutasi harus berformat YYYY-MM-DD HH:MM:SS dan valid.'
            );
        }

        $this->tanggal = $bersih;
    }

    public function setKeterangan(?string $keterangan): void
    {
        if ($keterangan === null || trim($keterangan) === '') {
            $this->keterangan = null;
            return;
        }

        $bersih = $this->bersihkanTeks($keterangan);
        if (mb_strlen($bersih) > self::MAKS_KETERANGAN) {
            throw new ValidationException(
                'Keterangan maksimal ' . self::MAKS_KETERANGAN . ' karakter.'
            );
        }

        $this->keterangan = $bersih;
    }

    public function isValid(): bool
    {
        return preg_match(Produk::POLA_ID, $this->idProduk) === 1
            && in_array($this->jenis, self::DAFTAR_JENIS, true)
            && $this->jumlah > 0;
    }

    public function toArray(): array
    {
        $data = [
            'id_produk'    => $this->idProduk,
            'id_transaksi' => $this->idTransaksi,
            'jenis'        => $this->jenis,
            'jumlah'       => $this->jumlah,
            'tanggal'      => $this->tanggal,
            'keterangan'   => $this->keterangan,
        ];

        if ($this->idMutasi !== null) {
            $data['id_mutasi'] = $this->idMutasi;
        }

        return $data;
    }
}
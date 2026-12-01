<?php
declare(strict_types=1);

class Transaksi extends BaseEntity
{
    public const METODE_WEBSITE  = 'Website';
    public const METODE_WHATSAPP = 'WhatsApp';
    public const METODE_SHOPEE   = 'Shopee';
    public const METODE_TIKTOK   = 'TikTok Shop';
    public const METODE_OFFLINE  = 'Offline';

    public const DAFTAR_METODE = [
        self::METODE_WEBSITE,
        self::METODE_WHATSAPP,
        self::METODE_SHOPEE,
        self::METODE_TIKTOK,
        self::METODE_OFFLINE,
    ];

    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_SELESAI             = 'selesai';
    public const STATUS_DIBATALKAN          = 'dibatalkan';

    public const DAFTAR_STATUS = [
        self::STATUS_MENUNGGU_PEMBAYARAN,
        self::STATUS_MENUNGGU_VERIFIKASI,
        self::STATUS_SELESAI,
        self::STATUS_DIBATALKAN,
    ];

    public const POLA_KODE_PESANAN = '/^[A-Z0-9\-]{4,25}$/';
    public const FORMAT_DATETIME = 'Y-m-d H:i:s';
    public const FORMAT_DATE = 'Y-m-d';

    private ?int $idTransaksi = null;
    private string $kodePesanan;
    private int $idPelanggan;
    private string $tanggalTransaksi;
    private string $metodePenjualan;
    private string $status;

    /** @var array<string, DetailTransaksi> dikunci dengan id_produk */
    private array $detail = [];

    public function __construct(
        string $kodePesanan,
        int $idPelanggan,
        ?string $tanggalTransaksi = null,
        string $metodePenjualan = self::METODE_WEBSITE,
        string $status = self::STATUS_MENUNGGU_PEMBAYARAN,
        ?int $idTransaksi = null,
        array $detail = []
    ) {
        $this->setIdTransaksi($idTransaksi);
        $this->setKodePesanan($kodePesanan);
        $this->setIdPelanggan($idPelanggan);
        $this->setTanggalTransaksi($tanggalTransaksi ?? date(self::FORMAT_DATETIME));
        $this->setMetodePenjualan($metodePenjualan);
        $this->setStatus($status);

        foreach ($detail as $item) {
            $this->tambahDetail($item);
        }
    }

    public function getIdTransaksi(): ?int
    {
        return $this->idTransaksi;
    }

    public function getKodePesanan(): string
    {
        return $this->kodePesanan;
    }

    public function getIdPelanggan(): int
    {
        return $this->idPelanggan;
    }

    public function getTanggalTransaksi(): string
    {
        return $this->tanggalTransaksi;
    }

    public function getMetodePenjualan(): string
    {
        return $this->metodePenjualan;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /** @return DetailTransaksi[] */
    public function getDetail(): array
    {
        return array_values($this->detail);
    }

    public function setIdTransaksi(?int $idTransaksi): void
    {
        if ($idTransaksi !== null && $idTransaksi <= 0) {
            throw new ValidationException('ID transaksi harus lebih dari 0.');
        }

        $this->idTransaksi = $idTransaksi;

        if ($idTransaksi !== null) {
            foreach ($this->detail as $item) {
                $item->setIdTransaksi($idTransaksi);
            }
        }
    }

    public function setKodePesanan(string $kodePesanan): void
    {
        $kode = strtoupper(trim($kodePesanan));

        if (preg_match(self::POLA_KODE_PESANAN, $kode) !== 1) {
            throw new ValidationException(
                'Kode pesanan harus 4-25 karakter (huruf kapital, angka, atau tanda hubung).'
            );
        }

        $this->kodePesanan = $kode;
    }

    public function setIdPelanggan(int $idPelanggan): void
    {
        if ($idPelanggan <= 0) {
            throw new ValidationException('ID pelanggan harus lebih dari 0.');
        }

        $this->idPelanggan = $idPelanggan;
    }

    public function setTanggalTransaksi(string $tanggalTransaksi): void
    {
        $tanggal = trim($tanggalTransaksi);

        $dt = DateTimeImmutable::createFromFormat('!' . self::FORMAT_DATETIME, $tanggal);
        if ($dt !== false && $dt->format(self::FORMAT_DATETIME) === $tanggal) {
            $this->tanggalTransaksi = $tanggal;
            return;
        }

        $dateOnly = DateTimeImmutable::createFromFormat('!' . self::FORMAT_DATE, $tanggal);
        if ($dateOnly !== false && $dateOnly->format(self::FORMAT_DATE) === $tanggal) {
            $this->tanggalTransaksi = $tanggal . ' 00:00:00';
            return;
        }

        throw new ValidationException(
            'Tanggal transaksi harus berformat YYYY-MM-DD HH:MM:SS atau YYYY-MM-DD dan valid.'
        );
    }

    public function setMetodePenjualan(string $metodePenjualan): void
    {
        $input = $this->bersihkanTeks($metodePenjualan);

        foreach (self::DAFTAR_METODE as $metode) {
            if (strcasecmp($input, $metode) === 0) {
                $this->metodePenjualan = $metode;
                return;
            }
        }

        throw new ValidationException(
            'Metode penjualan harus salah satu dari: '
            . implode(', ', self::DAFTAR_METODE) . '.'
        );
    }

    public function setStatus(string $status): void
    {
        $nilai = strtolower(trim($status));

        if (!in_array($nilai, self::DAFTAR_STATUS, true)) {
            throw new ValidationException(
                'Status transaksi harus salah satu dari: '
                . implode(', ', self::DAFTAR_STATUS) . '.'
            );
        }

        $this->status = $nilai;
    }

    public function tambahDetail(DetailTransaksi $detail): self
    {
        if (
            $this->idTransaksi !== null
            && $detail->getIdTransaksi() !== null
            && $detail->getIdTransaksi() !== $this->idTransaksi
        ) {
            throw new ValidationException(
                "Detail milik transaksi #{$detail->getIdTransaksi()}, bukan #{$this->idTransaksi}."
            );
        }

        if (isset($this->detail[$detail->getIdProduk()])) {
            throw new ValidationException(
                "Produk {$detail->getIdProduk()} sudah ada pada transaksi ini."
            );
        }

        if ($this->idTransaksi !== null && $detail->getIdTransaksi() === null) {
            $detail->setIdTransaksi($this->idTransaksi);
        }

        $this->detail[$detail->getIdProduk()] = $detail;

        return $this;
    }

    /** Atribut turunan (3NF): total dihitung dari detail. */
    public function hitungTotal(): float
    {
        $total = 0.0;
        foreach ($this->detail as $item) {
            $total += $item->getSubtotal();
        }

        return round($total, 2);
    }

    public function isValid(): bool
    {
        return preg_match(self::POLA_KODE_PESANAN, $this->kodePesanan) === 1
            && $this->idPelanggan > 0
            && in_array($this->metodePenjualan, self::DAFTAR_METODE, true)
            && in_array($this->status, self::DAFTAR_STATUS, true);
    }

    public function toArray(): array
    {
        $data = [
            'kode_pesanan'      => $this->kodePesanan,
            'id_pelanggan'      => $this->idPelanggan,
            'tanggal_transaksi' => $this->tanggalTransaksi,
            'metode_penjualan'  => $this->metodePenjualan,
            'status'            => $this->status,
        ];

        if ($this->idTransaksi !== null) {
            $data['id_transaksi'] = $this->idTransaksi;
        }

        return $data;
    }

    public function toArrayDetail(): array
    {
        return array_map(
            fn(DetailTransaksi $item): array => $item->toArray(),
            $this->getDetail()
        );
    }
}
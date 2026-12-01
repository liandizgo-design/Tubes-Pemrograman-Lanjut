<?php
declare(strict_types=1);

class Pembayaran extends BaseEntity
{
    public const STATUS_MENUNGGU  = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK   = 'ditolak';

    public const DAFTAR_STATUS = [
        self::STATUS_MENUNGGU,
        self::STATUS_DISETUJUI,
        self::STATUS_DITOLAK,
    ];

    public const MAKS_FILE = 255;
    public const MAKS_CATATAN = 255;
    public const FORMAT_DATETIME = 'Y-m-d H:i:s';

    private ?int $idPembayaran = null;
    private int $idTransaksi;
    private ?int $idPengguna = null;
    private string $fileBukti;
    private string $tanggalUpload;
    private string $statusVerifikasi;
    private ?string $tanggalVerifikasi = null;
    private ?string $catatan = null;

    public function __construct(
        int $idTransaksi,
        string $fileBukti,
        string $statusVerifikasi = self::STATUS_MENUNGGU,
        ?string $tanggalUpload = null,
        ?int $idPengguna = null,
        ?string $tanggalVerifikasi = null,
        ?string $catatan = null,
        ?int $idPembayaran = null
    ) {
        $this->setIdPembayaran($idPembayaran);
        $this->setIdTransaksi($idTransaksi);
        $this->setIdPengguna($idPengguna);
        $this->setFileBukti($fileBukti);
        $this->setTanggalUpload($tanggalUpload ?? date(self::FORMAT_DATETIME));
        $this->setStatusVerifikasi($statusVerifikasi);
        $this->setTanggalVerifikasi($tanggalVerifikasi);
        $this->setCatatan($catatan);
    }

    public function getIdPembayaran(): ?int
    {
        return $this->idPembayaran;
    }

    public function getIdTransaksi(): int
    {
        return $this->idTransaksi;
    }

    public function getIdPengguna(): ?int
    {
        return $this->idPengguna;
    }

    public function getFileBukti(): string
    {
        return $this->fileBukti;
    }

    public function getTanggalUpload(): string
    {
        return $this->tanggalUpload;
    }

    public function getStatusVerifikasi(): string
    {
        return $this->statusVerifikasi;
    }

    public function getTanggalVerifikasi(): ?string
    {
        return $this->tanggalVerifikasi;
    }

    public function getCatatan(): ?string
    {
        return $this->catatan;
    }

    public function setIdPembayaran(?int $idPembayaran): void
    {
        if ($idPembayaran !== null && $idPembayaran <= 0) {
            throw new ValidationException('ID pembayaran harus lebih dari 0.');
        }

        $this->idPembayaran = $idPembayaran;
    }

    public function setIdTransaksi(int $idTransaksi): void
    {
        if ($idTransaksi <= 0) {
            throw new ValidationException('ID transaksi harus lebih dari 0.');
        }

        $this->idTransaksi = $idTransaksi;
    }

    public function setIdPengguna(?int $idPengguna): void
    {
        if ($idPengguna !== null && $idPengguna <= 0) {
            throw new ValidationException('ID pengguna harus lebih dari 0.');
        }

        $this->idPengguna = $idPengguna;
    }

    public function setFileBukti(string $fileBukti): void
    {
        $bersih = trim($fileBukti);

        if ($bersih === '') {
            throw new ValidationException('File bukti pembayaran tidak boleh kosong.');
        }
        if (mb_strlen($bersih) > self::MAKS_FILE) {
            throw new ValidationException(
                'Path file bukti maksimal ' . self::MAKS_FILE . ' karakter.'
            );
        }

        $this->fileBukti = $bersih;
    }

    public function setTanggalUpload(string $tanggalUpload): void
    {
        $this->tanggalUpload = $this->validasiDatetime($tanggalUpload, 'Tanggal upload');
    }

    public function setStatusVerifikasi(string $statusVerifikasi): void
    {
        $nilai = strtolower(trim($statusVerifikasi));

        if (!in_array($nilai, self::DAFTAR_STATUS, true)) {
            throw new ValidationException(
                'Status verifikasi harus salah satu dari: '
                . implode(', ', self::DAFTAR_STATUS) . '.'
            );
        }

        $this->statusVerifikasi = $nilai;
    }

    public function setTanggalVerifikasi(?string $tanggalVerifikasi): void
    {
        if ($tanggalVerifikasi === null || trim($tanggalVerifikasi) === '') {
            $this->tanggalVerifikasi = null;
            return;
        }

        $this->tanggalVerifikasi = $this->validasiDatetime($tanggalVerifikasi, 'Tanggal verifikasi');
    }

    public function setCatatan(?string $catatan): void
    {
        if ($catatan === null || trim($catatan) === '') {
            $this->catatan = null;
            return;
        }

        $bersih = $this->bersihkanTeks($catatan);
        if (mb_strlen($bersih) > self::MAKS_CATATAN) {
            throw new ValidationException(
                'Catatan maksimal ' . self::MAKS_CATATAN . ' karakter.'
            );
        }

        $this->catatan = $bersih;
    }

    public function isValid(): bool
    {
        return $this->idTransaksi > 0
            && $this->fileBukti !== ''
            && in_array($this->statusVerifikasi, self::DAFTAR_STATUS, true);
    }

    public function toArray(): array
    {
        $data = [
            'id_transaksi'       => $this->idTransaksi,
            'id_pengguna'        => $this->idPengguna,
            'file_bukti'         => $this->fileBukti,
            'tanggal_upload'     => $this->tanggalUpload,
            'status_verifikasi'  => $this->statusVerifikasi,
            'tanggal_verifikasi' => $this->tanggalVerifikasi,
            'catatan'            => $this->catatan,
        ];

        if ($this->idPembayaran !== null) {
            $data['id_pembayaran'] = $this->idPembayaran;
        }

        return $data;
    }

    private function validasiDatetime(string $nilai, string $label): string
    {
        $bersih = trim($nilai);
        $dt = DateTimeImmutable::createFromFormat('!' . self::FORMAT_DATETIME, $bersih);

        if ($dt === false || $dt->format(self::FORMAT_DATETIME) !== $bersih) {
            throw new ValidationException(
                $label . ' harus berformat YYYY-MM-DD HH:MM:SS dan valid.'
            );
        }

        return $bersih;
    }
}
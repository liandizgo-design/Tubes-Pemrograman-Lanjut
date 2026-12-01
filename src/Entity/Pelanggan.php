<?php
declare(strict_types=1);

class Pelanggan extends BaseEntity
{
    public const MAKS_NAMA = 100;
    public const MAKS_ALAMAT = 255;
    public const MAKS_EMAIL = 100;
    public const POLA_TELEPON = '/^\+?[0-9]{8,15}$/';

    private ?int $idPelanggan = null;
    private string $namaPelanggan;
    private string $noTelepon;
    private string $alamat;
    private ?string $email = null;

    public function __construct(
        string $namaPelanggan,
        string $noTelepon,
        string $alamat,
        ?string $email = null,
        ?int $idPelanggan = null
    ) {
        $this->setIdPelanggan($idPelanggan);
        $this->setNamaPelanggan($namaPelanggan);
        $this->setNoTelepon($noTelepon);
        $this->setAlamat($alamat);
        $this->setEmail($email);
    }

    public function getIdPelanggan(): ?int
    {
        return $this->idPelanggan;
    }

    public function getNamaPelanggan(): string
    {
        return $this->namaPelanggan;
    }

    public function getNoTelepon(): string
    {
        return $this->noTelepon;
    }

    public function getAlamat(): string
    {
        return $this->alamat;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setIdPelanggan(?int $idPelanggan): void
    {
        if ($idPelanggan !== null && $idPelanggan <= 0) {
            throw new ValidationException('ID pelanggan harus lebih dari 0.');
        }

        $this->idPelanggan = $idPelanggan;
    }

    public function setNamaPelanggan(string $namaPelanggan): void
    {
        $nama = $this->bersihkanTeks($namaPelanggan);

        if ($nama === '') {
            throw new ValidationException('Nama pelanggan tidak boleh kosong.');
        }
        if (mb_strlen($nama) > self::MAKS_NAMA) {
            throw new ValidationException(
                'Nama pelanggan maksimal ' . self::MAKS_NAMA . ' karakter.'
            );
        }

        $this->namaPelanggan = $nama;
    }

    public function setNoTelepon(string $noTelepon): void
    {
        $bersih = (string) preg_replace('/[\s\-]/', '', trim($noTelepon));

        if ($bersih === '' || preg_match(self::POLA_TELEPON, $bersih) !== 1) {
            throw new ValidationException(
                'No telepon wajib diisi dan harus 8-15 digit angka (boleh diawali +).'
            );
        }

        $this->noTelepon = $bersih;
    }

    public function setAlamat(string $alamat): void
    {
        $bersih = $this->bersihkanTeks($alamat);

        if ($bersih === '') {
            throw new ValidationException('Alamat pelanggan tidak boleh kosong.');
        }
        if (mb_strlen($bersih) > self::MAKS_ALAMAT) {
            throw new ValidationException(
                'Alamat maksimal ' . self::MAKS_ALAMAT . ' karakter.'
            );
        }

        $this->alamat = $bersih;
    }

    public function setEmail(?string $email): void
    {
        if ($email === null || trim($email) === '') {
            $this->email = null;
            return;
        }

        $bersih = strtolower(trim($email));

        if (mb_strlen($bersih) > self::MAKS_EMAIL) {
            throw new ValidationException(
                'Email maksimal ' . self::MAKS_EMAIL . ' karakter.'
            );
        }
        if (filter_var($bersih, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException('Format email tidak valid.');
        }

        $this->email = $bersih;
    }

    public function isValid(): bool
    {
        return $this->namaPelanggan !== ''
            && preg_match(self::POLA_TELEPON, $this->noTelepon) === 1
            && $this->alamat !== '';
    }

    public function toArray(): array
    {
        $data = [
            'nama_pelanggan' => $this->namaPelanggan,
            'no_telepon'     => $this->noTelepon,
            'alamat'         => $this->alamat,
            'email'          => $this->email,
        ];

        if ($this->idPelanggan !== null) {
            $data['id_pelanggan'] = $this->idPelanggan;
        }

        return $data;
    }
}
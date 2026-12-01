<?php
declare(strict_types=1);

class Pengguna extends BaseEntity
{
    public const MAKS_NAMA = 100;
    public const MAKS_ROLE = 20;
    public const POLA_USERNAME = '/^[a-zA-Z0-9_.-]{3,50}$/';

    private ?int $idPengguna = null;
    private string $nama;
    private string $username;
    private string $passwordHash;
    private string $role;

    public function __construct(
        string $nama,
        string $username,
        string $passwordHash,
        string $role = 'admin',
        ?int $idPengguna = null
    ) {
        $this->setIdPengguna($idPengguna);
        $this->setNama($nama);
        $this->setUsername($username);
        $this->setPasswordHash($passwordHash);
        $this->setRole($role);
    }

    public function getIdPengguna(): ?int
    {
        return $this->idPengguna;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function verifikasiPassword(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->passwordHash);
    }

    public function setIdPengguna(?int $idPengguna): void
    {
        if ($idPengguna !== null && $idPengguna <= 0) {
            throw new ValidationException('ID pengguna harus lebih dari 0.');
        }

        $this->idPengguna = $idPengguna;
    }

    public function setNama(string $nama): void
    {
        $bersih = $this->bersihkanTeks($nama);

        if ($bersih === '') {
            throw new ValidationException('Nama pengguna tidak boleh kosong.');
        }
        if (mb_strlen($bersih) > self::MAKS_NAMA) {
            throw new ValidationException(
                'Nama pengguna maksimal ' . self::MAKS_NAMA . ' karakter.'
            );
        }

        $this->nama = $bersih;
    }

    public function setUsername(string $username): void
    {
        $bersih = trim($username);

        if (preg_match(self::POLA_USERNAME, $bersih) !== 1) {
            throw new ValidationException(
                'Username harus 3-50 karakter (huruf, angka, titik, underscore, atau tanda hubung).'
            );
        }

        $this->username = $bersih;
    }

    public function setPasswordHash(string $passwordHash): void
    {
        if (trim($passwordHash) === '') {
            throw new ValidationException('Password hash tidak boleh kosong.');
        }

        $this->passwordHash = $passwordHash;
    }

    public function setRole(string $role): void
    {
        $bersih = strtolower($this->bersihkanTeks($role));

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_ROLE) {
            throw new ValidationException(
                'Role wajib diisi dan maksimal ' . self::MAKS_ROLE . ' karakter.'
            );
        }

        $this->role = $bersih;
    }

    public function isValid(): bool
    {
        return $this->nama !== ''
            && preg_match(self::POLA_USERNAME, $this->username) === 1
            && $this->passwordHash !== ''
            && $this->role !== '';
    }

    public function toArray(): array
    {
        $data = [
            'nama'          => $this->nama,
            'username'      => $this->username,
            'password_hash' => $this->passwordHash,
            'role'          => $this->role,
        ];

        if ($this->idPengguna !== null) {
            $data['id_pengguna'] = $this->idPengguna;
        }

        return $data;
    }
}
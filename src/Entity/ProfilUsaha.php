<?php
declare(strict_types=1);

class ProfilUsaha extends BaseEntity
{
    public const MAKS_NAMA_USAHA = 100;
    public const MAKS_ALAMAT = 255;
    public const MAKS_JAM = 100;
    public const MAKS_BANK = 50;
    public const MAKS_REKENING = 50;
    public const MAKS_ATAS_NAMA = 100;

    private ?int $idProfil = null;
    private string $namaUsaha;
    private ?string $tentang = null;
    private string $alamat;
    private string $kontakWa;
    private ?string $jamOperasional = null;
    private string $namaBank;
    private string $noRekening;
    private string $atasNama;

    public function __construct(
        string $namaUsaha,
        string $alamat,
        string $kontakWa,
        string $namaBank,
        string $noRekening,
        string $atasNama,
        ?string $tentang = null,
        ?string $jamOperasional = null,
        ?int $idProfil = null
    ) {
        $this->setIdProfil($idProfil);
        $this->setNamaUsaha($namaUsaha);
        $this->setTentang($tentang);
        $this->setAlamat($alamat);
        $this->setKontakWa($kontakWa);
        $this->setJamOperasional($jamOperasional);
        $this->setNamaBank($namaBank);
        $this->setNoRekening($noRekening);
        $this->setAtasNama($atasNama);
    }

    public function getIdProfil(): ?int
    {
        return $this->idProfil;
    }

    public function getNamaUsaha(): string
    {
        return $this->namaUsaha;
    }

    public function getTentang(): ?string
    {
        return $this->tentang;
    }

    public function getAlamat(): string
    {
        return $this->alamat;
    }

    public function getKontakWa(): string
    {
        return $this->kontakWa;
    }

    public function getJamOperasional(): ?string
    {
        return $this->jamOperasional;
    }

    public function getNamaBank(): string
    {
        return $this->namaBank;
    }

    public function getNoRekening(): string
    {
        return $this->noRekening;
    }

    public function getAtasNama(): string
    {
        return $this->atasNama;
    }

    public function setIdProfil(?int $idProfil): void
    {
        if ($idProfil !== null && $idProfil <= 0) {
            throw new ValidationException('ID profil harus lebih dari 0.');
        }

        $this->idProfil = $idProfil;
    }

    public function setNamaUsaha(string $namaUsaha): void
    {
        $bersih = $this->bersihkanTeks($namaUsaha);

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_NAMA_USAHA) {
            throw new ValidationException(
                'Nama usaha wajib diisi dan maksimal ' . self::MAKS_NAMA_USAHA . ' karakter.'
            );
        }

        $this->namaUsaha = $bersih;
    }

    public function setTentang(?string $tentang): void
    {
        if ($tentang === null || trim($tentang) === '') {
            $this->tentang = null;
            return;
        }

        $this->tentang = trim($tentang);
    }

    public function setAlamat(string $alamat): void
    {
        $bersih = $this->bersihkanTeks($alamat);

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_ALAMAT) {
            throw new ValidationException(
                'Alamat usaha wajib diisi dan maksimal ' . self::MAKS_ALAMAT . ' karakter.'
            );
        }

        $this->alamat = $bersih;
    }

    public function setKontakWa(string $kontakWa): void
    {
        $bersih = (string) preg_replace('/[\s\-]/', '', trim($kontakWa));

        if ($bersih === '' || preg_match(Pelanggan::POLA_TELEPON, $bersih) !== 1) {
            throw new ValidationException(
                'Kontak WhatsApp wajib diisi dan harus 8-15 digit angka (boleh diawali +).'
            );
        }

        $this->kontakWa = $bersih;
    }

    public function setJamOperasional(?string $jamOperasional): void
    {
        if ($jamOperasional === null || trim($jamOperasional) === '') {
            $this->jamOperasional = null;
            return;
        }

        $bersih = $this->bersihkanTeks($jamOperasional);
        if (mb_strlen($bersih) > self::MAKS_JAM) {
            throw new ValidationException(
                'Jam operasional maksimal ' . self::MAKS_JAM . ' karakter.'
            );
        }

        $this->jamOperasional = $bersih;
    }

    public function setNamaBank(string $namaBank): void
    {
        $bersih = $this->bersihkanTeks($namaBank);

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_BANK) {
            throw new ValidationException(
                'Nama bank wajib diisi dan maksimal ' . self::MAKS_BANK . ' karakter.'
            );
        }

        $this->namaBank = $bersih;
    }

    public function setNoRekening(string $noRekening): void
    {
        $bersih = $this->bersihkanTeks($noRekening);

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_REKENING) {
            throw new ValidationException(
                'No rekening wajib diisi dan maksimal ' . self::MAKS_REKENING . ' karakter.'
            );
        }

        $this->noRekening = $bersih;
    }

    public function setAtasNama(string $atasNama): void
    {
        $bersih = $this->bersihkanTeks($atasNama);

        if ($bersih === '' || mb_strlen($bersih) > self::MAKS_ATAS_NAMA) {
            throw new ValidationException(
                'Atas nama rekening wajib diisi dan maksimal ' . self::MAKS_ATAS_NAMA . ' karakter.'
            );
        }

        $this->atasNama = $bersih;
    }

    public function isValid(): bool
    {
        return $this->namaUsaha !== ''
            && $this->alamat !== ''
            && preg_match(Pelanggan::POLA_TELEPON, $this->kontakWa) === 1
            && $this->namaBank !== ''
            && $this->noRekening !== ''
            && $this->atasNama !== '';
    }

    public function toArray(): array
    {
        $data = [
            'nama_usaha'      => $this->namaUsaha,
            'tentang'         => $this->tentang,
            'alamat'          => $this->alamat,
            'kontak_wa'       => $this->kontakWa,
            'jam_operasional' => $this->jamOperasional,
            'nama_bank'       => $this->namaBank,
            'no_rekening'     => $this->noRekening,
            'atas_nama'       => $this->atasNama,
        ];

        if ($this->idProfil !== null) {
            $data['id_profil'] = $this->idProfil;
        }

        return $data;
    }
}
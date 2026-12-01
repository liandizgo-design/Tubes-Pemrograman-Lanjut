<?php
declare(strict_types=1);

interface ProfilUsahaRepositoryInterface
{
    public function ambil(): ?ProfilUsaha;

    public function simpan(ProfilUsaha $profil): int;

    public function ubah(ProfilUsaha $profil): void;
}
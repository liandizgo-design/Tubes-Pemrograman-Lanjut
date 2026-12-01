<?php
declare(strict_types=1);

class ProfilUsahaRepository implements ProfilUsahaRepositoryInterface
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function ambil(): ?ProfilUsaha
    {
        $row = $this->qb->table('profil_usaha')
            ->orderBy('id_profil', 'ASC')
            ->first();

        return $row === null ? null : $this->keEntity($row);
    }

    public function simpan(ProfilUsaha $profil): int
    {
        $ada = $this->ambil();

        if ($ada !== null && $ada->getIdProfil() !== null) {
            $profil->setIdProfil($ada->getIdProfil());
            $this->ubah($profil);

            return $ada->getIdProfil();
        }

        $data = $profil->toArray();
        unset($data['id_profil']);

        $this->qb->table('profil_usaha')->insert($data);
        $idBaru = $this->qb->lastInsertId();
        $profil->setIdProfil($idBaru);

        return $idBaru;
    }

    public function ubah(ProfilUsaha $profil): void
    {
        $id = $profil->getIdProfil();

        if ($id === null) {
            $ada = $this->ambil();
            if ($ada === null || $ada->getIdProfil() === null) {
                throw new ValidationException('Profil usaha belum tersimpan.');
            }
            $id = $ada->getIdProfil();
            $profil->setIdProfil($id);
        }

        $data = $profil->toArray();
        unset($data['id_profil']);

        $this->qb->table('profil_usaha')
            ->where('id_profil', '=', $id)
            ->update($data);
    }

    private function keEntity(array $row): ProfilUsaha
    {
        return new ProfilUsaha(
            (string) $row['nama_usaha'],
            (string) $row['alamat'],
            (string) $row['kontak_wa'],
            (string) $row['nama_bank'],
            (string) $row['no_rekening'],
            (string) $row['atas_nama'],
            $row['tentang'] !== null ? (string) $row['tentang'] : null,
            $row['jam_operasional'] !== null ? (string) $row['jam_operasional'] : null,
            (int) $row['id_profil']
        );
    }
}
<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Profil Usaha';
$errors = [];
$old = [
    'nama_usaha'      => '',
    'alamat'          => '',
    'kontak_wa'       => '',
    'nama_bank'       => '',
    'no_rekening'     => '',
    'atas_nama'       => '',
    'tentang'         => '',
    'jam_operasional' => '',
];
$profilUsaha = null;

try {
    $db   = new Database();
    $repo = new ProfilUsahaRepository(new QueryBuilder($db->getConnection()));
    $profilUsaha = $repo->ambil();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            foreach ($old as $kolom => $nilai) {
                $old[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
            }

            try {
                $entity = new ProfilUsaha(
                    $old['nama_usaha'],
                    $old['alamat'],
                    $old['kontak_wa'],
                    $old['nama_bank'],
                    $old['no_rekening'],
                    $old['atas_nama'],
                    $old['tentang'] !== '' ? $old['tentang'] : null,
                    $old['jam_operasional'] !== '' ? $old['jam_operasional'] : null,
                    $profilUsaha?->getIdProfil()
                );

                $repo->simpan($entity);
                setFlash('ok', 'Profil usaha berhasil disimpan.');
                redirect('profil_usaha.php');
            } catch (ValidationException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    } elseif ($profilUsaha !== null) {
        $data = $profilUsaha->toArray();
        foreach ($old as $kolom => $nilai) {
            $old[$kolom] = (string) ($data[$kolom] ?? '');
        }
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Profil &amp; Rekening Usaha</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="profil_usaha.php" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <label for="nama_usaha">Nama Usaha</label>
    <input type="text" id="nama_usaha" name="nama_usaha"
           value="<?= h($old['nama_usaha']) ?>" maxlength="120" required>

    <label for="alamat">Alamat</label>
    <textarea id="alamat" name="alamat" maxlength="255" required><?= h($old['alamat']) ?></textarea>

    <label for="kontak_wa">Kontak WhatsApp</label>
    <input type="text" id="kontak_wa" name="kontak_wa"
           value="<?= h($old['kontak_wa']) ?>" maxlength="25" required>

    <label for="jam_operasional">Jam Operasional</label>
    <input type="text" id="jam_operasional" name="jam_operasional"
           value="<?= h($old['jam_operasional']) ?>" maxlength="100"
           placeholder="Contoh: Senin - Sabtu, 08.00 - 17.00 WITA">

    <label for="tentang">Tentang Usaha</label>
    <textarea id="tentang" name="tentang"><?= h($old['tentang']) ?></textarea>

    <hr>

    <label for="nama_bank">Nama Bank</label>
    <input type="text" id="nama_bank" name="nama_bank"
           value="<?= h($old['nama_bank']) ?>" maxlength="60" required>

    <label for="no_rekening">Nomor Rekening</label>
    <input type="text" id="no_rekening" name="no_rekening"
           value="<?= h($old['no_rekening']) ?>" maxlength="50" required>

    <label for="atas_nama">Atas Nama Rekening</label>
    <input type="text" id="atas_nama" name="atas_nama"
           value="<?= h($old['atas_nama']) ?>" maxlength="100" required>

    <button type="submit">Simpan Profil</button>
</form>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Edit Pelanggan';
$errors = [];
$profilUsaha = null;
$idPelanggan = 0;
$old = [
    'nama_pelanggan' => '',
    'no_telepon'     => '',
    'alamat'         => '',
    'email'          => '',
];

try {
    $db = new Database();
    $qb = new QueryBuilder($db->getConnection());

    $profilUsaha = (new ProfilUsahaRepository($qb))->ambil();
    $repo        = new PelangganRepository($qb);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPelanggan = (int) ($_POST['id_pelanggan'] ?? 0);

        foreach ($old as $kolom => $nilai) {
            $old[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
        }

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            try {
                $repo->ubah(new Pelanggan(
                    $old['nama_pelanggan'],
                    $old['no_telepon'],
                    $old['alamat'],
                    $old['email'] !== '' ? $old['email'] : null,
                    $idPelanggan
                ));

                setFlash('ok', 'Data pelanggan berhasil diubah.');
                redirect('pelanggan.php');
            } catch (ValidationException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    } else {
        $idPelanggan = (int) ($_GET['id'] ?? 0);
        $pelanggan = $idPelanggan > 0 ? $repo->cariById($idPelanggan) : null;

        if ($pelanggan === null) {
            setFlash('error', 'Pelanggan tidak ditemukan.');
            redirect('pelanggan.php');
        }

        $old = [
            'nama_pelanggan' => $pelanggan->getNamaPelanggan(),
            'no_telepon'     => $pelanggan->getNoTelepon(),
            'alamat'         => $pelanggan->getAlamat(),
            'email'          => (string) ($pelanggan->getEmail() ?? ''),
        ];
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Edit Pelanggan #<?= $idPelanggan ?></h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="pelanggan-edit.php" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="id_pelanggan" value="<?= $idPelanggan ?>">

    <label for="nama_pelanggan">Nama Pelanggan</label>
    <input type="text" id="nama_pelanggan" name="nama_pelanggan"
           value="<?= h($old['nama_pelanggan']) ?>" maxlength="100" required>

    <label for="no_telepon">No. Telepon / WA</label>
    <input type="text" id="no_telepon" name="no_telepon"
           value="<?= h($old['no_telepon']) ?>" maxlength="20" required>

    <label for="alamat">Alamat</label>
    <textarea id="alamat" name="alamat" maxlength="255" required><?= h($old['alamat']) ?></textarea>

    <label for="email">Email (Opsional)</label>
    <input type="email" id="email" name="email"
           value="<?= h($old['email']) ?>" maxlength="100">

    <button type="submit">Simpan Perubahan</button>
    <a href="pelanggan.php" class="btn btn-secondary">Batal</a>
</form>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
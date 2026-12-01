<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Pelanggan';
$errors = [];
$daftar = [];
$profilUsaha = null;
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
        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            foreach ($old as $kolom => $nilai) {
                $old[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
            }

            try {
                $repo->simpan(new Pelanggan(
                    $old['nama_pelanggan'],
                    $old['no_telepon'],
                    $old['alamat'],
                    $old['email'] !== '' ? $old['email'] : null
                ));

                setFlash('ok', 'Pelanggan berhasil ditambahkan.');
                redirect('pelanggan.php');
            } catch (ValidationException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }

    $daftar = $repo->semua();
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Data Pelanggan</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="pelanggan.php" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <label for="nama_pelanggan">Nama Pelanggan</label>
    <input type="text" id="nama_pelanggan" name="nama_pelanggan"
           value="<?= h($old['nama_pelanggan']) ?>" maxlength="100" required>

    <label for="no_telepon">No. Telepon / WA</label>
    <input type="text" id="no_telepon" name="no_telepon"
           value="<?= h($old['no_telepon']) ?>" maxlength="20"
           placeholder="Contoh: 081234567890" required>

    <label for="alamat">Alamat</label>
    <textarea id="alamat" name="alamat" maxlength="255" required><?= h($old['alamat']) ?></textarea>

    <label for="email">Email (Opsional)</label>
    <input type="email" id="email" name="email"
           value="<?= h($old['email']) ?>" maxlength="100">

    <button type="submit">Tambah Pelanggan</button>
</form>

<div class="tabel-wrap">
    <table class="tabel">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>No. Telepon</th>
                <th>Alamat</th>
                <th>Email</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($daftar === []): ?>
            <tr><td colspan="6">Belum ada pelanggan.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $pelanggan): ?>
            <tr>
                <td><?= (int) $pelanggan->getIdPelanggan() ?></td>
                <td><?= h($pelanggan->getNamaPelanggan()) ?></td>
                <td><?= h($pelanggan->getNoTelepon()) ?></td>
                <td><?= h($pelanggan->getAlamat()) ?></td>
                <td><?= h($pelanggan->getEmail() ?? '-') ?></td>
                <td class="aksi">
                    <a href="pelanggan-edit.php?id=<?= (int) $pelanggan->getIdPelanggan() ?>">Edit</a>
                    <form method="post" action="pelanggan-hapus.php" class="inline"
                          onsubmit="return confirm('Hapus pelanggan ini?');">
                        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="id_pelanggan" value="<?= (int) $pelanggan->getIdPelanggan() ?>">
                        <button type="submit" class="btn-hapus">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
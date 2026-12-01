<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Produk';
$errors = [];
$daftar = [];
$profilUsaha = null;
$old = [
    'id_produk'     => '',
    'tanggal_input' => date('Y-m-d'),
    'nama_produk'   => '',
    'harga'         => '',
    'jumlah_stok'   => '0',
    'deskripsi'     => '',
    'status_aktif'  => '1',
];

function simpanUploadGambarProduk(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new ValidationException('Gagal mengunggah gambar produk.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new ValidationException('Ukuran gambar maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $petaEkstensi = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($petaEkstensi[$mime])) {
        throw new ValidationException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $folder = __DIR__ . '/uploads/produk';
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        throw new ValidationException('Gagal membuat folder upload produk.');
    }

    $namaFile = 'produk_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $petaEkstensi[$mime];
    $tujuan = $folder . '/' . $namaFile;

    if (!move_uploaded_file((string) $file['tmp_name'], $tujuan)) {
        throw new ValidationException('Gagal menyimpan file gambar produk.');
    }

    return 'uploads/produk/' . $namaFile;
}

try {
    $db = new Database();
    $qb = new QueryBuilder($db->getConnection());

    $profilUsaha = (new ProfilUsahaRepository($qb))->ambil();
    $repo        = new ProdukRepository($qb);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = [
            'id_produk'     => trim((string) ($_POST['id_produk'] ?? '')),
            'tanggal_input' => trim((string) ($_POST['tanggal_input'] ?? date('Y-m-d'))),
            'nama_produk'   => trim((string) ($_POST['nama_produk'] ?? '')),
            'harga'         => trim((string) ($_POST['harga'] ?? '')),
            'jumlah_stok'   => trim((string) ($_POST['jumlah_stok'] ?? '0')),
            'deskripsi'     => trim((string) ($_POST['deskripsi'] ?? '')),
            'status_aktif'  => isset($_POST['status_aktif']) ? '1' : '0',
        ];

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } elseif (!is_numeric($old['harga']) || !is_numeric($old['jumlah_stok'])) {
            $errors[] = 'Harga dan jumlah stok harus berupa angka.';
        } else {
            try {
                $pathGambar = simpanUploadGambarProduk($_FILES['gambar'] ?? []);

                $produk = new Produk(
                    $old['id_produk'],
                    $old['tanggal_input'],
                    $old['nama_produk'],
                    (float) $old['harga'],
                    (int) $old['jumlah_stok'],
                    $old['deskripsi'] !== '' ? $old['deskripsi'] : null,
                    $pathGambar,
                    $old['status_aktif'] === '1'
                );

                $repo->simpan($produk);
                setFlash('ok', 'Produk berhasil ditambahkan.');
                redirect('produk.php');
            } catch (ValidationException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    } else {
        $old['id_produk'] = $repo->idBerikutnya();
    }

    $daftar = $repo->semua(false);
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Manajemen Produk</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="produk.php" enctype="multipart/form-data" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <label for="id_produk">ID Produk</label>
    <input type="text" id="id_produk" name="id_produk"
           value="<?= h($old['id_produk']) ?>" maxlength="10" required>

    <label for="nama_produk">Nama Produk</label>
    <input type="text" id="nama_produk" name="nama_produk"
           value="<?= h($old['nama_produk']) ?>" maxlength="100" required>

    <label for="harga">Harga (Rp)</label>
    <input type="number" id="harga" name="harga"
           value="<?= h($old['harga']) ?>" min="0" step="100" required>

    <label for="jumlah_stok">Stok Awal</label>
    <input type="number" id="jumlah_stok" name="jumlah_stok"
           value="<?= h($old['jumlah_stok']) ?>" min="0" required>

    <label for="tanggal_input">Tanggal Input</label>
    <input type="date" id="tanggal_input" name="tanggal_input"
           value="<?= h($old['tanggal_input']) ?>" required>

    <label for="deskripsi">Deskripsi (Opsional)</label>
    <textarea id="deskripsi" name="deskripsi"><?= h($old['deskripsi']) ?></textarea>

    <label for="gambar">Gambar Produk (JPG/PNG/WEBP, maks. 2 MB)</label>
    <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp">

    <label>
        <input type="checkbox" name="status_aktif" value="1"<?= $old['status_aktif'] === '1' ? ' checked' : '' ?>>
        Tampilkan di katalog publik (Aktif)
    </label>

    <button type="submit">Tambah Produk</button>
</form>

<div class="tabel-wrap">
    <table class="tabel">
        <thead>
            <tr>
                <th>ID</th>
                <th>Produk</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Tgl Input</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($daftar === []): ?>
            <tr><td colspan="7">Belum ada data produk.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $produk): ?>
            <tr>
                <td><?= h($produk->getIdProduk()) ?></td>
                <td>
                    <strong><?= h($produk->getNamaProduk()) ?></strong>
                    <?php if ($produk->getDeskripsi() !== null): ?>
                        <div class="text-muted"><?= h($produk->getDeskripsi()) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= h(formatRupiah($produk->getHarga())) ?></td>
                <td><?= $produk->getJumlahStok() ?></td>
                <td>
                    <?php if ($produk->isStatusAktif()): ?>
                        <span class="badge badge-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge badge-secondary">Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td><?= h(formatTanggal($produk->getTanggalInput())) ?></td>
                <td class="aksi">
                    <a href="produk-edit.php?id=<?= urlencode($produk->getIdProduk()) ?>">Edit</a>
                    <form method="post" action="produk-hapus.php" class="inline"
                          onsubmit="return confirm('Hapus produk ini?');">
                        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="id_produk" value="<?= h($produk->getIdProduk()) ?>">
                        <button type="submit" class="btn-hapus">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
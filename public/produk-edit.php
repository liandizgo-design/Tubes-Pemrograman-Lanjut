<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Edit Produk';
$errors = [];
$profilUsaha = null;
$idProduk = '';
$gambarLama = null;
$old = [
    'tanggal_input' => date('Y-m-d'),
    'nama_produk'   => '',
    'harga'         => '',
    'jumlah_stok'   => '0',
    'deskripsi'     => '',
    'status_aktif'  => '1',
];

function simpanUploadGambarEdit(array $file): ?string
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
        $idProduk = strtoupper(trim((string) ($_POST['id_produk'] ?? '')));
        $produkLama = $idProduk !== '' ? $repo->cariById($idProduk) : null;

        if ($produkLama === null) {
            setFlash('error', 'Produk tidak ditemukan.');
            redirect('produk.php');
        }

        $gambarLama = $produkLama->getGambar();
        $old = [
            'tanggal_input' => trim((string) ($_POST['tanggal_input'] ?? '')),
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
                $gambarBaru = simpanUploadGambarEdit($_FILES['gambar'] ?? []);
                $pathGambar = $gambarBaru ?? $gambarLama;

                $repo->ubah(new Produk(
                    $idProduk,
                    $old['tanggal_input'],
                    $old['nama_produk'],
                    (float) $old['harga'],
                    (int) $old['jumlah_stok'],
                    $old['deskripsi'] !== '' ? $old['deskripsi'] : null,
                    $pathGambar,
                    $old['status_aktif'] === '1'
                ));

                setFlash('ok', 'Data produk berhasil diperbarui.');
                redirect('produk.php');
            } catch (ValidationException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    } else {
        $idProduk = strtoupper(trim((string) ($_GET['id'] ?? '')));
        $produk = $idProduk !== '' ? $repo->cariById($idProduk) : null;

        if ($produk === null) {
            setFlash('error', 'Produk tidak ditemukan.');
            redirect('produk.php');
        }

        $gambarLama = $produk->getGambar();
        $old = [
            'tanggal_input' => $produk->getTanggalInput(),
            'nama_produk'   => $produk->getNamaProduk(),
            'harga'         => (string) $produk->getHarga(),
            'jumlah_stok'   => (string) $produk->getJumlahStok(),
            'deskripsi'     => (string) ($produk->getDeskripsi() ?? ''),
            'status_aktif'  => $produk->isStatusAktif() ? '1' : '0',
        ];
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Edit Produk <?= h($idProduk) ?></h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="produk-edit.php" enctype="multipart/form-data" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="id_produk" value="<?= h($idProduk) ?>">

    <label for="nama_produk">Nama Produk</label>
    <input type="text" id="nama_produk" name="nama_produk"
           value="<?= h($old['nama_produk']) ?>" maxlength="100" required>

    <label for="harga">Harga (Rp)</label>
    <input type="number" id="harga" name="harga"
           value="<?= h($old['harga']) ?>" min="0" step="100" required>

    <label for="jumlah_stok">Jumlah Stok</label>
    <input type="number" id="jumlah_stok" name="jumlah_stok"
           value="<?= h($old['jumlah_stok']) ?>" min="0" required>

    <label for="tanggal_input">Tanggal Input</label>
    <input type="date" id="tanggal_input" name="tanggal_input"
           value="<?= h($old['tanggal_input']) ?>" required>

    <label for="deskripsi">Deskripsi (Opsional)</label>
    <textarea id="deskripsi" name="deskripsi"><?= h($old['deskripsi']) ?></textarea>

    <?php if ($gambarLama !== null): ?>
        <p class="text-muted">Gambar saat ini:</p>
        <img src="<?= h($gambarLama) ?>" alt="Gambar produk" class="bukti-thumb">
    <?php endif; ?>

    <label for="gambar">Ganti Gambar Produk (Opsional, maks. 2 MB)</label>
    <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp">

    <label>
        <input type="checkbox" name="status_aktif" value="1"<?= $old['status_aktif'] === '1' ? ' checked' : '' ?>>
        Tampilkan di katalog publik (Aktif)
    </label>

    <button type="submit">Simpan Perubahan</button>
    <a href="produk.php" class="btn btn-secondary">Batal</a>
</form>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
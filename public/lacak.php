<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$judul = 'Lacak Pesanan';
$errors = [];
$profilUsaha = null;
$kodeCari = strtoupper(trim((string) ($_GET['kode'] ?? $_POST['kode_pesanan'] ?? '')));
$transaksi = null;
$pelanggan = null;
$riwayatPembayaran = [];
$petaNamaProduk = [];

function simpanUploadBuktiTransfer(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new ValidationException('Pilih file bukti pembayaran terlebih dahulu.');
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new ValidationException('Gagal mengunggah bukti pembayaran.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new ValidationException('Ukuran file bukti maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $petaEkstensi = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($petaEkstensi[$mime])) {
        throw new ValidationException('Format bukti pembayaran harus JPG, PNG, atau WEBP.');
    }

    $folder = __DIR__ . '/uploads/bukti';
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        throw new ValidationException('Gagal membuat folder upload bukti pembayaran.');
    }

    $namaFile = 'bukti_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $petaEkstensi[$mime];
    $tujuan = $folder . '/' . $namaFile;

    if (!move_uploaded_file((string) $file['tmp_name'], $tujuan)) {
        throw new ValidationException('Gagal menyimpan file bukti pembayaran.');
    }

    return 'uploads/bukti/' . $namaFile;
}

function badgeStatusTransaksi(string $status): array
{
    return match ($status) {
        Transaksi::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu Pembayaran', 'badge-warning'],
        Transaksi::STATUS_MENUNGGU_VERIFIKASI => ['Menunggu Verifikasi', 'badge-secondary'],
        Transaksi::STATUS_SELESAI             => ['Selesai', 'badge-success'],
        Transaksi::STATUS_DIBATALKAN          => ['Dibatalkan', 'badge-danger'],
        default                               => [$status, 'badge-secondary'],
    };
}

function badgeStatusPembayaran(string $status): array
{
    return match ($status) {
        Pembayaran::STATUS_MENUNGGU  => ['Menunggu Verifikasi', 'badge-warning'],
        Pembayaran::STATUS_DISETUJUI => ['Disetujui', 'badge-success'],
        Pembayaran::STATUS_DITOLAK   => ['Ditolak', 'badge-danger'],
        default                      => [$status, 'badge-secondary'],
    };
}

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $qb  = new QueryBuilder($pdo);

    $profilUsaha    = (new ProfilUsahaRepository($qb))->ambil();
    $transaksiRepo  = new TransaksiRepository($qb, $pdo);
    $pelangganRepo  = new PelangganRepository($qb);
    $produkRepo     = new ProdukRepository($qb);
    $pembayaranRepo = new PembayaranRepository($qb, $pdo);

    foreach ($produkRepo->semua(false) as $produk) {
        $petaNamaProduk[$produk->getIdProduk()] = $produk->getNamaProduk();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } elseif ($kodeCari === '') {
            $errors[] = 'Kode pesanan tidak boleh kosong.';
        } else {
            $transaksi = $transaksiRepo->cariByKodePesanan($kodeCari);

            if ($transaksi === null || $transaksi->getIdTransaksi() === null) {
                $errors[] = 'Pesanan dengan kode "' . $kodeCari . '" tidak ditemukan.';
            } elseif (!in_array($transaksi->getStatus(), [
                Transaksi::STATUS_MENUNGGU_PEMBAYARAN,
                Transaksi::STATUS_MENUNGGU_VERIFIKASI,
            ], true)) {
                $errors[] = 'Pesanan ini tidak lagi menerima unggahan bukti pembayaran.';
            } else {
                $pathBukti = null;
                try {
                    $pathBukti = simpanUploadBuktiTransfer($_FILES['file_bukti'] ?? []);
                    $pembayaran = new Pembayaran($transaksi->getIdTransaksi(), $pathBukti);
                    $pembayaranRepo->simpan($pembayaran);

                    setFlash('ok', 'Bukti pembayaran berhasil diunggah. Pesanan sedang menunggu verifikasi admin.');
                    redirect('lacak.php?kode=' . urlencode($transaksi->getKodePesanan()));
                } catch (ValidationException | InvalidArgumentException | DatabaseException $e) {
                    if ($pathBukti !== null && is_file(__DIR__ . '/' . $pathBukti)) {
                        unlink(__DIR__ . '/' . $pathBukti);
                    }
                    $errors[] = $e->getMessage();
                }
            }
        }
    }

    if ($kodeCari !== '' && $transaksi === null && $errors === []) {
        $transaksi = $transaksiRepo->cariByKodePesanan($kodeCari);
        if ($transaksi === null) {
            $errors[] = 'Pesanan dengan kode "' . $kodeCari . '" tidak ditemukan.';
        }
    }

    if ($transaksi !== null && $transaksi->getIdTransaksi() !== null) {
        $pelanggan         = $pelangganRepo->cariById($transaksi->getIdPelanggan());
        $riwayatPembayaran = $pembayaranRepo->cariByTransaksi($transaksi->getIdTransaksi());
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Lacak Status Pesanan</h2>

<form method="get" action="lacak.php" class="form">
    <label for="kode">Masukkan Kode Pesanan</label>
    <input type="text" id="kode" name="kode"
           value="<?= h($kodeCari) ?>"
           placeholder="Contoh: DSM-20261202-001" maxlength="25" required>
    <button type="submit">Cari Pesanan</button>
</form>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<?php if ($transaksi !== null): ?>
    <?php [$teksStatus, $kelasBadge] = badgeStatusTransaksi($transaksi->getStatus()); ?>

    <section class="card">
        <h3>Pesanan <?= h($transaksi->getKodePesanan()) ?></h3>
        <p>
            <strong>Status:</strong>
            <span class="badge <?= h($kelasBadge) ?>"><?= h($teksStatus) ?></span>
        </p>
        <p>
            <strong>Tanggal:</strong> <?= h(formatTanggal($transaksi->getTanggalTransaksi())) ?>
            | <strong>Kanal:</strong> <?= h($transaksi->getMetodePenjualan()) ?>
        </p>

        <?php if ($pelanggan !== null): ?>
            <p>
                <strong>Pemesan:</strong> <?= h($pelanggan->getNamaPelanggan()) ?>
                (<?= h($pelanggan->getNoTelepon()) ?>)<br>
                <strong>Alamat:</strong> <?= h($pelanggan->getAlamat()) ?>
            </p>
        <?php endif; ?>

        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($transaksi->getDetail() as $item): ?>
                    <tr>
                        <td><?= h($petaNamaProduk[$item->getIdProduk()] ?? $item->getIdProduk()) ?></td>
                        <td><?= h(formatRupiah($item->getHargaSatuan())) ?></td>
                        <td><?= $item->getJumlah() ?></td>
                        <td><?= h(formatRupiah($item->getSubtotal())) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Total Tagihan</th>
                        <th><?= h(formatRupiah($transaksi->hitungTotal())) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <?php if (in_array($transaksi->getStatus(), [Transaksi::STATUS_MENUNGGU_PEMBAYARAN, Transaksi::STATUS_MENUNGGU_VERIFIKASI], true)): ?>
        <section class="card">
            <h3>Pembayaran Transfer Bank</h3>

            <?php if ($profilUsaha !== null): ?>
                <p>
                    Silakan transfer sebesar <strong><?= h(formatRupiah($transaksi->hitungTotal())) ?></strong> ke rekening berikut:<br>
                    <strong><?= h($profilUsaha->getNamaBank()) ?></strong> &mdash;
                    <strong><?= h($profilUsaha->getNoRekening()) ?></strong>
                    a.n. <strong><?= h($profilUsaha->getAtasNama()) ?></strong>
                </p>
            <?php endif; ?>

            <form method="post" action="lacak.php" enctype="multipart/form-data" class="form">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="kode_pesanan" value="<?= h($transaksi->getKodePesanan()) ?>">

                <label for="file_bukti">Unggah Bukti Transfer (JPG/PNG/WEBP, maks. 2 MB)</label>
                <input type="file" id="file_bukti" name="file_bukti" accept=".jpg,.jpeg,.png,.webp" required>

                <button type="submit">Kirim Bukti Pembayaran</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($riwayatPembayaran !== []): ?>
        <section class="card">
            <h3>Riwayat Bukti Pembayaran</h3>
            <div class="tabel-wrap">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Tanggal Upload</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Catatan Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($riwayatPembayaran as $bayar): ?>
                        <?php [$teksBayar, $badgeBayar] = badgeStatusPembayaran($bayar->getStatusVerifikasi()); ?>
                        <tr>
                            <td><?= h(formatTanggal($bayar->getTanggalUpload())) ?></td>
                            <td>
                                <a href="<?= h($bayar->getFileBukti()) ?>" target="_blank" rel="noopener">
                                    Lihat Bukti
                                </a>
                            </td>
                            <td>
                                <span class="badge <?= h($badgeBayar) ?>"><?= h($teksBayar) ?></span>
                            </td>
                            <td><?= h($bayar->getCatatan() ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
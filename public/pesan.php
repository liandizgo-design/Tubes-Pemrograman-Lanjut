<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$judul = 'Pesan Produk';
$errors = [];
$profilUsaha = null;
$daftarProduk = [];
$old = [
    'nama_pelanggan' => '',
    'no_telepon'     => '',
    'alamat'         => '',
    'email'          => '',
];
$oldQty = [];

$produkDipilih = strtoupper(trim((string) ($_GET['produk'] ?? '')));
if ($produkDipilih !== '') {
    $oldQty[$produkDipilih] = 1;
}

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $qb  = new QueryBuilder($pdo);

    $profilUsaha   = (new ProfilUsahaRepository($qb))->ambil();
    $produkRepo    = new ProdukRepository($qb);
    $pelangganRepo = new PelangganRepository($qb);
    $transaksiRepo = new TransaksiRepository($qb, $pdo);

    $daftarProduk = $produkRepo->semua(true);

    $petaProduk = [];
    foreach ($daftarProduk as $produk) {
        $petaProduk[$produk->getIdProduk()] = $produk;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($old as $kolom => $nilai) {
            $old[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
        }

        $inputQty = $_POST['qty'] ?? [];
        $oldQty = [];
        if (is_array($inputQty)) {
            foreach ($inputQty as $idProduk => $jumlah) {
                $idBersih = strtoupper(trim((string) $idProduk));
                $oldQty[$idBersih] = max(0, (int) $jumlah);
            }
        }

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            $itemDipilih = [];
            foreach ($oldQty as $idProduk => $jumlah) {
                if ($jumlah > 0) {
                    if (!isset($petaProduk[$idProduk])) {
                        $errors[] = "Produk {$idProduk} tidak tersedia.";
                        break;
                    }
                    $itemDipilih[$idProduk] = $jumlah;
                }
            }

            if ($errors === [] && $itemDipilih === []) {
                $errors[] = 'Pilih minimal satu produk dengan jumlah lebih dari 0.';
            }

            if ($errors === []) {
                $pdo->beginTransaction();

                try {
                    $pelangganBaru = new Pelanggan(
                        $old['nama_pelanggan'],
                        $old['no_telepon'],
                        $old['alamat'],
                        $old['email'] !== '' ? $old['email'] : null
                    );

                    // Cocokkan berdasarkan digit nomor telepon agar tidak duplikat
                    $digitInput = preg_replace('/\D+/', '', $pelangganBaru->getNoTelepon()) ?? '';
                    $pelangganLama = null;

                    if ($digitInput !== '') {
                        foreach ($pelangganRepo->semua() as $kandidat) {
                            $digitKandidat = preg_replace('/\D+/', '', $kandidat->getNoTelepon()) ?? '';
                            if ($digitKandidat === $digitInput) {
                                $pelangganLama = $kandidat;
                                break;
                            }
                        }
                    }

                    if ($pelangganLama !== null && $pelangganLama->getIdPelanggan() !== null) {
                        $idPelanggan = $pelangganLama->getIdPelanggan();
                        $pelangganRepo->ubah(new Pelanggan(
                            $pelangganBaru->getNamaPelanggan(),
                            $pelangganBaru->getNoTelepon(),
                            $pelangganBaru->getAlamat(),
                            $pelangganBaru->getEmail(),
                            $idPelanggan
                        ));
                    } else {
                        $idPelanggan = $pelangganRepo->simpan($pelangganBaru);
                    }

                    $kodePesanan = $transaksiRepo->kodePesananBerikutnya();
                    $transaksi = new Transaksi(
                        $kodePesanan,
                        $idPelanggan,
                        null,
                        Transaksi::METODE_WEBSITE,
                        Transaksi::STATUS_MENUNGGU_PEMBAYARAN
                    );

                    foreach ($itemDipilih as $idProduk => $jumlah) {
                        $transaksi->tambahDetail(
                            DetailTransaksi::dariProduk(null, $petaProduk[$idProduk], $jumlah)
                        );
                    }

                    $transaksiRepo->simpan($transaksi);
                    $pdo->commit();

                    setFlash(
                        'ok',
                        'Pesanan berhasil dibuat dengan kode ' . $kodePesanan . '. Silakan lakukan pembayaran dan unggah bukti transfer.'
                    );
                    redirect('lacak.php?kode=' . urlencode($kodePesanan));
                } catch (ValidationException | StokTidakCukupException | InvalidArgumentException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }
        }
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Form Pemesanan</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<?php if ($daftarProduk === []): ?>
    <div class="card">
        <p class="text-muted">Saat ini belum ada produk aktif yang bisa dipesan.</p>
        <a href="index.php" class="btn btn-secondary">Kembali ke Beranda</a>
    </div>
<?php else: ?>
    <form method="post" action="pesan.php" class="form">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

        <h3>1. Data Pemesan</h3>

        <label for="nama_pelanggan">Nama Lengkap</label>
        <input type="text" id="nama_pelanggan" name="nama_pelanggan"
               value="<?= h($old['nama_pelanggan']) ?>" maxlength="100" required>

        <label for="no_telepon">No. Telepon / WhatsApp</label>
        <input type="text" id="no_telepon" name="no_telepon"
               value="<?= h($old['no_telepon']) ?>" maxlength="20"
               placeholder="Contoh: 081234567890" required>

        <label for="alamat">Alamat Lengkap Pengiriman</label>
        <textarea id="alamat" name="alamat" maxlength="255" required><?= h($old['alamat']) ?></textarea>

        <label for="email">Email (Opsional)</label>
        <input type="email" id="email" name="email"
               value="<?= h($old['email']) ?>" maxlength="100">

        <h3>2. Pilih Produk</h3>

        <div class="tabel-wrap">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($daftarProduk as $produk): ?>
                    <?php
                    $idProduk = $produk->getIdProduk();
                    $stok     = $produk->getJumlahStok();
                    $qtyVal   = $oldQty[$idProduk] ?? 0;
                    ?>
                    <tr>
                        <td>
                            <strong><?= h($produk->getNamaProduk()) ?></strong>
                            <div class="text-muted"><?= h($idProduk) ?></div>
                        </td>
                        <td><?= h(formatRupiah($produk->getHarga())) ?></td>
                        <td>
                            <?php if ($stok > 0): ?>
                                <?= $stok ?>
                            <?php else: ?>
                                <span class="badge badge-danger">Habis</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input type="number"
                                   name="qty[<?= h($idProduk) ?>]"
                                   value="<?= $stok > 0 ? $qtyVal : 0 ?>"
                                   min="0"
                                   max="<?= $stok ?>"
                                   <?= $stok <= 0 ? 'disabled' : '' ?>>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <button type="submit">Buat Pesanan</button>
        <a href="index.php" class="btn btn-secondary">Batal</a>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
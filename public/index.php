<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$judul = 'Beranda';
$errors = [];
$profilUsaha = null;
$daftarProduk = [];

try {
    $db = new Database();
    $qb = new QueryBuilder($db->getConnection());

    $profilRepo = new ProfilUsahaRepository($qb);
    $produkRepo = new ProdukRepository($qb);

    $profilUsaha  = $profilRepo->ambil();
    $daftarProduk = $produkRepo->semua(true);
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<section class="card">
    <h2>Selamat Datang di <?= h($profilUsaha?->getNamaUsaha() ?? 'UMKM DSM') ?></h2>
    <?php if ($profilUsaha !== null && $profilUsaha->getTentang() !== null): ?>
        <p><?= nl2br(h($profilUsaha->getTentang())) ?></p>
    <?php else: ?>
        <p>Penjualan Minyak Karo Sembiring, Minyak Tambar Malem, dan Minyak Kuda asli.</p>
    <?php endif; ?>

    <p>
        <a href="pesan.php" class="btn">Pesan Sekarang</a>
        <a href="lacak.php" class="btn btn-secondary">Cek Status Pesanan</a>
    </p>
</section>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<h3>Katalog Produk</h3>

<?php if ($daftarProduk === []): ?>
    <div class="card">
        <p class="text-muted">Belum ada produk aktif yang tersedia saat ini.</p>
    </div>
<?php else: ?>
    <div class="produk-grid">
        <?php foreach ($daftarProduk as $produk): ?>
            <article class="produk-card">
                <div>
                    <?php if ($produk->getGambar() !== null): ?>
                        <img src="<?= h($produk->getGambar()) ?>"
                             alt="<?= h($produk->getNamaProduk()) ?>"
                             class="produk-thumb">
                    <?php endif; ?>

                    <h4><?= h($produk->getNamaProduk()) ?></h4>
                    <p class="produk-harga"><?= h(formatRupiah($produk->getHarga())) ?></p>

                    <?php if ($produk->getDeskripsi() !== null): ?>
                        <p class="text-muted"><?= h($produk->getDeskripsi()) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <?php if ($produk->getJumlahStok() > 0): ?>
                        <p class="text-muted">Stok tersedia: <strong><?= $produk->getJumlahStok() ?></strong></p>
                        <a href="pesan.php?produk=<?= urlencode($produk->getIdProduk()) ?>" class="btn btn-sm">
                            Pesan Produk
                        </a>
                    <?php else: ?>
                        <span class="badge badge-danger">Stok Habis</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($profilUsaha !== null): ?>
    <section class="card">
        <h3>Informasi Pembayaran &amp; Kontak</h3>
        <p>
            <strong>Transfer Bank:</strong>
            <?= h($profilUsaha->getNamaBank()) ?> &mdash;
            <?= h($profilUsaha->getNoRekening()) ?>
            a.n. <?= h($profilUsaha->getAtasNama()) ?>
        </p>
        <p>
            <strong>WhatsApp:</strong> <?= h($profilUsaha->getKontakWa()) ?>
            | <strong>Alamat:</strong> <?= h($profilUsaha->getAlamat()) ?>
        </p>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
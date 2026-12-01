<?php
declare(strict_types=1);

/** @var string $judul */
/** @var string $baseUrl */
/** @var ?ProfilUsaha $profilUsaha */
$judul = $judul ?? 'UMKM DSM';
$baseUrl = $baseUrl ?? '';
$namaUsaha = (isset($profilUsaha) && $profilUsaha instanceof ProfilUsaha)
    ? $profilUsaha->getNamaUsaha()
    : 'UMKM DSM';

$user = penggunaAktif();
$flash = ambilFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($judul) ?> | <?= h($namaUsaha) ?></title>
    <link rel="stylesheet" href="<?= h($baseUrl) ?>assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <h1><a href="<?= h($baseUrl) ?>index.php"><?= h($namaUsaha) ?></a></h1>
        </div>
        <nav class="topbar-nav">
            <a href="<?= h($baseUrl) ?>index.php"<?= kelasMenuAktif('index.php') ?>>Beranda</a>

            <?php if ($user !== null): ?>
                <a href="<?= h($baseUrl) ?>produk.php"<?= kelasMenuAktif('produk.php') ?>>Produk</a>
                <a href="<?= h($baseUrl) ?>pelanggan.php"<?= kelasMenuAktif('pelanggan.php') ?>>Pelanggan</a>
                <a href="<?= h($baseUrl) ?>penjualan.php"<?= kelasMenuAktif('penjualan.php') ?>>Penjualan</a>
                <a href="<?= h($baseUrl) ?>pembayaran.php"<?= kelasMenuAktif('pembayaran.php') ?>>Pembayaran</a>
                <a href="<?= h($baseUrl) ?>mutasi_stok.php"<?= kelasMenuAktif('mutasi_stok.php') ?>>Stok</a>
                <a href="<?= h($baseUrl) ?>profil_usaha.php"<?= kelasMenuAktif('profil_usaha.php') ?>>Profil</a>
                <a href="<?= h($baseUrl) ?>admin-logout.php" class="nav-logout">
                    Keluar (<?= h((string) ($user['nama'] ?? $user['username'] ?? 'Admin')) ?>)
                </a>
            <?php else: ?>
                <a href="<?= h($baseUrl) ?>pesan.php"<?= kelasMenuAktif('pesan.php') ?>>Pesan</a>
                <a href="<?= h($baseUrl) ?>lacak.php"<?= kelasMenuAktif('lacak.php') ?>>Cek Pesanan</a>
                <a href="<?= h($baseUrl) ?>admin-login.php"<?= kelasMenuAktif('admin-login.php') ?>>Login Admin</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="container">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= h((string) ($flash['tipe'] ?? 'info')) ?>">
                <?= h((string) ($flash['pesan'] ?? '')) ?>
            </div>
        <?php endif; ?>
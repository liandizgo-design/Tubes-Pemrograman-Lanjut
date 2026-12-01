<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Data Penjualan';
$errors = [];
$profilUsaha = null;
$daftarPelanggan = [];
$daftarProdukAktif = [];
$daftarTransaksi = [];
$petaPelanggan = [];
$petaProduk = [];

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
if ($filterStatus !== '' && !in_array($filterStatus, Transaksi::DAFTAR_STATUS, true)) {
    $filterStatus = '';
}

$old = [
    'id_pelanggan'      => '',
    'tanggal_transaksi' => date('Y-m-d'),
    'metode_penjualan'  => Transaksi::METODE_OFFLINE,
    'status'            => Transaksi::STATUS_SELESAI,
];
$oldQty = [];

function badgeStatusPenjualan(string $status): array
{
    return match ($status) {
        Transaksi::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu Bayar', 'badge-warning'],
        Transaksi::STATUS_MENUNGGU_VERIFIKASI => ['Menunggu Verifikasi', 'badge-secondary'],
        Transaksi::STATUS_SELESAI             => ['Selesai', 'badge-success'],
        Transaksi::STATUS_DIBATALKAN          => ['Dibatalkan', 'badge-danger'],
        default                               => [$status, 'badge-secondary'],
    };
}

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $qb  = new QueryBuilder($pdo);

    $profilUsaha   = (new ProfilUsahaRepository($qb))->ambil();
    $pelangganRepo = new PelangganRepository($qb);
    $produkRepo    = new ProdukRepository($qb);
    $transaksiRepo = new TransaksiRepository($qb, $pdo);

    $daftarPelanggan   = $pelangganRepo->semua();
    $daftarProdukAktif = $produkRepo->semua(true);

    foreach ($daftarPelanggan as $pelanggan) {
        if ($pelanggan->getIdPelanggan() !== null) {
            $petaPelanggan[$pelanggan->getIdPelanggan()] = $pelanggan;
        }
    }

    foreach ($produkRepo->semua(false) as $produk) {
        $petaProduk[$produk->getIdProduk()] = $produk;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = (string) ($_POST['aksi'] ?? '');

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } elseif ($aksi === 'tambah') {
            $old = [
                'id_pelanggan'      => trim((string) ($_POST['id_pelanggan'] ?? '')),
                'tanggal_transaksi' => trim((string) ($_POST['tanggal_transaksi'] ?? date('Y-m-d'))),
                'metode_penjualan'  => trim((string) ($_POST['metode_penjualan'] ?? Transaksi::METODE_OFFLINE)),
                'status'            => trim((string) ($_POST['status'] ?? Transaksi::STATUS_SELESAI)),
            ];

            $inputQty = $_POST['qty'] ?? [];
            $itemDipilih = [];
            if (is_array($inputQty)) {
                foreach ($inputQty as $idProduk => $jumlah) {
                    $idBersih = strtoupper(trim((string) $idProduk));
                    $jml = max(0, (int) $jumlah);
                    $oldQty[$idBersih] = $jml;
                    if ($jml > 0) {
                        $itemDipilih[$idBersih] = $jml;
                    }
                }
            }

            if ((int) $old['id_pelanggan'] <= 0) {
                $errors[] = 'Pilih pelanggan terlebih dahulu.';
            } elseif ($itemDipilih === []) {
                $errors[] = 'Masukkan jumlah minimal satu produk.';
            } elseif ($old['status'] === Transaksi::STATUS_DIBATALKAN) {
                $errors[] = 'Transaksi baru tidak dapat dibuat dengan status dibatalkan.';
            } else {
                try {
                    $tanggalWaktu = $old['tanggal_transaksi'] === date('Y-m-d')
                        ? date('Y-m-d H:i:s')
                        : $old['tanggal_transaksi'];

                    $kodePesanan = $transaksiRepo->kodePesananBerikutnya();
                    $transaksi = new Transaksi(
                        $kodePesanan,
                        (int) $old['id_pelanggan'],
                        $tanggalWaktu,
                        $old['metode_penjualan'],
                        $old['status']
                    );

                    foreach ($itemDipilih as $idProduk => $jumlah) {
                        if (!isset($petaProduk[$idProduk])) {
                            throw new ValidationException("Produk {$idProduk} tidak ditemukan.");
                        }
                        $transaksi->tambahDetail(
                            DetailTransaksi::dariProduk(null, $petaProduk[$idProduk], $jumlah)
                        );
                    }

                    $transaksiRepo->simpan($transaksi);
                    setFlash('ok', 'Penjualan berhasil dicatat dengan kode ' . $kodePesanan . '.');
                    redirect('penjualan.php');
                } catch (ValidationException | StokTidakCukupException | InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        } elseif ($aksi === 'ubah_status') {
            $idTransaksi = (int) ($_POST['id_transaksi'] ?? 0);
            $statusBaru  = (string) ($_POST['status_baru'] ?? '');

            try {
                $transaksiRepo->ubahStatus($idTransaksi, $statusBaru);
                setFlash('ok', 'Status transaksi berhasil diperbarui.');
                redirect('penjualan.php' . ($filterStatus !== '' ? '?status=' . urlencode($filterStatus) : ''));
            } catch (ValidationException $e) {
                $errors[] = $e->getMessage();
            }
        } elseif ($aksi === 'batalkan') {
            $idTransaksi = (int) ($_POST['id_transaksi'] ?? 0);
            $keterangan  = trim((string) ($_POST['keterangan'] ?? 'Pembatalan oleh admin'));

            try {
                $transaksiRepo->batalkan($idTransaksi, $keterangan);
                setFlash('ok', 'Transaksi berhasil dibatalkan dan stok produk telah dikembalikan.');
                redirect('penjualan.php' . ($filterStatus !== '' ? '?status=' . urlencode($filterStatus) : ''));
            } catch (ValidationException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }

    $daftarTransaksi = $transaksiRepo->semua($filterStatus !== '' ? $filterStatus : null);
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

$totalOmzetSelesai = 0.0;
foreach ($daftarTransaksi as $trx) {
    if ($trx->getStatus() === Transaksi::STATUS_SELESAI) {
        $totalOmzetSelesai += $trx->hitungTotal();
    }
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Manajemen Penjualan</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="penjualan.php" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="aksi" value="tambah">

    <h3>Catat Penjualan Baru</h3>

    <label for="id_pelanggan">Pelanggan</label>
    <select id="id_pelanggan" name="id_pelanggan" required>
        <option value="">-- Pilih Pelanggan --</option>
        <?php foreach ($daftarPelanggan as $pelanggan): ?>
            <option value="<?= (int) $pelanggan->getIdPelanggan() ?>"
                <?= (string) $pelanggan->getIdPelanggan() === $old['id_pelanggan'] ? 'selected' : '' ?>>
                <?= h($pelanggan->getNamaPelanggan()) ?> (<?= h($pelanggan->getNoTelepon()) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label for="tanggal_transaksi">Tanggal Transaksi</label>
    <input type="date" id="tanggal_transaksi" name="tanggal_transaksi"
           value="<?= h($old['tanggal_transaksi']) ?>" required>

    <label for="metode_penjualan">Kanal / Metode Penjualan</label>
    <select id="metode_penjualan" name="metode_penjualan" required>
        <?php foreach (Transaksi::DAFTAR_METODE as $metode): ?>
            <option value="<?= h($metode) ?>"<?= $metode === $old['metode_penjualan'] ? ' selected' : '' ?>>
                <?= h($metode) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="status">Status Awal</label>
    <select id="status" name="status" required>
        <option value="<?= h(Transaksi::STATUS_SELESAI) ?>"<?= $old['status'] === Transaksi::STATUS_SELESAI ? ' selected' : '' ?>>
            Selesai (Lunas)
        </option>
        <option value="<?= h(Transaksi::STATUS_MENUNGGU_PEMBAYARAN) ?>"<?= $old['status'] === Transaksi::STATUS_MENUNGGU_PEMBAYARAN ? ' selected' : '' ?>>
            Menunggu Pembayaran
        </option>
        <option value="<?= h(Transaksi::STATUS_MENUNGGU_VERIFIKASI) ?>"<?= $old['status'] === Transaksi::STATUS_MENUNGGU_VERIFIKASI ? ' selected' : '' ?>>
            Menunggu Verifikasi
        </option>
    </select>

    <div class="tabel-wrap">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Produk Aktif</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($daftarProdukAktif === []): ?>
                <tr><td colspan="4">Belum ada produk aktif.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarProdukAktif as $produk): ?>
                <?php $idP = $produk->getIdProduk(); ?>
                <tr>
                    <td><?= h($produk->getNamaProduk()) ?> <span class="text-muted">(<?= h($idP) ?>)</span></td>
                    <td><?= h(formatRupiah($produk->getHarga())) ?></td>
                    <td><?= $produk->getJumlahStok() ?></td>
                    <td>
                        <input type="number"
                               name="qty[<?= h($idP) ?>]"
                               value="<?= (int) ($oldQty[$idP] ?? 0) ?>"
                               min="0"
                               max="<?= $produk->getJumlahStok() ?>"
                               <?= $produk->getJumlahStok() <= 0 ? 'disabled' : '' ?>>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <button type="submit">Simpan Penjualan</button>
</form>

<section class="card">
    <p>
        <strong>Filter Status:</strong>
        <a href="penjualan.php" class="<?= $filterStatus === '' ? 'btn btn-sm' : 'btn btn-sm btn-secondary' ?>">Semua</a>
        <?php foreach (Transaksi::DAFTAR_STATUS as $st): ?>
            <?php [$labelSt] = badgeStatusPenjualan($st); ?>
            <a href="penjualan.php?status=<?= urlencode($st) ?>"
               class="<?= $filterStatus === $st ? 'btn btn-sm' : 'btn btn-sm btn-secondary' ?>">
                <?= h($labelSt) ?>
            </a>
        <?php endforeach; ?>
    </p>
    <p class="text-muted">
        Total omzet status <strong>Selesai</strong> pada daftar ini:
        <strong><?= h(formatRupiah($totalOmzetSelesai)) ?></strong>
    </p>
</section>

<div class="tabel-wrap">
    <table class="tabel">
        <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Kanal</th>
                <th>Rincian Item</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($daftarTransaksi === []): ?>
            <tr><td colspan="8">Belum ada data transaksi.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarTransaksi as $trx): ?>
            <?php
            $pel = $petaPelanggan[$trx->getIdPelanggan()] ?? null;
            [$teksSt, $badgeSt] = badgeStatusPenjualan($trx->getStatus());
            ?>
            <tr>
                <td>
                    <a href="lacak.php?kode=<?= urlencode($trx->getKodePesanan()) ?>">
                        <strong><?= h($trx->getKodePesanan()) ?></strong>
                    </a>
                </td>
                <td><?= h(formatTanggal($trx->getTanggalTransaksi())) ?></td>
                <td>
                    <?= h($pel?->getNamaPelanggan() ?? ('Pelanggan #' . $trx->getIdPelanggan())) ?>
                    <?php if ($pel !== null): ?>
                        <div class="text-muted"><?= h($pel->getNoTelepon()) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= h($trx->getMetodePenjualan()) ?></td>
                <td>
                    <?php foreach ($trx->getDetail() as $item): ?>
                        <div>
                            <?= h($petaProduk[$item->getIdProduk()]?->getNamaProduk() ?? $item->getIdProduk()) ?>
                            &times; <?= $item->getJumlah() ?>
                        </div>
                    <?php endforeach; ?>
                </td>
                <td><strong><?= h(formatRupiah($trx->hitungTotal())) ?></strong></td>
                <td><span class="badge <?= h($badgeSt) ?>"><?= h($teksSt) ?></span></td>
                <td class="aksi">
                    <?php if ($trx->getStatus() !== Transaksi::STATUS_SELESAI && $trx->getStatus() !== Transaksi::STATUS_DIBATALKAN): ?>
                        <form method="post" action="penjualan.php<?= $filterStatus !== '' ? '?status=' . urlencode($filterStatus) : '' ?>" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="aksi" value="ubah_status">
                            <input type="hidden" name="id_transaksi" value="<?= (int) $trx->getIdTransaksi() ?>">
                            <input type="hidden" name="status_baru" value="<?= h(Transaksi::STATUS_SELESAI) ?>">
                            <button type="submit" class="btn-sm">Selesaikan</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($trx->getStatus() !== Transaksi::STATUS_DIBATALKAN): ?>
                        <form method="post" action="penjualan.php<?= $filterStatus !== '' ? '?status=' . urlencode($filterStatus) : '' ?>" class="inline"
                              onsubmit="return confirm('Batalkan transaksi <?= h($trx->getKodePesanan()) ?>? Stok produk akan dikembalikan.');">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="aksi" value="batalkan">
                            <input type="hidden" name="id_transaksi" value="<?= (int) $trx->getIdTransaksi() ?>">
                            <button type="submit" class="btn-hapus">Batalkan</button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
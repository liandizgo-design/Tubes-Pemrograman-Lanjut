<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Mutasi Stok';
$errors = [];
$profilUsaha = null;
$daftarProduk = [];
$daftarMutasi = [];
$petaProduk = [];
$petaKodeTransaksi = [];

$filterProduk = strtoupper(trim((string) ($_GET['produk'] ?? '')));

$old = [
    'id_produk'  => $filterProduk,
    'jenis'      => MutasiStok::JENIS_MASUK,
    'jumlah'     => '',
    'keterangan' => '',
];

function badgeJenisMutasi(string $jenis): array
{
    return match ($jenis) {
        MutasiStok::JENIS_MASUK       => ['Masuk', 'badge-success'],
        MutasiStok::JENIS_KELUAR      => ['Keluar', 'badge-danger'],
        MutasiStok::JENIS_PENYESUAIAN => ['Penyesuaian', 'badge-warning'],
        default                       => [$jenis, 'badge-secondary'],
    };
}

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $qb  = new QueryBuilder($pdo);

    $profilUsaha = (new ProfilUsahaRepository($qb))->ambil();
    $produkRepo  = new ProdukRepository($qb);
    $mutasiRepo  = new MutasiStokRepository($qb, $pdo);

    $daftarProduk = $produkRepo->semua(false);
    foreach ($daftarProduk as $produk) {
        $petaProduk[$produk->getIdProduk()] = $produk;
    }

    if ($filterProduk !== '' && !isset($petaProduk[$filterProduk])) {
        $filterProduk = '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = [
            'id_produk'  => strtoupper(trim((string) ($_POST['id_produk'] ?? ''))),
            'jenis'      => strtolower(trim((string) ($_POST['jenis'] ?? MutasiStok::JENIS_MASUK))),
            'jumlah'     => trim((string) ($_POST['jumlah'] ?? '')),
            'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
        ];

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } elseif ($old['id_produk'] === '') {
            $errors[] = 'Pilih produk terlebih dahulu.';
        } elseif (!ctype_digit($old['jumlah'])) {
            $errors[] = 'Jumlah / stok baru harus berupa bilangan bulat non-negatif.';
        } else {
            $angka      = (int) $old['jumlah'];
            $keterangan = $old['keterangan'] !== '' ? $old['keterangan'] : null;

            try {
                if ($old['jenis'] === MutasiStok::JENIS_MASUK) {
                    $mutasiRepo->tambahStok($old['id_produk'], $angka, $keterangan);
                    setFlash('ok', 'Stok berhasil ditambahkan.');
                } elseif ($old['jenis'] === MutasiStok::JENIS_KELUAR) {
                    $mutasiRepo->kurangiStok($old['id_produk'], $angka, $keterangan);
                    setFlash('ok', 'Stok berhasil dikurangi.');
                } elseif ($old['jenis'] === MutasiStok::JENIS_PENYESUAIAN) {
                    $idMutasi = $mutasiRepo->sesuaikanStok($old['id_produk'], $angka, $keterangan);
                    if ($idMutasi === null) {
                        setFlash('ok', 'Stok baru sama dengan stok saat ini, tidak ada perubahan.');
                    } else {
                        setFlash('ok', 'Stok berhasil disesuaikan.');
                    }
                } else {
                    throw new ValidationException('Jenis mutasi tidak valid.');
                }

                redirect('mutasi_stok.php' . ($filterProduk !== '' ? '?produk=' . urlencode($filterProduk) : ''));
            } catch (ValidationException | StokTidakCukupException | InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }

    $daftarMutasi = $mutasiRepo->semua($filterProduk !== '' ? $filterProduk : null);

    foreach ($qb->table('transaksi')->select(['id_transaksi', 'kode_pesanan'])->get() as $rowTrx) {
        $petaKodeTransaksi[(int) $rowTrx['id_transaksi']] = (string) $rowTrx['kode_pesanan'];
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Mutasi &amp; Manajemen Stok</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="mutasi_stok.php<?= $filterProduk !== '' ? '?produk=' . urlencode($filterProduk) : '' ?>" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <h3>Catat Mutasi Stok Manual</h3>

    <label for="id_produk">Produk</label>
    <select id="id_produk" name="id_produk" required>
        <option value="">-- Pilih Produk --</option>
        <?php foreach ($daftarProduk as $produk): ?>
            <option value="<?= h($produk->getIdProduk()) ?>"
                <?= $produk->getIdProduk() === $old['id_produk'] ? 'selected' : '' ?>>
                <?= h($produk->getIdProduk()) ?> - <?= h($produk->getNamaProduk()) ?>
                (Stok saat ini: <?= $produk->getJumlahStok() ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label for="jenis">Jenis Mutasi</label>
    <select id="jenis" name="jenis" required>
        <option value="<?= h(MutasiStok::JENIS_MASUK) ?>"<?= $old['jenis'] === MutasiStok::JENIS_MASUK ? ' selected' : '' ?>>
            Stok Masuk (Tambah Stok)
        </option>
        <option value="<?= h(MutasiStok::JENIS_KELUAR) ?>"<?= $old['jenis'] === MutasiStok::JENIS_KELUAR ? ' selected' : '' ?>>
            Stok Keluar (Kurangi Stok)
        </option>
        <option value="<?= h(MutasiStok::JENIS_PENYESUAIAN) ?>"<?= $old['jenis'] === MutasiStok::JENIS_PENYESUAIAN ? ' selected' : '' ?>>
            Penyesuaian / Stok Opname (Set ke Jumlah Fisik Baru)
        </option>
    </select>

    <label for="jumlah">Jumlah (atau Stok Fisik Baru untuk Penyesuaian)</label>
    <input type="number" id="jumlah" name="jumlah"
           value="<?= h($old['jumlah']) ?>" min="0" required>

    <label for="keterangan">Keterangan (Opsional)</label>
    <input type="text" id="keterangan" name="keterangan"
           value="<?= h($old['keterangan']) ?>" maxlength="255"
           placeholder="Contoh: Restock produksi, botol pecah, atau hasil opname bulanan">

    <button type="submit">Simpan Mutasi</button>
</form>

<section class="card">
    <form method="get" action="mutasi_stok.php" class="inline">
        <label for="filter_produk"><strong>Filter Produk:</strong></label>
        <select id="filter_produk" name="produk" onchange="this.form.submit()">
            <option value="">Semua Produk</option>
            <?php foreach ($daftarProduk as $produk): ?>
                <option value="<?= h($produk->getIdProduk()) ?>"
                    <?= $filterProduk === $produk->getIdProduk() ? 'selected' : '' ?>>
                    <?= h($produk->getIdProduk()) ?> - <?= h($produk->getNamaProduk()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn-sm">Terapkan</button></noscript>
    </form>
</section>

<div class="tabel-wrap">
    <table class="tabel">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Produk</th>
                <th>Jenis</th>
                <th>Jumlah</th>
                <th>Referensi Transaksi</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($daftarMutasi === []): ?>
            <tr><td colspan="6">Belum ada riwayat mutasi stok.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarMutasi as $mutasi): ?>
            <?php
            [$labelJenis, $badgeJenis] = badgeJenisMutasi($mutasi->getJenis());
            $kodeTrx = $mutasi->getIdTransaksi() !== null
                ? ($petaKodeTransaksi[$mutasi->getIdTransaksi()] ?? ('#' . $mutasi->getIdTransaksi()))
                : null;
            ?>
            <tr>
                <td><?= h(formatTanggal($mutasi->getTanggal())) ?></td>
                <td>
                    <strong><?= h($petaProduk[$mutasi->getIdProduk()]?->getNamaProduk() ?? $mutasi->getIdProduk()) ?></strong>
                    <div class="text-muted"><?= h($mutasi->getIdProduk()) ?></div>
                </td>
                <td><span class="badge <?= h($badgeJenis) ?>"><?= h($labelJenis) ?></span></td>
                <td><strong><?= $mutasi->getJumlah() ?></strong></td>
                <td>
                    <?php if ($kodeTrx !== null): ?>
                        <a href="lacak.php?kode=<?= urlencode($kodeTrx) ?>"><?= h($kodeTrx) ?></a>
                    <?php else: ?>
                        <span class="text-muted">Manual</span>
                    <?php endif; ?>
                </td>
                <td><?= h($mutasi->getKeterangan() ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
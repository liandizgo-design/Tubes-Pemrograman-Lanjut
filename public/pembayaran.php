<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

$judul = 'Verifikasi Pembayaran';
$errors = [];
$profilUsaha = null;
$daftarPembayaran = [];
$petaTransaksi = [];
$petaPelanggan = [];
$petaAdmin = [];

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
if ($filterStatus !== '' && !in_array($filterStatus, Pembayaran::DAFTAR_STATUS, true)) {
    $filterStatus = '';
}

function badgeVerifikasi(string $status): array
{
    return match ($status) {
        Pembayaran::STATUS_MENUNGGU  => ['Menunggu', 'badge-warning'],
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
    $pembayaranRepo = new PembayaranRepository($qb, $pdo);
    $transaksiRepo  = new TransaksiRepository($qb, $pdo);
    $pelangganRepo  = new PelangganRepository($qb);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } else {
            $idPembayaran     = (int) ($_POST['id_pembayaran'] ?? 0);
            $statusVerifikasi = (string) ($_POST['status_verifikasi'] ?? '');
            $catatan          = trim((string) ($_POST['catatan'] ?? ''));

            $adminAktif = Auth::user();
            $idPengguna = (int) ($adminAktif['id_pengguna'] ?? 0);

            if ($idPengguna <= 0) {
                $errors[] = 'Sesi admin tidak valid. Silakan login ulang.';
            } else {
                try {
                    $pembayaranRepo->verifikasi(
                        $idPembayaran,
                        $idPengguna,
                        $statusVerifikasi,
                        $catatan !== '' ? $catatan : null
                    );

                    $pesan = $statusVerifikasi === Pembayaran::STATUS_DISETUJUI
                        ? 'Pembayaran disetujui. Status pesanan diperbarui menjadi Selesai.'
                        : 'Pembayaran ditolak. Pesanan dikembalikan ke Menunggu Pembayaran.';

                    setFlash('ok', $pesan);
                    redirect('pembayaran.php' . ($filterStatus !== '' ? '?status=' . urlencode($filterStatus) : ''));
                } catch (ValidationException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }
    }

    $daftarPembayaran = $pembayaranRepo->semua($filterStatus !== '' ? $filterStatus : null);

    foreach ($transaksiRepo->semua() as $trx) {
        if ($trx->getIdTransaksi() !== null) {
            $petaTransaksi[$trx->getIdTransaksi()] = $trx;
        }
    }

    foreach ($pelangganRepo->semua() as $pel) {
        if ($pel->getIdPelanggan() !== null) {
            $petaPelanggan[$pel->getIdPelanggan()] = $pel;
        }
    }

    foreach ($qb->table('pengguna')->select(['id_pengguna', 'nama'])->get() as $rowAdmin) {
        $petaAdmin[(int) $rowAdmin['id_pengguna']] = (string) $rowAdmin['nama'];
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Verifikasi Pembayaran</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<section class="card">
    <strong>Filter Status:</strong>
    <a href="pembayaran.php" class="<?= $filterStatus === '' ? 'btn btn-sm' : 'btn btn-sm btn-secondary' ?>">Semua</a>
    <?php foreach (Pembayaran::DAFTAR_STATUS as $st): ?>
        <?php [$labelSt] = badgeVerifikasi($st); ?>
        <a href="pembayaran.php?status=<?= urlencode($st) ?>"
           class="<?= $filterStatus === $st ? 'btn btn-sm' : 'btn btn-sm btn-secondary' ?>">
            <?= h($labelSt) ?>
        </a>
    <?php endforeach; ?>
</section>

<div class="tabel-wrap">
    <table class="tabel">
        <thead>
            <tr>
                <th>Pesanan</th>
                <th>Pelanggan &amp; Total</th>
                <th>Bukti Transfer</th>
                <th>Status</th>
                <th>Verifikasi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($daftarPembayaran === []): ?>
            <tr><td colspan="5">Belum ada data bukti pembayaran.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftarPembayaran as $bayar): ?>
            <?php
            $trx = $petaTransaksi[$bayar->getIdTransaksi()] ?? null;
            $pel = $trx !== null ? ($petaPelanggan[$trx->getIdPelanggan()] ?? null) : null;
            [$teksStatus, $badgeStatus] = badgeVerifikasi($bayar->getStatusVerifikasi());
            ?>
            <tr>
                <td>
                    <?php if ($trx !== null): ?>
                        <a href="lacak.php?kode=<?= urlencode($trx->getKodePesanan()) ?>">
                            <strong><?= h($trx->getKodePesanan()) ?></strong>
                        </a>
                    <?php else: ?>
                        #<?= $bayar->getIdTransaksi() ?>
                    <?php endif; ?>
                    <div class="text-muted">Upload: <?= h(formatTanggal($bayar->getTanggalUpload())) ?></div>
                </td>
                <td>
                    <?= h($pel?->getNamaPelanggan() ?? '-') ?>
                    <?php if ($trx !== null): ?>
                        <div><strong><?= h(formatRupiah($trx->hitungTotal())) ?></strong></div>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?= h($bayar->getFileBukti()) ?>" target="_blank" rel="noopener">
                        <img src="<?= h($bayar->getFileBukti()) ?>" alt="Bukti transfer" class="bukti-thumb">
                    </a>
                </td>
                <td>
                    <span class="badge <?= h($badgeStatus) ?>"><?= h($teksStatus) ?></span>
                    <?php if ($bayar->getIdPengguna() !== null): ?>
                        <div class="text-muted">
                            Oleh: <?= h($petaAdmin[$bayar->getIdPengguna()] ?? ('Admin #' . $bayar->getIdPengguna())) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($bayar->getTanggalVerifikasi() !== null): ?>
                        <div class="text-muted"><?= h(formatTanggal($bayar->getTanggalVerifikasi())) ?></div>
                    <?php endif; ?>
                    <?php if ($bayar->getCatatan() !== null): ?>
                        <div>Catatan: <?= h($bayar->getCatatan()) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($bayar->getStatusVerifikasi() === Pembayaran::STATUS_MENUNGGU): ?>
                        <form method="post" action="pembayaran.php<?= $filterStatus !== '' ? '?status=' . urlencode($filterStatus) : '' ?>">
                            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                            <input type="hidden" name="id_pembayaran" value="<?= (int) $bayar->getIdPembayaran() ?>">

                            <input type="text" name="catatan" maxlength="255"
                                   placeholder="Catatan (opsional, mis. alasan tolak)">

                            <div class="aksi">
                                <button type="submit" name="status_verifikasi"
                                        value="<?= h(Pembayaran::STATUS_DISETUJUI) ?>" class="btn-sm">
                                    Setujui
                                </button>
                                <button type="submit" name="status_verifikasi"
                                        value="<?= h(Pembayaran::STATUS_DITOLAK) ?>" class="btn-hapus"
                                        onclick="return confirm('Tolak bukti pembayaran ini?');">
                                    Tolak
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">Sudah diverifikasi</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
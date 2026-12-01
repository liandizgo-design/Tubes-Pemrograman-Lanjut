<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pelanggan.php');
}

if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Sesi formulir tidak valid.');
    redirect('pelanggan.php');
}

$id = (int) ($_POST['id_pelanggan'] ?? 0);

try {
    $db   = new Database();
    $repo = new PelangganRepository(new QueryBuilder($db->getConnection()));

    $repo->hapus($id);
    setFlash('ok', 'Pelanggan berhasil dihapus.');
} catch (ValidationException | DatabaseException $e) {
    setFlash('error', $e->getMessage());
}

redirect('pelanggan.php');
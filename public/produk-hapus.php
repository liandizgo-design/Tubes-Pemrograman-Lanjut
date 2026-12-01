<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('produk.php');
}

if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Sesi formulir tidak valid.');
    redirect('produk.php');
}

$id = strtoupper(trim((string) ($_POST['id_produk'] ?? '')));

try {
    $db   = new Database();
    $repo = new ProdukRepository(new QueryBuilder($db->getConnection()));

    $repo->hapus($id);
    setFlash('ok', 'Produk berhasil dihapus.');
} catch (ValidationException | DatabaseException $e) {
    setFlash('error', $e->getMessage());
}

redirect('produk.php');
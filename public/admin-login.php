<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

if (Auth::check()) {
    redirect('produk.php');
}

$judul = 'Login Admin';
$errors = [];
$username = '';
$profilUsaha = null;

try {
    $db = new Database();
    $qb = new QueryBuilder($db->getConnection());

    $profilUsaha = (new ProfilUsahaRepository($qb))->ambil();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!verifikasiCsrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
        } elseif ($username === '' || $password === '') {
            $errors[] = 'Username dan password wajib diisi.';
        } else {
            $repo = new PenggunaRepository($qb);
            $pengguna = $repo->cariByUsername($username);

            if ($pengguna === null || !$pengguna->verifikasiPassword($password)) {
                $errors[] = 'Username atau password salah.';
            } else {
                Auth::login($pengguna->toArray());
                setFlash('ok', 'Selamat datang, ' . $pengguna->getNama() . '.');
                redirect('produk.php');
            }
        }
    }
} catch (DatabaseException $e) {
    $errors[] = $e->getMessage();
}

require __DIR__ . '/../src/View/header.php';
?>

<h2>Login Admin</h2>

<?php foreach ($errors as $pesan): ?>
    <div class="alert alert-error"><?= h($pesan) ?></div>
<?php endforeach; ?>

<form method="post" action="admin-login.php" class="form">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

    <label for="username">Username</label>
    <input type="text" id="username" name="username"
           value="<?= h($username) ?>" maxlength="50" required autofocus>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>

    <button type="submit">Masuk</button>
</form>

<?php require __DIR__ . '/../src/View/footer.php'; ?>
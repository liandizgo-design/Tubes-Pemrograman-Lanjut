<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

Auth::logout();
setFlash('ok', 'Anda berhasil keluar dari sesi admin.');
redirect('admin-login.php');
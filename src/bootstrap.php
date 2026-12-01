<?php
declare(strict_types=1);

/*
- Titik muat pusat. Setiap halaman di public/ cukup memuat file ini.
- Aturan: satu class = satu file, nama file sama persis dengan nama class.
- Urutan penting: class induk/interface harus dimuat sebelum class turunannya.
*/

// ===== Exception (Eplin) =====
require_once __DIR__ . '/Exception/DatabaseException.php';
require_once __DIR__ . '/Exception/ValidationException.php';
require_once __DIR__ . '/Exception/StokTidakCukupException.php';

// ===== Core (Eplin) =====
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/QueryBuilder.php';

// ===== Entity Base (Pay) =====
require_once __DIR__ . '/Entity/Validatable.php';
require_once __DIR__ . '/Entity/BaseEntity.php';

// ===== Entity (Pay) =====
require_once __DIR__ . '/Entity/Pengguna.php';
require_once __DIR__ . '/Entity/Pelanggan.php';
require_once __DIR__ . '/Entity/Produk.php';
require_once __DIR__ . '/Entity/DetailTransaksi.php';
require_once __DIR__ . '/Entity/Transaksi.php';
require_once __DIR__ . '/Entity/Pembayaran.php';
require_once __DIR__ . '/Entity/MutasiStok.php';
require_once __DIR__ . '/Entity/ProfilUsaha.php';

// ===== Validation (Pay) =====
require_once __DIR__ . '/Validation/Input.php';
require_once __DIR__ . '/Validation/Validator.php';

// ===== Repository Interface (Niph) =====
require_once __DIR__ . '/Repository/PenggunaRepositoryInterface.php';
require_once __DIR__ . '/Repository/PelangganRepositoryInterface.php';
require_once __DIR__ . '/Repository/ProdukRepositoryInterface.php';
require_once __DIR__ . '/Repository/TransaksiRepositoryInterface.php';
require_once __DIR__ . '/Repository/PembayaranRepositoryInterface.php';
require_once __DIR__ . '/Repository/MutasiStokRepositoryInterface.php';
require_once __DIR__ . '/Repository/ProfilUsahaRepositoryInterface.php';

// ===== Repository (Niph) =====
require_once __DIR__ . '/Repository/PenggunaRepository.php';
require_once __DIR__ . '/Repository/PelangganRepository.php';
require_once __DIR__ . '/Repository/ProdukRepository.php';
require_once __DIR__ . '/Repository/TransaksiRepository.php';
require_once __DIR__ . '/Repository/PembayaranRepository.php';
require_once __DIR__ . '/Repository/MutasiStokRepository.php';
require_once __DIR__ . '/Repository/ProfilUsahaRepository.php';

// ===== Core (Eplin) =====
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/QueryBuilder.php';
require_once __DIR__ . '/Core/Auth.php';

// ===== View Helpers =====
require_once __DIR__ . '/View/helpers.php';
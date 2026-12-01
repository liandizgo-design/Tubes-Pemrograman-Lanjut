-- ==========================================================
-- SKEMA DATABASE FINAL (3NF MURNI) - UMKM DSM BALIKPAPAN
-- DBMS: MySQL Community Server 8.0.30
-- ==========================================================

DROP DATABASE IF EXISTS db_umkm_dsm;
CREATE DATABASE db_umkm_dsm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_umkm_dsm;

-- 1. Tabel Pengguna (Admin Dashboard)
CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin'
);

-- 2. Tabel Pelanggan (no_telepon UNIQUE mencegah duplikasi saat guest checkout)
CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(20) NOT NULL UNIQUE,
    alamat VARCHAR(255) NOT NULL,
    email VARCHAR(100) NULL
);

-- 3. Tabel Produk (menyimpan stok aktif & tanggal_input sesuai pembukuan mitra)
CREATE TABLE produk (
    id_produk VARCHAR(10) PRIMARY KEY,
    nama_produk VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    harga DECIMAL(12,2) NOT NULL,
    gambar VARCHAR(255) NULL,
    jumlah_stok INT NOT NULL DEFAULT 0,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    tanggal_input DATE NOT NULL,
    CONSTRAINT chk_produk_harga CHECK (harga >= 0),
    CONSTRAINT chk_produk_stok CHECK (jumlah_stok >= 0)
);

-- 4. Tabel Transaksi (tanpa kolom turunan total_transaksi; dihitung via SUM)
CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(25) NOT NULL UNIQUE,
    id_pelanggan INT NOT NULL,
    tanggal_transaksi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metode_penjualan ENUM('Website', 'WhatsApp', 'Shopee', 'TikTok Shop', 'Offline') NOT NULL DEFAULT 'Website',
    status ENUM('menunggu_pembayaran', 'menunggu_verifikasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
    CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (id_pelanggan)
        REFERENCES pelanggan (id_pelanggan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 5. Tabel Detail Transaksi (tanpa kolom turunan subtotal; harga_satuan = snapshot harga)
CREATE TABLE detail_transaksi (
    id_transaksi INT NOT NULL,
    id_produk VARCHAR(10) NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id_transaksi, id_produk),
    CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi)
        REFERENCES transaksi (id_transaksi)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
        REFERENCES produk (id_produk)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_detail_jumlah CHECK (jumlah > 0),
    CONSTRAINT chk_detail_harga CHECK (harga_satuan >= 0)
);

-- 6. Tabel Pembayaran (1 transaksi dapat memiliki beberapa riwayat bukti transfer)
CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_pengguna INT NULL,
    file_bukti VARCHAR(255) NOT NULL,
    tanggal_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_verifikasi ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    tanggal_verifikasi DATETIME NULL,
    catatan VARCHAR(255) NULL,
    CONSTRAINT fk_pembayaran_transaksi FOREIGN KEY (id_transaksi)
        REFERENCES transaksi (id_transaksi)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_pembayaran_pengguna FOREIGN KEY (id_pengguna)
        REFERENCES pengguna (id_pengguna)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

-- 7. Tabel Mutasi Stok (riwayat barang masuk, keluar penjualan, & penyesuaian)
CREATE TABLE mutasi_stok (
    id_mutasi INT AUTO_INCREMENT PRIMARY KEY,
    id_produk VARCHAR(10) NOT NULL,
    id_transaksi INT NULL,
    jenis ENUM('masuk', 'keluar', 'penyesuaian') NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    keterangan VARCHAR(255) NULL,
    CONSTRAINT fk_mutasi_produk FOREIGN KEY (id_produk)
        REFERENCES produk (id_produk)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_mutasi_transaksi FOREIGN KEY (id_transaksi)
        REFERENCES transaksi (id_transaksi)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT chk_mutasi_jumlah CHECK (jumlah > 0)
);

-- 8. Tabel Profil Usaha (tabel konfigurasi tunggal informasi toko & rekening)
CREATE TABLE profil_usaha (
    id_profil INT AUTO_INCREMENT PRIMARY KEY,
    nama_usaha VARCHAR(100) NOT NULL,
    tentang TEXT NULL,
    alamat VARCHAR(255) NOT NULL,
    kontak_wa VARCHAR(20) NOT NULL,
    jam_operasional VARCHAR(100) NULL,
    nama_bank VARCHAR(50) NOT NULL,
    no_rekening VARCHAR(50) NOT NULL,
    atas_nama VARCHAR(100) NOT NULL
);
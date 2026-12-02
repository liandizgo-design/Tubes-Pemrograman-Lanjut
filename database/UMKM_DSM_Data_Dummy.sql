-- UMKM DSM | Data dummy untuk latihan dan asistensi.
-- Jalankan sekali pada MySQL Laragon. Database proyek asli tetap terpisah.
CREATE DATABASE db_umkm_dsm_dummy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_umkm_dsm_dummy;

CREATE TABLE produk (
    id_produk VARCHAR(10) PRIMARY KEY,
    tanggal_input DATE NOT NULL,
    nama_produk VARCHAR(100) NOT NULL,
    harga DECIMAL(12,2) NOT NULL CHECK (harga >= 0)
) ENGINE=InnoDB;
CREATE TABLE pelanggan (
    nama_pelanggan VARCHAR(100) PRIMARY KEY,
    no_telepon VARCHAR(20),
    alamat VARCHAR(255)
) ENGINE=InnoDB;
CREATE TABLE transaksi (
    id_transaksi VARCHAR(10) PRIMARY KEY,
    tanggal_transaksi DATE NOT NULL,
    nama_pelanggan VARCHAR(100) NOT NULL,
    total_transaksi DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (total_transaksi >= 0),
    metode_penjualan VARCHAR(30) NOT NULL DEFAULT 'Offline',
    FOREIGN KEY (nama_pelanggan) REFERENCES pelanggan(nama_pelanggan) ON UPDATE CASCADE
) ENGINE=InnoDB;
CREATE TABLE detail_transaksi (
    id_transaksi VARCHAR(10) NOT NULL,
    id_produk VARCHAR(10) NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    subtotal DECIMAL(12,2) NOT NULL CHECK (subtotal >= 0),
    PRIMARY KEY (id_transaksi, id_produk),
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi),
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB;
CREATE TABLE stok (
    id_stok VARCHAR(10) PRIMARY KEY,
    id_produk VARCHAR(10) NOT NULL UNIQUE,
    jumlah_stok INT NOT NULL DEFAULT 0 CHECK (jumlah_stok >= 0),
    tanggal_update DATE NOT NULL,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB;

INSERT INTO produk (id_produk, tanggal_input, nama_produk, harga) VALUES
('MS', '2026-10-06', 'Minyak Karo Sembiring', 65000),
('MTM', '2026-10-06', 'Minyak Tambar Malem', 75000),
('MK', '2026-10-06', 'Minyak Kuda', 35500);

-- Nama pelanggan fiktif; nomor telepon memakai nilai dummy.
INSERT INTO pelanggan (nama_pelanggan, no_telepon, alamat) VALUES
('Andi Pratama', '080000000001', 'Balikpapan'),
('Rina Maharani', '080000000002', 'Balikpapan'),
('Siti Rahmawati', '080000000003', 'Samarinda'),
('Dina Contoh', '080000000004', 'Balikpapan'),
('Rizky Contoh', '080000000005', 'Penajam');

INSERT INTO transaksi (id_transaksi, tanggal_transaksi, nama_pelanggan, total_transaksi, metode_penjualan) VALUES
('T001', '2026-10-07', 'Andi Pratama', 130000, 'WhatsApp'),
('T002', '2026-10-08', 'Siti Rahmawati', 110500, 'Shopee'),
('T003', '2026-10-09', 'Andi Pratama', 75000, 'TikTok Shop'),
('T004', '2026-10-10', 'Rina Maharani', 65000, 'Offline'),
('T005', '2026-10-11', 'Dina Contoh', 236500, 'WhatsApp'),
('T006', '2026-10-12', 'Rizky Contoh', 185500, 'Shopee');

INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, subtotal) VALUES
('T001', 'MS', 2, 130000),
('T002', 'MTM', 1, 75000),
('T002', 'MK', 1, 35500),
('T003', 'MTM', 1, 75000),
('T004', 'MS', 1, 65000),
('T005', 'MS', 2, 130000),
('T005', 'MK', 3, 106500),
('T006', 'MTM', 2, 150000),
('T006', 'MK', 1, 35500);

-- Stok akhir = asumsi stok awal (18, 10, 6) dikurangi penjualan (5, 4, 5).
INSERT INTO stok (id_stok, id_produk, jumlah_stok, tanggal_update) VALUES
('S001', 'MS', 13, '2026-10-11'),
('S002', 'MTM', 6, '2026-10-12'),
('S003', 'MK', 1, '2026-10-12');

-- 1. Baca semua entitas
SELECT * FROM produk;
SELECT * FROM pelanggan;
SELECT * FROM transaksi;
SELECT * FROM detail_transaksi;
SELECT * FROM stok;

-- 2. Filter, pilih atribut, urut dan batasi
SELECT id_produk, nama_produk, harga FROM produk WHERE id_produk = 'MS';
SELECT nama_pelanggan, alamat FROM pelanggan WHERE alamat = 'Balikpapan';
SELECT id_transaksi, total_transaksi FROM transaksi WHERE metode_penjualan = 'Shopee';
SELECT id_produk, jumlah, subtotal FROM detail_transaksi WHERE id_transaksi = 'T002';
SELECT id_stok, id_produk, jumlah_stok FROM stok WHERE jumlah_stok < 5;
SELECT id_produk, nama_produk, harga FROM produk ORDER BY harga DESC LIMIT 2;

-- 3. JOIN yang telah diimplementasikan QueryBuilder
SELECT p.id_produk, p.nama_produk, s.jumlah_stok
FROM produk AS p LEFT JOIN stok AS s ON s.id_produk = p.id_produk
WHERE p.id_produk = 'MS';

SELECT p.id_produk, p.tanggal_input, p.nama_produk, p.harga,
       s.id_stok, s.jumlah_stok, s.tanggal_update
FROM produk AS p LEFT JOIN stok AS s ON s.id_produk = p.id_produk
ORDER BY p.id_produk ASC;

SELECT t.id_transaksi, t.tanggal_transaksi, t.nama_pelanggan, t.metode_penjualan,
       t.total_transaksi, d.id_produk, p.nama_produk, d.jumlah, d.subtotal
FROM transaksi AS t
INNER JOIN detail_transaksi AS d ON d.id_transaksi = t.id_transaksi
INNER JOIN produk AS p ON p.id_produk = d.id_produk
WHERE t.id_transaksi = 'T002'
ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC, d.id_produk ASC;

-- 4. Analisis tambahan SQL: produk terjual dan omzet per produk.
-- SUM dan GROUP BY belum menjadi method generik QueryBuilder.
SELECT p.id_produk, p.nama_produk, COALESCE(SUM(d.jumlah), 0) AS total_terjual,
       COALESCE(SUM(d.subtotal), 0) AS omzet
FROM produk AS p LEFT JOIN detail_transaksi AS d ON p.id_produk = d.id_produk
GROUP BY p.id_produk, p.nama_produk
ORDER BY total_terjual DESC, p.id_produk ASC;

SELECT COUNT(*) AS jumlah_transaksi, SUM(total_transaksi) AS total_omzet
FROM transaksi;

SELECT metode_penjualan, COUNT(*) AS jumlah_transaksi, SUM(total_transaksi) AS omzet
FROM transaksi GROUP BY metode_penjualan ORDER BY omzet DESC;

-- 5. CRUD pelanggan.

-- CREATE: Menambahkan pelanggan.
INSERT INTO pelanggan (nama_pelanggan, no_telepon, alamat)
VALUES ('Pelanggan Uji', '080000000099', 'Balikpapan');

-- READ: Menampilkan pelanggan baru.
SELECT * FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji';

-- UPDATE: Mengubah alamat pelanggan.
UPDATE pelanggan
SET alamat = 'Samarinda'
WHERE nama_pelanggan = 'Pelanggan Uji';

-- Menampilkan hasil perubahan.
SELECT * FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji';

-- DELETE: Menghapus pelanggan.
DELETE FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji';

-- Memeriksa hasil penghapusan.
SELECT * FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji';

-- 6. Menampilkan persediaan produk.

SELECT id_stok, id_produk, jumlah_stok
FROM stok
WHERE id_stok = 'S001';

-- 7. Periksa konsistensi total header dan detail.

SELECT t.id_transaksi, t.total_transaksi,
       SUM(d.subtotal) AS jumlah_detail
FROM transaksi AS t
JOIN detail_transaksi AS d
ON d.id_transaksi = t.id_transaksi
GROUP BY t.id_transaksi, t.total_transaksi
HAVING t.total_transaksi <> SUM(d.subtotal);
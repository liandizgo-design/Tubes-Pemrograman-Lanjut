
USE db_umkm_dsm;

INSERT IGNORE INTO produk (id_produk, tanggal_input, nama_produk, harga) VALUES
('MS',  '2026-10-06', 'Minyak Karo Sembiring', 65000),
('MTM', '2026-10-06', 'Minyak Tambar Malem',   75000),
('MK',  '2026-10-06', 'Minyak Kuda',           35500);

INSERT IGNORE INTO pelanggan (nama_pelanggan, no_telepon, alamat) VALUES
('Andi Pratama',   '081234567890', 'Balikpapan'),
('Rina Maharani',  '082298761543', 'Balikpapan'),
('Siti Rahmawati', '085712348965', 'Samarinda');

INSERT IGNORE INTO transaksi (id_transaksi, tanggal_transaksi, nama_pelanggan, total_transaksi, metode_penjualan) VALUES
('T001', '2026-10-07', 'Andi Pratama',   130000, 'WhatsApp'),
('T002', '2026-10-08', 'Siti Rahmawati', 110500, 'Shopee'),
('T003', '2026-10-09', 'Andi Pratama',    75000, 'TikTok Shop'),
('T004', '2026-10-10', 'Rina Maharani',   65000, 'Offline');

INSERT IGNORE INTO detail_transaksi (id_transaksi, id_produk, jumlah, subtotal) VALUES
('T001', 'MS',  2, 130000),
('T002', 'MTM', 1,  75000),
('T002', 'MK',  1,  35500),
('T003', 'MTM', 1,  75000),
('T004', 'MS',  1,  65000);

INSERT IGNORE INTO stok (id_stok, id_produk, jumlah_stok, tanggal_update) VALUES
('S001', 'MS',  15, '2026-10-10'),
('S002', 'MTM',  8, '2026-10-10'),
('S003', 'MK',   5, '2026-10-10');

-- 1. Baca semua entitas.
SELECT * FROM produk;
SELECT * FROM pelanggan;
SELECT * FROM transaksi;
SELECT * FROM detail_transaksi;
SELECT * FROM stok;

-- 2. Filter, pilih atribut, urut dan batasi.
SELECT id_produk, nama_produk, harga FROM produk WHERE id_produk = 'MS';
SELECT nama_pelanggan, alamat FROM pelanggan WHERE alamat = 'Balikpapan';
SELECT id_transaksi, total_transaksi FROM transaksi WHERE metode_penjualan = 'Shopee';
SELECT id_produk, jumlah, subtotal FROM detail_transaksi WHERE id_transaksi = 'T002';
-- Seed resmi tidak memiliki stok di bawah 5.
SELECT id_stok, id_produk, jumlah_stok FROM stok WHERE jumlah_stok < 5;
SELECT id_produk, nama_produk, harga FROM produk ORDER BY harga DESC LIMIT 2;

-- 3. JOIN produk, stok, dan riwayat transaksi.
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

-- 4. Analisis penjualan.
SELECT p.id_produk, p.nama_produk, COALESCE(SUM(d.jumlah), 0) AS total_terjual,
       COALESCE(SUM(d.subtotal), 0) AS omzet
FROM produk AS p LEFT JOIN detail_transaksi AS d ON p.id_produk = d.id_produk
GROUP BY p.id_produk, p.nama_produk
ORDER BY total_terjual DESC, p.id_produk ASC;

SELECT COUNT(*) AS jumlah_transaksi, SUM(total_transaksi) AS total_omzet
FROM transaksi;

SELECT metode_penjualan, COUNT(*) AS jumlah_transaksi, SUM(total_transaksi) AS omzet
FROM transaksi GROUP BY metode_penjualan ORDER BY omzet DESC;

-- 5. CRUD contoh. Hanya ubah/hapus data uji jika INSERT ini berhasil.
-- Jika nama sudah ada, lewati perubahan agar pelanggan lama tidak terhapus.
INSERT IGNORE INTO pelanggan (nama_pelanggan, no_telepon, alamat)
VALUES ('Pelanggan Uji', '080000000099', 'Balikpapan');
SET @pelanggan_uji_baru = ROW_COUNT();

SELECT * FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji' AND @pelanggan_uji_baru = 1;

UPDATE pelanggan SET alamat = 'Samarinda'
WHERE nama_pelanggan = 'Pelanggan Uji' AND @pelanggan_uji_baru = 1;

SELECT * FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji' AND @pelanggan_uji_baru = 1;

DELETE FROM pelanggan
WHERE nama_pelanggan = 'Pelanggan Uji' AND @pelanggan_uji_baru = 1;

SELECT * FROM pelanggan WHERE nama_pelanggan = 'Pelanggan Uji';

-- 6. Tampilkan persediaan produk tanpa mengubah stok.
SELECT id_stok, id_produk, jumlah_stok FROM stok WHERE id_stok = 'S001';

-- 7. Periksa kesesuaian total pembayaran dan rincian transaksi.
SELECT t.id_transaksi, t.total_transaksi, SUM(d.subtotal) AS jumlah_detail
FROM transaksi AS t JOIN detail_transaksi AS d ON d.id_transaksi = t.id_transaksi
GROUP BY t.id_transaksi, t.total_transaksi
HAVING t.total_transaksi <> SUM(d.subtotal);

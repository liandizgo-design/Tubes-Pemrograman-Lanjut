-- ==========================================================
-- DATA DUMMY LENGKAP (8 TABEL) - UMKM DSM BALIKPAPAN
-- Password login default admin_dsm & staf_dsm: password
-- ==========================================================

USE db_umkm_dsm;

-- 1. Pengguna Admin
INSERT INTO pengguna (nama, username, password_hash, role) VALUES
('Admin Utama DSM', 'admin_dsm', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Staf Verifikasi', 'staf_dsm',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- 2. Profil Usaha
INSERT INTO profil_usaha (nama_usaha, tentang, alamat, kontak_wa, jam_operasional, nama_bank, no_rekening, atas_nama) VALUES
(
    'UMKM DSM Balikpapan',
    'Usaha penjualan minyak tradisional asli Balikpapan yang menyediakan Minyak Karo Sembiring, Minyak Tambar Malem, dan Minyak Kuda. Tersedia secara offline di Balikpapan serta online melalui Website, WhatsApp, Shopee, dan TikTok Shop.',
    'Jl. Soekarno Hatta Km 4, Balikpapan, Kalimantan Timur',
    '081200001111',
    'Senin - Sabtu, 08.00 - 17.00 WITA',
    'BRI',
    '1234-01-000567-50-9',
    'UMKM DSM Balikpapan'
);

-- 3. Produk (MJ belum terjual untuk uji LEFT JOIN; MK stok menipis; MS harga naik dari 60rb -> 65rb)
INSERT INTO produk (id_produk, nama_produk, deskripsi, harga, gambar, jumlah_stok, status_aktif, tanggal_input) VALUES
('MS',  'Minyak Karo Sembiring', 'Minyak gosok tradisional hangat dari rempah alami pilihan untuk meredakan pegal linu dan masuk angin.', 65000.00, NULL, 15, 1, '2026-01-05'),
('MTM', 'Minyak Tambar Malem',   'Minyak herbal tradisional serbaguna untuk relaksasi otot, pijat, dan menjaga kehangatan tubuh.',       75000.00, NULL,  7, 1, '2026-01-05'),
('MK',  'Minyak Kuda',           'Minyak oles tradisional praktis dan terjangkau untuk kebutuhan pijat harian keluarga.',                  35500.00, NULL,  4, 1, '2026-01-05'),
('MJ',  'Minyak Jahe Hangat',    'Varian baru ekstrak jahe merah tradisional (belum pernah terjual).',                                     50000.00, NULL, 20, 1, '2026-10-01');

-- 4. Pelanggan (id 6 & 7 belum pernah transaksi untuk uji LEFT JOIN pelanggan pasif)
INSERT INTO pelanggan (nama_pelanggan, no_telepon, alamat, email) VALUES
('Andi Pratama',   '081200000001', 'Balikpapan Selatan', 'andi@mail.test'),
('Rina Maharani',  '082200000002', 'Balikpapan Utara',   'rina@mail.test'),
('Siti Rahmawati', '085700000003', 'Samarinda Ulu',      'siti@mail.test'),
('Budi Santoso',   '081300000004', 'Balikpapan Kota',    NULL),
('Dewi Lestari',   '085200000005', 'Bontang Selatan',    'dewi@mail.test'),
('Fajar Nugroho',  '081100000006', 'Balikpapan Timur',   'fajar@mail.test'),
('Nadia Putri',    '082100000007', 'Samarinda Seberang', NULL);

-- 5. Transaksi (transaksi ke-9 bukti ditolak sehingga status transaksi kembali ke menunggu_pembayaran)
INSERT INTO transaksi (kode_pesanan, id_pelanggan, tanggal_transaksi, metode_penjualan, status) VALUES
('DSM-20260115-001', 1, '2026-01-15 10:15:00', 'WhatsApp',    'selesai'),
('DSM-20260220-001', 3, '2026-02-20 14:30:00', 'Shopee',      'selesai'),
('DSM-20260510-001', 1, '2026-05-10 09:00:00', 'TikTok Shop', 'selesai'),
('DSM-20260712-001', 2, '2026-07-12 16:45:00', 'Offline',     'selesai'),
('DSM-20260905-001', 4, '2026-09-05 11:20:00', 'Website',     'selesai'),
('DSM-20261007-001', 5, '2026-10-07 13:10:00', 'Website',     'selesai'),
('DSM-20261018-001', 1, '2026-10-18 19:05:00', 'Website',     'menunggu_verifikasi'),
('DSM-20261102-001', 2, '2026-11-02 08:40:00', 'Website',     'menunggu_pembayaran'),
('DSM-20261115-001', 4, '2026-11-15 15:00:00', 'Website',     'menunggu_pembayaran'),
('DSM-20261125-001', 3, '2026-11-25 17:30:00', 'Website',     'dibatalkan');

-- 6. Detail Transaksi (perhatikan transaksi 1 memakai harga lama MS = 60000.00 sebelum naik ke 65000.00)
INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan) VALUES
(1,  'MS',  2, 60000.00),
(2,  'MTM', 1, 75000.00),
(2,  'MK',  1, 35500.00),
(3,  'MTM', 2, 75000.00),
(4,  'MS',  1, 65000.00),
(4,  'MK',  2, 35500.00),
(5,  'MS',  3, 65000.00),
(6,  'MTM', 1, 75000.00),
(6,  'MS',  1, 65000.00),
(7,  'MK',  2, 35500.00),
(8,  'MS',  1, 65000.00),
(9,  'MTM', 1, 75000.00),
(10, 'MK',  1, 35500.00);

-- 7. Pembayaran (transaksi 5 punya 2 bukti: 1 ditolak lalu 1 disetujui; transaksi 9 ditolak)
INSERT INTO pembayaran (id_transaksi, id_pengguna, file_bukti, tanggal_upload, status_verifikasi, tanggal_verifikasi, catatan) VALUES
(1, 1,    'bukti_t1.jpg',   '2026-01-15 10:30:00', 'disetujui', '2026-01-15 11:00:00', 'Dana masuk via transfer'),
(2, 1,    'bukti_t2.jpg',   '2026-02-20 15:00:00', 'disetujui', '2026-02-20 16:10:00', 'Terverifikasi Shopee'),
(3, 2,    'bukti_t3.jpg',   '2026-05-10 09:45:00', 'disetujui', '2026-05-10 10:20:00', 'Terverifikasi TikTok Shop'),
(4, 1,    'struk_t4.jpg',   '2026-07-12 16:46:00', 'disetujui', '2026-07-12 16:50:00', 'Pembayaran tunai di toko'),
(5, 1,    'bukti_t5_1.jpg', '2026-09-05 11:40:00', 'ditolak',   '2026-09-05 11:55:00', 'Foto buram, nominal tidak terbaca'),
(5, 1,    'bukti_t5_2.jpg', '2026-09-05 12:15:00', 'disetujui', '2026-09-05 12:30:00', 'Upload ulang jelas, dana masuk'),
(6, 2,    'bukti_t6.pdf',   '2026-10-07 13:45:00', 'disetujui', '2026-10-07 14:15:00', 'Transfer BRI sesuai'),
(7, NULL, 'bukti_t7.jpg',   '2026-10-18 19:20:00', 'menunggu',  NULL,                  NULL),
(9, 1,    'bukti_t9.jpg',   '2026-11-15 15:30:00', 'ditolak',   '2026-11-15 16:00:00', 'Nominal transfer kurang dari tagihan');

-- 8. Mutasi Stok (mencatat stok awal masuk, penjualan keluar, & pengembalian stok batal)
INSERT INTO mutasi_stok (id_produk, id_transaksi, jenis, jumlah, tanggal, keterangan) VALUES
('MS',  NULL, 'masuk',  23, '2026-01-05 08:00:00', 'Stok awal produksi Januari'),
('MTM', NULL, 'masuk',  12, '2026-01-05 08:00:00', 'Stok awal produksi Januari'),
('MK',  NULL, 'masuk',  10, '2026-01-05 08:00:00', 'Stok awal produksi Januari'),
('MJ',  NULL, 'masuk',  20, '2026-10-01 09:00:00', 'Stok awal varian baru'),
('MS',  1,    'keluar',  2, '2026-01-15 10:15:00', 'Pesanan DSM-20260115-001'),
('MTM', 2,    'keluar',  1, '2026-02-20 14:30:00', 'Pesanan DSM-20260220-001'),
('MK',  2,    'keluar',  1, '2026-02-20 14:30:00', 'Pesanan DSM-20260220-001'),
('MTM', 3,    'keluar',  2, '2026-05-10 09:00:00', 'Pesanan DSM-20260510-001'),
('MS',  4,    'keluar',  1, '2026-07-12 16:45:00', 'Pesanan DSM-20260712-001'),
('MK',  4,    'keluar',  2, '2026-07-12 16:45:00', 'Pesanan DSM-20260712-001'),
('MS',  5,    'keluar',  3, '2026-09-05 11:20:00', 'Pesanan DSM-20260905-001'),
('MTM', 6,    'keluar',  1, '2026-10-07 13:10:00', 'Pesanan DSM-20261007-001'),
('MS',  6,    'keluar',  1, '2026-10-07 13:10:00', 'Pesanan DSM-20261007-001'),
('MK',  7,    'keluar',  2, '2026-10-18 19:05:00', 'Pesanan DSM-20261018-001'),
('MS',  8,    'keluar',  1, '2026-11-02 08:40:00', 'Pesanan DSM-20261102-001'),
('MTM', 9,    'keluar',  1, '2026-11-15 15:00:00', 'Pesanan DSM-20261115-001'),
('MK',  10,   'keluar',  1, '2026-11-25 17:30:00', 'Pesanan DSM-20261125-001'),
('MK',  10,   'masuk',   1, '2026-11-25 18:00:00', 'Pengembalian stok batal DSM-20261125-001');
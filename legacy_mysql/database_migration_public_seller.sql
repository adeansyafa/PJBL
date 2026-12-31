-- Orders Express - Migrasi Aman Halaman Publik & Dashboard Member/Seller
-- Catatan: Jalankan skrip ini pada database `orders_express` yang sudah memiliki tabel dasar dari `database.sql`.
-- Skrip bersifat idempoten (aman dijalankan ulang tanpa menimpa data Admin, Kurir, maupun paket existing).

USE `orders_express`;
SET NAMES utf8mb4;

-- 1. Tambah role 'seller' pada tabel users tanpa mengubah akun admin/kurir existing
ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin', 'kurir', 'seller') NOT NULL;

-- 2. Tambah kolom seller_id, is_cod, dan cod_nominal pada tabel shipments secara idempoten
SET @has_seller_col := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shipments'
    AND COLUMN_NAME = 'seller_id'
);
SET @sql_add_seller_col := IF(
  @has_seller_col = 0,
  'ALTER TABLE `shipments` ADD COLUMN `seller_id` INT UNSIGNED NULL DEFAULT NULL AFTER `kurir_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_seller_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_is_cod_col := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shipments'
    AND COLUMN_NAME = 'is_cod'
);
SET @sql_add_is_cod := IF(
  @has_is_cod_col = 0,
  'ALTER TABLE `shipments` ADD COLUMN `is_cod` TINYINT(1) NOT NULL DEFAULT 0 AFTER `seller_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_is_cod;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_cod_nominal_col := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shipments'
    AND COLUMN_NAME = 'cod_nominal'
);
SET @sql_add_cod_nominal := IF(
  @has_cod_nominal_col = 0,
  'ALTER TABLE `shipments` ADD COLUMN `cod_nominal` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `is_cod`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_cod_nominal;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_idx_seller := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shipments'
    AND INDEX_NAME = 'idx_shipments_seller_id'
);
SET @sql_add_idx_seller := IF(
  @has_idx_seller = 0,
  'ALTER TABLE `shipments` ADD KEY `idx_shipments_seller_id` (`seller_id`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_idx_seller;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk_seller := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shipments'
    AND CONSTRAINT_NAME = 'fk_shipments_seller'
);
SET @sql_add_fk_seller := IF(
  @has_fk_seller = 0,
  'ALTER TABLE `shipments` ADD CONSTRAINT `fk_shipments_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_fk_seller;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Tabel Agen / Drop Point Publik
CREATE TABLE IF NOT EXISTS `drop_points` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_agen` VARCHAR(20) NOT NULL,
  `nama_agen` VARCHAR(120) NOT NULL,
  `zone_id` INT UNSIGNED NOT NULL,
  `kota_kecamatan` VARCHAR(100) NOT NULL,
  `alamat` TEXT NOT NULL,
  `telepon` VARCHAR(25) NOT NULL,
  `jam_buka` TIME NOT NULL DEFAULT '08:00:00',
  `jam_tutup` TIME NOT NULL DEFAULT '20:00:00',
  `hari_operasional` VARCHAR(60) NOT NULL DEFAULT 'Senin - Minggu',
  `layanan_tersedia` VARCHAR(120) NOT NULL DEFAULT 'Drop Off, Pickup, COD',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_drop_points_kode` (`kode_agen`),
  KEY `idx_drop_points_zone` (`zone_id`),
  KEY `idx_drop_points_active` (`is_active`),
  CONSTRAINT `fk_drop_points_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Buku Alamat (Address Book) milik Member / Seller
CREATE TABLE IF NOT EXISTS `address_book` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(60) NOT NULL,
  `tipe` ENUM('penerima', 'pengirim') NOT NULL DEFAULT 'penerima',
  `nama_kontak` VARCHAR(100) NOT NULL,
  `telepon` VARCHAR(25) NOT NULL,
  `alamat` TEXT NOT NULL,
  `zone_id` INT UNSIGNED NULL DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_address_user_tipe` (`user_id`, `tipe`),
  KEY `idx_address_zone` (`zone_id`),
  CONSTRAINT `fk_address_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_address_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Seed Akun Member / Seller Demo (Password: Seller123!)
INSERT IGNORE INTO `users` (`nama`, `email`, `password_hash`, `role`, `created_at`) VALUES
('Sari Wijaya (Toko Karya Nusantara)', 'seller1@ordersexpress.test', '$2y$12$qx2EFoPbZp9xRFRYfLYnI.ANGiJKzfj0JRwEuUFUExElmDrIG0HzO', 'seller', '2026-11-25 09:00:00'),
('Fajar Ramadhan (Gerai Urban Lokal)', 'seller2@ordersexpress.test', '$2y$12$qx2EFoPbZp9xRFRYfLYnI.ANGiJKzfj0JRwEuUFUExElmDrIG0HzO', 'seller', '2026-11-25 09:15:00');

-- 6. Seed 6 Agen / Drop Point across Zona 1, 2, 3 (termasuk Hub 24 Jam & agen tutup sementara)
INSERT IGNORE INTO `drop_points` (`kode_agen`, `nama_agen`, `zone_id`, `kota_kecamatan`, `alamat`, `telepon`, `jam_buka`, `jam_tutup`, `hari_operasional`, `layanan_tersedia`, `is_active`) VALUES
('DP-PST-01', 'Hub Pusat Orders Express', 1, 'Kecamatan Pusat', 'Jl. Merdeka Raya No. 88, Kawasan Niaga Pusat', '021-5501-8801', '00:00:00', '23:59:59', 'Setiap Hari (24 Jam)', 'Drop Off, Pickup, COD, Sortir Cepat', 1),
('DP-UTR-02', 'Agen Mitra Utara Express', 1, 'Kecamatan Utara', 'Jl. Taman Harmoni Blok B-12, Kecamatan Utara', '021-5501-8802', '08:00:00', '20:00:00', 'Senin - Minggu', 'Drop Off, COD, Reguler & Ekspres', 1),
('DP-SLT-03', 'Gerai Niaga Selatan', 1, 'Kecamatan Selatan', 'Jl. Boulevard Niaga Kav. 15, Kecamatan Selatan', '021-5501-8803', '09:00:00', '21:00:00', 'Senin - Sabtu', 'Drop Off, Pickup Seller', 1),
('DP-TMR-04', 'Drop Point Satelit Timur', 2, 'Kota Satelit Timur', 'Ruko Anggrek Permai No. 7, Kota Satelit Timur', '021-5502-8804', '10:00:00', '22:00:00', 'Senin - Minggu', 'Drop Off, COD, Pengambilan Paket', 1),
('DP-LMB-05', 'Pos Penyangga Lembah Barat', 2, 'Lembah Barat', 'Jl. Danau Biru Raya No. 40, Lembah Barat', '021-5502-8805', '08:00:00', '18:00:00', 'Senin - Sabtu', 'Drop Off, Reguler & Ekspres', 1),
('DP-PLB-06', 'Agen Regional Pelabuhan', 3, 'Kota Pelabuhan', 'Jl. Pelabuhan Utama No. 19, Kota Pelabuhan', '021-5503-8806', '08:00:00', '17:00:00', 'Renovasi Sementara', 'Drop Off Regional', 0);

-- 7. Seed Buku Alamat Seller 1 & Seller 2 (idempoten)
INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Gudang Utama Toko', 'pengirim', 'Toko Karya Nusantara', '081280001101', 'Jl. Kenanga Niaga No. 14, Kecamatan Pusat', 1, 1
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Gudang Utama Toko'
  );

INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Pelanggan Tetap - Rina', 'penerima', 'Rina Marlina', '081311223344', 'Perumahan Asri Blok D-5, Kecamatan Utara', 1, 1
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Pelanggan Tetap - Rina'
  );

INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Reseller Timur - Bagas', 'penerima', 'Bagas Pratama', '081344556677', 'Jl. Melati Indah No. 27, Kota Satelit Timur', 2, 0
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Reseller Timur - Bagas'
  );

INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Distributor Pelabuhan - Nia', 'penerima', 'Nia Kurniawan', '081377889900', 'Jl. Dermaga Baru No. 102, Kota Pelabuhan', 3, 0
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Distributor Pelabuhan - Nia'
  );

INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Studio Gerai Urban', 'pengirim', 'Gerai Urban Lokal', '081290002202', 'Jl. Danau Biru No. 22, Lembah Barat', 2, 1
FROM `users` u
WHERE u.email = 'seller2@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Studio Gerai Urban'
  );

INSERT INTO `address_book` (`user_id`, `label`, `tipe`, `nama_kontak`, `telepon`, `alamat`, `zone_id`, `is_default`)
SELECT u.id, 'Kantor Cabang Pusat', 'penerima', 'Hadi Wibowo', '081355667788', 'Jl. Sudirman Lokal No. 5, Kecamatan Pusat', 1, 1
FROM `users` u
WHERE u.email = 'seller2@ordersexpress.test'
  AND NOT EXISTS (
    SELECT 1 FROM `address_book` ab WHERE ab.user_id = u.id AND ab.label = 'Kantor Cabang Pusat'
  );

-- 8. Seed 3 Paket Contoh Milik Seller 1 (termasuk COD & Non-COD) beserta tracking_logs awal
INSERT IGNORE INTO `shipments`
  (`no_resi`, `nama_barang`, `pengirim_nama`, `penerima_nama`, `penerima_telp`, `alamat_tujuan`, `zone_id`, `berat`, `layanan`, `ongkir`, `estimasi_tiba`, `status_terakhir`, `kurir_id`, `seller_id`, `is_cod`, `cod_nominal`, `deleted_at`, `created_at`, `updated_at`)
SELECT
  'OE-20261130-SL01',
  'Set Gelas Keramik Handmade (6 Pcs)',
  'Toko Karya Nusantara',
  'Rina Marlina',
  '081311223344',
  'Perumahan Asri Blok D-5, Kecamatan Utara',
  1,
  2.00,
  'Ekspres',
  30000.00,
  '2026-12-01',
  'Terkirim',
  2,
  u.id,
  1,
  185000.00,
  NULL,
  '2026-11-28 09:00:00',
  '2026-11-29 14:20:00'
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test';

INSERT IGNORE INTO `shipments`
  (`no_resi`, `nama_barang`, `pengirim_nama`, `penerima_nama`, `penerima_telp`, `alamat_tujuan`, `zone_id`, `berat`, `layanan`, `ongkir`, `estimasi_tiba`, `status_terakhir`, `kurir_id`, `seller_id`, `is_cod`, `cod_nominal`, `deleted_at`, `created_at`, `updated_at`)
SELECT
  'OE-20261130-SL02',
  'Tas Tote Kanvas Edisi Nusantara',
  'Toko Karya Nusantara',
  'Bagas Pratama',
  '081344556677',
  'Jl. Melati Indah No. 27, Kota Satelit Timur',
  2,
  1.30,
  'Reguler',
  28000.00,
  '2026-12-03',
  'Sedang Diantar',
  3,
  u.id,
  1,
  145000.00,
  NULL,
  '2026-11-29 10:15:00',
  '2026-11-30 10:05:00'
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test';

INSERT IGNORE INTO `shipments`
  (`no_resi`, `nama_barang`, `pengirim_nama`, `penerima_nama`, `penerima_telp`, `alamat_tujuan`, `zone_id`, `berat`, `layanan`, `ongkir`, `estimasi_tiba`, `status_terakhir`, `kurir_id`, `seller_id`, `is_cod`, `cod_nominal`, `deleted_at`, `created_at`, `updated_at`)
SELECT
  'OE-20261129-SL03',
  'Paket Hampers Kopi & Teh Lokal',
  'Toko Karya Nusantara',
  'Nia Kurniawan',
  '081377889900',
  'Jl. Dermaga Baru No. 102, Kota Pelabuhan',
  3,
  1.80,
  'Ekspres',
  64000.00,
  '2026-12-01',
  'Dikemas',
  NULL,
  u.id,
  0,
  0.00,
  NULL,
  '2026-11-30 08:30:00',
  '2026-11-30 11:00:00'
FROM `users` u
WHERE u.email = 'seller1@ordersexpress.test';

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Diterima Gudang', 'Order Online Seller — Toko Karya Nusantara', 'Order dibuat oleh seller (COD Rp 185.000).', s.seller_id, '2026-11-28 09:00:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261130-SL01' AND s.seller_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Diterima Gudang');

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Terkirim', 'Kecamatan Utara', 'Paket COD diterima oleh Rina Marlina dan dana COD telah dicatat.', COALESCE(s.kurir_id, 1), '2026-11-29 14:20:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261130-SL01'
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Terkirim');

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Diterima Gudang', 'Order Online Seller — Toko Karya Nusantara', 'Order dibuat oleh seller (COD Rp 145.000).', s.seller_id, '2026-11-29 10:15:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261130-SL02' AND s.seller_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Diterima Gudang');

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Sedang Diantar', 'Kota Satelit Timur', 'Kurir Nadia Kusuma sedang mengantar paket COD menuju alamat penerima.', COALESCE(s.kurir_id, 1), '2026-11-30 10:05:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261130-SL02'
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Sedang Diantar');

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Diterima Gudang', 'Order Online Seller — Toko Karya Nusantara', 'Order Non-COD dibuat oleh seller.', s.seller_id, '2026-11-30 08:30:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261129-SL03' AND s.seller_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Diterima Gudang');

INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`)
SELECT s.id, 'Dikemas', 'Gudang Sortir Pusat Orders Express', 'Paket disegel untuk pengiriman Ekspres ke Kota Pelabuhan.', 1, '2026-11-30 11:00:00'
FROM `shipments` s
WHERE s.no_resi = 'OE-20261129-SL03'
  AND NOT EXISTS (SELECT 1 FROM `tracking_logs` tl WHERE tl.shipment_id = s.id AND tl.status = 'Dikemas');

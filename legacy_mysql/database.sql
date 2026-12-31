-- Orders Express - Sistem Logistik & Pelacakan Pengiriman Barang Lokal
-- Seluruh akun, zona, tarif, dan data pengiriman di bawah ini bersifat fiktif untuk keperluan pembelajaran.

CREATE DATABASE IF NOT EXISTS `orders_express`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `orders_express`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `delivery_proofs`;
DROP TABLE IF EXISTS `tracking_logs`;
DROP TABLE IF EXISTS `shipments`;
DROP TABLE IF EXISTS `rates`;
DROP TABLE IF EXISTS `zones`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'kurir') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `zones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_zona` VARCHAR(100) NOT NULL,
  `daftar_wilayah` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone_id` INT UNSIGNED NOT NULL,
  `layanan` VARCHAR(50) NOT NULL,
  `tarif_per_kg` DECIMAL(12,2) NOT NULL,
  `estimasi_hari` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rates_zone_layanan` (`zone_id`, `layanan`),
  CONSTRAINT `fk_rates_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shipments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_resi` VARCHAR(30) NOT NULL,
  `nama_barang` VARCHAR(150) NOT NULL,
  `pengirim_nama` VARCHAR(100) NOT NULL,
  `penerima_nama` VARCHAR(100) NOT NULL,
  `penerima_telp` VARCHAR(25) NOT NULL,
  `alamat_tujuan` TEXT NOT NULL,
  `zone_id` INT UNSIGNED NOT NULL,
  `berat` DECIMAL(8,2) NOT NULL,
  `layanan` VARCHAR(50) NOT NULL,
  `ongkir` DECIMAL(12,2) NOT NULL,
  `estimasi_tiba` DATE NOT NULL,
  `status_terakhir` ENUM('Diterima Gudang', 'Dikemas', 'Dalam Perjalanan', 'Sedang Diantar', 'Terkirim', 'Gagal Kirim', 'Retur') NOT NULL DEFAULT 'Diterima Gudang',
  `kurir_id` INT UNSIGNED NULL,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shipments_no_resi` (`no_resi`),
  KEY `idx_shipments_status` (`status_terakhir`),
  KEY `idx_shipments_deleted_at` (`deleted_at`),
  KEY `idx_shipments_created_at` (`created_at`),
  KEY `idx_shipments_zone_id` (`zone_id`),
  KEY `idx_shipments_kurir_id` (`kurir_id`),
  CONSTRAINT `fk_shipments_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_shipments_kurir` FOREIGN KEY (`kurir_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tracking_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shipment_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `lokasi` VARCHAR(120) NOT NULL,
  `catatan` TEXT NULL,
  `petugas_id` INT UNSIGNED NOT NULL,
  `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_shipment_waktu` (`shipment_id`, `waktu`),
  KEY `idx_tracking_petugas` (`petugas_id`),
  CONSTRAINT `fk_tracking_shipment` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tracking_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `delivery_proofs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shipment_id` INT UNSIGNED NOT NULL,
  `foto` VARCHAR(255) NOT NULL,
  `nama_penerima` VARCHAR(100) NOT NULL,
  `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_proof_shipment` (`shipment_id`),
  CONSTRAINT `fk_proof_shipment` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `aksi` VARCHAR(60) NOT NULL,
  `detail` TEXT NOT NULL,
  `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user_waktu` (`user_id`, `waktu`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Users (Admin: Admin123!, Kurir 1 & 2: Kurir123!)
INSERT INTO `users` (`id`, `nama`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Raka Pratama', 'admin@ordersexpress.test', '$2y$12$pgXkoRsryzihRna1RtRY0.13k57A7lKzBqKV5UgEH64CRTjF9fI2W', 'admin', '2026-11-24 08:00:00'),
(2, 'Dimas Saputra', 'kurir1@ordersexpress.test', '$2y$12$eSwB.vQ.TpfYRpv2CfNlB.UDytinONns.iy2BkSdS98AhsdAfXMAS', 'kurir', '2026-11-24 08:05:00'),
(3, 'Nadia Kusuma', 'kurir2@ordersexpress.test', '$2y$12$S28WzFf7WrWwCOvKbG/lfen33zz9jJ96Vk7dT/4iGLw004C411qSK', 'kurir', '2026-11-24 08:10:00');

-- Seed Zones (3 Zona Fiktif)
INSERT INTO `zones` (`id`, `nama_zona`, `daftar_wilayah`) VALUES
(1, 'Zona A - Dalam Kota', 'Kecamatan Pusat, Kecamatan Utara, Kecamatan Selatan, Kawasan Niaga'),
(2, 'Zona B - Pinggiran & Penyangga', 'Kota Satelit Timur, Lembah Barat, Kawasan Industri Selatan'),
(3, 'Zona C - Luar Kota Regional', 'Kota Pelabuhan, Kabupaten Pegunungan, Wilayah Pesisir Utara');

-- Seed Rates (Reguler & Ekspres per Zona)
INSERT INTO `rates` (`id`, `zone_id`, `layanan`, `tarif_per_kg`, `estimasi_hari`) VALUES
(1, 1, 'Reguler', 9000.00, 2),
(2, 1, 'Ekspres', 15000.00, 1),
(3, 2, 'Reguler', 14000.00, 3),
(4, 2, 'Ekspres', 22000.00, 1),
(5, 3, 'Reguler', 21000.00, 4),
(6, 3, 'Ekspres', 32000.00, 2);

-- Seed Shipments (6 Paket Fiktif spanning 7 hari terakhir untuk demo lengkap)
INSERT INTO `shipments` (`id`, `no_resi`, `nama_barang`, `pengirim_nama`, `penerima_nama`, `penerima_telp`, `alamat_tujuan`, `zone_id`, `berat`, `layanan`, `ongkir`, `estimasi_tiba`, `status_terakhir`, `kurir_id`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'OE-20261130-A7F9', 'Lampu Meja Belajar LED', 'Studio Cahaya', 'Andi Wijaya', '081234560101', 'Perumahan Taman Harmoni No. 9, Kecamatan Utara', 1, 2.00, 'Ekspres', 30000.00, '2026-12-01', 'Sedang Diantar', 2, NULL, '2026-11-30 07:30:00', '2026-11-30 09:45:00'),
(2, 'OE-20261130-B4K2', 'Keyboard Mekanik Ringkas', 'Toko Aksara Elektronik', 'Budi Santoso', '081234560202', 'Jl. Merpati No. 18, Kecamatan Pusat', 1, 1.40, 'Reguler', 18000.00, '2026-12-02', 'Diterima Gudang', NULL, NULL, '2026-11-30 09:15:00', '2026-11-30 09:15:00'),
(3, 'OE-20261129-C3D8', 'Buku Referensi Pemrograman Web', 'Pustaka Nusantara', 'Siti Rahmawati', '081234560303', 'Jl. Anggrek Blok C-4, Kota Satelit Timur', 2, 2.50, 'Ekspres', 66000.00, '2026-12-01', 'Dikemas', 2, NULL, '2026-11-29 10:30:00', '2026-11-29 13:20:00'),
(4, 'OE-20261128-D6P5', 'Tas Ransel Laptop Tahan Air', 'Gerai Urban Lokal', 'Tari Permatasari', '081234560404', 'Jl. Danau Biru No. 22, Lembah Barat', 2, 1.60, 'Reguler', 28000.00, '2026-12-01', 'Dalam Perjalanan', 3, NULL, '2026-11-28 11:00:00', '2026-11-29 19:15:00'),
(5, 'OE-20261127-F9K4', 'Perangkat Router Nirkabel', 'Sentra Jaringan Lokal', 'Dewi Lestari', '081234560505', 'Jl. Pelabuhan Raya No. 45, Kota Pelabuhan', 3, 1.20, 'Reguler', 42000.00, '2026-11-29', 'Gagal Kirim', 3, NULL, '2026-11-27 09:00:00', '2026-11-29 16:10:00'),
(6, 'OE-20261126-H2M6', 'Kopi Biji Sangrai 1 Kg', 'Kebun Senja Roastery', 'Hendra Gunawan', '081234560606', 'Jl. Industri Raya Kav. 12, Kawasan Industri Selatan', 2, 1.00, 'Reguler', 14000.00, '2026-11-29', 'Terkirim', 3, NULL, '2026-11-26 11:00:00', '2026-11-28 14:35:00');

-- Seed Tracking Logs (Kronologis per Paket)
INSERT INTO `tracking_logs` (`shipment_id`, `status`, `lokasi`, `catatan`, `petugas_id`, `waktu`) VALUES
(1, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket diterima dan diberi label prioritas Ekspres.', 1, '2026-11-30 07:30:00'),
(1, 'Dikemas', 'Gudang Sortir Pusat Orders Express', 'Pengemasan pelindung selesai, siap diberangkatkan.', 1, '2026-11-30 08:05:00'),
(1, 'Dalam Perjalanan', 'Hub Transit Utara', 'Paket dalam perjalanan menuju titik distribusi Kecamatan Utara.', 2, '2026-11-30 08:50:00'),
(1, 'Sedang Diantar', 'Kecamatan Utara', 'Kurir Dimas Saputra sedang mengantar paket menuju alamat penerima.', 2, '2026-11-30 09:45:00'),

(2, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket diterima dari pengirim dan telah ditimbang di loket penerimaan.', 1, '2026-11-30 09:15:00'),

(3, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket buku tercatat masuk ke sistem Orders Express.', 1, '2026-11-29 10:30:00'),
(3, 'Dikemas', 'Ruang Pengemasan Zona B', 'Paket telah dilapisi pelindung tambahan dan siap diberangkatkan.', 2, '2026-11-29 13:20:00'),

(4, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket diterima di loket sortir utama.', 1, '2026-11-28 11:00:00'),
(4, 'Dikemas', 'Gudang Sortir Pusat Orders Express', 'Disegel dengan label rute Zona B.', 1, '2026-11-28 15:10:00'),
(4, 'Dalam Perjalanan', 'Jalur Distribusi Lembah Barat', 'Armada menuju hub Lembah Barat.', 3, '2026-11-29 19:15:00'),

(5, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket elektronik diterima dan lolos pemeriksaan fisik.', 1, '2026-11-27 09:00:00'),
(5, 'Dikemas', 'Ruang Pengemasan Zona C', 'Dikemas dengan segel pengaman pengiriman regional.', 1, '2026-11-27 12:10:00'),
(5, 'Dalam Perjalanan', 'Jalur Tol Regional Timur', 'Armada menuju hub Kota Pelabuhan.', 3, '2026-11-28 08:00:00'),
(5, 'Sedang Diantar', 'Kota Pelabuhan', 'Kurir Nadia Kusuma menuju lokasi penerima.', 3, '2026-11-29 10:30:00'),
(5, 'Gagal Kirim', 'Kota Pelabuhan', 'Alamat rumah terkunci dan penerima belum dapat dihubungi saat pengantaran pertama.', 3, '2026-11-29 16:10:00'),

(6, 'Diterima Gudang', 'Gudang Sortir Pusat Orders Express', 'Paket diterima dari Kebun Senja Roastery.', 1, '2026-11-26 11:00:00'),
(6, 'Dikemas', 'Gudang Sortir Pusat Orders Express', 'Paket disegel dan siap kirim.', 1, '2026-11-26 15:00:00'),
(6, 'Dalam Perjalanan', 'Hub Penyangga Selatan', 'Transit di pos distribusi Kawasan Industri Selatan.', 3, '2026-11-27 18:20:00'),
(6, 'Sedang Diantar', 'Kawasan Industri Selatan', 'Kurir Nadia Kusuma menuju pos keamanan penerima.', 3, '2026-11-28 11:10:00'),
(6, 'Terkirim', 'Kawasan Industri Selatan', 'Paket diterima oleh Hendra Gunawan dengan bukti foto serah terima.', 3, '2026-11-28 14:35:00');

-- Seed Delivery Proof for Delivered Shipment #6
INSERT INTO `delivery_proofs` (`shipment_id`, `foto`, `nama_penerima`, `waktu`) VALUES
(6, 'sample-proof-h2m6.png', 'Hendra Gunawan', '2026-11-28 14:35:00');

-- Seed Activity Logs
INSERT INTO `activity_logs` (`user_id`, `aksi`, `detail`, `waktu`) VALUES
(1, 'CREATE_SHIPMENT', 'Membuat resi OE-20261130-B4K2 untuk Budi Santoso (Zona A - Dalam Kota, Reguler)', '2026-11-30 09:15:00'),
(1, 'ASSIGN_KURIR', 'Menugaskan kurir Dimas Saputra untuk resi OE-20261130-A7F9', '2026-11-30 07:45:00'),
(2, 'UPDATE_STATUS', 'Mengubah status OE-20261130-A7F9 menjadi Sedang Diantar di Kecamatan Utara', '2026-11-30 09:45:00'),
(3, 'UPDATE_STATUS', 'Mengubah status OE-20261127-F9K4 menjadi Gagal Kirim di Kota Pelabuhan', '2026-11-29 16:10:00'),
(3, 'UPDATE_STATUS', 'Menyelesaikan pengantaran OE-20261126-H2M6 (Terkirim)', '2026-11-28 14:35:00');

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 06:05 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_rm_padang`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `nama_kategori`, `urutan`) VALUES
(1, 'Lauk Utama', 1),
(2, 'Sayur & Pelengkap', 2),
(3, 'Minuman', 3);

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `nama_bahan` varchar(100) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `nama_bahan`, `jumlah`, `satuan`, `updated_at`) VALUES
(1, 'Daging Sapi Segar', 12.50, 'Kg', '2026-11-22 03:10:54'),
(2, 'Ayam Kampung & Negeri', 15.00, 'Ekor', '2026-12-04 08:30:54'),
(3, 'Santan Kelapa Murni', 20.00, 'Liter', '2026-11-22 03:10:54'),
(4, 'Cabai Hijau Keriting', 6.00, 'Kg', '2026-11-22 03:10:54'),
(5, 'Beras Solok', 50.00, 'Kg', '2026-11-22 03:10:54'),
(6, 'Telur Ayam & Bebek', 5.00, 'Papan', '2026-11-22 03:10:54');

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `harga` int(11) NOT NULL,
  `stok_porsi` int(11) NOT NULL DEFAULT 0,
  `status` enum('Tersedia','Habis') DEFAULT 'Tersedia',
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `category_id`, `nama_menu`, `harga`, `stok_porsi`, `status`, `gambar`) VALUES
(1, 1, 'Rendang Daging Sapi', 22000, 28, 'Habis', 'rendang.jpg'),
(2, 1, 'Ayam Pop Khas Bukittinggi', 18000, 23, 'Tersedia', 'ayampop.jpg'),
(3, 1, 'Ayam Bakar Bumbu Padang', 19000, 17, 'Tersedia', 'ayambakar.jpg'),
(4, 1, 'Gulai Tunjang (Kikil)', 20000, 15, 'Tersedia', 'gulai.jpg'),
(5, 1, 'Dendeng Batokok Lado Mudo', 21000, 15, 'Tersedia', 'dendeng.jpg'),
(6, 1, 'Ikan Kembung Bakar', 17000, 12, 'Tersedia', 'ikankembung.jpg'),
(7, 2, 'Nasi Putih + Daun Singkong + Sambal Ijo', 8000, 100, 'Tersedia', 'nasidaunsingkong.jpg'),
(8, 2, 'Perkedel Kentang', 4000, 40, 'Tersedia', 'perkedel.jpeg'),
(9, 2, 'Telur Dadar Padang Tebal', 7000, 25, 'Tersedia', 'telurpadang.jpg'),
(10, 3, 'Teh Talua (Teh Telur)', 12000, 20, 'Tersedia', 'tehtalua.jpg'),
(11, 3, 'Es Teh Manis', 5000, 50, 'Tersedia', 'estehmanis.jpg'),
(12, 3, 'Jus Alpukat', 13000, 15, 'Tersedia', 'jusalpukat.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `kode_transaksi` varchar(30) NOT NULL,
  `nama_pemesan` varchar(100) NOT NULL,
  `tipe_pesanan` enum('Dine-In','Bungkus') NOT NULL,
  `nomor_meja` varchar(10) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `alasan_batal` varchar(255) DEFAULT NULL,
  `metode_bayar` enum('Tunai','QRIS') DEFAULT 'Tunai',
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `total_harga` int(11) NOT NULL DEFAULT 0,
  `uang_bayar` int(11) NOT NULL DEFAULT 0,
  `kembalian` int(11) NOT NULL DEFAULT 0,
  `status_pesanan` enum('Menunggu Disiapkan','Siap Saji','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Disiapkan',
  `status_bayar` enum('Belum Bayar','Menunggu Verifikasi','Kurang Bayar','Lunas','Dibatalkan') NOT NULL DEFAULT 'Belum Bayar',
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `kode_transaksi`, `nama_pemesan`, `tipe_pesanan`, `nomor_meja`, `catatan`, `alasan_batal`, `metode_bayar`, `bukti_bayar`, `total_harga`, `uang_bayar`, `kembalian`, `status_pesanan`, `status_bayar`, `user_id`, `created_at`) VALUES
(8, 'ORD-20261204-082438', 'Andika Pelanggan', 'Bungkus', NULL, 'yyyyy', NULL, 'QRIS', 'bukti_ORD-20261204-082438_1796369094.jpg', 19000, 19000, 0, 'Selesai', 'Lunas', 3, '2026-12-04 07:24:38'),
(9, 'ORD-20261204-083016', 'Andika Pelanggan', 'Dine-In', '7', 'iya', 'Bukti Pembayaran Tidak Valid / Palsu - yg bnr la bayar', 'QRIS', 'bukti_ORD-20261204-083016_1796369420.jpg', 60000, 0, 0, 'Dibatalkan', 'Dibatalkan', 3, '2026-12-04 07:30:16'),
(10, 'ORD-20261204-083924', 'kak sarah', 'Dine-In', '9', 'pedes', NULL, 'Tunai', NULL, 22000, 22000, 0, 'Selesai', 'Lunas', 2, '2026-12-04 07:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_satuan` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`id`, `order_id`, `menu_id`, `qty`, `harga_satuan`, `subtotal`) VALUES
(14, 8, 3, 1, 19000, 19000),
(15, 9, 2, 1, 18000, 18000),
(16, 9, 6, 1, 17000, 17000),
(17, 9, 10, 1, 12000, 12000),
(18, 9, 12, 1, 13000, 13000),
(19, 10, 1, 1, 22000, 22000);

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `permission_key` varchar(100) NOT NULL,
  `permission_label` varchar(120) NOT NULL,
  `module` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `permission_key`, `permission_label`, `module`) VALUES
(1, 'manage_rbac', 'Kelola Role & Matriks Hak Akses (RBAC)', 'RBAC'),
(2, 'manage_users', 'Kelola Data User (CRUD User)', 'Users'),
(3, 'view_menu', 'Lihat Daftar & Katalog Menu', 'Menu'),
(4, 'manage_menu', 'Tambah, Edit & Hapus Menu (CRUD Menu)', 'Menu'),
(5, 'update_menu_stock', 'Update Porsi & Status Tersedia/Habis Etalase', 'Menu'),
(6, 'manage_ingredients', 'Kelola Stok Bahan Baku (CRUD Bahan)', 'Inventaris'),
(7, 'create_order_pos', 'Input Pesanan Walk-In / POS Kasir', 'Transaksi'),
(8, 'create_order_self', 'Buat Pesanan Mandiri (Pelanggan)', 'Transaksi'),
(9, 'manage_all_orders', 'Lihat Semua Transaksi, Konfirmasi Bayar & Hapus', 'Transaksi'),
(10, 'view_own_orders', 'Lihat Riwayat & Status Pesanan Pribadi', 'Transaksi'),
(11, 'view_menu_etalase', 'Akses Halaman Kelola Menu & Etalase', 'Menu');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'Admin', 'Pemilik / Manajer dengan akses penuh dan pengaturan RBAC'),
(2, 'Kasir', 'Petugas kasir untuk transaksi POS, pelunasan bayar, dan update stok etalase'),
(3, 'Pelanggan', 'Pelanggan terdaftar untuk pemesanan mandiri dan riwayat transaksi');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 9),
(1, 11),
(2, 3),
(2, 5),
(2, 7),
(2, 9),
(2, 11),
(3, 8),
(3, 10);

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `pesan` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `balasan_admin` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `order_id`, `user_id`, `nama_pelanggan`, `rating`, `pesan`, `foto`, `balasan_admin`, `replied_at`, `created_at`, `deleted_at`) VALUES
(1, 9901, 3, 'Rizky Pratama', 5, 'Rendang sapinya empuk banget, bumbunya meresap sampai ke dalam dan kuah gulai tunjangnya juara! Porsinya juga pas dan higienis.', 'contoh1.jpg', 'Terima kasih banyak Kak Rizky! Ditunggu kedatangannya kembali di RM Padang AGP.', '2026-12-06 11:01:15', '2026-12-06 04:01:15', NULL),
(2, 9902, 3, 'Nadia Safitri', 5, 'Ayam pop dan sambal ijonya bikin nagih pol! Pesan lewat web prosesnya cepat dan langsung dilayani dengan ramah.', 'contoh2.jpg', NULL, NULL, '2026-12-06 04:01:15', NULL),
(3, 9903, 3, 'Fajar Nugroho', 5, 'Dendeng batokoknya gurih dan renyah, daun singkong sama kuah rendangnya mantap. Recommended banget buat makan siang!', 'contoh3.jpg', 'Alhamdulillah, terima kasih atas bintang 5-nya Kak Fajar!', '2026-12-06 11:01:15', '2026-12-06 04:01:15', NULL),
(5, 8, 3, 'Andika Pelanggan', 5, '', NULL, NULL, NULL, '2026-12-06 04:50:31', '2026-12-06 11:50:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `password`, `role_id`, `created_at`) VALUES
(1, 'Uda Admin Owner', 'admin', '$2y$10$UVafCUvau22Tuq9ZByvP6u72PCkrfK63KZ1eRLgvSigOrIy3Ok.5O', 1, '2026-12-04 07:15:22'),
(2, 'Uni Siti Kasir', 'kasir', '$2y$10$UVafCUvau22Tuq9ZByvP6u72PCkrfK63KZ1eRLgvSigOrIy3Ok.5O', 2, '2026-12-04 07:15:22'),
(3, 'Andika Pelanggan', 'pelanggan', '$2y$10$UVafCUvau22Tuq9ZByvP6u72PCkrfK63KZ1eRLgvSigOrIy3Ok.5O', 3, '2026-12-04 07:15:22'),
(4, 'broo', 'tes', '$2y$10$eRb0hSkhkFRNJ3ReDeuKoeAD6BbkF6/WbxRT3nFaDGi3T1KUhfJEq', 3, '2026-12-04 08:46:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_key` (`permission_key`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `menus_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

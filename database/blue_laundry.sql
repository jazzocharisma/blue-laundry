-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 04, 2026 at 10:06 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `blue_laundry`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `customer_id` int NOT NULL,
  `alamat_pengiriman` text NOT NULL,
  `prioritas` varchar(50) NOT NULL DEFAULT 'Reguler',
  `staff_id` int DEFAULT NULL,
  `status_pesanan` varchar(50) NOT NULL DEFAULT 'dijemput',
  `jadwal_pickup` datetime NOT NULL,
  `estimasi_selesai` datetime NOT NULL,
  `total_tagihan` decimal(10,2) NOT NULL DEFAULT '0.00',
  `catatan` text,
  `alasan_pembatalan` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `customer_id`, `alamat_pengiriman`, `prioritas`, `staff_id`, `status_pesanan`, `jadwal_pickup`, `estimasi_selesai`, `total_tagihan`, `catatan`, `alasan_pembatalan`, `created_at`) VALUES
(5, 3, 'asdasda', 'Rush', 2, 'selesai', '2026-06-30 09:00:00', '2026-07-01 09:00:00', 30000.00, 'asdasd', NULL, '2026-06-17 13:14:43'),
(6, 3, 'manjab', 'Express', 2, 'dibatalkan', '2026-06-24 09:00:00', '2026-06-25 09:00:00', 51000.00, 'asdas', NULL, '2026-06-17 13:55:40'),
(7, 3, 'Semarang', 'Rush', NULL, 'draft', '2026-07-01 16:00:00', '2026-07-02 16:00:00', 35000.00, 'mmmmmm', NULL, '2026-06-18 17:23:48'),
(9, 7, 'portugal', 'Rush', NULL, 'selesai', '2026-06-27 08:00:00', '2026-06-28 08:00:00', 32000.00, 'asda', NULL, '2026-06-19 02:05:36'),
(10, 3, 'inggris', 'Rush', NULL, 'dijemput', '2026-07-02 09:00:00', '2026-07-03 09:00:00', 30000.00, '123456', NULL, '2026-06-19 02:31:57');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `service_id` int NOT NULL,
  `jumlah_berat` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `service_id`, `jumlah_berat`, `subtotal`) VALUES
(16, 5, 5, 1.00, 3000.00),
(17, 5, 2, 1.00, 5000.00),
(18, 5, 1, 1.00, 7000.00),
(19, 6, 1, 1.00, 7000.00),
(20, 6, 3, 1.00, 5000.00),
(21, 6, 4, 1.00, 30000.00),
(22, 7, 5, 1.00, 3000.00),
(23, 7, 2, 1.00, 5000.00),
(24, 7, 1, 1.00, 7000.00),
(25, 7, 3, 1.00, 5000.00),
(31, 9, 2, 1.00, 5000.00),
(32, 9, 1, 1.00, 7000.00),
(33, 9, 3, 1.00, 5000.00),
(34, 10, 5, 1.00, 3000.00),
(35, 10, 2, 1.00, 5000.00),
(36, 10, 1, 1.00, 7000.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `metode_bayar` enum('Cash','QRIS','E-Wallet','Transfer') NOT NULL,
  `status_pembayaran` enum('pending','paid','failed') DEFAULT 'pending',
  `waktu_bayar` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `metode_bayar`, `status_pembayaran`, `waktu_bayar`) VALUES
(4, 5, 'Cash', 'paid', '2026-06-18 17:27:25'),
(5, 6, 'Cash', 'paid', '2026-06-19 02:26:52'),
(6, 7, 'Cash', 'pending', '2026-06-18 17:23:48'),
(8, 9, 'Cash', 'paid', '2026-06-19 02:17:04'),
(9, 10, 'Transfer', 'pending', '2026-06-19 02:31:57');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `order_id` int NOT NULL,
  `rating` int NOT NULL,
  `komentar` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `order_id`, `rating`, `komentar`, `created_at`) VALUES
(1, 3, 5, 5, 'mantap', '2026-06-19 02:36:31');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `is_custom` tinyint(1) NOT NULL DEFAULT '0',
  `harga` decimal(10,2) NOT NULL,
  `satuan` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `nama_layanan`, `kategori`, `is_custom`, `harga`, `satuan`) VALUES
(1, 'Cuci Setrika Rapih Wangi', 'Pakaian', 0, 7000.00, 'kg'),
(2, 'Cuci Lipat Wangi', 'Pakaian', 0, 5000.00, 'kg'),
(3, 'Setrika Rapih Wangi', 'Pakaian', 0, 5000.00, 'kg'),
(4, 'Cuci Sepatu', 'Satuan', 0, 30000.00, 'pcs'),
(5, 'Stain Treatment', 'Add-on', 0, 3000.00, 'pc');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner','staff','customer') NOT NULL,
  `status_aktif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `role`, `status_aktif`, `created_at`) VALUES
(1, 'Owner Budi', 'owner@blue.test', '0811111111', '$2y$10$NQblWpzid9L1Vt/ETBwHg.a8MGACRdWitnwDApmy2mwydE9LxnxMO', 'owner', 1, '2026-05-19 03:30:10'),
(2, 'Staff Ani', 'staff@blue.test', '0822222222', '$2y$10$uMFzF5400YX8rpp8QYzVhehboYMDkv.gJ01FaWdEeqPpf2mbmf6xG', 'staff', 1, '2026-05-19 03:30:10'),
(3, 'Cust Jazzo', 'jazzo@blue.test', '0833333333', '$2y$10$wlpzoLoZPlv.PJlF8YXPB.0itxBuUGOBvXfoMKewsLXR9FAh.1fHe', 'customer', 1, '2026-05-19 03:30:10'),
(4, 'Farah Wahida', 'farahwahida@gmail.com', '123456', '$2y$10$RPrIpvgWkW7szBFTE4/UAu6nfZ3xb3AO5s1L84Z8Zcd.DMnLkFPDO', 'customer', 1, '2026-05-23 05:04:43'),
(5, 'Lionel Messi', 'messi@gmail.com', '081234567', '$2y$10$0ruihZPDS7F4eonzVyZMvef6KRHN2SUpHzpCRcLSM7b3USxUN/Xom', 'staff', 1, '2026-06-06 14:33:39'),
(6, 'asdasdas', 'walkin_081231624782134@bllaundry.local', '081231624782134', '$2y$10$dekjVnH21qmeuwdW2qxeEuI7Ojz6s//CMD4H..eD3vyNrNHdvzlX6', 'customer', 1, '2026-06-18 10:26:17'),
(7, 'Cristiano Ronaldo', 'ronaldo@gmail.com', '08321321321', '$2y$10$o5zCKewlepYbAGXD7VP6ceXmVYhroUnGzE3VkBTfgC7NMaN6MOcS6', 'customer', 1, '2026-06-18 11:27:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_staff` (`staff_id`),
  ADD KEY `fk_orders_customer` (`customer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_order` (`order_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reviews_user` (`user_id`),
  ADD KEY `fk_reviews_order` (`order_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `no_hp` (`no_hp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orders_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2026 at 10:18 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `business_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(150) NOT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 1,
  `available_copies` int(11) NOT NULL DEFAULT 1,
  `image` varchar(255) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `isbn`, `total_copies`, `available_copies`, `image`, `deleted_at`, `created_at`) VALUES
(1, 'The Rise and Fall of the Third Reich: A History of Nazi Germany', 'William L. Shirer', 'History-0000-00-0001', 1, 0, 'book_1798182541_00d70146.png', NULL, '2026-12-25 14:38:35'),
(2, 'Marketing Management', 'Arun Kumar N Meenakshi', 'Marketing-0000-00-0001', 1, 3, 'book_1798182854_614eb8b5.jpg', NULL, '2026-12-25 14:45:01'),
(3, 'Marketing Management (Principles and Practice for Business Success)', 'Rupesh Ranjan', 'Marketing-0000-00-0002', 1, 1, 'book_1798182984_9acacbf5.jpg', NULL, '2026-12-25 15:16:24');

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `borrowed_at` datetime DEFAULT current_timestamp(),
  `due_date` date NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `status` enum('borrowed','returned') DEFAULT 'borrowed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `borrowings`
--

INSERT INTO `borrowings` (`id`, `member_id`, `book_id`, `staff_id`, `borrowed_at`, `due_date`, `returned_at`, `status`) VALUES
(1, 1, 1, 5, '2026-12-25 14:39:58', '2026-12-29', NULL, 'borrowed');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Sandwiches'),
(2, 'Pastry'),
(3, 'Breakfast'),
(4, 'Desserts'),
(5, 'Coffee'),
(6, 'Hot Drinks');

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('ingredient','supply') NOT NULL DEFAULT 'ingredient',
  `unit` varchar(20) NOT NULL,
  `weight` decimal(10,2) NOT NULL DEFAULT 1.00,
  `stock` decimal(10,2) DEFAULT 0.00,
  `low_stock_alert` decimal(10,2) DEFAULT 5.00,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `name`, `type`, `unit`, `weight`, `stock`, `low_stock_alert`, `created_at`, `deleted_at`) VALUES
(1, 'Fresh Milk', '', 'box', 1.00, 26.00, 10.00, '2026-12-18 22:35:26', NULL),
(2, 'Coffee Beans', 'ingredient', 'kg', 1.00, 7.00, 5.00, '2026-12-18 22:35:26', NULL),
(3, 'Sugar Syrup', 'ingredient', 'bottle', 1.00, 8.00, 3.00, '2026-12-18 22:35:26', NULL),
(4, 'Paper Cups', 'supply', 'pack', 1.00, 15.00, 5.00, '2026-12-18 22:35:26', NULL),
(5, 'Ice', 'ingredient', 'bag', 1.00, 14.00, 6.00, '2026-12-18 22:35:26', NULL),
(6, 'fgav', 'ingredient', '4', 1.00, 12.00, 5.00, '2026-12-22 14:58:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `member_code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `member_code`, `name`, `phone`, `email`, `deleted_at`, `created_at`) VALUES
(1, 'MEM-24-0000-01', 'Mona Matthews', '09123456789', 'monamatthews@gmail.com', NULL, '2026-12-25 14:39:21'),
(2, 'MEM-24-0000-02', 'Trisha Newton', '09146832954', 'trishanewton@gmail.com', NULL, '2026-12-25 15:19:38');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `cashier_id` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','ewallet') DEFAULT 'cash',
  `status` enum('paid','cancelled') DEFAULT 'paid',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `cashier_id`, `total`, `payment_method`, `status`, `created_at`) VALUES
(1, 3, 45.00, 'cash', 'paid', '2026-12-18 22:36:50'),
(2, 3, 35.00, 'cash', 'paid', '2026-12-21 21:57:14'),
(3, 3, 384.00, 'cash', 'paid', '2026-12-21 21:57:47'),
(4, 3, 45.00, 'cash', 'paid', '2026-12-21 22:04:04'),
(5, 3, 119.00, 'cash', 'paid', '2026-12-22 00:14:30'),
(6, 3, 115.00, 'cash', 'paid', '2026-12-22 00:17:40'),
(7, 3, 114.00, 'cash', 'paid', '2026-12-22 17:10:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `qty`, `price`) VALUES
(1, 1, 9, 1, 45.00),
(2, 2, 6, 1, 35.00),
(3, 3, 8, 16, 24.00),
(4, 4, 10, 1, 45.00),
(5, 5, 2, 1, 50.00),
(6, 5, 9, 1, 45.00),
(7, 5, 7, 1, 24.00),
(8, 6, 2, 1, 50.00),
(9, 6, 3, 1, 65.00),
(10, 7, 8, 1, 24.00),
(11, 7, 9, 2, 45.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `image`, `price`, `stock`, `is_available`, `created_at`, `deleted_at`) VALUES
(1, 1, 'Ham Sandwiches', NULL, 45.00, 10, 1, '2026-12-18 22:27:41', NULL),
(2, 4, 'Chocolate Cake', 'product_1797863486_2308b8d2.jpg', 50.00, 8, 1, '2026-12-18 22:29:17', NULL),
(3, 5, 'Espresso', NULL, 65.00, 9, 1, '2026-12-18 22:29:44', '2026-12-22 00:34:30'),
(4, 6, 'Milk Chocolate', NULL, 57.00, 10, 1, '2026-12-18 22:30:19', NULL),
(5, 6, 'Hot Chocolate', 'product_1797863243_aaae0301.png', 57.00, 10, 1, '2026-12-18 22:31:29', NULL),
(6, 4, 'Cookie', 'product_1797863583_20206ff6.jpg', 35.00, 9, 1, '2026-12-18 22:32:18', NULL),
(7, 4, 'Cupcake', NULL, 24.00, 9, 1, '2026-12-18 22:32:41', '2026-12-22 00:34:25'),
(8, 4, 'Donut', NULL, 24.00, 9, 1, '2026-12-18 22:32:54', NULL),
(9, 5, 'Americano', 'product_1797863598_116b7bc6.jpg', 45.00, 6, 1, '2026-12-18 22:34:33', NULL),
(10, 5, 'Spanish Latte', NULL, 67.00, 10, 1, '2026-12-18 22:35:50', NULL),
(11, 2, 'Apple tart', 'product_1797863475_15b953ec.jpg', 35.00, 10, 1, '2026-12-20 22:34:26', NULL),
(12, 2, 'Cinnamon', NULL, 56.00, 10, 1, '2026-12-20 22:37:28', NULL),
(13, 3, 'Pancake', NULL, 56.00, 10, 1, '2026-12-20 22:40:57', NULL),
(14, 2, 'Pineapple Tart', 'product_1797862507_d298581f.png', 45.00, 1, 1, '2026-12-21 22:15:07', NULL),
(15, 5, 'Iced Coffee', 'product_1797869398_45235a86.jpg', 46.00, 1, 1, '2026-12-22 00:09:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `recipes`
--

CREATE TABLE `recipes` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `qty` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `space_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `reserve_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('reserved','cancelled','completed') DEFAULT 'reserved',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `space_id`, `member_id`, `staff_id`, `reserve_date`, `start_time`, `end_time`, `status`, `created_at`) VALUES
(1, 1, 1, 5, '2026-12-26', '15:00:00', '19:30:00', 'reserved', '2026-12-25 14:41:06');

-- --------------------------------------------------------

--
-- Table structure for table `spaces`
--

CREATE TABLE `spaces` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('table','room') NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 4,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `spaces`
--

INSERT INTO `spaces` (`id`, `name`, `type`, `capacity`, `is_active`, `created_at`) VALUES
(1, 'Table 1', 'table', 4, 1, '2026-12-25 14:40:17'),
(2, 'Table 2', 'table', 1, 1, '2026-12-25 15:20:46'),
(3, 'Space A', 'room', 2, 1, '2026-12-25 15:21:05');

-- --------------------------------------------------------

--
-- Table structure for table `stock_logs`
--

CREATE TABLE `stock_logs` (
  `id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `change_qty` decimal(10,2) NOT NULL,
  `reason` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_logs`
--

INSERT INTO `stock_logs` (`id`, `ingredient_id`, `user_id`, `change_qty`, `reason`, `created_at`) VALUES
(1, 2, 3, 4.00, 'fdghsd', '2026-12-18 22:36:27'),
(2, 5, 3, 10.00, 'low on stock', '2026-12-18 22:56:41'),
(3, 1, 3, 1.00, 'fbdxcvab', '2026-12-22 00:18:00'),
(4, 1, 3, 10.00, 'low on stock', '2026-12-22 14:00:11'),
(5, 1, 3, 10.00, 'low on stock', '2026-12-22 14:00:11'),
(6, 4, 3, -5.00, 'refill cups on the counter', '2026-12-22 14:00:53'),
(7, 4, 3, -5.00, 'refill cups on the counter', '2026-12-22 14:25:28'),
(8, 4, 3, -5.00, 'refill cups on the counter', '2026-12-22 14:31:06'),
(9, 4, 3, 5.00, 'Refill cups', '2026-12-22 14:31:31'),
(10, 4, 3, 5.00, 'additional refill', '2026-12-22 14:31:41'),
(11, 4, 3, 5.00, 'additional refill', '2026-12-22 14:46:00'),
(12, 6, 3, 12.00, 'Refill fgav', '2026-12-22 14:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `study_members`
--

CREATE TABLE `study_members` (
  `id` int(11) NOT NULL,
  `member_code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_members`
--

INSERT INTO `study_members` (`id`, `member_code`, `name`, `phone`, `email`, `deleted_at`, `created_at`) VALUES
(1, 'SH 26-0835-329', 'Mei Mei', '09123456789', 'meimei@gmail.com', NULL, '2026-12-30 21:22:05'),
(2, 'SH 26-9342-392', 'Hello', '09123456789', 'hello@gmail.com', NULL, '2026-12-30 21:23:08');

-- --------------------------------------------------------

--
-- Table structure for table `study_payments`
--

CREATE TABLE `study_payments` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `cashier_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','ewallet','card') DEFAULT 'cash',
  `paid_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_payments`
--

INSERT INTO `study_payments` (`id`, `session_id`, `cashier_id`, `amount`, `payment_method`, `paid_at`) VALUES
(1, 1, 7, 30.00, 'ewallet', '2026-12-30 21:24:25');

-- --------------------------------------------------------

--
-- Table structure for table `study_sessions`
--

CREATE TABLE `study_sessions` (
  `id` int(11) NOT NULL,
  `space_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `check_in` datetime DEFAULT current_timestamp(),
  `check_out` datetime DEFAULT NULL,
  `hours_billed` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','completed','cancelled') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_sessions`
--

INSERT INTO `study_sessions` (`id`, `space_id`, `member_id`, `staff_id`, `check_in`, `check_out`, `hours_billed`, `total_amount`, `status`) VALUES
(1, 1, 1, 7, '2026-12-30 21:22:23', '2026-12-30 21:24:25', 1, 30.00, 'completed'),
(2, 2, 2, 7, '2026-12-30 21:23:55', NULL, NULL, 0.00, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `study_spaces`
--

CREATE TABLE `study_spaces` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('table','room') NOT NULL,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 30.00,
  `capacity` int(11) NOT NULL DEFAULT 1,
  `status` enum('available','occupied','maintenance') DEFAULT 'available',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_spaces`
--

INSERT INTO `study_spaces` (`id`, `name`, `type`, `hourly_rate`, `capacity`, `status`, `deleted_at`, `created_at`) VALUES
(1, 'Study Room A', 'room', 30.00, 2, 'available', NULL, '2026-12-30 21:20:50'),
(2, 'Table 1', 'table', 30.00, 1, 'occupied', NULL, '2026-12-30 21:23:43');

-- --------------------------------------------------------

--
-- Table structure for table `study_users`
--

CREATE TABLE `study_users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('owner','manager','staff') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) DEFAULT 1,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `study_users`
--

INSERT INTO `study_users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `profile_image`, `created_at`) VALUES
(1, 'Study Admin', 'admin@studyhub.com', '$2y$10$EGy82XP69hkvUdjA14CCTO2cuoYwRmzruszk2Pv12NOjEOOQJem92', 'manager', 1, 'user_1_1798608199.jpg', '2026-12-30 13:07:09');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('owner','manager','cashier') NOT NULL,
  `business` enum('cafe','library','studyhub','all') NOT NULL DEFAULT 'cafe',
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `business`, `profile_image`, `is_active`, `created_at`, `deleted_at`) VALUES
(3, 'Maria Santos', 'maria@cafe.com', '$2y$10$7AP9zJyhEaiN8VynbYhooeCrNOwhK6hrUyPD/mC71YPtsVISbX5fW', 'manager', 'cafe', 'user_3_1797930876.jpg', 1, '2026-12-18 22:11:43', NULL),
(4, 'Robot T. Rogers', 'robotrogers@cafe.com', '$2y$10$OF4aEAqcjeex.f94MGKT2.xs38AmdX2W.cTMEmiDwjr9QFmitKRF6', 'cashier', 'cafe', NULL, 1, '2026-12-21 22:17:34', NULL),
(5, 'Library Admin', 'admin@library.com', '$2y$10$1M1GKJ0rmcHMADDNnhx3YuHfKGKAIz8nO6B9lSNFOY1lwmhGr57im', 'manager', 'library', 'user_5_1798028724.jpg', 1, '2026-12-23 19:33:18', NULL),
(6, 'Study Admin', 'admin@studyhub.com', '$2y$10$EGy82XP69hkvUdjA14CCTO2cuoYwRmzruszk2Pv12NOjEOOQJem92', 'manager', 'studyhub', NULL, 1, '2026-12-30 14:16:44', NULL),
(7, 'Owner', 'owner@system.com', '$2y$10$YbOM/fUcN9J6F191FOzhsucWi/xKN1hIPJh38.x2ZkEvOq8eo6IzS', 'owner', 'all', 'user_7_1798637292.png', 1, '2026-12-30 15:45:46', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `staff_id` (`staff_id`);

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
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_code` (`member_code`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cashier_id` (`cashier_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `recipes`
--
ALTER TABLE `recipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_product_ingredient` (`product_id`,`ingredient_id`),
  ADD KEY `ingredient_id` (`ingredient_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `space_id` (`space_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `spaces`
--
ALTER TABLE `spaces`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ingredient_id` (`ingredient_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `study_members`
--
ALTER TABLE `study_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_code` (`member_code`);

--
-- Indexes for table `study_payments`
--
ALTER TABLE `study_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `fk_payments_cashier` (`cashier_id`);

--
-- Indexes for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `space_id` (`space_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `fk_sessions_staff` (`staff_id`);

--
-- Indexes for table `study_spaces`
--
ALTER TABLE `study_spaces`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `study_users`
--
ALTER TABLE `study_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `spaces`
--
ALTER TABLE `spaces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stock_logs`
--
ALTER TABLE `stock_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `study_members`
--
ALTER TABLE `study_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `study_payments`
--
ALTER TABLE `study_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `study_sessions`
--
ALTER TABLE `study_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `study_spaces`
--
ALTER TABLE `study_spaces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `study_users`
--
ALTER TABLE `study_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `recipes`
--
ALTER TABLE `recipes`
  ADD CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recipes_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`space_id`) REFERENCES `spaces` (`id`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`),
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD CONSTRAINT `stock_logs_ibfk_1` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `study_payments`
--
ALTER TABLE `study_payments`
  ADD CONSTRAINT `fk_payments_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `study_payments_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `study_sessions` (`id`);

--
-- Constraints for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD CONSTRAINT `fk_sessions_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `study_sessions_ibfk_1` FOREIGN KEY (`space_id`) REFERENCES `study_spaces` (`id`),
  ADD CONSTRAINT `study_sessions_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `study_members` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

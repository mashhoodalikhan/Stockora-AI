-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 30, 2026 at 08:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `stockora`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'superadmin',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'admin@stockora.com', '$2y$12$v2taboyhS2u40wpyqaGalOgL7IHVR8XgZTznKEPpHVLljljmjNF1K', 'superadmin', '2026-04-27 16:20:22', '2026-05-04 18:02:20');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `target` varchar(50) DEFAULT 'all',
  `status` varchar(20) DEFAULT 'active',
  `expires_at` datetime DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `type`, `target`, `status`, `expires_at`, `shop_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Enjoy', 'Enjoy', 'success', 'all', 'inactive', NULL, NULL, 1, '2026-04-27 16:58:03', '2026-07-30 17:38:29'),
(2, 'why this', 'hta', 'info', 'all', 'inactive', NULL, NULL, 1, '2026-05-04 18:01:30', '2026-07-30 17:38:30'),
(3, 'hello', 'world', 'info', 'all', 'inactive', NULL, NULL, 1, '2026-05-04 23:17:07', '2026-07-30 17:38:31');

-- --------------------------------------------------------

--
-- Table structure for table `bulk_buyers`
--

CREATE TABLE `bulk_buyers` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `credit_limit` decimal(10,2) DEFAULT 0.00,
  `min_qty_wholesale` int(11) NOT NULL DEFAULT 0,
  `wholesale_discount` decimal(5,2) NOT NULL DEFAULT 0.00,
  `outstanding_balance` decimal(10,2) DEFAULT 0.00,
  `total_purchases` decimal(10,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bulk_buyers`
--

INSERT INTO `bulk_buyers` (`id`, `shop_id`, `name`, `business_name`, `phone`, `email`, `address`, `city`, `credit_limit`, `min_qty_wholesale`, `wholesale_discount`, `outstanding_balance`, `total_purchases`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'yaqqob', 'Urdu Book Corner', '0320200', '', 'orangi 10', 'Karachi', 0.00, 0, 0.00, 0.00, 2900.00, NULL, 'active', '2026-04-27 17:11:49', '2026-04-27 17:43:13'),
(2, 1, 'Rehman', 'RBS', '03029', 'rbs@gmail.com', '', 'Krachi', 20000.00, 0, 0.00, 0.00, 0.00, NULL, 'active', '2026-05-04 18:27:33', '2026-05-04 18:27:33'),
(3, 3, 'waqas', 'waqas store', '03200202', '', '', 'karachi', 80000.00, 15, 0.00, 0.00, 240000.00, NULL, 'active', '2026-07-30 14:40:19', '2026-07-30 19:20:35');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `shop_id`, `name`, `description`, `status`, `created_at`) VALUES
(1, 1, 'Stationary', '', 'active', '2026-04-27 17:08:04'),
(2, 3, 'Bats', 'CA', 'active', '2026-07-30 14:25:37'),
(3, 3, 'Batting Gloves', 'gloves', 'active', '2026-07-30 14:25:49');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `total_purchases` decimal(10,2) DEFAULT 0.00,
  `visit_count` int(11) DEFAULT 0,
  `credit_limit` decimal(10,2) DEFAULT 0.00,
  `outstanding_dues` decimal(10,2) DEFAULT 0.00,
  `last_payment` decimal(10,2) DEFAULT 0.00,
  `last_payment_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `shop_id`, `name`, `phone`, `email`, `address`, `total_purchases`, `visit_count`, `credit_limit`, `outstanding_dues`, `last_payment`, `last_payment_date`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'Habib', '03202049', '', '', 0.00, 0, 0.00, 0.00, 15000.00, '2026-05-04', '', '2026-04-27 17:11:17', '2026-05-04 18:27:49'),
(2, 1, 'Fiza', '032020', '', '', 0.00, 0, 0.00, 0.00, 500.00, '2026-05-04', '', '2026-05-04 18:27:08', '2026-05-04 18:28:01'),
(3, 3, 'Fatima', '03020020', '', '', 28000.00, 1, 0.00, 0.00, 0.00, NULL, '', '2026-07-30 14:32:50', '2026-07-30 19:19:35');

-- --------------------------------------------------------

--
-- Table structure for table `customer_credit`
--

CREATE TABLE `customer_credit` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'credit',
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_payments`
--

CREATE TABLE `customer_payments` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `payment_type` varchar(20) DEFAULT 'payment',
  `reference_no` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_payments`
--

INSERT INTO `customer_payments` (`id`, `shop_id`, `customer_id`, `sale_id`, `amount`, `payment_date`, `payment_method`, `payment_type`, `reference_no`, `notes`, `created_by`, `created_at`) VALUES
(1, 1, 1, NULL, 15000.00, '2026-05-04', 'cash', 'payment', NULL, '', NULL, '2026-05-04 18:27:49'),
(2, 1, 2, NULL, 500.00, '2026-05-04', 'cash', 'payment', NULL, '', NULL, '2026-05-04 18:28:01');

-- --------------------------------------------------------

--
-- Table structure for table `customer_returns`
--

CREATE TABLE `customer_returns` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `refund_method` varchar(30) NOT NULL DEFAULT 'cash',
  `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_returns`
--

INSERT INTO `customer_returns` (`id`, `shop_id`, `sale_id`, `customer_name`, `reason`, `refund_method`, `refund_amount`, `status`, `created_by`, `created_at`) VALUES
(1, 3, 12, 'Walk-in', '', 'cash', 19000.00, 'completed', 3, '2026-07-30 16:12:41'),
(2, 3, 14, 'Walk-in', 'dont', 'cash', 5200.00, 'completed', 3, '2026-07-30 16:23:21'),
(3, 3, 15, 'Fatima', 'need dont', 'cash', 14000.00, 'completed', 3, '2026-07-30 19:20:02'),
(4, 3, 15, 'Fatima', 'dont', 'cash', 14000.00, 'completed', 3, '2026-07-30 19:27:28');

-- --------------------------------------------------------

--
-- Table structure for table `customer_return_items`
--

CREATE TABLE `customer_return_items` (
  `id` int(11) NOT NULL,
  `return_id` int(11) NOT NULL,
  `sale_item_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_return_items`
--

INSERT INTO `customer_return_items` (`id`, `return_id`, `sale_item_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `refund_amount`) VALUES
(1, 1, 13, 4, 'CA PLUS 15000', 1, 19000.00, 19000.00),
(2, 2, 15, 52, 'CA 5000 Cricket Bat', 1, 5200.00, 5200.00),
(3, 3, 16, 64, 'Adidas XT 2.0 Cricket Bat', 1, 14000.00, 14000.00),
(4, 4, 16, 64, 'Adidas XT 2.0 Cricket Bat', 1, 14000.00, 14000.00);

-- --------------------------------------------------------

--
-- Table structure for table `daily_targets`
--

CREATE TABLE `daily_targets` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `target_date` date NOT NULL,
  `target_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `achieved_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_targets`
--

INSERT INTO `daily_targets` (`id`, `shop_id`, `target_date`, `target_amount`, `achieved_amount`, `created_at`) VALUES
(1, 1, '2026-04-27', 70000.00, 0.00, '2026-04-27 17:07:46'),
(2, 1, '2026-05-04', 10000.00, 0.00, '2026-05-04 18:03:25'),
(6, 3, '2026-07-30', 9000.00, 0.00, '2026-07-30 14:25:23');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `category` varchar(100) DEFAULT 'General',
  `description` varchar(500) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `reference_no` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `shop_id`, `category`, `description`, `amount`, `expense_date`, `payment_method`, `reference_no`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(4, 3, 'Rent', '18000', 18000.00, '2026-07-30', 'cash', NULL, '', NULL, '2026-07-30 14:48:45', '2026-07-30 14:48:45'),
(5, 3, 'Salary', '11', 10000.00, '2026-07-30', 'cash', NULL, '', NULL, '2026-07-30 14:49:35', '2026-07-30 14:49:35');

-- --------------------------------------------------------

--
-- Table structure for table `export_logs`
--

CREATE TABLE `export_logs` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `export_type` varchar(100) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `filters_used` text DEFAULT NULL,
  `row_count` int(11) DEFAULT 0,
  `exported_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `export_logs`
--

INSERT INTO `export_logs` (`id`, `shop_id`, `export_type`, `file_name`, `filters_used`, `row_count`, `exported_by`, `created_at`) VALUES
(1, 1, 'products', 'stockora_products_2026-05-04.csv', 'cat=0', 0, 1, '2026-05-04 18:29:27');

-- --------------------------------------------------------

--
-- Table structure for table `import_logs`
--

CREATE TABLE `import_logs` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `import_type` varchar(50) DEFAULT 'products',
  `total_rows` int(11) DEFAULT 0,
  `success_rows` int(11) DEFAULT 0,
  `failed_rows` int(11) DEFAULT 0,
  `error_details` text DEFAULT NULL,
  `imported_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `import_logs`
--

INSERT INTO `import_logs` (`id`, `shop_id`, `file_name`, `import_type`, `total_rows`, `success_rows`, `failed_rows`, `error_details`, `imported_by`, `created_at`) VALUES
(1, 1, 'stockora_products_2026-05-04.csv', 'products', 3, 3, 0, '', 1, '2026-05-04 18:29:39');

-- --------------------------------------------------------

--
-- Table structure for table `online_orders`
--

CREATE TABLE `online_orders` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `order_number` varchar(100) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `customer_note` text DEFAULT NULL,
  `items` longtext NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) NOT NULL DEFAULT 'cod',
  `source` varchar(50) NOT NULL DEFAULT 'store',
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `online_orders`
--

INSERT INTO `online_orders` (`id`, `shop_id`, `order_number`, `customer_name`, `customer_phone`, `customer_address`, `customer_note`, `items`, `subtotal`, `total`, `payment_method`, `source`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 'ORD-K260730-93D62', 'Aliyan Shahid', '+923202043624', 'orangi Town, house no 85', '', '[{\"id\":4,\"name\":\"CA PLUS 15000\",\"price\":19000,\"qty\":87,\"line_total\":1653000}]', 1653000.00, 1653000.00, 'cod', 'store', 'delivered', '2026-07-30 15:11:32', '2026-07-30 15:33:23'),
(2, 3, 'ORD-K260730-565E4', 'Abdul Aliyan', '02020999', 'Orangi Town sector 11/E House no 344 Karachi Pakistan', '', '[{\"id\":4,\"name\":\"CA PLUS 15000\",\"price\":19000,\"qty\":1,\"line_total\":19000}]', 19000.00, 19000.00, 'cod', 'store', 'delivered', '2026-07-30 16:24:55', '2026-07-30 16:25:48');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `reference_no` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('completed','pending','failed') DEFAULT 'completed',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `shop_id`, `subscription_id`, `amount`, `payment_date`, `payment_method`, `reference_no`, `notes`, `status`, `created_by`, `created_at`) VALUES
(5, 1, 5, 10000.00, '2026-07-30', 'cash', '', NULL, 'completed', 1, '2026-07-30 01:38:09'),
(6, 3, 6, 10000.00, '2026-07-30', 'cash', NULL, NULL, 'completed', 1, '2026-07-30 14:24:06');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `company_price` decimal(10,2) DEFAULT 0.00,
  `retail_price` decimal(10,2) DEFAULT 0.00,
  `wholesale_price` decimal(10,2) DEFAULT 0.00,
  `stock_quantity` int(11) DEFAULT 0,
  `min_stock_alert` int(11) DEFAULT 5,
  `unit` varchar(50) DEFAULT 'pcs',
  `description` text DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `shop_id`, `category_id`, `name`, `barcode`, `sku`, `company_price`, `retail_price`, `wholesale_price`, `stock_quantity`, `min_stock_alert`, `unit`, `description`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Dollar Pencil', '', '', 10.70, 21.00, 15.00, 1998, 20, 'pcs', '', NULL, 'active', '2026-04-27 17:08:59', '2026-05-04 18:29:39'),
(2, 1, 1, 'Urdu Book', '', '', 587.43, 780.00, 580.00, 178, 8, 'pcs', '', NULL, 'active', '2026-04-27 17:09:51', '2026-05-04 18:29:39'),
(3, 1, 1, 'Dollar Bags', 'B1', '', 4500.00, 6000.00, 5500.00, 240, 5, 'pcs', '', NULL, 'active', '2026-05-04 18:26:25', '2026-05-04 18:29:39'),
(4, 3, 2, 'CA PLUS 15000', 'CA-15000', '', 6000.00, 19000.00, 12000.00, 273, 6, 'pcs', '', 'product_1785403602_6a6b18d2bd579.jpeg', 'active', '2026-07-30 14:26:42', '2026-07-31 01:04:55'),
(5, 1, 1, 'Dollar Clipper Blue Ball Pen', '8964000100011', 'STN-001', 32.00, 45.00, 38.00, 120, 15, 'pcs', 'Smooth writing blue ball pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(6, 1, 1, 'Dollar Clipper Black Ball Pen', '8964000100012', 'STN-002', 32.00, 45.00, 38.00, 120, 15, 'pcs', 'Smooth writing black ball pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(7, 1, 1, 'Dollar Pointer Blue Ball Pen', '8964000100013', 'STN-003', 38.00, 55.00, 46.00, 100, 15, 'pcs', 'Fine tip blue ball pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(8, 1, 1, 'Dollar Pointer Black Ball Pen', '8964000100014', 'STN-004', 38.00, 55.00, 46.00, 100, 15, 'pcs', 'Fine tip black ball pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(9, 1, 1, 'Piano Marker Black', '8964000100015', 'STN-005', 55.00, 80.00, 68.00, 60, 10, 'pcs', 'Permanent black marker', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(10, 1, 1, 'Piano Marker Blue', '8964000100016', 'STN-006', 55.00, 80.00, 68.00, 60, 10, 'pcs', 'Permanent blue marker', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(11, 1, 1, 'Dollar Highlighter Yellow', '8964000100017', 'STN-007', 65.00, 95.00, 78.00, 50, 10, 'pcs', 'Chisel tip fluorescent highlighter', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(12, 1, 1, 'Dollar Highlighter Green', '8964000100018', 'STN-008', 65.00, 95.00, 78.00, 50, 10, 'pcs', 'Chisel tip fluorescent highlighter', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(13, 1, 1, 'Dollar 2B Pencil Pack', '8964000100019', 'STN-009', 105.00, 150.00, 125.00, 75, 12, 'pack', 'Pack of 10 graphite pencils', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(14, 1, 1, 'Dollar Eraser Large', '8964000100020', 'STN-010', 18.00, 30.00, 24.00, 150, 20, 'pcs', 'Dust-free white eraser', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(15, 1, 1, 'Dollar Sharpener Metal', '8964000100021', 'STN-011', 28.00, 45.00, 35.00, 100, 15, 'pcs', 'Single-hole metal sharpener', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(16, 1, 1, 'Dollar Geometry Box', '8964000100022', 'STN-012', 290.00, 420.00, 350.00, 35, 8, 'pcs', 'Complete student geometry set', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(17, 1, 1, 'A4 Copier Paper 70gsm', '8964000100023', 'STN-013', 950.00, 1250.00, 1100.00, 40, 8, 'ream', '500 sheet A4 white paper ream', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(18, 1, 1, 'A4 Color Paper Pack', '8964000100024', 'STN-014', 410.00, 580.00, 480.00, 30, 6, 'pack', '100 sheets assorted color paper', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(19, 1, 1, 'Notebook Single Line 100 Pages', '8964000100025', 'STN-015', 105.00, 150.00, 125.00, 90, 15, 'pcs', 'Hardbound single line notebook', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(20, 1, 1, 'Notebook Single Line 200 Pages', '8964000100026', 'STN-016', 185.00, 260.00, 220.00, 70, 12, 'pcs', 'Hardbound single line notebook', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(21, 1, 1, 'Notebook Four Line 100 Pages', '8964000100027', 'STN-017', 105.00, 150.00, 125.00, 75, 12, 'pcs', 'Four line school notebook', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(22, 1, 1, 'Notebook Plain 100 Pages', '8964000100028', 'STN-018', 105.00, 150.00, 125.00, 65, 12, 'pcs', 'Plain page drawing notebook', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(23, 1, 1, 'Register Book 200 Pages', '8964000100029', 'STN-019', 310.00, 450.00, 375.00, 35, 8, 'pcs', 'Hardbound office register', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(24, 1, 1, 'Drawing Book A4', '8964000100030', 'STN-020', 130.00, 190.00, 155.00, 50, 10, 'pcs', 'A4 spiral drawing book', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(25, 1, 1, 'Sticky Notes Yellow 3x3', '8964000100031', 'STN-021', 95.00, 140.00, 115.00, 60, 10, 'pad', '100 sheet yellow sticky notes', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(26, 1, 1, 'Sticky Notes Neon Pack', '8964000100032', 'STN-022', 190.00, 280.00, 230.00, 45, 8, 'pack', 'Four color sticky note pads', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(27, 1, 1, 'Transparent Tape 1 Inch', '8964000100033', 'STN-023', 38.00, 60.00, 48.00, 100, 15, 'pcs', 'Clear office adhesive tape', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(28, 1, 1, 'Packing Tape 2 Inch', '8964000100034', 'STN-024', 95.00, 140.00, 115.00, 60, 10, 'pcs', 'Brown packing adhesive tape', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(29, 1, 1, 'UHU Glue Stick 8g', '8964000100035', 'STN-025', 70.00, 100.00, 85.00, 60, 10, 'pcs', 'Non-toxic paper glue stick', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(30, 1, 1, 'White Glue 120ml', '8964000100036', 'STN-026', 115.00, 165.00, 140.00, 40, 8, 'bottle', 'Multi-purpose white adhesive', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(31, 1, 1, 'Scissors 6 Inch', '8964000100037', 'STN-027', 125.00, 180.00, 150.00, 45, 8, 'pcs', 'Stainless steel office scissors', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(32, 1, 1, 'Steel Ruler 12 Inch', '8964000100038', 'STN-028', 65.00, 95.00, 78.00, 70, 12, 'pcs', 'Durable 30cm steel ruler', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(33, 1, 1, 'Plastic Ruler 12 Inch', '8964000100039', 'STN-029', 25.00, 40.00, 32.00, 100, 15, 'pcs', 'Transparent 30cm plastic ruler', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(34, 1, 1, 'Binder Clips 32mm Pack', '8964000100040', 'STN-030', 110.00, 160.00, 135.00, 50, 10, 'box', 'Box of black binder clips', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(35, 1, 1, 'Paper Clips 100 Pack', '8964000100041', 'STN-031', 55.00, 80.00, 68.00, 60, 10, 'box', 'Nickel plated paper clips', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(36, 1, 1, 'Stapler Medium No 10', '8964000100042', 'STN-032', 180.00, 260.00, 220.00, 35, 8, 'pcs', 'Metal desktop stapler', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(37, 1, 1, 'Staple Pins No 10', '8964000100043', 'STN-033', 40.00, 60.00, 50.00, 100, 15, 'box', 'Box of 1000 staple pins', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(38, 1, 1, 'File Folder Plastic Blue', '8964000100044', 'STN-034', 55.00, 85.00, 70.00, 80, 12, 'pcs', 'A4 button file folder', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(39, 1, 1, 'Document Envelope A4', '8964000100045', 'STN-035', 30.00, 50.00, 40.00, 100, 15, 'pcs', 'Brown A4 document envelope', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(40, 1, 1, 'Calculator 12 Digit', '8964000100046', 'STN-036', 590.00, 850.00, 700.00, 25, 5, 'pcs', '12 digit desktop calculator', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(41, 1, 1, 'Correction Pen 7ml', '8964000100047', 'STN-037', 70.00, 105.00, 88.00, 50, 10, 'pcs', 'Quick dry correction fluid pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(42, 1, 1, 'Gel Pen Blue', '8964000100048', 'STN-038', 48.00, 70.00, 58.00, 80, 12, 'pcs', 'Smooth blue gel ink pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(43, 1, 1, 'Gel Pen Black', '8964000100049', 'STN-039', 48.00, 70.00, 58.00, 80, 12, 'pcs', 'Smooth black gel ink pen', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(44, 1, 1, 'Sketch Pen Set 12 Colors', '8964000100050', 'STN-040', 210.00, 300.00, 250.00, 35, 8, 'pack', 'Washable 12 color sketch pens', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(45, 1, 1, 'Crayon Set 12 Colors', '8964000100051', 'STN-041', 175.00, 250.00, 210.00, 40, 8, 'pack', 'Non-toxic wax crayons', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(46, 1, 1, 'Water Color Set 12 Colors', '8964000100052', 'STN-042', 280.00, 400.00, 330.00, 30, 6, 'pack', '12 color water paint set', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(47, 1, 1, 'Chart Paper White', '8964000100053', 'STN-043', 28.00, 45.00, 36.00, 120, 20, 'sheet', 'Large white chart paper sheet', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(48, 1, 1, 'Chart Paper Assorted Colors', '8964000100054', 'STN-044', 30.00, 50.00, 40.00, 150, 20, 'sheet', 'Color chart paper sheet', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(49, 1, 1, 'School Bag Navy Blue', '8964000100055', 'STN-045', 1450.00, 2100.00, 1750.00, 20, 5, 'pcs', 'Durable navy blue school backpack', NULL, 'active', '2026-07-30 15:51:35', '2026-07-30 15:51:35'),
(50, 3, 2, 'CA Gold 15000 Cricket Bat', '8964000200001', 'KBS-001', 11800.00, 15000.00, 13000.00, 27, 5, 'pcs', 'English willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(51, 3, 2, 'CA Plus 12000 Cricket Bat', '8964000200002', 'KBS-002', 9200.00, 12000.00, 10200.00, 32, 5, 'pcs', 'Premium Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(52, 3, 2, 'CA 5000 Cricket Bat', '8964000200003', 'KBS-003', 3900.00, 5200.00, 4400.00, 40, 6, 'pcs', 'Practice Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(53, 3, 2, 'HS 41 English Willow Bat', '8964000200004', 'KBS-004', 20500.00, 26000.00, 22500.00, 22, 3, 'pcs', 'Grade 1 English willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(54, 3, 2, 'HS Core 9 Cricket Bat', '8964000200005', 'KBS-005', 9800.00, 12500.00, 10800.00, 32, 4, 'pcs', 'Balanced Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(55, 3, 2, 'MB Malik Bubber Sher Bat', '8964000200006', 'KBS-006', 12500.00, 16000.00, 13800.00, 18, 4, 'pcs', 'Power profile cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(56, 3, 2, 'MB Malik Sher Amin Bat', '8964000200007', 'KBS-007', 8600.00, 11000.00, 9500.00, 32, 4, 'pcs', 'Kashmir willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(57, 3, 2, 'Ihsan X-Pro Cricket Bat', '8964000200008', 'KBS-008', 10200.00, 13000.00, 11200.00, 30, 4, 'pcs', 'Professional Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(58, 3, 2, 'Ihsan Lynx X1 Bat', '8964000200009', 'KBS-009', 7200.00, 9200.00, 8000.00, 29, 5, 'pcs', 'Lightweight practice cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(59, 3, 2, 'Gray-Nicolls GN5 Cricket Bat', '8964000200010', 'KBS-010', 22000.00, 28000.00, 24000.00, 20, 3, 'pcs', 'English willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(60, 3, 2, 'Kookaburra Kahuna 1000 Bat', '8964000200011', 'KBS-011', 24500.00, 31000.00, 26800.00, 23, 2, 'pcs', 'Premium English willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(61, 3, 2, 'SG RSD Spark Cricket Bat', '8964000200012', 'KBS-012', 6400.00, 8200.00, 7000.00, 28, 5, 'pcs', 'Kashmir willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(62, 3, 2, 'SG RSD Xtreme Cricket Bat', '8964000200013', 'KBS-013', 8000.00, 10200.00, 8800.00, 30, 4, 'pcs', 'Balanced Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(63, 3, 2, 'New Balance DC 1080 Bat', '8964000200014', 'KBS-014', 19000.00, 24000.00, 20800.00, 22, 3, 'pcs', 'English willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(64, 3, 2, 'Adidas XT 2.0 Cricket Bat', '8964000200015', 'KBS-015', 11000.00, 14000.00, 12000.00, 51, 4, 'pcs', 'Kashmir willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(65, 3, 2, 'SS Ton Reserve Edition Bat', '8964000200016', 'KBS-016', 16000.00, 20500.00, 17800.00, 16, 3, 'pcs', 'Premium English willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(66, 3, 2, 'GM Diamond 808 Bat', '8964000200017', 'KBS-017', 23000.00, 29500.00, 25500.00, 16, 2, 'pcs', 'Grade 1 English willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 01:04:55'),
(67, 3, 2, 'BAS Vampire Cricket Bat', '8964000200018', 'KBS-018', 11200.00, 14500.00, 12300.00, 15, 3, 'pcs', 'Kashmir willow cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(68, 3, 2, 'Tape Ball Cricket Bat', '8964000200019', 'KBS-019', 650.00, 900.00, 720.00, 80, 15, 'pcs', 'Wooden tape ball cricket bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(69, 3, 2, 'Junior Cricket Bat Size 5', '8964000200020', 'KBS-020', 2600.00, 3500.00, 2900.00, 30, 6, 'pcs', 'Junior Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(70, 3, 2, 'Junior Cricket Bat Size 6', '8964000200021', 'KBS-021', 3000.00, 4000.00, 3400.00, 28, 5, 'pcs', 'Junior Kashmir willow bat', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(71, 3, 2, 'Rubber Grip Cricket Bat', '8964000200022', 'KBS-022', 180.00, 280.00, 220.00, 100, 20, 'pcs', 'Anti-slip replacement bat grip', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(72, 3, 3, 'CA Pro Batting Gloves', '8964000200023', 'KBS-023', 1350.00, 1800.00, 1500.00, 35, 6, 'pair', 'Cotton palm batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(73, 3, 3, 'CA Gold Batting Gloves', '8964000200024', 'KBS-024', 2200.00, 2900.00, 2450.00, 25, 5, 'pair', 'Premium leather palm gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(74, 3, 3, 'HS 41 Batting Gloves', '8964000200025', 'KBS-025', 2500.00, 3300.00, 2800.00, 20, 4, 'pair', 'Professional batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(75, 3, 3, 'MB Malik Batting Gloves', '8964000200026', 'KBS-026', 1950.00, 2600.00, 2200.00, 30, 5, 'pair', 'Ventilated cricket batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(76, 3, 3, 'Ihsan X-Pro Batting Gloves', '8964000200027', 'KBS-027', 1750.00, 2350.00, 2000.00, 28, 5, 'pair', 'Comfort fit batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(77, 3, 3, 'Gray-Nicolls GN Batting Gloves', '8964000200028', 'KBS-028', 4200.00, 5500.00, 4700.00, 12, 3, 'pair', 'Premium English cricket gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(78, 3, 3, 'Kookaburra Kahuna Gloves', '8964000200029', 'KBS-029', 4500.00, 5900.00, 5000.00, 10, 2, 'pair', 'Premium cricket batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(79, 3, 3, 'SG Test White Batting Gloves', '8964000200030', 'KBS-030', 2100.00, 2800.00, 2400.00, 24, 4, 'pair', 'White leather palm gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(80, 3, 3, 'SS Ton Reserve Gloves', '8964000200031', 'KBS-031', 3300.00, 4300.00, 3700.00, 16, 3, 'pair', 'Premium protection batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(81, 3, 3, 'Adidas XT Batting Gloves', '8964000200032', 'KBS-032', 2900.00, 3800.00, 3200.00, 27, 4, 'pair', 'Lightweight batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-31 00:58:28'),
(82, 3, 3, 'New Balance DC Gloves', '8964000200033', 'KBS-033', 3100.00, 4100.00, 3500.00, 15, 3, 'pair', 'Comfort grip batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(83, 3, 3, 'Junior Batting Gloves Small', '8964000200034', 'KBS-034', 900.00, 1200.00, 1000.00, 40, 8, 'pair', 'Junior size cricket gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(84, 3, 3, 'Junior Batting Gloves Medium', '8964000200035', 'KBS-035', 1000.00, 1350.00, 1150.00, 38, 7, 'pair', 'Junior medium batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(85, 3, 3, 'Junior Batting Gloves Large', '8964000200036', 'KBS-036', 1100.00, 1500.00, 1250.00, 35, 6, 'pair', 'Junior large batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(86, 3, 3, 'Inner Gloves Cotton Pair', '8964000200037', 'KBS-037', 420.00, 600.00, 500.00, 60, 10, 'pair', 'Cotton inner wicket keeping gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(87, 3, 3, 'Inner Gloves Fingerless Pair', '8964000200038', 'KBS-038', 380.00, 550.00, 450.00, 55, 10, 'pair', 'Fingerless cotton inner gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(88, 3, 3, 'Batting Gloves Black Red', '8964000200039', 'KBS-039', 1600.00, 2100.00, 1800.00, 26, 5, 'pair', 'Colored cricket batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(89, 3, 3, 'Batting Gloves Blue White', '8964000200040', 'KBS-040', 1600.00, 2100.00, 1800.00, 26, 5, 'pair', 'Colored cricket batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(90, 3, 3, 'Batting Gloves Green White', '8964000200041', 'KBS-041', 1600.00, 2100.00, 1800.00, 22, 4, 'pair', 'Colored cricket batting gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(91, 3, 3, 'Wicket Keeper Inner Gloves', '8964000200042', 'KBS-042', 550.00, 750.00, 630.00, 35, 6, 'pair', 'Cotton wicket keeper inner gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(92, 3, 3, 'Cricket Batting Glove Grip Spray', '8964000200043', 'KBS-043', 280.00, 400.00, 330.00, 30, 5, 'bottle', 'Grip spray for cricket gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(93, 3, 3, 'Leather Batting Gloves Repair Kit', '8964000200044', 'KBS-044', 750.00, 1000.00, 850.00, 20, 4, 'set', 'Repair kit for leather gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28'),
(94, 3, 3, 'Cricket Gloves Carry Bag', '8964000200045', 'KBS-045', 650.00, 900.00, 750.00, 25, 5, 'pcs', 'Mesh carry bag for gloves', NULL, 'active', '2026-07-30 15:54:28', '2026-07-30 15:54:28');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `purchase_invoice_id` int(11) DEFAULT NULL,
  `shop_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `supplier_name` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `purchase_date` date NOT NULL,
  `invoice_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`id`, `purchase_invoice_id`, `shop_id`, `product_id`, `supplier_id`, `supplier_name`, `quantity`, `unit_price`, `total_amount`, `amount_paid`, `purchase_date`, `invoice_no`, `notes`, `created_by`, `created_at`) VALUES
(1, NULL, 1, 2, NULL, 'Pak Book Center', 50, 549.00, 27450.00, 0.00, '2026-04-27', '', '', 1, '2026-04-27 17:10:12'),
(2, NULL, 1, 3, NULL, '', 60, 4500.00, 270000.00, 0.00, '2026-05-04', '', '', 1, '2026-05-04 18:26:41'),
(3, NULL, 3, 4, NULL, '', 150, 6000.00, 900000.00, 0.00, '2026-07-30', '', '', 3, '2026-07-30 14:27:03'),
(4, NULL, 3, 64, NULL, 'adidas', 2, 11000.00, 22000.00, 0.00, '2026-07-30', '', '', 3, '2026-07-30 19:18:26'),
(5, NULL, 3, 64, 1, 'ABC Books', 20, 11000.00, 220000.00, 0.00, '2026-07-31', 'INV-8090', '', 3, '2026-07-31 00:43:41'),
(6, 1, 3, 64, 1, 'Adidas Bats', 8, 11000.00, 88000.00, 0.00, '2026-07-31', 'inv-9009', NULL, 3, '2026-07-31 00:58:28'),
(7, 1, 3, 81, 1, 'Adidas Bats', 9, 2900.00, 26100.00, 0.00, '2026-07-31', 'inv-9009', NULL, 3, '2026-07-31 00:58:28'),
(8, 2, 3, 50, 1, 'Adidas Bats', 3, 11800.00, 35400.00, 0.00, '2026-07-01', 'KBS-SEED-2026-001', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(9, 2, 3, 53, 1, 'Adidas Bats', 4, 20500.00, 82000.00, 0.00, '2026-07-01', 'KBS-SEED-2026-001', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(10, 3, 3, 51, 1, 'Adidas Bats', 4, 9200.00, 36800.00, 0.00, '2026-07-02', 'KBS-SEED-2026-002', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(11, 3, 3, 54, 1, 'Adidas Bats', 5, 9800.00, 49000.00, 0.00, '2026-07-02', 'KBS-SEED-2026-002', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(12, 3, 3, 57, 1, 'Adidas Bats', 6, 10200.00, 61200.00, 0.00, '2026-07-02', 'KBS-SEED-2026-002', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(13, 4, 3, 52, 1, 'Adidas Bats', 5, 3900.00, 19500.00, 0.00, '2026-07-03', 'KBS-SEED-2026-003', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(14, 5, 3, 53, 1, 'Adidas Bats', 6, 20500.00, 123000.00, 0.00, '2026-07-04', 'KBS-SEED-2026-004', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(15, 5, 3, 56, 1, 'Adidas Bats', 7, 8600.00, 60200.00, 0.00, '2026-07-04', 'KBS-SEED-2026-004', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(16, 6, 3, 54, 1, 'Adidas Bats', 7, 9800.00, 68600.00, 0.00, '2026-07-05', 'KBS-SEED-2026-005', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(17, 6, 3, 57, 1, 'Adidas Bats', 2, 10200.00, 20400.00, 0.00, '2026-07-05', 'KBS-SEED-2026-005', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(18, 6, 3, 60, 1, 'Adidas Bats', 3, 24500.00, 73500.00, 0.00, '2026-07-05', 'KBS-SEED-2026-005', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(19, 7, 3, 55, 1, 'Adidas Bats', 2, 12500.00, 25000.00, 0.00, '2026-07-06', 'KBS-SEED-2026-006', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(20, 8, 3, 56, 1, 'Adidas Bats', 3, 8600.00, 25800.00, 0.00, '2026-07-07', 'KBS-SEED-2026-007', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(21, 8, 3, 59, 1, 'Adidas Bats', 4, 22000.00, 88000.00, 0.00, '2026-07-07', 'KBS-SEED-2026-007', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(22, 9, 3, 57, 1, 'Adidas Bats', 4, 10200.00, 40800.00, 0.00, '2026-07-08', 'KBS-SEED-2026-008', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(23, 9, 3, 60, 1, 'Adidas Bats', 5, 24500.00, 122500.00, 0.00, '2026-07-08', 'KBS-SEED-2026-008', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(24, 9, 3, 63, 1, 'Adidas Bats', 6, 19000.00, 114000.00, 0.00, '2026-07-08', 'KBS-SEED-2026-008', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(25, 10, 3, 58, 1, 'Adidas Bats', 5, 7200.00, 36000.00, 0.00, '2026-07-09', 'KBS-SEED-2026-009', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(26, 11, 3, 59, 1, 'Adidas Bats', 6, 22000.00, 132000.00, 0.00, '2026-07-10', 'KBS-SEED-2026-010', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(27, 11, 3, 62, 1, 'Adidas Bats', 7, 8000.00, 56000.00, 0.00, '2026-07-10', 'KBS-SEED-2026-010', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(28, 12, 3, 60, 1, 'Adidas Bats', 7, 24500.00, 171500.00, 0.00, '2026-07-11', 'KBS-SEED-2026-011', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(29, 12, 3, 63, 1, 'Adidas Bats', 2, 19000.00, 38000.00, 0.00, '2026-07-11', 'KBS-SEED-2026-011', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(30, 12, 3, 66, 1, 'Adidas Bats', 3, 23000.00, 69000.00, 0.00, '2026-07-11', 'KBS-SEED-2026-011', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(31, 13, 3, 61, 1, 'Adidas Bats', 2, 6400.00, 12800.00, 0.00, '2026-07-12', 'KBS-SEED-2026-012', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(32, 14, 3, 62, 1, 'Adidas Bats', 3, 8000.00, 24000.00, 0.00, '2026-07-13', 'KBS-SEED-2026-013', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(33, 14, 3, 65, 1, 'Adidas Bats', 4, 16000.00, 64000.00, 0.00, '2026-07-13', 'KBS-SEED-2026-013', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(34, 15, 3, 63, 1, 'Adidas Bats', 4, 19000.00, 76000.00, 0.00, '2026-07-14', 'KBS-SEED-2026-014', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(35, 15, 3, 66, 1, 'Adidas Bats', 5, 23000.00, 115000.00, 0.00, '2026-07-14', 'KBS-SEED-2026-014', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(36, 15, 3, 4, 1, 'Adidas Bats', 6, 6000.00, 36000.00, 0.00, '2026-07-14', 'KBS-SEED-2026-014', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(37, 16, 3, 64, 1, 'Adidas Bats', 5, 11000.00, 55000.00, 0.00, '2026-07-15', 'KBS-SEED-2026-015', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_invoices`
--

CREATE TABLE `purchase_invoices` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `supplier_name` varchar(255) NOT NULL,
  `invoice_no` varchar(100) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `purchase_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_invoices`
--

INSERT INTO `purchase_invoices` (`id`, `shop_id`, `supplier_id`, `supplier_name`, `invoice_no`, `total_amount`, `amount_paid`, `purchase_date`, `notes`, `created_by`, `created_at`) VALUES
(1, 3, 1, 'Adidas Bats', 'inv-9009', 114100.00, 80000.00, '2026-07-31', NULL, 3, '2026-07-31 00:58:28'),
(2, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-001', 117400.00, 41090.00, '2026-07-01', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(3, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-002', 147000.00, 0.00, '2026-07-02', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(4, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-003', 19500.00, 0.00, '2026-07-03', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(5, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-004', 183200.00, 183200.00, '2026-07-04', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(6, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-005', 162500.00, 56875.00, '2026-07-05', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(7, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-006', 25000.00, 0.00, '2026-07-06', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(8, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-007', 113800.00, 0.00, '2026-07-07', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(9, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-008', 277300.00, 277300.00, '2026-07-08', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(10, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-009', 36000.00, 12600.00, '2026-07-09', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(11, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-010', 188000.00, 0.00, '2026-07-10', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(12, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-011', 278500.00, 0.00, '2026-07-11', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(13, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-012', 12800.00, 12800.00, '2026-07-12', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(14, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-013', 88000.00, 30800.00, '2026-07-13', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(15, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-014', 227000.00, 0.00, '2026-07-14', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55'),
(16, 3, 1, 'Adidas Bats', 'KBS-SEED-2026-015', 55000.00, 0.00, '2026-07-15', 'Seed purchase invoice for pagination preview', 3, '2026-07-31 01:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `invoice_no` varchar(100) NOT NULL,
  `sale_type` enum('retail','wholesale') DEFAULT 'retail',
  `customer_id` int(11) DEFAULT NULL,
  `buyer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `discount_type` enum('amount','percent') DEFAULT 'amount',
  `tax` decimal(10,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) DEFAULT 0.00,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `change_amount` decimal(10,2) DEFAULT 0.00,
  `payment_method` enum('cash','card','online','credit') DEFAULT 'cash',
  `payment_status` enum('paid','partial','credit') DEFAULT 'paid',
  `notes` text DEFAULT NULL,
  `cashier_id` int(11) DEFAULT NULL,
  `sale_date` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `shop_id`, `invoice_no`, `sale_type`, `customer_id`, `buyer_id`, `customer_name`, `subtotal`, `discount`, `discount_type`, `tax`, `tax_rate`, `grand_total`, `amount_paid`, `change_amount`, `payment_method`, `payment_status`, `notes`, `cashier_id`, `sale_date`, `created_at`) VALUES
(1, 1, 'INV-1-000001', 'retail', NULL, NULL, 'Walk-in', 770.00, 0.00, 'amount', 0.00, 0.00, 770.00, 770.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 17:39:21', '2026-04-27 17:39:21'),
(2, 1, 'INV-1-000002', 'wholesale', NULL, 1, 'yaqqob - Urdu Book Corner', 2900.00, 0.00, 'amount', 0.00, 0.00, 2900.00, 2900.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 17:43:13', '2026-04-27 17:43:13'),
(3, 1, 'INV-1-000003', 'retail', NULL, NULL, 'Walk-in', 750.00, 0.00, 'amount', 0.00, 0.00, 750.00, 750.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 19:15:00', '2026-04-27 19:15:00'),
(4, 1, 'INV-1-000004', 'retail', NULL, NULL, 'Walk-in', 750.00, 0.00, 'amount', 0.00, 0.00, 750.00, 750.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 20:53:05', '2026-04-27 20:53:05'),
(5, 1, 'INV-1-000005', 'retail', NULL, NULL, 'Walk-in', 750.00, 0.00, 'amount', 0.00, 0.00, 750.00, 750.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 21:00:06', '2026-04-27 21:00:06'),
(6, 1, 'INV-1-000006', 'retail', NULL, NULL, 'Walk-in', 750.00, 0.00, 'amount', 0.00, 0.00, 750.00, 750.00, 0.00, 'cash', 'paid', NULL, 1, '2026-04-27 21:26:36', '2026-04-27 21:26:36'),
(7, 1, 'INV-1-000007', 'retail', NULL, NULL, 'Walk-in', 750.00, 0.00, 'amount', 0.00, 0.00, 750.00, 750.00, 0.00, 'cash', 'paid', NULL, 1, '2026-05-04 18:16:59', '2026-05-04 18:16:59'),
(8, 3, 'INV-3-000001', 'retail', NULL, NULL, 'Walk-in', 190000.00, 0.00, 'amount', 0.00, 0.00, 190000.00, 190000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:29:04', '2026-07-30 14:29:04'),
(9, 3, 'INV-3-000002', 'retail', NULL, NULL, 'Walk-in', 19000.00, 0.00, 'amount', 0.00, 0.00, 19000.00, 19000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:30:23', '2026-07-30 14:30:23'),
(10, 3, 'INV-3-000003', 'retail', NULL, NULL, 'Walk-in', 19000.00, 0.00, 'amount', 0.00, 0.00, 19000.00, 19000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:30:40', '2026-07-30 14:30:40'),
(11, 3, 'INV-3-000004', 'retail', NULL, NULL, 'Walk-in', 19000.00, 0.00, 'amount', 0.00, 0.00, 19000.00, 19000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:32:02', '2026-07-30 14:32:02'),
(12, 3, 'INV-3-000005', 'retail', NULL, NULL, 'Walk-in', 19000.00, 0.00, 'amount', 0.00, 0.00, 19000.00, 19000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:32:35', '2026-07-30 14:32:35'),
(13, 3, 'INV-3-000006', 'wholesale', NULL, 3, 'waqas - waqas store', 240000.00, 0.00, 'amount', 0.00, 0.00, 240000.00, 240000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 14:47:27', '2026-07-30 14:47:27'),
(14, 3, 'INV-3-000007', 'retail', NULL, NULL, 'Walk-in', 5200.00, 0.00, 'amount', 0.00, 0.00, 5200.00, 5200.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 16:22:24', '2026-07-30 16:22:24'),
(15, 3, 'INV-3-000008', 'retail', 3, NULL, 'Fatima', 28000.00, 0.00, 'amount', 0.00, 0.00, 28000.00, 28000.00, 0.00, 'cash', 'paid', NULL, 3, '2026-07-30 19:19:35', '2026-07-30 19:19:35');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `company_price` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `total_price` decimal(10,2) NOT NULL,
  `profit` decimal(10,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `company_price`, `discount`, `total_price`, `profit`, `created_at`) VALUES
(1, 1, 1, 'Dollar Pencil', 1, 20.00, 10.00, 0.00, 20.00, 10.00, '2026-04-27 17:39:21'),
(2, 1, 2, 'Urdu Book', 1, 750.00, 549.00, 0.00, 750.00, 201.00, '2026-04-27 17:39:22'),
(3, 2, 2, 'Urdu Book', 5, 580.00, 549.00, 0.00, 2900.00, 155.00, '2026-04-27 17:43:13'),
(4, 3, 2, 'Urdu Book', 1, 750.00, 587.43, 0.00, 750.00, 162.57, '2026-04-27 19:15:00'),
(5, 4, 2, 'Urdu Book', 1, 750.00, 587.43, 0.00, 750.00, 162.57, '2026-04-27 20:53:05'),
(6, 5, 2, 'Urdu Book', 1, 750.00, 587.43, 0.00, 750.00, 162.57, '2026-04-27 21:00:06'),
(7, 6, 2, 'Urdu Book', 1, 750.00, 587.43, 0.00, 750.00, 162.57, '2026-04-27 21:26:36'),
(8, 7, 2, 'Urdu Book', 1, 750.00, 587.43, 0.00, 750.00, 162.57, '2026-05-04 18:16:59'),
(9, 8, 4, 'CA PLUS 15000', 10, 19000.00, 6000.00, 0.00, 190000.00, 130000.00, '2026-07-30 14:29:04'),
(10, 9, 4, 'CA PLUS 15000', 1, 19000.00, 6000.00, 0.00, 19000.00, 13000.00, '2026-07-30 14:30:23'),
(11, 10, 4, 'CA PLUS 15000', 1, 19000.00, 6000.00, 0.00, 19000.00, 13000.00, '2026-07-30 14:30:40'),
(12, 11, 4, 'CA PLUS 15000', 1, 19000.00, 6000.00, 0.00, 19000.00, 13000.00, '2026-07-30 14:32:02'),
(13, 12, 4, 'CA PLUS 15000', 1, 19000.00, 6000.00, 0.00, 19000.00, 13000.00, '2026-07-30 14:32:35'),
(14, 13, 4, 'CA PLUS 15000', 20, 12000.00, 6000.00, 0.00, 240000.00, 120000.00, '2026-07-30 14:47:27'),
(15, 14, 52, 'CA 5000 Cricket Bat', 1, 5200.00, 3900.00, 0.00, 5200.00, 1300.00, '2026-07-30 16:22:24'),
(16, 15, 64, 'Adidas XT 2.0 Cricket Bat', 2, 14000.00, 11000.00, 0.00, 28000.00, 6000.00, '2026-07-30 19:19:35');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `shop_id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 1, 'monthly_target', '50000', '2026-05-04 18:17:56', '2026-05-04 18:17:56'),
(9, 1, 'autopilot_mode', '0', '2026-05-04 18:41:29', '2026-07-30 02:18:13'),
(13, 3, 'autopilot_mode', '0', '2026-07-30 14:24:35', '2026-07-30 16:22:01'),
(15, 3, 'daily_target', '6000', '2026-07-30 14:24:58', '2026-07-30 14:24:58'),
(16, 3, 'monthly_target', '50000', '2026-07-30 14:25:05', '2026-07-30 14:25:05'),
(31, 3, 'store_theme_rollback', 'Enterprise', '2026-07-30 15:33:38', '2026-07-30 15:33:38'),
(33, 3, 'store_theme_id', 'tech-pro', '2026-07-30 15:33:38', '2026-07-30 15:33:38'),
(34, 3, 'theme_version_history', '[{\"theme\":\"Tech Pro\",\"action\":\"installed\",\"ts\":\"2026-07-30 15:33:38\"}]', '2026-07-30 15:33:38', '2026-07-30 15:33:38'),
(427, 3, 'store_launched', '1', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(428, 3, 'store_url', 'http://localhost/stockora/store.php?s=karachi-book-store', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(429, 3, 'store_slug', 'karachi-book-store', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(432, 3, 'store_category', 'furniture', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(439, 3, 'store_domain_type', 'stockora', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(440, 3, 'store_launched_at', '2026-07-30 19:24:26', '2026-07-30 19:24:26', '2026-07-30 19:24:26'),
(442, 3, 'sections_config', '[{\"id\":\"hero\",\"label\":\"Hero Banner\",\"icon\":\"bi bi bi bi-image-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"announcement\",\"label\":\"Announcement Bar\",\"icon\":\"bi bi bi bi-megaphone-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"sm\",\"animation\":\"none\"},{\"id\":\"featured\",\"label\":\"Featured Products\",\"icon\":\"bi bi bi bi-star-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"categories\",\"label\":\"Categories Grid\",\"icon\":\"bi bi bi bi-grid-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"slide\"},{\"id\":\"flash_sale\",\"label\":\"Flash Sale\",\"icon\":\"bi bi bi bi-lightning-charge-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"bounce\"},{\"id\":\"countdown\",\"label\":\"Countdown Timer\",\"icon\":\"bi bi bi bi-alarm-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"none\"},{\"id\":\"best_sellers\",\"label\":\"Best Sellers\",\"icon\":\"bi bi bi bi-trophy-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"new_arrivals\",\"label\":\"New Arrivals\",\"icon\":\"bi bi bi bi-bag-plus-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"testimonials\",\"label\":\"Testimonials\",\"icon\":\"bi bi bi bi-chat-quote-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"newsletter\",\"label\":\"Newsletter\",\"icon\":\"bi bi bi bi-envelope-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"none\"},{\"id\":\"brands\",\"label\":\"Brand Logos\",\"icon\":\"bi bi bi bi-patch-check-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"sm\",\"animation\":\"none\"},{\"id\":\"blog\",\"label\":\"Blog Posts\",\"icon\":\"bi bi bi bi-newspaper\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"gallery\",\"label\":\"Image Gallery\",\"icon\":\"bi bi bi bi-images\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"zoom\"},{\"id\":\"video_banner\",\"label\":\"Video Banner\",\"icon\":\"bi bi bi bi-play-circle-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"none\",\"animation\":\"none\"},{\"id\":\"services\",\"label\":\"Services\",\"icon\":\"bi bi bi bi-tools\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"fade\"},{\"id\":\"faq\",\"label\":\"FAQ\",\"icon\":\"bi bi bi bi-question-circle-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"lg\",\"animation\":\"none\"},{\"id\":\"stats\",\"label\":\"Store Statistics\",\"icon\":\"bi bi bi bi-bar-chart-fill\",\"enabled\":true,\"bg\":\"\",\"padding\":\"md\",\"animation\":\"count\"},{\"id\":\"custom_html\",\"label\":\"Custom HTML Block\",\"icon\":\"bi bi bi bi-code-slash\",\"enabled\":true,\"bg\":\"\",\"padding\":\"none\",\"animation\":\"none\"}]', '2026-07-30 19:26:01', '2026-07-30 19:26:01'),
(443, 3, 'store_name', 'Karachi Book Store', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(444, 3, 'store_tagline', '', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(445, 3, 'store_description', 'Quality electronics and gadgets at the best prices in Pakistan.', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(446, 3, 'store_city', 'Karachi', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(447, 3, 'store_address', '', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(448, 3, 'store_phone', '03202020', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(449, 3, 'store_whatsapp', '0302020200', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(450, 3, 'store_email', '', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(451, 3, 'store_theme', 'Premium Commerce', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(452, 3, 'store_accent_color', '#6366f1', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(453, 3, 'store_font', 'Inter', '2026-07-30 19:26:05', '2026-07-30 19:26:05'),
(454, 3, 'store_font_size', '16', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(455, 3, 'store_heading_font', 'Inter', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(456, 3, 'store_body_font', 'Inter', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(457, 3, 'store_announcement', '🎉 Free delivery on orders above Rs 1500!', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(458, 3, 'store_announcement_on', '1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(459, 3, 'store_announcement_bg', '#6366f1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(460, 3, 'store_hero_style', 'gradient', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(461, 3, 'store_hero_height', 'md', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(462, 3, 'store_hero_overlay', '40', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(463, 3, 'store_grid_columns', '4', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(464, 3, 'store_card_style', 'default', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(465, 3, 'store_card_radius', '12', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(466, 3, 'store_card_shadow', 'md', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(467, 3, 'store_show_search', '1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(468, 3, 'store_show_categories', '1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(469, 3, 'store_show_featured', '1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(470, 3, 'store_show_reviews', '0', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(471, 3, 'store_currency', 'Rs', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(472, 3, 'store_free_delivery_min', '1500', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(473, 3, 'store_footer_text', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(474, 3, 'store_facebook', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(475, 3, 'store_instagram', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(476, 3, 'store_tiktok', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(477, 3, 'store_youtube', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(478, 3, 'store_twitter', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(479, 3, 'store_header_layout', 'mega', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(480, 3, 'store_nav_style', 'default', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(481, 3, 'store_spacing', 'normal', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(482, 3, 'store_container_width', 'boxed', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(483, 3, 'store_animations', '1', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(484, 3, 'seo_title', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(485, 3, 'seo_description', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(486, 3, 'seo_keywords', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(487, 3, 'seo_og_title', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(488, 3, 'seo_og_description', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(489, 3, 'seo_og_image', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(490, 3, 'analytics_ga_id', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(491, 3, 'analytics_gtm_id', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(492, 3, 'analytics_fb_pixel', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(493, 3, 'analytics_header_scripts', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(494, 3, 'analytics_footer_scripts', '', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(495, 3, 'maintenance_mode', '0', '2026-07-30 19:26:06', '2026-07-30 19:26:06'),
(496, 3, 'maintenance_message', 'We\'ll be back soon!', '2026-07-30 19:26:06', '2026-07-30 19:26:06');

-- --------------------------------------------------------

--
-- Table structure for table `shops`
--

CREATE TABLE `shops` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shops`
--

INSERT INTO `shops` (`id`, `name`, `owner_name`, `email`, `phone`, `address`, `logo`, `city`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'Airf Book Center', 'Arif', 'arif@gmail.com', '03202002', 'ORangi 11', 'shop_1785357464_6a6a649807e17.png', 'Karachi', 'suspended', 'Violation of terms', '2026-04-27 16:50:07', '2026-07-30 19:47:15'),
(3, 'Karachi Book Store', 'aa', 'aa@gmail.com', '032019293', 'orangi 10', 'shop_1785403446_6a6b1836091fb.jpeg', 'Karachi', 'active', NULL, '2026-07-30 14:24:06', '2026-07-30 19:47:06'),
(5, 'khan', 'khankhan', 'khan@gmail.com', '03020200', NULL, NULL, NULL, 'active', NULL, '2026-07-30 19:30:49', '2026-07-30 19:30:49');

-- --------------------------------------------------------

--
-- Table structure for table `shop_feature_usage`
--

CREATE TABLE `shop_feature_usage` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `feature_key` varchar(50) NOT NULL,
  `first_used_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_used_at` datetime NOT NULL DEFAULT current_timestamp(),
  `use_count` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shop_feature_usage`
--

INSERT INTO `shop_feature_usage` (`id`, `shop_id`, `feature_key`, `first_used_at`, `last_used_at`, `use_count`) VALUES
(1, 3, 'commerce_cloud', '2026-07-30 15:01:13', '2026-07-30 19:25:09', 4),
(2, 3, 'ai_lab', '2026-07-30 16:11:37', '2026-07-30 16:23:53', 2);

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `movement_type` enum('purchase','sale','adjustment','return') NOT NULL,
  `quantity` int(11) NOT NULL,
  `before_quantity` int(11) DEFAULT NULL,
  `after_quantity` int(11) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `shop_id`, `product_id`, `movement_type`, `quantity`, `before_quantity`, `after_quantity`, `reference_id`, `notes`, `created_by`, `created_at`) VALUES
(1, 1, 1, 'purchase', 1000, NULL, 1000, NULL, 'Initial stock', NULL, '2026-04-27 17:08:59'),
(2, 1, 2, 'purchase', 50, NULL, 50, NULL, 'Initial stock', NULL, '2026-04-27 17:09:51'),
(3, 1, 2, 'purchase', 50, 50, 100, NULL, 'Purchase from: Pak Book Center', 1, '2026-04-27 17:10:12'),
(4, 1, 1, 'sale', -1, NULL, 999, 1, NULL, 1, '2026-04-27 17:39:22'),
(5, 1, 2, 'sale', -1, NULL, 99, 1, NULL, 1, '2026-04-27 17:39:22'),
(6, 1, 2, 'sale', -5, NULL, 94, 2, NULL, 1, '2026-04-27 17:43:13'),
(7, 1, 2, 'sale', -1, NULL, 93, 3, NULL, 1, '2026-04-27 19:15:00'),
(8, 1, 2, 'sale', -1, NULL, 92, 4, NULL, 1, '2026-04-27 20:53:05'),
(9, 1, 2, 'sale', -1, NULL, 91, 5, NULL, 1, '2026-04-27 21:00:06'),
(10, 1, 2, 'sale', -1, NULL, 90, 6, NULL, 1, '2026-04-27 21:26:36'),
(11, 1, 2, 'sale', -1, NULL, 89, 7, NULL, 1, '2026-05-04 18:16:59'),
(12, 1, 3, 'purchase', 60, NULL, 60, NULL, 'Initial stock', NULL, '2026-05-04 18:26:25'),
(13, 1, 3, 'purchase', 60, 60, 120, NULL, 'Purchase from: ', 1, '2026-05-04 18:26:41'),
(14, 3, 4, 'purchase', 150, NULL, 150, NULL, 'Initial stock', NULL, '2026-07-30 14:26:42'),
(15, 3, 4, 'purchase', 150, 150, 300, NULL, 'Purchase from: ', 3, '2026-07-30 14:27:03'),
(16, 3, 4, 'sale', -10, NULL, 290, 8, NULL, 3, '2026-07-30 14:29:04'),
(17, 3, 4, 'sale', -1, NULL, 289, 9, NULL, 3, '2026-07-30 14:30:23'),
(18, 3, 4, 'sale', -1, NULL, 288, 10, NULL, 3, '2026-07-30 14:30:40'),
(19, 3, 4, 'sale', -1, NULL, 287, 11, NULL, 3, '2026-07-30 14:32:02'),
(20, 3, 4, 'sale', -1, NULL, 286, 12, NULL, 3, '2026-07-30 14:32:35'),
(21, 3, 4, 'sale', -20, NULL, 266, 13, NULL, 3, '2026-07-30 14:47:27'),
(22, 1, 5, 'purchase', 120, NULL, 120, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(23, 1, 6, 'purchase', 120, NULL, 120, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(24, 1, 7, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(25, 1, 8, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(26, 1, 9, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(27, 1, 10, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(28, 1, 11, 'purchase', 50, NULL, 50, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(29, 1, 12, 'purchase', 50, NULL, 50, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(30, 1, 13, 'purchase', 75, NULL, 75, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(31, 1, 14, 'purchase', 150, NULL, 150, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(32, 1, 15, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(33, 1, 16, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(34, 1, 17, 'purchase', 40, NULL, 40, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(35, 1, 18, 'purchase', 30, NULL, 30, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(36, 1, 19, 'purchase', 90, NULL, 90, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(37, 1, 20, 'purchase', 70, NULL, 70, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(38, 1, 21, 'purchase', 75, NULL, 75, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(39, 1, 22, 'purchase', 65, NULL, 65, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(40, 1, 23, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(41, 1, 24, 'purchase', 50, NULL, 50, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(42, 1, 25, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(43, 1, 26, 'purchase', 45, NULL, 45, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(44, 1, 27, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(45, 1, 28, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(46, 1, 29, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(47, 1, 30, 'purchase', 40, NULL, 40, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(48, 1, 31, 'purchase', 45, NULL, 45, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(49, 1, 32, 'purchase', 70, NULL, 70, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(50, 1, 33, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(51, 1, 34, 'purchase', 50, NULL, 50, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(52, 1, 35, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(53, 1, 36, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(54, 1, 37, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(55, 1, 38, 'purchase', 80, NULL, 80, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(56, 1, 39, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(57, 1, 40, 'purchase', 25, NULL, 25, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(58, 1, 41, 'purchase', 50, NULL, 50, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(59, 1, 42, 'purchase', 80, NULL, 80, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(60, 1, 43, 'purchase', 80, NULL, 80, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(61, 1, 44, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(62, 1, 45, 'purchase', 40, NULL, 40, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(63, 1, 46, 'purchase', 30, NULL, 30, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(64, 1, 47, 'purchase', 120, NULL, 120, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(65, 1, 48, 'purchase', 150, NULL, 150, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(66, 1, 49, 'purchase', 20, NULL, 20, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:51:44'),
(85, 3, 50, 'purchase', 24, NULL, 24, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(86, 3, 51, 'purchase', 28, NULL, 28, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(87, 3, 52, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(88, 3, 53, 'purchase', 12, NULL, 12, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(89, 3, 54, 'purchase', 20, NULL, 20, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(90, 3, 55, 'purchase', 16, NULL, 16, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(91, 3, 56, 'purchase', 22, NULL, 22, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(92, 3, 57, 'purchase', 18, NULL, 18, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(93, 3, 58, 'purchase', 24, NULL, 24, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(94, 3, 59, 'purchase', 10, NULL, 10, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(95, 3, 60, 'purchase', 8, NULL, 8, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(96, 3, 61, 'purchase', 26, NULL, 26, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(97, 3, 62, 'purchase', 20, NULL, 20, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(98, 3, 63, 'purchase', 10, NULL, 10, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(99, 3, 64, 'purchase', 16, NULL, 16, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(100, 3, 65, 'purchase', 12, NULL, 12, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(101, 3, 66, 'purchase', 8, NULL, 8, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(102, 3, 67, 'purchase', 15, NULL, 15, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(103, 3, 68, 'purchase', 80, NULL, 80, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(104, 3, 69, 'purchase', 30, NULL, 30, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(105, 3, 70, 'purchase', 28, NULL, 28, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(106, 3, 71, 'purchase', 100, NULL, 100, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(107, 3, 72, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(108, 3, 73, 'purchase', 25, NULL, 25, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(109, 3, 74, 'purchase', 20, NULL, 20, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(110, 3, 75, 'purchase', 30, NULL, 30, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(111, 3, 76, 'purchase', 28, NULL, 28, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(112, 3, 77, 'purchase', 12, NULL, 12, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(113, 3, 78, 'purchase', 10, NULL, 10, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(114, 3, 79, 'purchase', 24, NULL, 24, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(115, 3, 80, 'purchase', 16, NULL, 16, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(116, 3, 81, 'purchase', 18, NULL, 18, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(117, 3, 82, 'purchase', 15, NULL, 15, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(118, 3, 83, 'purchase', 40, NULL, 40, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(119, 3, 84, 'purchase', 38, NULL, 38, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(120, 3, 85, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(121, 3, 86, 'purchase', 60, NULL, 60, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(122, 3, 87, 'purchase', 55, NULL, 55, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(123, 3, 88, 'purchase', 26, NULL, 26, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(124, 3, 89, 'purchase', 26, NULL, 26, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(125, 3, 90, 'purchase', 22, NULL, 22, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(126, 3, 91, 'purchase', 35, NULL, 35, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(127, 3, 92, 'purchase', 30, NULL, 30, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(128, 3, 93, 'purchase', 20, NULL, 20, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(129, 3, 94, 'purchase', 25, NULL, 25, NULL, 'Initial seeded inventory', NULL, '2026-07-30 15:54:28'),
(148, 3, 4, 'return', 1, 266, 267, 1, 'Customer return for invoice 12', 3, '2026-07-30 16:12:41'),
(149, 3, 52, 'sale', -1, NULL, 34, 14, NULL, 3, '2026-07-30 16:22:24'),
(150, 3, 52, 'return', 1, 34, 35, 2, 'Customer return for invoice 14', 3, '2026-07-30 16:23:21'),
(151, 3, 64, 'purchase', 2, 16, 18, NULL, 'Purchase from: adidas', 3, '2026-07-30 19:18:26'),
(152, 3, 64, 'sale', -2, NULL, 16, 15, NULL, 3, '2026-07-30 19:19:35'),
(153, 3, 64, 'return', 1, 16, 17, 3, 'Customer return for invoice 15', 3, '2026-07-30 19:20:02'),
(154, 3, 64, 'return', 1, 17, 18, 4, 'Customer return for invoice 15', 3, '2026-07-30 19:27:28'),
(155, 3, 64, 'purchase', 20, 18, 38, NULL, 'Purchase from: ABC Books', 3, '2026-07-31 00:43:41'),
(156, 3, 64, 'purchase', 8, 38, 46, NULL, 'Purchase invoice: inv-9009', 3, '2026-07-31 00:58:28'),
(157, 3, 81, 'purchase', 9, 18, 27, NULL, 'Purchase invoice: inv-9009', 3, '2026-07-31 00:58:28'),
(158, 3, 50, 'purchase', 3, 24, 27, NULL, 'Purchase invoice: KBS-SEED-2026-001', 3, '2026-07-31 01:04:55'),
(159, 3, 53, 'purchase', 4, 12, 16, NULL, 'Purchase invoice: KBS-SEED-2026-001', 3, '2026-07-31 01:04:55'),
(160, 3, 51, 'purchase', 4, 28, 32, NULL, 'Purchase invoice: KBS-SEED-2026-002', 3, '2026-07-31 01:04:55'),
(161, 3, 54, 'purchase', 5, 20, 25, NULL, 'Purchase invoice: KBS-SEED-2026-002', 3, '2026-07-31 01:04:55'),
(162, 3, 57, 'purchase', 6, 18, 24, NULL, 'Purchase invoice: KBS-SEED-2026-002', 3, '2026-07-31 01:04:55'),
(163, 3, 52, 'purchase', 5, 35, 40, NULL, 'Purchase invoice: KBS-SEED-2026-003', 3, '2026-07-31 01:04:55'),
(164, 3, 53, 'purchase', 6, 16, 22, NULL, 'Purchase invoice: KBS-SEED-2026-004', 3, '2026-07-31 01:04:55'),
(165, 3, 56, 'purchase', 7, 22, 29, NULL, 'Purchase invoice: KBS-SEED-2026-004', 3, '2026-07-31 01:04:55'),
(166, 3, 54, 'purchase', 7, 25, 32, NULL, 'Purchase invoice: KBS-SEED-2026-005', 3, '2026-07-31 01:04:55'),
(167, 3, 57, 'purchase', 2, 24, 26, NULL, 'Purchase invoice: KBS-SEED-2026-005', 3, '2026-07-31 01:04:55'),
(168, 3, 60, 'purchase', 3, 8, 11, NULL, 'Purchase invoice: KBS-SEED-2026-005', 3, '2026-07-31 01:04:55'),
(169, 3, 55, 'purchase', 2, 16, 18, NULL, 'Purchase invoice: KBS-SEED-2026-006', 3, '2026-07-31 01:04:55'),
(170, 3, 56, 'purchase', 3, 29, 32, NULL, 'Purchase invoice: KBS-SEED-2026-007', 3, '2026-07-31 01:04:55'),
(171, 3, 59, 'purchase', 4, 10, 14, NULL, 'Purchase invoice: KBS-SEED-2026-007', 3, '2026-07-31 01:04:55'),
(172, 3, 57, 'purchase', 4, 26, 30, NULL, 'Purchase invoice: KBS-SEED-2026-008', 3, '2026-07-31 01:04:55'),
(173, 3, 60, 'purchase', 5, 11, 16, NULL, 'Purchase invoice: KBS-SEED-2026-008', 3, '2026-07-31 01:04:55'),
(174, 3, 63, 'purchase', 6, 10, 16, NULL, 'Purchase invoice: KBS-SEED-2026-008', 3, '2026-07-31 01:04:55'),
(175, 3, 58, 'purchase', 5, 24, 29, NULL, 'Purchase invoice: KBS-SEED-2026-009', 3, '2026-07-31 01:04:55'),
(176, 3, 59, 'purchase', 6, 14, 20, NULL, 'Purchase invoice: KBS-SEED-2026-010', 3, '2026-07-31 01:04:55'),
(177, 3, 62, 'purchase', 7, 20, 27, NULL, 'Purchase invoice: KBS-SEED-2026-010', 3, '2026-07-31 01:04:55'),
(178, 3, 60, 'purchase', 7, 16, 23, NULL, 'Purchase invoice: KBS-SEED-2026-011', 3, '2026-07-31 01:04:55'),
(179, 3, 63, 'purchase', 2, 16, 18, NULL, 'Purchase invoice: KBS-SEED-2026-011', 3, '2026-07-31 01:04:55'),
(180, 3, 66, 'purchase', 3, 8, 11, NULL, 'Purchase invoice: KBS-SEED-2026-011', 3, '2026-07-31 01:04:55'),
(181, 3, 61, 'purchase', 2, 26, 28, NULL, 'Purchase invoice: KBS-SEED-2026-012', 3, '2026-07-31 01:04:55'),
(182, 3, 62, 'purchase', 3, 27, 30, NULL, 'Purchase invoice: KBS-SEED-2026-013', 3, '2026-07-31 01:04:55'),
(183, 3, 65, 'purchase', 4, 12, 16, NULL, 'Purchase invoice: KBS-SEED-2026-013', 3, '2026-07-31 01:04:55'),
(184, 3, 63, 'purchase', 4, 18, 22, NULL, 'Purchase invoice: KBS-SEED-2026-014', 3, '2026-07-31 01:04:55'),
(185, 3, 66, 'purchase', 5, 11, 16, NULL, 'Purchase invoice: KBS-SEED-2026-014', 3, '2026-07-31 01:04:55'),
(186, 3, 4, 'purchase', 6, 267, 273, NULL, 'Purchase invoice: KBS-SEED-2026-014', 3, '2026-07-31 01:04:55'),
(187, 3, 64, 'purchase', 5, 46, 51, NULL, 'Purchase invoice: KBS-SEED-2026-015', 3, '2026-07-31 01:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `plan_name` varchar(100) DEFAULT 'Monthly',
  `months` int(11) DEFAULT 1,
  `amount` decimal(10,2) DEFAULT 10000.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired','pending','cancelled') DEFAULT 'active',
  `payment_method` varchar(50) DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `shop_id`, `plan_name`, `months`, `amount`, `start_date`, `end_date`, `status`, `payment_method`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(5, 1, '1 Month', 1, 10000.00, '2026-07-30', '2026-08-29', 'active', 'cash', '', 1, '2026-07-30 01:38:09', '2026-07-30 01:38:09'),
(6, 3, '1 Month', 1, 10000.00, '2026-07-30', '2026-08-29', 'active', 'cash', NULL, 1, '2026-07-30 14:24:06', '2026-07-30 14:24:06'),
(8, 5, 'Free Trial', 0, 0.00, '2026-07-30', '2026-08-05', 'active', 'trial', 'Self-service 7-day free trial', NULL, '2026-07-30 19:30:49', '2026-07-30 19:30:49');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `monthly_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `original_price` decimal(10,2) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `trial_days` int(11) NOT NULL DEFAULT 0,
  `offer_valid_months` int(11) DEFAULT NULL,
  `badge_text` varchar(100) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `name`, `monthly_price`, `original_price`, `description`, `features`, `trial_days`, `offer_valid_months`, `badge_text`, `is_featured`, `status`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Basic', 8000.00, 8000.00, 'Perfect for small shops just getting started with digital POS.', 'POS Billing (Unlimited)\nInventory Management\nBasic Sales Reports\nCustomer Management', 7, 3, '7 Days Free Trial', 0, 'active', 1, '2026-07-30 20:18:20', '2026-07-30 20:18:20'),
(2, 'Professional', 15000.00, NULL, 'Full-featured plan for growing businesses who need every tool.', 'Everything in Basic\nAI Smart Lab Access\nAdvanced Analytics\nExpense & Finance Tracking\nDaily Target Monitoring\nCommerce Cloud Store\nPriority Support', 0, NULL, 'Most Popular', 1, 'active', 2, '2026-07-30 20:18:20', '2026-07-30 20:18:20'),
(3, 'Enterprise', 0.00, NULL, 'For multi-branch chains and wholesale businesses.', 'Everything in Pro\nMulti-Branch Management\nCustom Integrations\nDedicated Account Manager\nOn-site Training\nSLA Guarantee', 0, NULL, '', 0, 'active', 3, '2026-07-30 20:18:20', '2026-07-30 20:18:20');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `opening_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `shop_id`, `name`, `phone`, `email`, `address`, `opening_balance`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 'Adidas Bats', '03202020', 'abc@gmail.com', NULL, 0.00, 'active', '2026-07-31 00:41:58', '2026-07-31 00:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_payments`
--

CREATE TABLE `supplier_payments` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'cash',
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supplier_payments`
--

INSERT INTO `supplier_payments` (`id`, `shop_id`, `supplier_id`, `amount`, `payment_date`, `payment_method`, `reference_no`, `notes`, `created_by`, `created_at`) VALUES
(1, 3, 1, 220000.00, '2026-07-31', 'cash', NULL, NULL, 3, '2026-07-31 00:48:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner','cashier','manager') DEFAULT 'owner',
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `shop_id`, `name`, `email`, `password`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 1, 'Arif', 'arif@gmail.com', '$2y$10$UV5TTnqBaeCpxbD02i2LYOhx1o8I1dP6hAFIA4sv.z0ABsmX3v.2y', 'owner', 'active', '2026-07-30 01:38:30', '2026-04-27 16:50:07', '2026-07-30 01:38:30'),
(3, 3, 'aa', 'aa@gmail.com', '$2y$10$rH1L.q45TNm2yAEXzQg/i.guXIigPDNivfLiK4CnctRUcN3FUw9Ui', 'owner', 'active', '2026-07-31 01:04:30', '2026-07-30 14:24:06', '2026-07-31 01:04:30'),
(5, 5, 'khankhan', 'khan@gmail.com', '$2y$10$828XQjRq0f06J6FC84f3z.IBFIyAOj2Y6h8wADvZ9sRWIPsInnGm.', 'owner', 'active', NULL, '2026-07-30 19:30:49', '2026-07-30 19:30:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admins_email` (`email`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_announcements_shop` (`shop_id`);

--
-- Indexes for table `bulk_buyers`
--
ALTER TABLE `bulk_buyers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bb_shop` (`shop_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shop_category` (`shop_id`,`name`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customers_shop` (`shop_id`);

--
-- Indexes for table `customer_credit`
--
ALTER TABLE `customer_credit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cc_shop` (`shop_id`),
  ADD KEY `idx_cc_customer` (`customer_id`);

--
-- Indexes for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cp_shop` (`shop_id`),
  ADD KEY `idx_cp_customer` (`customer_id`),
  ADD KEY `idx_cp_sale` (`sale_id`);

--
-- Indexes for table `customer_returns`
--
ALTER TABLE `customer_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_returns_shop` (`shop_id`),
  ADD KEY `idx_returns_sale` (`sale_id`);

--
-- Indexes for table `customer_return_items`
--
ALTER TABLE `customer_return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_return_items_return` (`return_id`),
  ADD KEY `fk_return_items_sale_item` (`sale_item_id`),
  ADD KEY `fk_return_items_product` (`product_id`);

--
-- Indexes for table `daily_targets`
--
ALTER TABLE `daily_targets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dt_shop_date` (`shop_id`,`target_date`),
  ADD KEY `idx_dt_shop` (`shop_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expenses_shop` (`shop_id`),
  ADD KEY `idx_expenses_date` (`expense_date`);

--
-- Indexes for table `export_logs`
--
ALTER TABLE `export_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_el_shop` (`shop_id`);

--
-- Indexes for table `import_logs`
--
ALTER TABLE `import_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_il_shop` (`shop_id`);

--
-- Indexes for table `online_orders`
--
ALTER TABLE `online_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_online_orders_number` (`order_number`),
  ADD KEY `idx_online_orders_shop` (`shop_id`),
  ADD KEY `idx_online_orders_status` (`status`),
  ADD KEY `idx_online_orders_created` (`created_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_shop` (`shop_id`),
  ADD KEY `idx_payments_subscription` (`subscription_id`),
  ADD KEY `idx_payments_created_by` (`created_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_shop` (`shop_id`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_barcode` (`barcode`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_purchases_shop` (`shop_id`),
  ADD KEY `idx_purchases_product` (`product_id`);

--
-- Indexes for table `purchase_invoices`
--
ALTER TABLE `purchase_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_purchase_invoice_shop_no` (`shop_id`,`invoice_no`),
  ADD KEY `idx_purchase_invoice_supplier` (`supplier_id`),
  ADD KEY `idx_purchase_invoice_date` (`purchase_date`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sales_shop` (`shop_id`),
  ADD KEY `idx_sales_date` (`sale_date`),
  ADD KEY `idx_sales_customer` (`customer_id`),
  ADD KEY `idx_sales_buyer` (`buyer_id`),
  ADD KEY `idx_sales_cashier` (`cashier_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_si_sale` (`sale_id`),
  ADD KEY `idx_si_product` (`product_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shop_setting` (`shop_id`,`setting_key`);

--
-- Indexes for table `shops`
--
ALTER TABLE `shops`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shops_email` (`email`);

--
-- Indexes for table `shop_feature_usage`
--
ALTER TABLE `shop_feature_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_feature_shop` (`shop_id`,`feature_key`),
  ADD KEY `idx_feature_key` (`feature_key`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sm_shop` (`shop_id`),
  ADD KEY `idx_sm_product` (`product_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subscriptions_shop` (`shop_id`),
  ADD KEY `idx_subscriptions_created_by` (`created_by`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_shop_name` (`shop_id`,`name`),
  ADD KEY `idx_supplier_shop` (`shop_id`);

--
-- Indexes for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supplier_payment_shop` (`shop_id`),
  ADD KEY `idx_supplier_payment_supplier` (`supplier_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_shop` (`shop_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `bulk_buyers`
--
ALTER TABLE `bulk_buyers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customer_credit`
--
ALTER TABLE `customer_credit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_payments`
--
ALTER TABLE `customer_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer_returns`
--
ALTER TABLE `customer_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customer_return_items`
--
ALTER TABLE `customer_return_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `daily_targets`
--
ALTER TABLE `daily_targets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `export_logs`
--
ALTER TABLE `export_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `import_logs`
--
ALTER TABLE `import_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `online_orders`
--
ALTER TABLE `online_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `purchase_invoices`
--
ALTER TABLE `purchase_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=497;

--
-- AUTO_INCREMENT for table `shops`
--
ALTER TABLE `shops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `shop_feature_usage`
--
ALTER TABLE `shop_feature_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=188;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `fk_announcements_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bulk_buyers`
--
ALTER TABLE `bulk_buyers`
  ADD CONSTRAINT `fk_bb_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_credit`
--
ALTER TABLE `customer_credit`
  ADD CONSTRAINT `fk_cc_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cc_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD CONSTRAINT `fk_cp_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cp_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_cp_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_returns`
--
ALTER TABLE `customer_returns`
  ADD CONSTRAINT `fk_returns_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_returns_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_return_items`
--
ALTER TABLE `customer_return_items`
  ADD CONSTRAINT `fk_return_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_return_items_return` FOREIGN KEY (`return_id`) REFERENCES `customer_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_return_items_sale_item` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`);

--
-- Constraints for table `daily_targets`
--
ALTER TABLE `daily_targets`
  ADD CONSTRAINT `fk_dt_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `fk_expenses_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `export_logs`
--
ALTER TABLE `export_logs`
  ADD CONSTRAINT `fk_el_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `import_logs`
--
ALTER TABLE `import_logs`
  ADD CONSTRAINT `fk_il_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `online_orders`
--
ALTER TABLE `online_orders`
  ADD CONSTRAINT `fk_online_orders_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_payments_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_products_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `fk_purchases_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_purchases_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_invoices`
--
ALTER TABLE `purchase_invoices`
  ADD CONSTRAINT `fk_purchase_invoice_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_purchase_invoice_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `bulk_buyers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sales_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sales_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_si_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `settings`
--
ALTER TABLE `settings`
  ADD CONSTRAINT `fk_settings_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shop_feature_usage`
--
ALTER TABLE `shop_feature_usage`
  ADD CONSTRAINT `fk_feature_usage_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sm_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_subscriptions_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `fk_supplier_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD CONSTRAINT `fk_supplier_payment_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_supplier_payment_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================================
-- Stockora POS Pro - MySQL Database
-- ============================================================
-- Instructions:
--   1. Create a database first:
--        CREATE DATABASE stockora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   2. Then import this file:
--        mysql -u root -p stockora < database.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+05:00';

-- ============================================================
-- ADMINS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(120)    NOT NULL,
  `email`      VARCHAR(180)    UNIQUE NOT NULL,
  `password`   VARCHAR(255)    NOT NULL,
  `role`       ENUM('superadmin','admin') NOT NULL DEFAULT 'superadmin',
  `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SHOPS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `shops` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(200)    NOT NULL,
  `owner_name`  VARCHAR(120)    NOT NULL,
  `email`       VARCHAR(180)    UNIQUE NOT NULL,
  `phone`       VARCHAR(30)     DEFAULT NULL,
  `address`     VARCHAR(300)    DEFAULT NULL,
  `logo`        VARCHAR(255)    DEFAULT NULL,
  `city`        VARCHAR(100)    DEFAULT NULL,
  `status`      ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- USERS (SHOP OWNERS / STAFF) TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`      INT UNSIGNED    NOT NULL,
  `name`         VARCHAR(120)    NOT NULL,
  `email`        VARCHAR(180)    UNIQUE NOT NULL,
  `password`     VARCHAR(255)    NOT NULL,
  `role`         ENUM('owner','cashier','manager') NOT NULL DEFAULT 'owner',
  `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login`   DATETIME        DEFAULT NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_users_shop` (`shop_id`),
  CONSTRAINT `fk_users_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SUBSCRIPTIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`        INT UNSIGNED    NOT NULL,
  `plan_name`      VARCHAR(50)     NOT NULL DEFAULT 'Monthly',
  `amount`         DECIMAL(12,2)   NOT NULL DEFAULT 10000.00,
  `start_date`     DATE            NOT NULL,
  `end_date`       DATE            NOT NULL,
  `status`         ENUM('active','expired','pending','cancelled') NOT NULL DEFAULT 'active',
  `payment_method` VARCHAR(50)     NOT NULL DEFAULT 'cash',
  `notes`          TEXT            DEFAULT NULL,
  `created_by`     INT UNSIGNED    DEFAULT NULL,
  `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_subscriptions_shop` (`shop_id`),
  INDEX `idx_subscriptions_status` (`status`),
  INDEX `idx_subscriptions_end_date` (`end_date`),
  CONSTRAINT `fk_subscriptions_shop`  FOREIGN KEY (`shop_id`)    REFERENCES `shops`(`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_subscriptions_admin` FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PAYMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`         INT UNSIGNED    NOT NULL,
  `subscription_id` INT UNSIGNED    DEFAULT NULL,
  `amount`          DECIMAL(12,2)   NOT NULL,
  `payment_date`    DATE            NOT NULL,
  `payment_method`  VARCHAR(50)     NOT NULL DEFAULT 'cash',
  `reference_no`    VARCHAR(120)    DEFAULT NULL,
  `notes`           TEXT            DEFAULT NULL,
  `status`          ENUM('completed','pending','failed') NOT NULL DEFAULT 'completed',
  `created_by`      INT UNSIGNED    DEFAULT NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_payments_shop` (`shop_id`),
  INDEX `idx_payments_sub`  (`subscription_id`),
  CONSTRAINT `fk_payments_shop` FOREIGN KEY (`shop_id`)         REFERENCES `shops`(`id`)         ON DELETE CASCADE,
  CONSTRAINT `fk_payments_sub`  FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_admin`FOREIGN KEY (`created_by`)      REFERENCES `admins`(`id`)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CATEGORIES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`     INT UNSIGNED    NOT NULL,
  `name`        VARCHAR(120)    NOT NULL,
  `description` TEXT            DEFAULT NULL,
  `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_shop_name` (`shop_id`, `name`),
  CONSTRAINT `fk_categories_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PRODUCTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `products` (
  `id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`          INT UNSIGNED    NOT NULL,
  `category_id`      INT UNSIGNED    DEFAULT NULL,
  `name`             VARCHAR(250)    NOT NULL,
  `barcode`          VARCHAR(100)    DEFAULT NULL,
  `sku`              VARCHAR(100)    DEFAULT NULL,
  `company_price`    DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `retail_price`     DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `wholesale_price`  DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `stock_quantity`   INT             NOT NULL DEFAULT 0,
  `min_stock_alert`  INT             NOT NULL DEFAULT 5,
  `unit`             VARCHAR(30)     NOT NULL DEFAULT 'pcs',
  `description`      TEXT            DEFAULT NULL,
  `image`            VARCHAR(255)    DEFAULT NULL,
  `status`           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_products_shop`     (`shop_id`),
  INDEX `idx_products_category` (`category_id`),
  INDEX `idx_products_barcode`  (`barcode`),
  INDEX `idx_products_status`   (`status`),
  CONSTRAINT `fk_products_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`(`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- STOCK MOVEMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`         INT UNSIGNED    NOT NULL,
  `product_id`      INT UNSIGNED    NOT NULL,
  `movement_type`   ENUM('purchase','sale','adjustment','return') NOT NULL,
  `quantity`        INT             NOT NULL,
  `before_quantity` INT             DEFAULT NULL,
  `after_quantity`  INT             DEFAULT NULL,
  `reference_id`    INT UNSIGNED    DEFAULT NULL,
  `notes`           TEXT            DEFAULT NULL,
  `created_by`      INT UNSIGNED    DEFAULT NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_sm_shop`    (`shop_id`),
  INDEX `idx_sm_product` (`product_id`),
  CONSTRAINT `fk_sm_shop`    FOREIGN KEY (`shop_id`)    REFERENCES `shops`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CUSTOMERS TABLE (Retail)
-- ============================================================
CREATE TABLE IF NOT EXISTS `customers` (
  `id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`          INT UNSIGNED    NOT NULL,
  `name`             VARCHAR(150)    NOT NULL,
  `phone`            VARCHAR(30)     DEFAULT NULL,
  `email`            VARCHAR(180)    DEFAULT NULL,
  `address`          VARCHAR(300)    DEFAULT NULL,
  `total_purchases`  DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `visit_count`      INT             NOT NULL DEFAULT 0,
  `notes`            TEXT            DEFAULT NULL,
  `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_customers_shop` (`shop_id`),
  CONSTRAINT `fk_customers_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- BULK BUYERS TABLE (Wholesale)
-- ============================================================
CREATE TABLE IF NOT EXISTS `bulk_buyers` (
  `id`                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`             INT UNSIGNED    NOT NULL,
  `name`                VARCHAR(150)    NOT NULL,
  `business_name`       VARCHAR(200)    DEFAULT NULL,
  `phone`               VARCHAR(30)     DEFAULT NULL,
  `email`               VARCHAR(180)    DEFAULT NULL,
  `address`             VARCHAR(300)    DEFAULT NULL,
  `city`                VARCHAR(100)    DEFAULT NULL,
  `credit_limit`        DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `outstanding_balance` DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `total_purchases`     DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `notes`               TEXT            DEFAULT NULL,
  `status`              ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_bb_shop` (`shop_id`),
  CONSTRAINT `fk_bb_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SALES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `sales` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`        INT UNSIGNED    NOT NULL,
  `invoice_no`     VARCHAR(50)     NOT NULL,
  `sale_type`      ENUM('retail','wholesale') NOT NULL DEFAULT 'retail',
  `customer_id`    INT UNSIGNED    DEFAULT NULL,
  `buyer_id`       INT UNSIGNED    DEFAULT NULL,
  `customer_name`  VARCHAR(150)    DEFAULT NULL,
  `subtotal`       DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `discount`       DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `discount_type`  ENUM('amount','percent') NOT NULL DEFAULT 'amount',
  `tax`            DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `tax_rate`       DECIMAL(6,2)    NOT NULL DEFAULT 0.00,
  `grand_total`    DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `amount_paid`    DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `change_amount`  DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash','card','online','credit') NOT NULL DEFAULT 'cash',
  `payment_status` ENUM('paid','partial','credit') NOT NULL DEFAULT 'paid',
  `notes`          TEXT            DEFAULT NULL,
  `cashier_id`     INT UNSIGNED    DEFAULT NULL,
  `sale_date`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_sales_shop`    (`shop_id`),
  INDEX `idx_sales_date`    (`sale_date`),
  INDEX `idx_sales_invoice` (`invoice_no`),
  CONSTRAINT `fk_sales_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`(`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_sales_buyer`    FOREIGN KEY (`buyer_id`)    REFERENCES `bulk_buyers`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_cashier`  FOREIGN KEY (`cashier_id`)  REFERENCES `users`(`id`)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SALE ITEMS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `sale_id`       INT UNSIGNED    NOT NULL,
  `product_id`    INT UNSIGNED    NOT NULL,
  `product_name`  VARCHAR(250)    NOT NULL,
  `quantity`      INT             NOT NULL,
  `unit_price`    DECIMAL(12,2)   NOT NULL,
  `company_price` DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `discount`      DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
  `total_price`   DECIMAL(14,2)   NOT NULL,
  `profit`        DECIMAL(14,2)   NOT NULL DEFAULT 0.00,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_si_sale`    (`sale_id`),
  INDEX `idx_si_product` (`product_id`),
  CONSTRAINT `fk_si_sale`    FOREIGN KEY (`sale_id`)    REFERENCES `sales`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PURCHASES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `purchases` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`       INT UNSIGNED    NOT NULL,
  `product_id`    INT UNSIGNED    NOT NULL,
  `supplier_name` VARCHAR(150)    DEFAULT NULL,
  `quantity`      INT             NOT NULL,
  `unit_price`    DECIMAL(12,2)   NOT NULL,
  `total_amount`  DECIMAL(14,2)   NOT NULL,
  `purchase_date` DATE            NOT NULL,
  `invoice_no`    VARCHAR(80)     DEFAULT NULL,
  `notes`         TEXT            DEFAULT NULL,
  `created_by`    INT UNSIGNED    DEFAULT NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_purchases_shop`    (`shop_id`),
  INDEX `idx_purchases_product` (`product_id`),
  CONSTRAINT `fk_purchases_shop`    FOREIGN KEY (`shop_id`)    REFERENCES `shops`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_purchases_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- EXPENSES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `expenses` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`      INT UNSIGNED    NOT NULL,
  `category`     VARCHAR(100)    NOT NULL DEFAULT 'General',
  `description`  VARCHAR(300)    DEFAULT NULL,
  `amount`       DECIMAL(12,2)   NOT NULL,
  `expense_date` DATE            NOT NULL,
  `payment_method` VARCHAR(50)   NOT NULL DEFAULT 'cash',
  `notes`        TEXT            DEFAULT NULL,
  `created_by`   INT UNSIGNED    DEFAULT NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_expenses_shop` (`shop_id`),
  INDEX `idx_expenses_date` (`expense_date`),
  CONSTRAINT `fk_expenses_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- IMPORT LOGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `import_logs` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`        INT UNSIGNED    NOT NULL,
  `file_name`      VARCHAR(255)    NOT NULL,
  `import_type`    VARCHAR(50)     NOT NULL DEFAULT 'products',
  `total_rows`     INT             NOT NULL DEFAULT 0,
  `success_rows`   INT             NOT NULL DEFAULT 0,
  `failed_rows`    INT             NOT NULL DEFAULT 0,
  `error_details`  TEXT            DEFAULT NULL,
  `imported_by`    INT UNSIGNED    DEFAULT NULL,
  `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_il_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- EXPORT LOGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `export_logs` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`      INT UNSIGNED    NOT NULL,
  `export_type`  VARCHAR(50)     NOT NULL,
  `file_name`    VARCHAR(255)    DEFAULT NULL,
  `filters_used` TEXT            DEFAULT NULL,
  `row_count`    INT             NOT NULL DEFAULT 0,
  `exported_by`  INT UNSIGNED    DEFAULT NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_el_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SETTINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `shop_id`       INT UNSIGNED    DEFAULT NULL,
  `setting_key`   VARCHAR(100)    NOT NULL,
  `setting_value` TEXT            DEFAULT NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings` (`shop_id`, `setting_key`),
  CONSTRAINT `fk_settings_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DEFAULT SUPER ADMIN  (password: admin123)
-- ============================================================
INSERT IGNORE INTO `admins` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Super Admin', 'admin@stockora.com', '$2y$12$v2taboyhS2u40wpyqaGalOgL7IHVR8XgZTznKEPpHVLljljmjNF1K', 'superadmin', NOW());

-- ============================================================
-- DEMO SHOPS  (remove in production)
-- ============================================================
INSERT IGNORE INTO `shops` (`id`, `name`, `owner_name`, `email`, `phone`, `address`, `city`, `status`, `created_at`) VALUES
(1, 'Ahmed General Store', 'Muhammad Ahmed', 'ahmed@demo.com', '0301-1234567', 'Shop # 12, Main Market, Gulberg', 'Lahore',  'active', NOW()),
(2, 'Karachi Super Mart',  'Ali Hassan',     'ali@demo.com',   '0321-9876543', 'Block 5, Clifton, Karachi',        'Karachi', 'active', NOW()),
(4, 'Arif Book Center',    'Arif',           'arif@gmail.com', '0321213',      'Orangi Town Hanifabad',            'Karachi', 'active', NOW());

-- DEMO USERS  (password for all: demo123)
INSERT IGNORE INTO `users` (`id`, `shop_id`, `name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 1, 'Muhammad Ahmed', 'ahmed@demo.com', '$2y$12$P4OHmROEORJhDmGgDew2R.I.HXD36VtzN0YTHH73mtNuJFENlm0rm', 'owner', 'active', NOW()),
(2, 2, 'Ali Hassan',     'ali@demo.com',   '$2y$12$P4OHmROEORJhDmGgDew2R.I.HXD36VtzN0YTHH73mtNuJFENlm0rm', 'owner', 'active', NOW()),
(4, 4, 'Arif',           'arif@gmail.com', '$2y$12$3uIot/Nfi469yOYQo3WmkuDUmp5/tK5oF/yuZ3qo889LaxnKHLyvC', 'owner', 'active', NOW());

-- ============================================================
-- HOW TO SWITCH FROM SQLite → MySQL
-- ============================================================
-- 1.  Import this file into MySQL:
--       mysql -u root -p stockora < database.sql
--
-- 2.  Edit includes/config.php – change getDB() to use MySQL:
--       define('DB_HOST', 'localhost');
--       define('DB_NAME', 'stockora');
--       define('DB_USER', 'root');
--       define('DB_PASS', 'your_password');
--
--       $pdo = new PDO(
--           "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
--           DB_USER, DB_PASS,
--           [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
--            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
--       );
--
-- 3.  In subscriptions.php change strftime('%Y-%m', ...) to DATE_FORMAT(..., '%Y-%m')
-- ============================================================

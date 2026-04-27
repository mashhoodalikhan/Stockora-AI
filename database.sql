-- ============================================================
-- Stockora POS Pro — Complete MySQL Database Schema
-- Version : 1.0.0
-- Charset : utf8mb4 / utf8mb4_unicode_ci
-- ============================================================
-- Usage:
--   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS stockora
--          CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
--   mysql -u root -p stockora < database.sql
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- ============================================================
-- 1. ADMINS  (Super-admins who manage the platform)
-- ============================================================
CREATE TABLE IF NOT EXISTS `admins` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(255) NOT NULL,
  `email`      VARCHAR(255) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       VARCHAR(50)  DEFAULT 'superadmin',
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. SHOPS
-- ============================================================
CREATE TABLE IF NOT EXISTS `shops` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255) NOT NULL,
  `owner_name`  VARCHAR(255) NOT NULL,
  `email`       VARCHAR(255) NOT NULL,
  `phone`       VARCHAR(50)  DEFAULT NULL,
  `address`     TEXT         DEFAULT NULL,
  `logo`        VARCHAR(500) DEFAULT NULL,
  `city`        VARCHAR(100) DEFAULT NULL,
  `status`      ENUM('active','inactive','suspended') DEFAULT 'active',
  `notes`       TEXT         DEFAULT NULL,
  `created_at`  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shops_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. USERS  (Shop owners / cashiers / managers)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`    INT(11)      NOT NULL,
  `name`       VARCHAR(255) NOT NULL,
  `email`      VARCHAR(255) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('owner','cashier','manager') DEFAULT 'owner',
  `status`     ENUM('active','inactive')         DEFAULT 'active',
  `last_login` DATETIME     DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_shop` (`shop_id`),
  CONSTRAINT `fk_users_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. SUBSCRIPTIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id`             INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`        INT(11)       NOT NULL,
  `plan_name`      VARCHAR(100)  DEFAULT 'Monthly',
  `months`         INT(11)       DEFAULT 1,
  `amount`         DECIMAL(10,2) DEFAULT 10000.00,
  `start_date`     DATE          NOT NULL,
  `end_date`       DATE          NOT NULL,
  `status`         ENUM('active','expired','pending','cancelled') DEFAULT 'active',
  `payment_method` VARCHAR(50)   DEFAULT 'cash',
  `notes`          TEXT          DEFAULT NULL,
  `created_by`     INT(11)       DEFAULT NULL,
  `created_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subscriptions_shop`       (`shop_id`),
  KEY `idx_subscriptions_created_by` (`created_by`),
  CONSTRAINT `fk_subscriptions_shop`  FOREIGN KEY (`shop_id`)    REFERENCES `shops`  (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subscriptions_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. PAYMENTS  (Subscription payment records)
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id`              INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`         INT(11)       NOT NULL,
  `subscription_id` INT(11)       DEFAULT NULL,
  `amount`          DECIMAL(10,2) NOT NULL,
  `payment_date`    DATE          NOT NULL,
  `payment_method`  VARCHAR(50)   DEFAULT 'cash',
  `reference_no`    VARCHAR(255)  DEFAULT NULL,
  `notes`           TEXT          DEFAULT NULL,
  `status`          ENUM('completed','pending','failed') DEFAULT 'completed',
  `created_by`      INT(11)       DEFAULT NULL,
  `created_at`      DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_shop`         (`shop_id`),
  KEY `idx_payments_subscription` (`subscription_id`),
  KEY `idx_payments_created_by`   (`created_by`),
  CONSTRAINT `fk_payments_shop`         FOREIGN KEY (`shop_id`)         REFERENCES `shops`         (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_admin`        FOREIGN KEY (`created_by`)      REFERENCES `admins`        (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. CATEGORIES
-- ============================================================
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`     INT(11)      NOT NULL,
  `name`        VARCHAR(255) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `status`      VARCHAR(20)  DEFAULT 'active',
  `created_at`  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shop_category` (`shop_id`, `name`),
  CONSTRAINT `fk_categories_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. PRODUCTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `products` (
  `id`               INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`          INT(11)       NOT NULL,
  `category_id`      INT(11)       DEFAULT NULL,
  `name`             VARCHAR(255)  NOT NULL,
  `barcode`          VARCHAR(100)  DEFAULT NULL,
  `sku`              VARCHAR(100)  DEFAULT NULL,
  `company_price`    DECIMAL(10,2) DEFAULT 0.00,
  `retail_price`     DECIMAL(10,2) DEFAULT 0.00,
  `wholesale_price`  DECIMAL(10,2) DEFAULT 0.00,
  `stock_quantity`   INT(11)       DEFAULT 0,
  `min_stock_alert`  INT(11)       DEFAULT 5,
  `unit`             VARCHAR(50)   DEFAULT 'pcs',
  `description`      TEXT          DEFAULT NULL,
  `image`            VARCHAR(500)  DEFAULT NULL,
  `status`           ENUM('active','inactive') DEFAULT 'active',
  `created_at`       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_shop`     (`shop_id`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_barcode`  (`barcode`),
  CONSTRAINT `fk_products_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. STOCK MOVEMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`         INT(11)      NOT NULL,
  `product_id`      INT(11)      NOT NULL,
  `movement_type`   ENUM('purchase','sale','adjustment','return') NOT NULL,
  `quantity`        INT(11)      NOT NULL,
  `before_quantity` INT(11)      DEFAULT NULL,
  `after_quantity`  INT(11)      DEFAULT NULL,
  `reference_id`    INT(11)      DEFAULT NULL,
  `notes`           TEXT         DEFAULT NULL,
  `created_by`      INT(11)      DEFAULT NULL,
  `created_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_shop`    (`shop_id`),
  KEY `idx_sm_product` (`product_id`),
  CONSTRAINT `fk_sm_shop`    FOREIGN KEY (`shop_id`)    REFERENCES `shops`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. CUSTOMERS
-- ============================================================
CREATE TABLE IF NOT EXISTS `customers` (
  `id`                INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`           INT(11)       NOT NULL,
  `name`              VARCHAR(255)  NOT NULL,
  `phone`             VARCHAR(50)   DEFAULT NULL,
  `email`             VARCHAR(255)  DEFAULT NULL,
  `address`           TEXT          DEFAULT NULL,
  `total_purchases`   DECIMAL(10,2) DEFAULT 0.00,
  `visit_count`       INT(11)       DEFAULT 0,
  `credit_limit`      DECIMAL(10,2) DEFAULT 0.00,
  `outstanding_dues`  DECIMAL(10,2) DEFAULT 0.00,
  `last_payment`      DECIMAL(10,2) DEFAULT 0.00,
  `last_payment_date` DATE          DEFAULT NULL,
  `notes`             TEXT          DEFAULT NULL,
  `created_at`        DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_shop` (`shop_id`),
  CONSTRAINT `fk_customers_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. CUSTOMER CREDIT  (Credit-line ledger per customer)
-- ============================================================
CREATE TABLE IF NOT EXISTS `customer_credit` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`     INT(11)       NOT NULL,
  `customer_id` INT(11)       NOT NULL,
  `amount`      DECIMAL(10,2) NOT NULL,
  `type`        VARCHAR(20)   NOT NULL DEFAULT 'credit',
  `description` TEXT          DEFAULT NULL,
  `created_at`  DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cc_shop`     (`shop_id`),
  KEY `idx_cc_customer` (`customer_id`),
  CONSTRAINT `fk_cc_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cc_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. CUSTOMER PAYMENTS  (Cash received against credit dues)
-- ============================================================
CREATE TABLE IF NOT EXISTS `customer_payments` (
  `id`             INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`        INT(11)       NOT NULL,
  `customer_id`    INT(11)       NOT NULL,
  `sale_id`        INT(11)       DEFAULT NULL,
  `amount`         DECIMAL(10,2) NOT NULL,
  `payment_date`   DATE          NOT NULL,
  `payment_method` VARCHAR(50)   DEFAULT 'cash',
  `payment_type`   VARCHAR(20)   DEFAULT 'payment',
  `reference_no`   VARCHAR(255)  DEFAULT NULL,
  `notes`          TEXT          DEFAULT NULL,
  `created_by`     INT(11)       DEFAULT NULL,
  `created_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cp_shop`     (`shop_id`),
  KEY `idx_cp_customer` (`customer_id`),
  KEY `idx_cp_sale`     (`sale_id`),
  CONSTRAINT `fk_cp_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_sale`     FOREIGN KEY (`sale_id`)     REFERENCES `sales`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. BULK BUYERS  (Wholesale / trade customers)
-- ============================================================
CREATE TABLE IF NOT EXISTS `bulk_buyers` (
  `id`                  INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`             INT(11)       NOT NULL,
  `name`                VARCHAR(255)  NOT NULL,
  `business_name`       VARCHAR(255)  DEFAULT NULL,
  `phone`               VARCHAR(50)   DEFAULT NULL,
  `email`               VARCHAR(255)  DEFAULT NULL,
  `address`             TEXT          DEFAULT NULL,
  `city`                VARCHAR(100)  DEFAULT NULL,
  `credit_limit`        DECIMAL(10,2) DEFAULT 0.00,
  `outstanding_balance` DECIMAL(10,2) DEFAULT 0.00,
  `total_purchases`     DECIMAL(10,2) DEFAULT 0.00,
  `notes`               TEXT          DEFAULT NULL,
  `status`              VARCHAR(20)   DEFAULT 'active',
  `created_at`          DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bb_shop` (`shop_id`),
  CONSTRAINT `fk_bb_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. SALES
-- ============================================================
CREATE TABLE IF NOT EXISTS `sales` (
  `id`             INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`        INT(11)       NOT NULL,
  `invoice_no`     VARCHAR(100)  NOT NULL,
  `sale_type`      ENUM('retail','wholesale') DEFAULT 'retail',
  `customer_id`    INT(11)       DEFAULT NULL,
  `buyer_id`       INT(11)       DEFAULT NULL,
  `customer_name`  VARCHAR(255)  DEFAULT NULL,
  `subtotal`       DECIMAL(10,2) DEFAULT 0.00,
  `discount`       DECIMAL(10,2) DEFAULT 0.00,
  `discount_type`  ENUM('amount','percent') DEFAULT 'amount',
  `tax`            DECIMAL(10,2) DEFAULT 0.00,
  `tax_rate`       DECIMAL(5,2)  DEFAULT 0.00,
  `grand_total`    DECIMAL(10,2) DEFAULT 0.00,
  `amount_paid`    DECIMAL(10,2) DEFAULT 0.00,
  `change_amount`  DECIMAL(10,2) DEFAULT 0.00,
  `payment_method` ENUM('cash','card','online','credit') DEFAULT 'cash',
  `payment_status` ENUM('paid','partial','credit') DEFAULT 'paid',
  `notes`          TEXT          DEFAULT NULL,
  `cashier_id`     INT(11)       DEFAULT NULL,
  `sale_date`      DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `created_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sales_shop`     (`shop_id`),
  KEY `idx_sales_date`     (`sale_date`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_buyer`    (`buyer_id`),
  KEY `idx_sales_cashier`  (`cashier_id`),
  CONSTRAINT `fk_sales_shop`     FOREIGN KEY (`shop_id`)     REFERENCES `shops`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`  (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_buyer`    FOREIGN KEY (`buyer_id`)    REFERENCES `bulk_buyers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_cashier`  FOREIGN KEY (`cashier_id`)  REFERENCES `users`       (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. SALE ITEMS  (Line items for each sale)
-- ============================================================
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `sale_id`      INT(11)       NOT NULL,
  `product_id`   INT(11)       NOT NULL,
  `product_name` VARCHAR(255)  NOT NULL,
  `quantity`     INT(11)       NOT NULL,
  `unit_price`   DECIMAL(10,2) NOT NULL,
  `company_price` DECIMAL(10,2) DEFAULT 0.00,
  `discount`     DECIMAL(10,2) DEFAULT 0.00,
  `total_price`  DECIMAL(10,2) NOT NULL,
  `profit`       DECIMAL(10,2) DEFAULT 0.00,
  `created_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_si_sale`    (`sale_id`),
  KEY `idx_si_product` (`product_id`),
  CONSTRAINT `fk_si_sale`    FOREIGN KEY (`sale_id`)    REFERENCES `sales`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. PURCHASES  (Stock purchase / restocking records)
-- ============================================================
CREATE TABLE IF NOT EXISTS `purchases` (
  `id`            INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`       INT(11)       NOT NULL,
  `product_id`    INT(11)       NOT NULL,
  `supplier_name` VARCHAR(255)  DEFAULT NULL,
  `quantity`      INT(11)       NOT NULL,
  `unit_price`    DECIMAL(10,2) NOT NULL,
  `total_amount`  DECIMAL(10,2) NOT NULL,
  `purchase_date` DATE          NOT NULL,
  `invoice_no`    VARCHAR(100)  DEFAULT NULL,
  `notes`         TEXT          DEFAULT NULL,
  `created_by`    INT(11)       DEFAULT NULL,
  `created_at`    DATETIME      DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_purchases_shop`    (`shop_id`),
  KEY `idx_purchases_product` (`product_id`),
  CONSTRAINT `fk_purchases_shop`    FOREIGN KEY (`shop_id`)    REFERENCES `shops`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_purchases_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. EXPENSES
-- ============================================================
CREATE TABLE IF NOT EXISTS `expenses` (
  `id`             INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`        INT(11)       NOT NULL,
  `category`       VARCHAR(100)  DEFAULT 'General',
  `description`    VARCHAR(500)  NOT NULL,
  `amount`         DECIMAL(10,2) NOT NULL,
  `expense_date`   DATE          NOT NULL,
  `payment_method` VARCHAR(50)   DEFAULT 'cash',
  `reference_no`   VARCHAR(255)  DEFAULT NULL,
  `notes`          TEXT          DEFAULT NULL,
  `created_by`     INT(11)       DEFAULT NULL,
  `created_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expenses_shop` (`shop_id`),
  KEY `idx_expenses_date` (`expense_date`),
  CONSTRAINT `fk_expenses_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 17. SETTINGS  (Per-shop key-value configuration)
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`       INT(11)      DEFAULT NULL,
  `setting_key`   VARCHAR(100) NOT NULL,
  `setting_value` TEXT         DEFAULT NULL,
  `created_at`    DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shop_setting` (`shop_id`, `setting_key`),
  CONSTRAINT `fk_settings_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 18. ANNOUNCEMENTS  (Admin broadcasts to shops)
-- ============================================================
CREATE TABLE IF NOT EXISTS `announcements` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT         NOT NULL,
  `type`       VARCHAR(50)  DEFAULT 'info',
  `status`     VARCHAR(20)  DEFAULT 'active',
  `shop_id`    INT(11)      DEFAULT NULL,
  `created_by` INT(11)      DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_shop` (`shop_id`),
  CONSTRAINT `fk_announcements_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 19. DAILY TARGETS
-- ============================================================
CREATE TABLE IF NOT EXISTS `daily_targets` (
  `id`              INT(11)       NOT NULL AUTO_INCREMENT,
  `shop_id`         INT(11)       NOT NULL,
  `target_date`     DATE          NOT NULL,
  `target_amount`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `achieved_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dt_shop_date` (`shop_id`, `target_date`),
  KEY `idx_dt_shop` (`shop_id`),
  CONSTRAINT `fk_dt_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 20. IMPORT LOGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `import_logs` (
  `id`           INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`      INT(11)      NOT NULL,
  `file_name`    VARCHAR(255) NOT NULL,
  `import_type`  VARCHAR(50)  DEFAULT 'products',
  `total_rows`   INT(11)      DEFAULT 0,
  `success_rows` INT(11)      DEFAULT 0,
  `failed_rows`  INT(11)      DEFAULT 0,
  `error_details` TEXT        DEFAULT NULL,
  `imported_by`  INT(11)      DEFAULT NULL,
  `created_at`   DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_il_shop` (`shop_id`),
  CONSTRAINT `fk_il_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 21. EXPORT LOGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `export_logs` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `shop_id`     INT(11)      NOT NULL,
  `export_type` VARCHAR(100) NOT NULL,
  `file_name`   VARCHAR(255) DEFAULT NULL,
  `filters_used` TEXT        DEFAULT NULL,
  `row_count`   INT(11)      DEFAULT 0,
  `exported_by` INT(11)      DEFAULT NULL,
  `created_at`  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_el_shop` (`shop_id`),
  CONSTRAINT `fk_el_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DEFAULT DATA — Super Admin
-- Password: admin123
-- ============================================================
INSERT IGNORE INTO `admins` (`name`, `email`, `password`, `role`) VALUES
('Super Admin', 'admin@stockora.com',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'superadmin');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- END OF SCHEMA
-- ============================================================

-- ============================================================
-- Products module upgrade (2026-11-24)
-- Adds part numbers, pricing tiers, stock control, compatibility,
-- categories and status to the products master.
-- Safe to re-run (uses IF NOT EXISTS). Target: MariaDB 10.4+
-- ============================================================

-- 1) Categories lookup ------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id`   INT(11) NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `userId`        INT(11) NOT NULL DEFAULT 0,
  `date_time`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `categories` (`category_name`) VALUES
('Engine Parts'), ('Electrical'), ('Body & Frame'), ('Brakes'),
('Suspension'), ('Transmission & Clutch'), ('Filters'),
('Lubricants & Oils'), ('Tyres & Tubes'), ('Cables'), ('Accessories');

-- 2) Make legacy columns optional (they are empty for all rows) -------
ALTER TABLE `products`
  MODIFY `purchase_price` DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  MODIFY `batch`          VARCHAR(20)   NOT NULL DEFAULT '',
  MODIFY `brand_id`       INT(11)       NOT NULL DEFAULT 0,
  MODIFY `exp_date`       VARCHAR(30)   NOT NULL DEFAULT '';

-- 3) New product fields ------------------------------------------------
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `sku`              VARCHAR(50)   NULL DEFAULT NULL AFTER `product_id`,
  ADD COLUMN IF NOT EXISTS `barcode`          VARCHAR(64)   NULL DEFAULT NULL AFTER `sku`,
  ADD COLUMN IF NOT EXISTS `product_name_ur`  VARCHAR(255)  NULL DEFAULT NULL AFTER `product_name`,
  ADD COLUMN IF NOT EXISTS `category_id`      INT(11)       NOT NULL DEFAULT 0 AFTER `brand_id`,
  ADD COLUMN IF NOT EXISTS `supplier_id`      INT(11)       NOT NULL DEFAULT 0 COMMENT 'trans_acc.trans_acc_id (Vendor)' AFTER `category_id`,
  ADD COLUMN IF NOT EXISTS `vehicle_model`    VARCHAR(255)  NULL DEFAULT NULL COMMENT 'Compatible models, comma separated' AFTER `supplier_id`,
  ADD COLUMN IF NOT EXISTS `oem_number`       VARCHAR(100)  NULL DEFAULT NULL AFTER `vehicle_model`,
  ADD COLUMN IF NOT EXISTS `sale_price`       DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `purchase_price`,
  ADD COLUMN IF NOT EXISTS `wholesale_price`  DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `sale_price`,
  ADD COLUMN IF NOT EXISTS `min_sale_price`   DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `wholesale_price`,
  ADD COLUMN IF NOT EXISTS `tax_percent`      DECIMAL(5,2)  NOT NULL DEFAULT 0.00 AFTER `min_sale_price`,
  ADD COLUMN IF NOT EXISTS `discount_percent` DECIMAL(5,2)  NOT NULL DEFAULT 0.00 AFTER `tax_percent`,
  ADD COLUMN IF NOT EXISTS `unit`             VARCHAR(20)   NOT NULL DEFAULT 'pcs' AFTER `discount_percent`,
  ADD COLUMN IF NOT EXISTS `reorder_level`    INT(11)       NOT NULL DEFAULT 0 AFTER `unit`,
  ADD COLUMN IF NOT EXISTS `rack_location`    VARCHAR(50)   NULL DEFAULT NULL AFTER `reorder_level`,
  ADD COLUMN IF NOT EXISTS `warranty_days`    INT(11)       NOT NULL DEFAULT 0 AFTER `rack_location`,
  ADD COLUMN IF NOT EXISTS `image`            VARCHAR(255)  NULL DEFAULT NULL AFTER `warranty_days`,
  ADD COLUMN IF NOT EXISTS `description`      TEXT          NULL AFTER `image`,
  ADD COLUMN IF NOT EXISTS `status`           ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `description`,
  ADD COLUMN IF NOT EXISTS `updated_at`       DATETIME      NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER `date_time`;

-- 4) Indexes -------------------------------------------------------------
ALTER TABLE `products`
  ADD UNIQUE INDEX IF NOT EXISTS `uq_sku`     (`sku`),
  ADD UNIQUE INDEX IF NOT EXISTS `uq_barcode` (`barcode`),
  ADD INDEX IF NOT EXISTS `idx_category` (`category_id`),
  ADD INDEX IF NOT EXISTS `idx_brand`    (`brand_id`),
  ADD INDEX IF NOT EXISTS `idx_status`   (`status`);

-- Duplicate of the UNIQUE `product_name` key; safe to drop.
ALTER TABLE `products` DROP INDEX IF EXISTS `idx_product_name`;

ALTER TABLE `opening_stock` ADD INDEX IF NOT EXISTS `idx_os_product` (`product_id`);

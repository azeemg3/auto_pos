-- ============================================================
-- LIVE CATCH-UP (2026-12-22)
-- Brings a database up to date with the Dec 12 - Dec 22 updates in one go:
--   1) sale returns      (2026_12_12_sale_returns.sql)
--   2) purchase returns  (2026_12_15_purchase_returns.sql)
--   3) account phone     (2026_12_15_trans_acc_phone.sql)
--   4) decimal qty       (2026_12_22_decimal_qty.sql)
-- Safe to run more than once: anything that already exists is skipped.
-- Needs MariaDB 10.0.2+ (XAMPP / most cPanel hosts). Order matters: sr_id must exist before pr_id.
-- ============================================================

-- 1) Sale returns -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sale_return` (
  `sr_id`       int(11)       NOT NULL AUTO_INCREMENT,
  `s_id`        int(11)       NOT NULL COMMENT 'original sale_invoice.s_id',
  `client_id`   int(11)       NOT NULL,
  `return_date` varchar(30)   NOT NULL COMMENT 'dd-mm-yyyy, same format as sale_date',
  `sub_total`   decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'sum of qty x original rate',
  `net_total`   decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'credited to customer (invoice discount/tax applied proportionally)',
  `refund`      decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'cash handed back',
  `notes`       text          NULL,
  `trans_code`  bigint(20)    NOT NULL,
  `userId`      int(11)       NOT NULL,
  `date_time`   datetime      NOT NULL,
  PRIMARY KEY (`sr_id`),
  KEY `idx_sr_sid` (`s_id`),
  KEY `idx_sr_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `stock_details`
  ADD COLUMN IF NOT EXISTS `sr_id` int(11) NOT NULL DEFAULT 0 AFTER `pi_id`,
  ADD KEY IF NOT EXISTS `idx_sr_id` (`sr_id`);

-- 2) Purchase returns ---------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_return` (
  `pr_id`       int(11)       NOT NULL AUTO_INCREMENT,
  `p_id`        int(11)       NOT NULL COMMENT 'original purchase_invoice.p_id',
  `vendor_id`   int(11)       NOT NULL,
  `return_date` varchar(30)   NOT NULL COMMENT 'dd-mm-yyyy, same format as purchase_date',
  `sub_total`   decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'sum of qty x original rate',
  `net_total`   decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'debited to vendor (invoice tax applied proportionally)',
  `refund`      decimal(20,2) NOT NULL DEFAULT 0 COMMENT 'cash received back from the vendor',
  `notes`       text          NULL,
  `trans_code`  bigint(20)    NOT NULL,
  `userId`      int(11)       NOT NULL,
  `date_time`   datetime      NOT NULL,
  PRIMARY KEY (`pr_id`),
  KEY `idx_pr_pid` (`p_id`),
  KEY `idx_pr_vendor` (`vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `stock_details`
  ADD COLUMN IF NOT EXISTS `pr_id` int(11) NOT NULL DEFAULT 0 AFTER `sr_id`,
  ADD KEY IF NOT EXISTS `idx_pr_id` (`pr_id`);

-- 3) Customer / vendor phone -------------------------------------------
ALTER TABLE `trans_acc`
  ADD COLUMN IF NOT EXISTS `trans_acc_phone` varchar(30) NOT NULL DEFAULT '' AFTER `trans_acc_address`;

-- 4) Decimal quantities (2.5 kg, 1.25 litre) ----------------------------
ALTER TABLE `stock_details`
  MODIFY `qty`       DECIMAL(20,3) NOT NULL DEFAULT 0,
  MODIFY `bonus_qty` DECIMAL(20,3) NOT NULL DEFAULT 0;

ALTER TABLE `opening_stock`
  MODIFY `qty` DECIMAL(20,3) NOT NULL DEFAULT 0;

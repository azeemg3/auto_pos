-- ============================================================
-- Leasing / installment plans (2026-12-12)
-- A plan sells one product to a client on monthly installments.
-- Creating a plan also creates a normal sale invoice (stock + ledger),
-- see ajax_call/lease_action.php.
-- Safe to re-run (uses IF NOT EXISTS). Target: MariaDB 10.4+
-- ============================================================

CREATE TABLE IF NOT EXISTS `lease_plans` (
  `plan_id`            INT(11) NOT NULL AUTO_INCREMENT,
  `client_id`          INT(11) NOT NULL COMMENT 'trans_acc.trans_acc_id (Client)',
  `product_id`         INT(11) NOT NULL,
  `qty`                INT(11) NOT NULL DEFAULT 1,
  `unit_price`         DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  `total_price`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'qty x unit_price (editable)',
  `advance`            DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'down payment received when the plan was made',
  `advance_acc_id`     INT(11) NOT NULL DEFAULT 0 COMMENT 'Cash/Bank account that received the advance',
  `advance_trans_code` BIGINT(20) NOT NULL DEFAULT 0,
  `financed_amount`    DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'total_price - advance, split into installments',
  `tenure_months`      INT(11) NOT NULL,
  `monthly_amount`     DECIMAL(20,2) NOT NULL,
  `plan_date`          DATE NOT NULL,
  `first_due_date`     DATE NOT NULL,
  `cust_phone`         VARCHAR(30)  NOT NULL DEFAULT '',
  `cust_cnic`          VARCHAR(20)  NOT NULL DEFAULT '',
  `cust_address`       VARCHAR(255) NOT NULL DEFAULT '',
  `guarantor_name`     VARCHAR(150) NOT NULL DEFAULT '',
  `guarantor_phone`    VARCHAR(30)  NOT NULL DEFAULT '',
  `guarantor_cnic`     VARCHAR(20)  NOT NULL DEFAULT '',
  `notes`              TEXT NULL,
  `status`             ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `s_id`               INT(11) NOT NULL DEFAULT 0 COMMENT 'linked sale_invoice.s_id',
  `trans_code`         BIGINT(20) NOT NULL DEFAULT 0 COMMENT 'trans_code of the sale (SV) entry',
  `userId`             INT(11) NOT NULL DEFAULT 0,
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  KEY `idx_lp_client` (`client_id`),
  KEY `idx_lp_status` (`status`),
  KEY `idx_lp_sid` (`s_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lease_installments` (
  `inst_id`     INT(11) NOT NULL AUTO_INCREMENT,
  `plan_id`     INT(11) NOT NULL,
  `inst_no`     INT(11) NOT NULL,
  `due_date`    DATE NOT NULL,
  `amount`      DECIMAL(20,2) NOT NULL,
  `paid_amount` DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  `status`      ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending' COMMENT 'overdue = due_date < today and not paid',
  `paid_date`   DATE NULL,
  PRIMARY KEY (`inst_id`),
  UNIQUE KEY `uq_li_plan_no` (`plan_id`, `inst_no`),
  KEY `idx_li_due` (`due_date`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lease_payments` (
  `pay_id`      INT(11) NOT NULL AUTO_INCREMENT,
  `plan_id`     INT(11) NOT NULL,
  `pay_date`    DATE NOT NULL,
  `amount`      DECIMAL(20,2) NOT NULL COMMENT 'goes to installments (oldest first)',
  `fine`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'late fine collected on top',
  `cash_acc_id` INT(11) NOT NULL,
  `trans_code`  BIGINT(20) NOT NULL,
  `note`        VARCHAR(255) NOT NULL DEFAULT '',
  `status`      ENUM('ok','cancelled') NOT NULL DEFAULT 'ok',
  `userId`      INT(11) NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pay_id`),
  KEY `idx_lpay_plan` (`plan_id`, `status`),
  KEY `idx_lpay_date` (`pay_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

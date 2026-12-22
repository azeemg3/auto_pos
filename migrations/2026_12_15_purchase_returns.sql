-- Purchase returns: items sent back to the vendor from an existing purchase invoice.
--   purchase_return    one row per return (header), linked to the original purchase invoice (p_id)
--   stock_details      returned items are stored with type = 'v', pi_id = 0, pr_id = purchase_return.pr_id
--                      (pi_id stays 0 so editing / deleting the original purchase never rewrites them,
--                       and stock formulas subtract type 'v' rows)
--   trans              vt 'PR'  = debit vendor for the returned value (we owe them less)
--                      vt 'PRC' = credit vendor for cash the vendor paid back (only when cash is received)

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
  ADD COLUMN `pr_id` int(11) NOT NULL DEFAULT 0 AFTER `sr_id`,
  ADD KEY `idx_pr_id` (`pr_id`);

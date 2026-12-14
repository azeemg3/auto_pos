-- Sale returns: customer brings back items from an existing sale invoice.
--   sale_return        one row per return (header), linked to the original invoice (s_id)
--   stock_details      returned items are stored with type = 'r', si_id = 0, sr_id = sale_return.sr_id
--                      (si_id stays 0 so editing / printing / deleting the original invoice never touches them)
--   trans              vt 'SR'  = credit customer for the returned value
--                      vt 'SRP' = debit customer for cash refunded (only when cash is given back)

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
  ADD COLUMN `sr_id` int(11) NOT NULL DEFAULT 0 AFTER `pi_id`,
  ADD KEY `idx_sr_id` (`sr_id`);

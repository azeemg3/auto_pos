-- =====================================================
-- PERFORMANCE OPTIMIZATION FOR INVOICE REPORTS
-- =====================================================
-- Run these commands to speed up invoice report queries

-- Add indexes on sale_invoice for faster filtering and joins
ALTER TABLE `sale_invoice` 
ADD INDEX IF NOT EXISTS `idx_client_id` (`client_id`),
ADD INDEX IF NOT EXISTS `idx_sale_date` (`sale_date`),
ADD INDEX IF NOT EXISTS `idx_date_time` (`date_time`),
ADD INDEX IF NOT EXISTS `idx_client_date` (`client_id`, `sale_date`);

-- Add indexes on purchase_invoice for faster filtering and joins
ALTER TABLE `purchase_invoice` 
ADD INDEX IF NOT EXISTS `idx_vendor_id` (`vendor_id`),
ADD INDEX IF NOT EXISTS `idx_purchase_date` (`purchase_date`),
ADD INDEX IF NOT EXISTS `idx_vendor_date` (`vendor_id`, `purchase_date`),
ADD INDEX IF NOT EXISTS `idx_p_id` (`p_id`);

-- Add indexes on trans_acc for faster joins
ALTER TABLE `trans_acc` 
ADD INDEX IF NOT EXISTS `idx_trans_acc_id` (`trans_acc_id`),
ADD INDEX IF NOT EXISTS `idx_trans_acc_name` (`trans_acc_name`(100)),
ADD INDEX IF NOT EXISTS `idx_trans_acc_type` (`trans_acc_type`);

-- =====================================================
-- VERIFY INDEXES WERE CREATED
-- =====================================================
SHOW INDEX FROM sale_invoice WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM purchase_invoice WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM trans_acc WHERE Key_name LIKE 'idx_%';

-- =====================================================
-- PERFORMANCE TEST QUERIES
-- =====================================================
-- Test sale invoice report query
EXPLAIN SELECT 
	si.s_id,
	si.sale_date,
	si.sub_total,
	si.discount,
	si.net_total,
	ta.trans_acc_name
FROM sale_invoice si
LEFT JOIN trans_acc ta ON si.client_id = ta.trans_acc_id
WHERE STR_TO_DATE(si.sale_date, '%d-%m-%Y') >= CURDATE() - INTERVAL 30 DAY
LIMIT 100;

-- Test purchase invoice report query
EXPLAIN SELECT 
	pi.purchase_date,
	pi.net_total,
	ta.trans_acc_name
FROM purchase_invoice pi
LEFT JOIN trans_acc ta ON pi.vendor_id = ta.trans_acc_id
WHERE STR_TO_DATE(pi.purchase_date, '%d-%m-%Y') >= CURDATE() - INTERVAL 30 DAY
LIMIT 100;

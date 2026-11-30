-- =====================================================
-- PERFORMANCE OPTIMIZATION FOR NET INCOME CALCULATION
-- =====================================================
-- Run these commands to speed up profit/loss and expense queries

-- Add indexes on stock_details for faster gross profit calculation
ALTER TABLE `stock_details` 
ADD INDEX IF NOT EXISTS `idx_si_id_type` (`si_id`, `type`),
ADD INDEX IF NOT EXISTS `idx_type` (`type`);

-- Add indexes on trans for faster expense calculation
ALTER TABLE `trans` 
ADD INDEX IF NOT EXISTS `idx_trans_acc_id` (`trans_acc_id`),
ADD INDEX IF NOT EXISTS `idx_trans_date` (`trans_date`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_trans_acc_date_status` (`trans_acc_id`, `trans_date`, `status`);

-- Add indexes on trans_acc for faster lookups
ALTER TABLE `trans_acc` 
ADD INDEX IF NOT EXISTS `idx_trans_acc_type` (`trans_acc_type`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`),
ADD INDEX IF NOT EXISTS `idx_type_status` (`trans_acc_type`, `status`);

-- =====================================================
-- VERIFY INDEXES WERE CREATED
-- =====================================================
SHOW INDEX FROM stock_details WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM trans WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM trans_acc WHERE Key_name LIKE 'idx_%';

-- =====================================================
-- PERFORMANCE TEST QUERIES
-- =====================================================
-- Test gross profit query
EXPLAIN SELECT 
	si.s_id,
	si.net_total,
	si.bonus,
	SUM(sd.p_rate * sd.qty) as total_purchase,
	SUM(sd.p_rate * sd.bonus_qty) as total_bonus
FROM sale_invoice si
LEFT JOIN stock_details sd ON si.s_id = sd.si_id AND sd.type = 's'
WHERE STR_TO_DATE(si.sale_date, '%d-%m-%Y') >= CURDATE() - INTERVAL 30 DAY
GROUP BY si.s_id;

-- Test expense query
EXPLAIN SELECT 
	SUM(t.amount) as total_expense
FROM trans_acc ta
LEFT JOIN trans t ON ta.trans_acc_id = t.trans_acc_id 
	AND t.status = 'approved'
WHERE ta.trans_acc_type = 'Expense' AND ta.status = 'active';

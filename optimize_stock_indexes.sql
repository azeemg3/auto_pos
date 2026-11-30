-- =====================================================
-- PERFORMANCE OPTIMIZATION FOR STOCK QUERIES
-- =====================================================
-- Run these commands to add indexes that will speed up stock list queries
-- Execute this file in phpMyAdmin or MySQL command line

-- Add indexes on stock_details for faster filtering (if not exists)
ALTER TABLE `stock_details` 
ADD INDEX IF NOT EXISTS `idx_product_id` (`product_id`),
ADD INDEX IF NOT EXISTS `idx_pi_id` (`pi_id`),
ADD INDEX IF NOT EXISTS `idx_si_id` (`si_id`),
ADD INDEX IF NOT EXISTS `idx_product_pi` (`product_id`, `pi_id`),
ADD INDEX IF NOT EXISTS `idx_product_si` (`product_id`, `si_id`);

-- Add index on products for faster search (if not exists)
ALTER TABLE `products` 
ADD INDEX IF NOT EXISTS `idx_product_name` (`product_name`(50));

-- Add index on opening_stock for faster joins (if not exists)
ALTER TABLE `opening_stock` 
ADD INDEX IF NOT EXISTS `idx_product_id` (`product_id`);

-- =====================================================
-- VERIFY INDEXES WERE CREATED
-- =====================================================
SHOW INDEX FROM stock_details WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM products WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM opening_stock WHERE Key_name LIKE 'idx_%';

-- =====================================================
-- QUERY PERFORMANCE TEST
-- =====================================================
-- To analyze query performance before and after, run:
-- EXPLAIN SELECT ... (your query here)
-- Or use: EXPLAIN ANALYZE SELECT ... (MySQL 8.0+)

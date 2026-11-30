-- =====================================================
-- FIX URDU/ARABIC CHARACTER ENCODING
-- =====================================================
-- Run this if Urdu text still appears as corrupted characters

-- Set database charset to UTF-8
ALTER DATABASE `auto_new` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Fix products table charset
ALTER TABLE `products` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Fix specific columns if needed
ALTER TABLE `products` 
MODIFY COLUMN `product_name` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

-- Fix opening_stock table
ALTER TABLE `opening_stock` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Fix stock_details table
ALTER TABLE `stock_details` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- VERIFY CHANGES
-- =====================================================
-- Check database charset
SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME 
FROM information_schema.SCHEMATA 
WHERE SCHEMA_NAME = 'auto_new';

-- Check tables charset
SELECT TABLE_NAME, TABLE_COLLATION 
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'auto_new' 
AND TABLE_NAME IN ('products', 'opening_stock', 'stock_details');

-- Test Urdu text
SELECT product_id, product_name 
FROM products 
WHERE product_name LIKE '%م%' 
OR product_name LIKE '%ی%'
LIMIT 10;

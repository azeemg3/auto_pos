-- ============================================================
-- Repair double-encoded Urdu product names (e.g. "Ù…ÛŒÙ¹Ø±" -> "میٹر").
-- Only touches rows that are pure latin1-representable mojibake AND
-- decode to a different, valid UTF-8 string. Dry run found 453 rows, 0 name collisions.
-- Backup: migrations/backup_products_before_2026_11_24.sql
-- ============================================================
UPDATE products
SET product_name = CONVERT(CAST(CONVERT(product_name USING latin1) AS BINARY) USING utf8mb4)
WHERE BINARY product_name <> BINARY CONVERT(CAST(CONVERT(product_name USING latin1) AS BINARY) USING utf8mb4)
  AND BINARY CONVERT(CONVERT(product_name USING latin1) USING utf8mb4) = BINARY product_name
  AND CONVERT(CAST(CONVERT(product_name USING latin1) AS BINARY) USING utf8mb4) IS NOT NULL;

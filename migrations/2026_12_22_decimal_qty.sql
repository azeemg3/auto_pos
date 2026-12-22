-- Allow decimal quantities (e.g. 2.5 kg, 1.25 litre) on sale / purchase / return lines and opening stock.
-- Before this, qty columns were BIGINT, so MySQL silently rounded 2.5 to 3 while the line total kept 2.5 x rate.
-- Widening BIGINT -> DECIMAL keeps every existing value as-is (10 becomes 10.000).
-- Safe to run more than once.

ALTER TABLE `stock_details`
  MODIFY `qty`       DECIMAL(20,3) NOT NULL DEFAULT 0,
  MODIFY `bonus_qty` DECIMAL(20,3) NOT NULL DEFAULT 0;

ALTER TABLE `opening_stock`
  MODIFY `qty` DECIMAL(20,3) NOT NULL DEFAULT 0;

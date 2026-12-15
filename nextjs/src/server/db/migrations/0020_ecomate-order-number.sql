-- Dual-number order tracking (Boss decision 2026-12-15): connected
-- orders also carry EcoMate's own order number, and guest tracking
-- accepts EITHER the starter number OR the EcoMate number, always
-- with the matching phone. The number is captured from the bridge
-- webhook ack and/or EcoMate status+payment pushes
-- (docs/ecomate-bridge-extensions.md §7); null standalone and until
-- EcoMate returns it. Guarded via information_schema + prepared
-- statement (MySQL/MariaDB), so re-running is a no-op.
SET @ddl := (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `orders` ADD `ecomate_order_number` varchar(64)', 'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'ecomate_order_number');--> statement-breakpoint
PREPARE stmt FROM @ddl;--> statement-breakpoint
EXECUTE stmt;--> statement-breakpoint
DEALLOCATE PREPARE stmt;--> statement-breakpoint
SET @ddl := (SELECT IF(COUNT(*) = 0,
  'CREATE INDEX `orders_ecomate_number_idx` ON `orders` (`ecomate_order_number`)', 'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'orders_ecomate_number_idx');--> statement-breakpoint
PREPARE stmt FROM @ddl;--> statement-breakpoint
EXECUTE stmt;--> statement-breakpoint
DEALLOCATE PREPARE stmt;

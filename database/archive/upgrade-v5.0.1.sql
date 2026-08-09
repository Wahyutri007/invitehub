-- Adana Wedding Builder v5.0.1
-- Promotional Pricing & Package Discounts

ALTER TABLE packages
  ADD COLUMN IF NOT EXISTS discount_type ENUM('none','percent','fixed') NOT NULL DEFAULT 'none' AFTER price,
  ADD COLUMN IF NOT EXISTS discount_value INT NOT NULL DEFAULT 0 AFTER discount_type,
  ADD COLUMN IF NOT EXISTS discount_label VARCHAR(80) DEFAULT NULL AFTER discount_value,
  ADD COLUMN IF NOT EXISTS discount_start_at DATETIME DEFAULT NULL AFTER discount_label,
  ADD COLUMN IF NOT EXISTS discount_end_at DATETIME DEFAULT NULL AFTER discount_start_at;

ALTER TABLE packages
  ADD COLUMN IF NOT EXISTS duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days' AFTER discount_end_at,
  ADD COLUMN IF NOT EXISTS grace_days INT NOT NULL DEFAULT 30 AFTER duration_days;

ALTER TABLE billing_orders
  ADD COLUMN IF NOT EXISTS duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days' AFTER package_name,
  ADD COLUMN IF NOT EXISTS grace_days INT NOT NULL DEFAULT 0 AFTER duration_days,
  ADD COLUMN IF NOT EXISTS target_wedding_id INT DEFAULT NULL AFTER grace_days,
  ADD COLUMN IF NOT EXISTS target_wedding_date DATE DEFAULT NULL AFTER target_wedding_id,
  ADD COLUMN IF NOT EXISTS subscription_expires_at DATETIME DEFAULT NULL AFTER target_wedding_date;

UPDATE packages
SET duration_type='lifetime', duration_days=0, grace_days=0
WHERE slug='free' AND price=0;

UPDATE packages
SET duration_type='fixed_days'
WHERE duration_type IS NULL OR duration_type NOT IN ('fixed_days','wedding_date','lifetime');

UPDATE packages
SET duration_days=365
WHERE price>0 AND duration_type='fixed_days' AND duration_days<1;

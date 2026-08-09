ALTER TABLE packages
  ADD COLUMN IF NOT EXISTS duration_days INT NOT NULL DEFAULT 365 AFTER discount_end_at;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS package_started_at DATETIME DEFAULT NULL AFTER package_id,
  ADD COLUMN IF NOT EXISTS package_expires_at DATETIME DEFAULT NULL AFTER package_started_at;

CREATE TABLE IF NOT EXISTS payment_settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  bank_name VARCHAR(120) DEFAULT NULL,
  account_number VARCHAR(120) DEFAULT NULL,
  account_name VARCHAR(160) DEFAULT NULL,
  ewallet_name VARCHAR(120) DEFAULT NULL,
  ewallet_number VARCHAR(120) DEFAULT NULL,
  payment_instructions TEXT DEFAULT NULL,
  order_expiry_hours INT NOT NULL DEFAULT 24,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(50) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  package_id INT NOT NULL,
  package_name VARCHAR(120) NOT NULL,
  duration_days INT NOT NULL DEFAULT 365,
  normal_price INT NOT NULL DEFAULT 0,
  discount_amount INT NOT NULL DEFAULT 0,
  total_amount INT NOT NULL DEFAULT 0,
  status ENUM('pending_payment','waiting_verification','paid','rejected','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  proof_path VARCHAR(600) DEFAULT NULL,
  proof_original_name VARCHAR(255) DEFAULT NULL,
  user_note TEXT DEFAULT NULL,
  admin_note TEXT DEFAULT NULL,
  expires_at DATETIME DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  verified_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_billing_user (user_id, created_at),
  KEY idx_billing_status (status, created_at),
  CONSTRAINT fk_billing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_billing_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_billing_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO payment_settings (id, payment_instructions, order_expiry_hours)
VALUES (1, 'Transfer sesuai total invoice, lalu upload bukti pembayaran. Admin akan melakukan verifikasi.', 24);

UPDATE packages SET duration_days=0 WHERE slug='free' AND price=0;
UPDATE packages SET duration_days=365 WHERE price>0 AND duration_days<1;

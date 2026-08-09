-- Optional emergency SQL only.
-- Normal upgrade must be executed from Super Admin > Upgrade Sistem.
-- This script is idempotent for MySQL/MariaDB.

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='payment_mode')=0, 'ALTER TABLE payment_settings ADD COLUMN payment_mode VARCHAR(20) NOT NULL DEFAULT ''manual'' AFTER order_expiry_hours', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_enabled')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_mode', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_environment')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_environment VARCHAR(20) NOT NULL DEFAULT ''sandbox'' AFTER midtrans_enabled', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_merchant_id')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_merchant_id VARCHAR(120) DEFAULT NULL AFTER midtrans_environment', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_client_key')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_client_key VARCHAR(255) DEFAULT NULL AFTER midtrans_merchant_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_server_key_enc')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_server_key_enc TEXT DEFAULT NULL AFTER midtrans_client_key', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_last_test_at')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_at DATETIME DEFAULT NULL AFTER midtrans_server_key_enc', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_last_test_status')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_status VARCHAR(30) DEFAULT NULL AFTER midtrans_last_test_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME='midtrans_last_test_message')=0, 'ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_message VARCHAR(500) DEFAULT NULL AFTER midtrans_last_test_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='payment_provider')=0, 'ALTER TABLE billing_orders ADD COLUMN payment_provider VARCHAR(30) NOT NULL DEFAULT ''manual'' AFTER status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='payment_method')=0, 'ALTER TABLE billing_orders ADD COLUMN payment_method VARCHAR(80) DEFAULT NULL AFTER payment_provider', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_order_id')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_order_id VARCHAR(120) DEFAULT NULL AFTER payment_method', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_transaction_id')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_transaction_id VARCHAR(160) DEFAULT NULL AFTER gateway_order_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_status')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_status VARCHAR(80) DEFAULT NULL AFTER gateway_transaction_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_token')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_token TEXT DEFAULT NULL AFTER gateway_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_redirect_url')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_redirect_url TEXT DEFAULT NULL AFTER gateway_token', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_payload')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_payload LONGTEXT DEFAULT NULL AFTER gateway_redirect_url', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='gateway_paid_at')=0, 'ALTER TABLE billing_orders ADD COLUMN gateway_paid_at DATETIME DEFAULT NULL AFTER gateway_payload', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME='last_gateway_check_at')=0, 'ALTER TABLE billing_orders ADD COLUMN last_gateway_check_at DATETIME DEFAULT NULL AFTER gateway_paid_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND INDEX_NAME='idx_billing_gateway_order')=0, 'ALTER TABLE billing_orders ADD KEY idx_billing_gateway_order (gateway_order_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS payment_gateway_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(30) NOT NULL,
  billing_order_id BIGINT UNSIGNED DEFAULT NULL,
  gateway_order_id VARCHAR(120) DEFAULT NULL,
  transaction_id VARCHAR(160) DEFAULT NULL,
  transaction_status VARCHAR(80) DEFAULT NULL,
  event_hash CHAR(64) NOT NULL,
  signature_valid TINYINT(1) NOT NULL DEFAULT 0,
  processed TINYINT(1) NOT NULL DEFAULT 0,
  payload_json LONGTEXT DEFAULT NULL,
  process_message VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME DEFAULT NULL,
  UNIQUE KEY uq_gateway_event_hash (event_hash),
  KEY idx_gateway_event_order (gateway_order_id, created_at),
  KEY idx_gateway_event_billing (billing_order_id, created_at),
  CONSTRAINT fk_gateway_event_billing FOREIGN KEY (billing_order_id) REFERENCES billing_orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

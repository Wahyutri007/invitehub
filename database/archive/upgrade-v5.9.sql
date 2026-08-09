-- Adana Wedding Builder v5.9.0
-- Gunakan menu Super Admin -> Upgrade Sistem sebagai cara utama.
-- File ini hanya cadangan untuk recovery manual pada MariaDB/MySQL yang mendukung IF NOT EXISTS.

ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified_at DATETIME DEFAULT NULL AFTER email;
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verification_sent_at DATETIME DEFAULT NULL AFTER email_verified_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_changed_at DATETIME DEFAULT NULL AFTER password;

CREATE TABLE IF NOT EXISTS account_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  purpose VARCHAR(40) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  request_ip VARCHAR(64) DEFAULT NULL,
  user_agent VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_account_token_hash (token_hash),
  KEY idx_account_tokens_lookup (purpose, token_hash, expires_at, used_at),
  KEY idx_account_tokens_user (user_id, purpose, created_at),
  CONSTRAINT fk_account_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_settings (
  id TINYINT UNSIGNED PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  driver VARCHAR(20) NOT NULL DEFAULT 'smtp',
  local_log_only TINYINT(1) NOT NULL DEFAULT 1,
  from_email VARCHAR(190) DEFAULT NULL,
  from_name VARCHAR(160) DEFAULT NULL,
  reply_to VARCHAR(190) DEFAULT NULL,
  brand_name VARCHAR(160) DEFAULT 'Adana Wedding',
  product_name VARCHAR(160) DEFAULT 'Wedding Builder',
  smtp_host VARCHAR(190) DEFAULT NULL,
  smtp_port INT NOT NULL DEFAULT 587,
  smtp_secure VARCHAR(20) NOT NULL DEFAULT 'tls',
  smtp_user VARCHAR(190) DEFAULT NULL,
  smtp_pass_enc LONGTEXT DEFAULT NULL,
  smtp_auth TINYINT(1) NOT NULL DEFAULT 1,
  smtp_timeout INT NOT NULL DEFAULT 20,
  fallback_mail TINYINT(1) NOT NULL DEFAULT 1,
  verification_required TINYINT(1) NOT NULL DEFAULT 1,
  verification_ttl_hours INT NOT NULL DEFAULT 24,
  reset_ttl_minutes INT NOT NULL DEFAULT 30,
  updated_by INT DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_mail_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recipient_email VARCHAR(190) NOT NULL,
  recipient_name VARCHAR(160) DEFAULT NULL,
  subject VARCHAR(255) NOT NULL,
  template_key VARCHAR(80) NOT NULL DEFAULT 'general',
  driver VARCHAR(30) NOT NULL DEFAULT 'unknown',
  status VARCHAR(20) NOT NULL DEFAULT 'failed',
  error_message VARCHAR(1000) DEFAULT NULL,
  body_html LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME DEFAULT NULL,
  KEY idx_email_logs_status (status, created_at),
  KEY idx_email_logs_recipient (recipient_email, created_at),
  KEY idx_email_logs_template (template_key, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO mail_settings
(id,enabled,driver,local_log_only,from_email,from_name,reply_to,brand_name,product_name,smtp_host,smtp_port,smtp_secure,smtp_user,smtp_pass_enc,smtp_auth,smtp_timeout,fallback_mail,verification_required,verification_ttl_hours,reset_ttl_minutes)
VALUES
(1,0,'smtp',1,'noreply@example.com','Adana Wedding','noreply@example.com','Adana Wedding','Wedding Builder','localhost',587,'tls','',NULL,1,20,1,1,24,30);

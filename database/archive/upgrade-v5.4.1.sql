-- Optional emergency SQL only.
-- Normal upgrade must be executed from: Super Admin > Upgrade Sistem.
CREATE TABLE IF NOT EXISTS app_migrations (
  migration_key VARCHAR(120) PRIMARY KEY,
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_upgrade_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  app_version VARCHAR(40) NOT NULL,
  started_by INT DEFAULT NULL,
  status ENUM('running','success','failed') NOT NULL DEFAULT 'running',
  applied_count INT NOT NULL DEFAULT 0,
  skipped_count INT NOT NULL DEFAULT 0,
  failed_key VARCHAR(120) DEFAULT NULL,
  details_json LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME DEFAULT NULL,
  KEY idx_upgrade_status (status, created_at),
  KEY idx_upgrade_actor (started_by, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

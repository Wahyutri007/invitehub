-- Emergency manual fallback only.
-- Recommended path: Super Admin -> Upgrade Sistem -> Jalankan Upgrade.

ALTER TABLE packages
  ADD COLUMN allow_premium_assets TINYINT(1) NOT NULL DEFAULT 0 AFTER allow_custom_slug;

UPDATE packages SET allow_premium_assets=1 WHERE price>0 OR slug IN ('basic','premium');
UPDATE packages SET allow_premium_assets=0 WHERE slug='free';

ALTER TABLE weddings
  ADD COLUMN access_mode VARCHAR(24) NOT NULL DEFAULT 'public' AFTER allow_indexing,
  ADD COLUMN access_pin_hash VARCHAR(255) DEFAULT NULL AFTER access_mode;

UPDATE weddings SET allow_indexing=0 WHERE status<>'published' OR access_mode<>'public';

CREATE TABLE IF NOT EXISTS security_rate_limits (
  key_hash CHAR(64) PRIMARY KEY,
  scope VARCHAR(80) NOT NULL,
  hit_count INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  blocked_until DATETIME DEFAULT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_rate_scope_updated (scope, updated_at),
  KEY idx_rate_blocked (blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE activity_logs
  ADD COLUMN entity_type VARCHAR(80) DEFAULT NULL AFTER description,
  ADD COLUMN entity_id BIGINT DEFAULT NULL AFTER entity_type,
  ADD COLUMN user_agent VARCHAR(500) DEFAULT NULL AFTER ip_address,
  ADD COLUMN metadata_json LONGTEXT DEFAULT NULL AFTER user_agent,
  ADD KEY idx_activity_action (action, created_at),
  ADD KEY idx_activity_entity (entity_type, entity_id, created_at);

UPDATE wedding_events
SET map_url=NULL
WHERE map_url IS NOT NULL AND map_url<>'' AND LOWER(map_url) NOT REGEXP '^https?://';

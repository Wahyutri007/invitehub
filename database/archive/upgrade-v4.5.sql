ALTER TABLE packages ADD COLUMN IF NOT EXISTS max_storage_mb INT NOT NULL DEFAULT 25 AFTER max_gallery;
ALTER TABLE packages ADD COLUMN IF NOT EXISTS max_upload_mb INT NOT NULL DEFAULT 8 AFTER max_storage_mb;

CREATE TABLE IF NOT EXISTS media_assets (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  user_id INT NOT NULL,
  asset_type ENUM('image','audio') NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  relative_path VARCHAR(600) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size BIGINT NOT NULL DEFAULT 0,
  width INT DEFAULT NULL,
  height INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_media_wedding (wedding_id, asset_type),
  KEY idx_media_user (user_id),
  UNIQUE KEY unique_media_path (relative_path),
  CONSTRAINT fk_media_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
  CONSTRAINT fk_media_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE packages SET max_storage_mb=25,max_upload_mb=8 WHERE slug='free';
UPDATE packages SET max_storage_mb=200,max_upload_mb=12 WHERE slug='basic';
UPDATE packages SET max_storage_mb=1024,max_upload_mb=20 WHERE slug='premium';

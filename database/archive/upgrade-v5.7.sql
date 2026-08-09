ALTER TABLE weddings ADD COLUMN IF NOT EXISTS seo_title VARCHAR(180) DEFAULT NULL AFTER title;
ALTER TABLE weddings ADD COLUMN IF NOT EXISTS seo_description VARCHAR(320) DEFAULT NULL AFTER seo_title;
ALTER TABLE weddings ADD COLUMN IF NOT EXISTS social_image TEXT DEFAULT NULL AFTER cover_photo;
ALTER TABLE weddings ADD COLUMN IF NOT EXISTS share_message TEXT DEFAULT NULL AFTER social_image;
ALTER TABLE weddings ADD COLUMN IF NOT EXISTS allow_indexing TINYINT(1) NOT NULL DEFAULT 1 AFTER share_message;
ALTER TABLE weddings ADD COLUMN IF NOT EXISTS published_at DATETIME DEFAULT NULL AFTER status;

CREATE TABLE IF NOT EXISTS wedding_share_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  guest_id INT DEFAULT NULL,
  channel VARCHAR(30) NOT NULL DEFAULT 'copy',
  visitor_hash CHAR(64) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_share_wedding_created (wedding_id, created_at),
  KEY idx_share_wedding_channel (wedding_id, channel),
  CONSTRAINT fk_share_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
  CONSTRAINT fk_share_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

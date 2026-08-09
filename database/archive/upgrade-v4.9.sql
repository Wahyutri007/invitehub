-- Adana Wedding Builder v4.9.0
-- Template Library & Quick Start

CREATE TABLE IF NOT EXISTS wedding_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  theme_id INT DEFAULT NULL,
  created_by INT DEFAULT NULL,
  name VARCHAR(140) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  category VARCHAR(80) NOT NULL DEFAULT 'general',
  description TEXT DEFAULT NULL,
  preview_image TEXT DEFAULT NULL,
  primary_color VARCHAR(20) NOT NULL DEFAULT '#b68b2d',
  secondary_color VARCHAR(20) NOT NULL DEFAULT '#fff7e6',
  blocks_json LONGTEXT NOT NULL,
  is_premium TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_template_status_order (status, sort_order),
  CONSTRAINT fk_template_theme FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL,
  CONSTRAINT fk_template_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Template bawaan akan di-seed otomatis oleh aplikasi ketika Template Library dibuka.

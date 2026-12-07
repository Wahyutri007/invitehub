CREATE TABLE IF NOT EXISTS packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  price INT NOT NULL DEFAULT 0,
  discount_type ENUM('none','percent','fixed') NOT NULL DEFAULT 'none',
  discount_value INT NOT NULL DEFAULT 0,
  discount_label VARCHAR(80) DEFAULT NULL,
  discount_start_at DATETIME DEFAULT NULL,
  discount_end_at DATETIME DEFAULT NULL,
  duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days',
  duration_days INT NOT NULL DEFAULT 365,
  grace_days INT NOT NULL DEFAULT 30,
  description TEXT DEFAULT NULL,
  max_weddings INT NOT NULL DEFAULT 1,
  max_gallery INT NOT NULL DEFAULT 5,
  max_storage_mb INT NOT NULL DEFAULT 25,
  max_upload_mb INT NOT NULL DEFAULT 8,
  allow_music TINYINT(1) NOT NULL DEFAULT 0,
  allow_gift TINYINT(1) NOT NULL DEFAULT 0,
  allow_custom_slug TINYINT(1) NOT NULL DEFAULT 0,
  allow_premium_assets TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  package_id INT DEFAULT NULL,
  package_started_at DATETIME DEFAULT NULL,
  package_expires_at DATETIME DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  email_verified_at DATETIME DEFAULT NULL,
  email_verification_sent_at DATETIME DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  password_changed_at DATETIME DEFAULT NULL,
  role ENUM('super_admin','user') NOT NULL DEFAULT 'user',
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
  last_login_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  driver VARCHAR(20) NOT NULL DEFAULT 'log',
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
  fallback_mail TINYINT(1) NOT NULL DEFAULT 0,
  verification_required TINYINT(1) NOT NULL DEFAULT 0,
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

CREATE TABLE IF NOT EXISTS themes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT DEFAULT NULL,
  preview_image TEXT DEFAULT NULL,
  primary_color VARCHAR(20) DEFAULT '#b68b2d',
  secondary_color VARCHAR(20) DEFAULT '#fff7e6',
  is_premium TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS weddings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  theme_id INT DEFAULT NULL,
  selected_template_id INT DEFAULT NULL,
  design_primary_color VARCHAR(20) DEFAULT NULL,
  design_secondary_color VARCHAR(20) DEFAULT NULL,
  title VARCHAR(180) NOT NULL,
  seo_title VARCHAR(180) DEFAULT NULL,
  seo_description VARCHAR(320) DEFAULT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  groom_name VARCHAR(160) NOT NULL,
  groom_nickname VARCHAR(80) DEFAULT NULL,
  groom_parent VARCHAR(220) DEFAULT NULL,
  bride_name VARCHAR(160) NOT NULL,
  bride_nickname VARCHAR(80) DEFAULT NULL,
  bride_parent VARCHAR(220) DEFAULT NULL,
  quote TEXT DEFAULT NULL,
  cover_photo TEXT DEFAULT NULL,
  social_image TEXT DEFAULT NULL,
  share_message TEXT DEFAULT NULL,
  allow_indexing TINYINT(1) NOT NULL DEFAULT 0,
  access_mode VARCHAR(24) NOT NULL DEFAULT 'public',
  access_pin_hash VARCHAR(255) DEFAULT NULL,
  music_url TEXT DEFAULT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME DEFAULT NULL,
  visitor_count INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_weddings_selected_template (selected_template_id),
  CONSTRAINT fk_weddings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_weddings_theme FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS wedding_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  section_key VARCHAR(60) NOT NULL,
  section_label VARCHAR(120) NOT NULL,
  custom_title VARCHAR(160) DEFAULT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  settings_json LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_wedding_section (wedding_id, section_key),
  CONSTRAINT fk_sections_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS wedding_blocks (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  block_uid VARCHAR(80) NOT NULL,
  block_type VARCHAR(60) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  content_json LONGTEXT DEFAULT NULL,
  style_json LONGTEXT DEFAULT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_wedding_block_uid (wedding_id, block_uid),
  KEY idx_wedding_blocks_order (wedding_id, position),
  CONSTRAINT fk_visual_blocks_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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

CREATE TABLE IF NOT EXISTS wedding_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  event_type ENUM('akad','resepsi','lainnya') NOT NULL DEFAULT 'akad',
  title VARCHAR(120) NOT NULL,
  event_date DATE NOT NULL,
  event_time VARCHAR(60) NOT NULL,
  venue VARCHAR(180) NOT NULL,
  address TEXT DEFAULT NULL,
  map_url TEXT DEFAULT NULL,
  UNIQUE KEY unique_event_type (wedding_id, event_type),
  CONSTRAINT fk_events_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wedding_galleries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  image_url TEXT NOT NULL,
  caption VARCHAR(180) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_gallery_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wedding_gifts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  gift_type VARCHAR(24) NOT NULL DEFAULT 'bank',
  bank_name VARCHAR(80) NOT NULL,
  account_number VARCHAR(80) NOT NULL,
  account_name VARCHAR(120) NOT NULL,
  instructions TEXT DEFAULT NULL,
  qr_image TEXT DEFAULT NULL,
  delivery_address TEXT DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_gifts_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS wedding_guests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  guest_name VARCHAR(160) NOT NULL,
  guest_phone VARCHAR(40) DEFAULT NULL,
  guest_email VARCHAR(160) DEFAULT NULL,
  guest_group VARCHAR(80) DEFAULT NULL,
  max_pax INT NOT NULL DEFAULT 2,
  notes TEXT DEFAULT NULL,
  personal_slug VARCHAR(180) NOT NULL,
  is_invited TINYINT(1) NOT NULL DEFAULT 1,
  sent_at DATETIME DEFAULT NULL,
  first_viewed_at DATETIME DEFAULT NULL,
  last_viewed_at DATETIME DEFAULT NULL,
  visit_count INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_guest_link (wedding_id, personal_slug),
  KEY idx_guest_group (wedding_id, guest_group),
  KEY idx_guest_tracking (wedding_id, first_viewed_at, sent_at),
  CONSTRAINT fk_guests_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gift_confirmations (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  guest_id INT DEFAULT NULL,
  wedding_gift_id INT DEFAULT NULL,
  guest_name VARCHAR(160) NOT NULL,
  confirmation_type VARCHAR(24) NOT NULL DEFAULT 'transfer',
  amount DECIMAL(14,2) DEFAULT NULL,
  sender_name VARCHAR(160) DEFAULT NULL,
  sender_account VARCHAR(100) DEFAULT NULL,
  delivery_service VARCHAR(100) DEFAULT NULL,
  gift_description TEXT DEFAULT NULL,
  proof_url TEXT DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  ip_address VARCHAR(60) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_gift_confirmations_wedding (wedding_id, created_at),
  KEY idx_gift_confirmations_status (wedding_id, status),
  CONSTRAINT fk_gift_confirmation_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
  CONSTRAINT fk_gift_confirmation_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL,
  CONSTRAINT fk_gift_confirmation_target FOREIGN KEY (wedding_gift_id) REFERENCES wedding_gifts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS wedding_rsvps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  guest_id INT DEFAULT NULL,
  guest_name VARCHAR(160) NOT NULL,
  attendance ENUM('hadir','tidak_hadir','ragu') NOT NULL DEFAULT 'hadir',
  pax INT NOT NULL DEFAULT 1,
  message TEXT DEFAULT NULL,
  ip_address VARCHAR(60) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_rsvp_guest_latest (wedding_id, guest_id, updated_at),
  CONSTRAINT fk_rsvp_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
  CONSTRAINT fk_rsvp_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wedding_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wedding_id INT NOT NULL,
  guest_id INT DEFAULT NULL,
  guest_name VARCHAR(160) NOT NULL,
  comment TEXT NOT NULL,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS payment_settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  bank_name VARCHAR(120) DEFAULT NULL,
  account_number VARCHAR(120) DEFAULT NULL,
  account_name VARCHAR(160) DEFAULT NULL,
  ewallet_name VARCHAR(120) DEFAULT NULL,
  ewallet_number VARCHAR(120) DEFAULT NULL,
  payment_instructions TEXT DEFAULT NULL,
  order_expiry_hours INT NOT NULL DEFAULT 24,
  payment_mode VARCHAR(20) NOT NULL DEFAULT 'manual',
  midtrans_enabled TINYINT(1) NOT NULL DEFAULT 0,
  midtrans_environment VARCHAR(20) NOT NULL DEFAULT 'sandbox',
  midtrans_merchant_id VARCHAR(120) DEFAULT NULL,
  midtrans_client_key VARCHAR(255) DEFAULT NULL,
  midtrans_server_key_enc TEXT DEFAULT NULL,
  midtrans_last_test_at DATETIME DEFAULT NULL,
  midtrans_last_test_status VARCHAR(30) DEFAULT NULL,
  midtrans_last_test_message VARCHAR(500) DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(50) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  package_id INT NOT NULL,
  package_name VARCHAR(120) NOT NULL,
  duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days',
  duration_days INT NOT NULL DEFAULT 365,
  grace_days INT NOT NULL DEFAULT 0,
  target_wedding_id INT DEFAULT NULL,
  target_wedding_date DATE DEFAULT NULL,
  subscription_expires_at DATETIME DEFAULT NULL,
  normal_price INT NOT NULL DEFAULT 0,
  discount_amount INT NOT NULL DEFAULT 0,
  total_amount INT NOT NULL DEFAULT 0,
  status ENUM('pending_payment','waiting_verification','paid','rejected','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  payment_provider VARCHAR(30) NOT NULL DEFAULT 'manual',
  payment_method VARCHAR(80) DEFAULT NULL,
  gateway_order_id VARCHAR(120) DEFAULT NULL,
  gateway_transaction_id VARCHAR(160) DEFAULT NULL,
  gateway_status VARCHAR(80) DEFAULT NULL,
  gateway_token TEXT DEFAULT NULL,
  gateway_redirect_url TEXT DEFAULT NULL,
  gateway_payload LONGTEXT DEFAULT NULL,
  gateway_paid_at DATETIME DEFAULT NULL,
  last_gateway_check_at DATETIME DEFAULT NULL,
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
  KEY idx_billing_gateway_order (gateway_order_id),
  CONSTRAINT fk_billing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_billing_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_billing_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO payment_settings (id, payment_instructions, order_expiry_hours)
VALUES (1, 'Transfer sesuai total invoice, lalu upload bukti pembayaran. Admin akan melakukan verifikasi.', 24);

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

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  action VARCHAR(160) NOT NULL,
  description TEXT DEFAULT NULL,
  entity_type VARCHAR(80) DEFAULT NULL,
  entity_id BIGINT DEFAULT NULL,
  ip_address VARCHAR(60) DEFAULT NULL,
  user_agent VARCHAR(500) DEFAULT NULL,
  metadata_json LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_activity_action (action, created_at),
  KEY idx_activity_entity (entity_type, entity_id, created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO packages (name, slug, price, duration_type, duration_days, grace_days, description, max_weddings, max_gallery, max_storage_mb, max_upload_mb, allow_music, allow_gift, allow_custom_slug, allow_premium_assets, status, sort_order)
VALUES
('Free', 'free', 0, 'lifetime', 0, 0, 'Cocok untuk mencoba fitur dasar undangan digital.', 1, 5, 25, 8, 0, 0, 0, 0, 'active', 1),
('Basic', 'basic', 49000, 'wedding_date', 0, 30, 'Aktif sampai tanggal pernikahan ditambah masa tenggang 30 hari.', 3, 20, 200, 12, 1, 1, 1, 1, 'active', 2),
('Premium', 'premium', 99000, 'fixed_days', 365, 0, 'Paket profesional dengan masa aktif satu tahun.', -1, 80, 1024, 20, 1, 1, 1, 1, 'active', 3)
ON DUPLICATE KEY UPDATE name = VALUES(name), price = VALUES(price), duration_type = VALUES(duration_type), duration_days = VALUES(duration_days), grace_days = VALUES(grace_days), description = VALUES(description), max_weddings = VALUES(max_weddings), max_gallery = VALUES(max_gallery), max_storage_mb = VALUES(max_storage_mb), max_upload_mb = VALUES(max_upload_mb), allow_music = VALUES(allow_music), allow_gift = VALUES(allow_gift), allow_custom_slug = VALUES(allow_custom_slug), allow_premium_assets = VALUES(allow_premium_assets), status = VALUES(status), sort_order = VALUES(sort_order);

INSERT INTO themes (name, slug, description, primary_color, secondary_color, is_premium, status)
VALUES
('Classic Gold', 'classic-gold', 'Tema elegan bernuansa gold, cream, dan putih.', '#b68b2d', '#fff7e6', 0, 'active'),
('Romantic Rose', 'romantic-rose', 'Tema romantis dengan nuansa rose, soft pink, dan floral.', '#c45a7c', '#fff0f5', 0, 'active'),
('Emerald Garden', 'emerald-garden', 'Tema hijau elegan seperti garden wedding.', '#1f7a5c', '#edf9f3', 1, 'active'),
('Midnight Luxury', 'midnight-luxury', 'Tema gelap premium untuk undangan yang mewah.', '#d6b469', '#10131d', 1, 'active'),
('Minimal White', 'minimal-white', 'Tema bersih, simpel, modern, dan mudah dibaca.', '#222222', '#ffffff', 0, 'active')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), primary_color = VALUES(primary_color), secondary_color = VALUES(secondary_color), is_premium = VALUES(is_premium), status = VALUES(status);



CREATE TABLE IF NOT EXISTS wedding_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  theme_id INT DEFAULT NULL,
  created_by INT DEFAULT NULL,
  name VARCHAR(140) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  category VARCHAR(80) NOT NULL DEFAULT 'general',
  event_type VARCHAR(60) NOT NULL DEFAULT 'wedding',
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
  KEY idx_template_event_status (event_type, status, sort_order),
  CONSTRAINT fk_template_theme FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL,
  CONSTRAINT fk_template_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL,
  setting_value LONGTEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_site_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_settings (setting_key, setting_value) VALUES
('landing_syari_enabled','1'),
('landing_syari_eyebrow','Undangan yang Menjaga Adab'),
('landing_syari_title','Buat undangan pernikahan yang syar’i, santun, dan penuh keberkahan.'),
('landing_syari_description','Sampaikan kabar bahagia dengan bahasa yang baik, tidak berlebihan, serta tetap menghormati privasi keluarga dan tamu. Platform ini membantu Anda membuat undangan yang elegan tanpa meninggalkan nilai-nilai yang ingin dijaga.'),
('landing_syari_note','Catatan: fitur dan contoh redaksi di platform ini merupakan alat bantu desain, bukan fatwa atau pengganti konsultasi dengan ustaz maupun ahli agama yang Anda percaya.'),
('landing_syari_cta','Mulai Buat Undangan Syar’i')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

-- v5.1.0 Internal Ads & Promotion Manager
CREATE TABLE IF NOT EXISTS landing_ads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  placement VARCHAR(40) NOT NULL DEFAULT 'after_hero',
  badge VARCHAR(100) DEFAULT NULL,
  title VARCHAR(220) NOT NULL,
  description TEXT DEFAULT NULL,
  button_text VARCHAR(100) DEFAULT NULL,
  target_url TEXT DEFAULT NULL,
  image_url TEXT DEFAULT NULL,
  background_color VARCHAR(20) NOT NULL DEFAULT '#2b1b12',
  text_color VARCHAR(20) NOT NULL DEFAULT '#ffffff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_dismissible TINYINT(1) NOT NULL DEFAULT 0,
  start_at DATETIME DEFAULT NULL,
  end_at DATETIME DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_landing_ads_active (is_active, placement, sort_order),
  KEY idx_landing_ads_period (start_at, end_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v5.5.0 Notification Center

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

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'general',
  title VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  action_url VARCHAR(500) DEFAULT NULL,
  reference_type VARCHAR(60) DEFAULT NULL,
  reference_id BIGINT DEFAULT NULL,
  dedupe_key VARCHAR(190) DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notifications_user (user_id, is_read, created_at),
  KEY idx_notifications_reference (reference_type, reference_id),
  UNIQUE KEY uq_notifications_dedupe (user_id, dedupe_key),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v5.9.0 default mail settings (localhost-safe)
INSERT INTO mail_settings
(id,enabled,driver,local_log_only,from_email,from_name,reply_to,brand_name,product_name,smtp_host,smtp_port,smtp_secure,smtp_user,smtp_pass_enc,smtp_auth,smtp_timeout,fallback_mail,verification_required,verification_ttl_hours,reset_ttl_minutes)
VALUES
(1,0,'log',1,'noreply@example.com','Adana Wedding','noreply@example.com','Adana Wedding','Wedding Builder','',587,'tls','',NULL,1,20,0,0,24,30)
ON DUPLICATE KEY UPDATE id=VALUES(id);

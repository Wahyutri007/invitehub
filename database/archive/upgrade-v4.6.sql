-- Adana Wedding Builder v4.6.0 — Guest & RSVP Pro
-- Aman dijalankan satu kali pada database lama. Jika kolom sudah ada, gunakan upgrade otomatis dari aplikasi.

ALTER TABLE wedding_guests
  ADD COLUMN guest_email VARCHAR(160) DEFAULT NULL AFTER guest_phone,
  ADD COLUMN max_pax INT NOT NULL DEFAULT 2 AFTER guest_group,
  ADD COLUMN notes TEXT DEFAULT NULL AFTER max_pax,
  ADD COLUMN sent_at DATETIME DEFAULT NULL AFTER is_invited,
  ADD COLUMN first_viewed_at DATETIME DEFAULT NULL AFTER sent_at,
  ADD COLUMN last_viewed_at DATETIME DEFAULT NULL AFTER first_viewed_at,
  ADD COLUMN visit_count INT NOT NULL DEFAULT 0 AFTER last_viewed_at,
  ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE wedding_rsvps
  ADD COLUMN ip_address VARCHAR(60) DEFAULT NULL AFTER message,
  ADD COLUMN user_agent VARCHAR(255) DEFAULT NULL AFTER ip_address,
  ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;


ALTER TABLE wedding_guests
  ADD INDEX idx_guest_group (wedding_id, guest_group),
  ADD INDEX idx_guest_tracking (wedding_id, first_viewed_at, sent_at);

ALTER TABLE wedding_rsvps
  ADD INDEX idx_rsvp_guest_latest (wedding_id, guest_id, updated_at);

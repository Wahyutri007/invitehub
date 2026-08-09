-- Adana Wedding Builder v4.8.0 — Syar'i Landing & Content Guidance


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

-- =====================================================================
-- 05: ครัวเรือน/บ้าน, เหตุการณ์ประชากร (เกิด-ตาย-ย้าย), อีเมลแจ้งเตือน,
--     AI (Gemini), เชื่อมต่อทะเบียนราษฎร
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS households (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  house_code VARCHAR(15) NOT NULL UNIQUE,
  village_id INT UNSIGNED NOT NULL,
  subvillage_id INT UNSIGNED NOT NULL,
  house_no VARCHAR(30) NOT NULL,
  house_type VARCHAR(80) NOT NULL DEFAULT 'บ้านไม้ยกพื้น',
  house_condition ENUM('มั่นคงแข็งแรง','ชำรุดบางส่วน','ทรุดโทรม/ต้องซ่อมด่วน') NOT NULL DEFAULT 'มั่นคงแข็งแรง',
  ownership VARCHAR(80) NOT NULL DEFAULT 'ของตนเอง (ไม่มีเอกสารสิทธิ์)',
  has_toilet TINYINT(1) NOT NULL DEFAULT 1,
  latitude DECIMAL(9,5) NOT NULL,
  longitude DECIMAL(9,5) NOT NULL,
  note VARCHAR(500) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_house (subvillage_id, house_no),
  KEY idx_hh_village (village_id),
  CONSTRAINT fk_hh_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_hh_subvillage FOREIGN KEY (subvillage_id) REFERENCES subvillages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS household_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  household_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  caption VARCHAR(200) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_hp_household (household_id),
  CONSTRAINT fk_hp_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE sample_residents
  ADD COLUMN household_id INT UNSIGNED NULL AFTER subvillage_id,
  ADD COLUMN relation_to_head VARCHAR(40) NOT NULL DEFAULT 'หัวหน้าครัวเรือน' AFTER household_id,
  ADD COLUMN is_sample TINYINT(1) NOT NULL DEFAULT 0 AFTER relation_to_head,
  ADD COLUMN resident_status ENUM('active','deceased','moved_out') NOT NULL DEFAULT 'active' AFTER is_sample,
  ADD COLUMN registry_status VARCHAR(40) NULL,
  ADD COLUMN registry_checked_at DATETIME NULL,
  ADD KEY idx_res_household (household_id),
  ADD KEY idx_res_status (resident_status),
  ADD CONSTRAINT fk_res_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS population_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  village_id INT UNSIGNED NOT NULL,
  household_id INT UNSIGNED NULL,
  resident_id INT UNSIGNED NULL,
  event_type ENUM('birth','death','move_in','move_out') NOT NULL,
  event_date DATE NOT NULL,
  gender ENUM('ชาย','หญิง') NOT NULL,
  age_at_event TINYINT UNSIGNED NOT NULL DEFAULT 0,
  detail VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pe_type_date (event_type, event_date),
  KEY idx_pe_village (village_id),
  CONSTRAINT fk_pe_village FOREIGN KEY (village_id) REFERENCES villages(id),
  CONSTRAINT fk_pe_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE SET NULL,
  CONSTRAINT fk_pe_resident FOREIGN KEY (resident_id) REFERENCES sample_residents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event VARCHAR(40) NOT NULL,
  recipients TEXT NULL,
  subject VARCHAR(255) NOT NULL,
  status ENUM('sent','failed','skipped') NOT NULL,
  error TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_nl_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_summaries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(40) NOT NULL,
  scope_moo TINYINT UNSIGNED NULL,
  model VARCHAR(80) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ai_scope (scope, scope_moo, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registry_checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  mode VARCHAR(20) NOT NULL,
  status VARCHAR(40) NOT NULL,
  result_json TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rc_resident (resident_id),
  CONSTRAINT fk_rc_resident FOREIGN KEY (resident_id) REFERENCES sample_residents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
  ADD COLUMN email VARCHAR(150) NULL AFTER full_name,
  ADD COLUMN notify_email TINYINT(1) NOT NULL DEFAULT 0 AFTER email;

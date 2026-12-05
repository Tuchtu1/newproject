-- =====================================================================
-- 07 ติดตามผล + คุณภาพข้อมูล + งานภาคสนาม + กฎเตือนภัย + ค่าเป้าหมาย
--   รัน: mysql -uroot sbpac_phubodin_db < database/07_monitoring.sql
--   แล้ว: php spark db:seed MonitoringSeeder  (สร้างประวัติรอบสำรวจย้อนหลังแบบสังเคราะห์)
-- =====================================================================
SET NAMES utf8mb4;

-- รอบสำรวจ (เช่น ปีละครั้ง) -------------------------------------------
CREATE TABLE IF NOT EXISTS survey_rounds (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(20)  NOT NULL UNIQUE,          -- เช่น 2569/1
  title       VARCHAR(120) NOT NULL,
  start_date  DATE         NOT NULL,
  end_date    DATE         NULL,
  is_current  TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ประวัติคะแนนเปราะบาง (ไม่เขียนทับ) ------------------------------------
CREATE TABLE IF NOT EXISTS resident_score_history (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id  INT UNSIGNED NOT NULL,
  round_id     INT UNSIGNED NULL,
  score        TINYINT UNSIGNED NOT NULL,
  tier         ENUM('red','yellow','green') NOT NULL,
  source       VARCHAR(20) NOT NULL DEFAULT 'update',  -- create | update | import | offline | seed
  recorded_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by   INT UNSIGNED NULL,
  KEY ix_res (resident_id, recorded_at),
  KEY ix_round (round_id, tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ประวัติการแก้ไขรายช่อง ---------------------------------------------------
CREATE TABLE IF NOT EXISTS resident_changes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  field       VARCHAR(40)  NOT NULL,
  old_value   TEXT NULL,
  new_value   TEXT NULL,
  changed_by  INT UNSIGNED NULL,
  changed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_res (resident_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ความยินยอม PDPA + วันที่สำรวจล่าสุด ---------------------------------------
ALTER TABLE sample_residents
  ADD COLUMN IF NOT EXISTS consent_status ENUM('given','pending','refused','withdrawn') NOT NULL DEFAULT 'pending' AFTER workflow_status,
  ADD COLUMN IF NOT EXISTS consent_date   DATE NULL AFTER consent_status,
  ADD COLUMN IF NOT EXISTS consent_method VARCHAR(60) NULL AFTER consent_date,
  ADD COLUMN IF NOT EXISTS consent_by     INT UNSIGNED NULL AFTER consent_method,
  ADD COLUMN IF NOT EXISTS last_surveyed_at DATETIME NULL AFTER consent_by;

-- งานภาคสนาม (มอบหมายครัวเรือนให้เจ้าหน้าที่) -------------------------------
CREATE TABLE IF NOT EXISTS field_assignments (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  household_id INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  round_id     INT UNSIGNED NULL,
  due_date     DATE NULL,
  status       ENUM('assigned','done','skipped') NOT NULL DEFAULT 'assigned',
  note         VARCHAR(255) NULL,
  assigned_by  INT UNSIGNED NULL,
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  done_at      DATETIME NULL,
  KEY ix_user (user_id, status),
  KEY ix_hh (household_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- กฎเตือนภัยที่ผู้ดูแลตั้งเอง -------------------------------------------------
CREATE TABLE IF NOT EXISTS alert_rules (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  conditions  TEXT NOT NULL,                 -- JSON: รายการเงื่อนไข (AND)
  severity    ENUM('high','medium','low') NOT NULL DEFAULT 'medium',
  enabled     TINYINT(1) NOT NULL DEFAULT 1,
  notify      TINYINT(1) NOT NULL DEFAULT 0,
  last_count  INT NULL,
  last_notified_at DATETIME NULL,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ค่าเป้าหมาย / ค่าอ้างอิง ของตัวชี้วัด (แก้ไขได้ในหน้าตั้งค่า) --------------------
CREATE TABLE IF NOT EXISTS indicator_targets (
  ind_key     VARCHAR(30) PRIMARY KEY,
  label       VARCHAR(120) NOT NULL,
  direction   ENUM('up','down') NOT NULL DEFAULT 'up',   -- up = ยิ่งมากยิ่งดี
  target      DECIMAL(6,2) NULL,
  benchmark   DECIMAL(6,2) NULL,
  bench_label VARCHAR(120) NULL,
  updated_at  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO indicator_targets (ind_key, label, direction, target, benchmark, bench_label) VALUES
 ('red',     'สัดส่วนกลุ่มวิกฤต (แดง)',                 'down', 10, NULL, NULL),
 ('power',   'เข้าถึงไฟฟ้า',                            'up',   90, NULL, NULL),
 ('water',   'เข้าถึงน้ำสะอาด',                          'up',   90, NULL, NULL),
 ('road',    'ถนนสัญจรได้ฤดูฝน',                        'up',   80, NULL, NULL),
 ('health',  'มีสิทธิการรักษาพยาบาล',                    'up',   95, NULL, NULL),
 ('income',  'ผู้ใหญ่รายได้ผ่านเกณฑ์ จปฐ.',               'up',   70, NULL, NULL),
 ('school',  'เด็ก 6–14 ปี อยู่ในระบบการศึกษา',           'up',   95, NULL, NULL),
 ('consent', 'มีบันทึกความยินยอม PDPA',                  'up',  100, NULL, NULL),
 ('coverage','ครัวเรือนสำรวจแล้วในรอบปัจจุบัน',            'up',  100, NULL, NULL);

-- ดัชนีสำหรับตรวจข้อมูลซ้ำ / คุณภาพข้อมูล
ALTER TABLE sample_residents
  ADD INDEX IF NOT EXISTS ix_dup_name (village_id, first_name, last_name),
  ADD INDEX IF NOT EXISTS ix_masked_cid (masked_cid);

USE `sbpac_phubodin_db`;

-- ตั้งค่าระบบ (ชื่อเว็บ โลโก้ พระฉายาลักษณ์) แก้ไขได้จากหน้า /settings
CREATE TABLE IF NOT EXISTS `app_settings` (
  `setting_key` VARCHAR(60) NOT NULL PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- แกลเลอรีกิจกรรม (Upgrade ด้านที่ 5)
CREATE TABLE IF NOT EXISTS `gallery_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `event_date` DATE NULL,
  `village_id` INT UNSIGNED NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'กิจกรรมพัฒนา',
  `image_path` VARCHAR(255) NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_gallery_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- บันทึกการติดตามช่วยเหลือรายบุคคล (Case Management)
CREATE TABLE IF NOT EXISTS `assistance_actions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `resident_id` INT UNSIGNED NOT NULL,
  `action_date` DATE NOT NULL,
  `agency` VARCHAR(150) NOT NULL,
  `action_type` VARCHAR(120) NOT NULL,
  `detail` TEXT NULL,
  `status` ENUM('วางแผน', 'กำลังดำเนินการ', 'ช่วยเหลือแล้ว') NOT NULL DEFAULT 'วางแผน',
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_assist_res` (`resident_id`, `status`),
  CONSTRAINT `fk_assist_res` FOREIGN KEY (`resident_id`) REFERENCES `sample_residents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

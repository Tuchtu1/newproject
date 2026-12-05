-- ============================================================
-- 06 การศึกษาในพื้นที่ : สถานศึกษา + สถานะการศึกษารายบุคคล
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS schools (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_code    VARCHAR(20) NOT NULL UNIQUE,
    school_name    VARCHAR(200) NOT NULL,
    school_type    ENUM('ศูนย์พัฒนาเด็กเล็ก','โรงเรียนประถมศึกษา','โรงเรียนขยายโอกาส','โรงเรียนมัธยมศึกษา','ศศช.','กศน.ตำบล','อาชีวศึกษา') NOT NULL,
    affiliation    VARCHAR(100) NOT NULL,
    levels         VARCHAR(100) NOT NULL,
    min_age        TINYINT UNSIGNED NOT NULL DEFAULT 6,
    max_age        TINYINT UNSIGNED NOT NULL DEFAULT 14,
    village_id     INT UNSIGNED NULL,
    in_area        TINYINT(1) NOT NULL DEFAULT 1,
    latitude       DECIMAL(9,5) NOT NULL,
    longitude      DECIMAL(9,5) NOT NULL,
    teachers       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    capacity       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    has_lunch      TINYINT(1) NOT NULL DEFAULT 1,
    has_dorm       TINYINT(1) NOT NULL DEFAULT 0,
    has_internet   TINYINT(1) NOT NULL DEFAULT 0,
    has_transport  TINYINT(1) NOT NULL DEFAULT 0,
    note           VARCHAR(255) NULL,
    updated_at     DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_school_village FOREIGN KEY (village_id) REFERENCES villages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE sample_residents
    ADD COLUMN IF NOT EXISTS school_status ENUM('ยังไม่ถึงวัยเรียน','กำลังเรียน','ออกกลางคัน','ไม่เคยเข้าเรียน','จบการศึกษา/ไม่ได้เรียนต่อ') NULL AFTER thai_literacy,
    ADD COLUMN IF NOT EXISTS school_id INT UNSIGNED NULL AFTER school_status,
    ADD COLUMN IF NOT EXISTS grade_level VARCHAR(30) NULL AFTER school_id,
    ADD COLUMN IF NOT EXISTS travel_mode VARCHAR(50) NULL AFTER grade_level,
    ADD COLUMN IF NOT EXISTS travel_minutes SMALLINT UNSIGNED NULL AFTER travel_mode,
    ADD COLUMN IF NOT EXISTS dropout_reason VARCHAR(100) NULL AFTER travel_minutes,
    ADD COLUMN IF NOT EXISTS edu_support VARCHAR(150) NULL AFTER dropout_reason,
    ADD INDEX IF NOT EXISTS idx_school_status (school_status),
    ADD CONSTRAINT fk_resident_school FOREIGN KEY IF NOT EXISTS (school_id) REFERENCES schools(id) ON DELETE SET NULL;

-- ปรับแก้ครั้งที่ 1 (ธ.ค. 2569)
--  * ประเภทบ้าน/อาคาร: บ้าน / วัด / โรงเรียน / บ้านพักครู / สถานีอนามัย / อื่น ๆ / บ้านที่ไม่มีบ้านเลขที่
--  * อาชีพ: หนึ่งคนมีได้หลายอาชีพ (อาชีพหลักยังอยู่ที่ sample_residents.occupation)
--  * การเข้าร่วมโครงการ: นารวม กาแฟ ปลูกผัก เสาวรส น้ำเพื่อบริโภค น้ำเพื่อการเกษตร ไฟฟ้าโซล่าเซลล์ ยุววิจัย
-- MySQL 8 ไม่มี ADD COLUMN IF NOT EXISTS — ตรวจ information_schema ก่อนรันซ้ำ

ALTER TABLE households
    ADD COLUMN building_type VARCHAR(40) NOT NULL DEFAULT 'บ้าน' AFTER house_type;

CREATE TABLE IF NOT EXISTS resident_occupations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resident_id INT UNSIGNED NOT NULL,
    occupation  VARCHAR(120) NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ux_res_occ (resident_id, occupation),
    KEY ix_occ (occupation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_participants (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_key  VARCHAR(20) NOT NULL,
    resident_id  INT UNSIGNED NOT NULL,
    rai_total    DECIMAL(8,2) NULL,
    rai_mou      DECIMAL(8,2) NULL,
    rai_common   DECIMAL(8,2) NULL,
    rai_other    DECIMAL(8,2) NULL,
    crops        VARCHAR(255) NULL,
    yield_qty    DECIMAL(12,2) NULL,
    yield_unit   VARCHAR(30) NULL,
    income_year  DECIMAL(12,2) NULL,
    school_name  VARCHAR(200) NULL,
    note         VARCHAR(500) NULL,
    created_by   INT UNSIGNED NULL,
    updated_by   INT UNSIGNED NULL,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY ux_proj_res (project_key, resident_id),
    KEY ix_res (resident_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- อาชีพหลักเดิมของแต่ละคน = รายการแรกในตารางอาชีพ
INSERT IGNORE INTO resident_occupations (resident_id, occupation)
SELECT id, occupation FROM sample_residents WHERE occupation IS NOT NULL AND occupation <> '';

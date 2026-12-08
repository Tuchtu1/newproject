-- ประวัติการแก้ไข (ใครแก้อะไร เมื่อไร) + คืนค่าได้ — ธ.ค. 2569
-- area: settings (ref = setting_key) | occupation (ref = resident id)
CREATE TABLE IF NOT EXISTS change_log (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NULL,
    area          VARCHAR(30)  NOT NULL,
    ref           VARCHAR(80)  NOT NULL,
    label         VARCHAR(190) NULL,
    old_value     MEDIUMTEXT   NULL,
    new_value     MEDIUMTEXT   NULL,
    restored_from BIGINT UNSIGNED NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_area_ref (area, ref),
    KEY ix_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

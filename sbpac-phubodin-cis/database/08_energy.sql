-- 08: พลังงานและการเข้าถึงไฟฟ้า (ครัวเรือน + รายกลุ่มบ้าน)
-- พื้นที่ไม่มีระบบไฟฟ้า กฟภ. ใช้โซลาร์เซลล์ครัวเรือน/ไมโครกริดชุมชนเป็นหลัก
CREATE TABLE IF NOT EXISTS household_energy (
    household_id    INT UNSIGNED NOT NULL PRIMARY KEY,
    power_source    VARCHAR(20)  NOT NULL DEFAULT 'none',      -- solar_home | microgrid | none
    system_status   VARCHAR(20)  NOT NULL DEFAULT 'none',      -- working | partial | broken | none
    hours_per_day   TINYINT UNSIGNED NULL,                     -- ชั่วโมงที่มีไฟใช้ได้ต่อวัน
    panel_watt      SMALLINT UNSIGNED NULL,
    battery_status  VARCHAR(20)  NULL,                         -- good | weak | dead | none
    installed_year  SMALLINT UNSIGNED NULL,                    -- พ.ศ.
    funded_by       VARCHAR(80)  NULL,
    uses            VARCHAR(120) NULL,                         -- คั่นด้วยจุลภาค: light,phone,radio,...
    backup          VARCHAR(60)  NULL,
    note            VARCHAR(300) NULL,
    is_synthetic    TINYINT(1)   NOT NULL DEFAULT 0,           -- 1 = ข้อมูลตัวอย่างจาก EnergySeeder
    updated_by      INT UNSIGNED NULL,
    updated_at      DATETIME     NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_src (power_source, system_status),
    CONSTRAINT fk_he_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subvillage_energy (
    subvillage_id         INT UNSIGNED NOT NULL PRIMARY KEY,
    grid_status           VARCHAR(20)  NOT NULL DEFAULT 'none', -- none | planned | partial | full
    grid_distance_km      DECIMAL(6,1) NULL,                    -- ระยะถึงแนวสายส่ง กฟภ. ที่ใกล้ที่สุด
    microgrid_kw          DECIMAL(7,1) NULL,
    microgrid_status      VARCHAR(20)  NULL,                    -- working | partial | broken | none
    constraint_note       VARCHAR(500) NULL,
    is_synthetic          TINYINT(1)   NOT NULL DEFAULT 0,
    updated_by            INT UNSIGNED NULL,
    updated_at            DATETIME     NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_se_subvillage FOREIGN KEY (subvillage_id) REFERENCES subvillages (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

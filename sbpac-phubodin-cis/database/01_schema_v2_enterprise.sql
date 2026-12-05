CREATE DATABASE IF NOT EXISTS `sbpac_phubodin_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sbpac_phubodin_db`;

-- 1. ตารางหมู่บ้านหลัก (3 หมู่บ้านตามไฟล์ Word ต้นฉบับ)
CREATE TABLE `villages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `moo_no` TINYINT UNSIGNED NOT NULL UNIQUE,
  `village_name_th` VARCHAR(150) NOT NULL,
  `village_name_en` VARCHAR(150) NOT NULL,
  `district` VARCHAR(100) NOT NULL DEFAULT 'สังขละบุรี',
  `province` VARCHAR(100) NOT NULL DEFAULT 'กาญจนบุรี',
  `total_households` INT UNSIGNED NOT NULL,
  `total_population` INT UNSIGNED NOT NULL,
  `pop_thai` INT UNSIGNED NOT NULL,
  `pop_non_thai` INT UNSIGNED NOT NULL,
  `pop_male` INT UNSIGNED NOT NULL,
  `pop_female` INT UNSIGNED NOT NULL,
  `sample_target` INT UNSIGNED NOT NULL,
  `center_lat` DECIMAL(9,5) NOT NULL,
  `center_lng` DECIMAL(9,5) NOT NULL,
  `highlight_note` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `villages` (`id`, `moo_no`, `village_name_th`, `village_name_en`, `total_households`, `total_population`, `pop_thai`, `pop_non_thai`, `pop_male`, `pop_female`, `sample_target`, `center_lat`, `center_lng`, `highlight_note`) VALUES
(1, 4, 'หมู่ที่ 4 บ้านสาละวะ-ไล่โว่', 'Moo 4 Ban Salawa - Laiwo', 500, 1000, 600, 400, 450, 550, 95, 15.30850, 98.51900, 'ชุมชนต้นแบบเริ่มต้นดำเนินโครงการมูลนิธิภูบดินทร์ฯ แบ่งเป็น 2 กลุ่มบ้าน (บ้านสาละวะ 300 หลังคา และบ้านไล่โว่ 200 หลังคา) โดดเด่นด้านผ้าทอกะเหรี่ยงและวนเกษตร'),
(2, 5, 'หมู่ที่ 5 บ้านทิไล่ป้า', 'Moo 5 Ban Thilaipa', 650, 1200, 700, 500, 750, 450, 114, 15.38800, 98.56200, 'ชุมชนขนาดกลางในเขตรักษาพันธุ์สัตว์ป่าทุ่งใหญ่นเรศวร มีสัดส่วนแรงงานชายสูง เข้มแข็งด้านอาสาพิทักษ์ป่าและปลูกกาแฟใต้ร่มเงาไม้ใหญ่'),
(3, 6, 'หมู่ที่ 6 บ้านจะแก', 'Moo 6 Ban Chakae', 900, 2000, 1200, 800, 1000, 1000, 191, 15.45720, 98.64200, 'หมู่บ้านที่มีประชากรมากที่สุด แบ่งเป็น 5 กลุ่มบ้านกระจายตัวบนพื้นที่สูง มีความต้องการสูงด้านการแก้ปัญหาเส้นทางสัญจรฤดูฝนและระบบน้ำสะอาด');

-- 2. ตารางกลุ่มบ้านย่อย (8 กลุ่มบ้านตามไฟล์ Word ต้นฉบับ)
CREATE TABLE `subvillages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `village_id` INT UNSIGNED NOT NULL,
  `subvillage_name_th` VARCHAR(150) NOT NULL,
  `subvillage_name_en` VARCHAR(150) NOT NULL,
  `total_households` INT UNSIGNED NOT NULL,
  `sample_count` INT UNSIGNED NOT NULL,
  `base_lat` DECIMAL(9,5) NOT NULL,
  `base_lng` DECIMAL(9,5) NOT NULL,
  CONSTRAINT `fk_subv_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subvillages` (`id`, `village_id`, `subvillage_name_th`, `subvillage_name_en`, `total_households`, `sample_count`, `base_lat`, `base_lng`) VALUES
(1, 1, 'บ้านสาละวะ', 'Ban Salawa', 300, 57, 15.29200, 98.50800),
(2, 1, 'บ้านไล่โว่', 'Ban Laiwo', 200, 38, 15.32500, 98.53000),
(3, 2, 'บ้านทิไล่ป้า', 'Ban Thilaipa', 650, 114, 15.38800, 98.56200),
(4, 3, 'บ้านปางสนุก', 'Ban Pang Sanuk', 200, 42, 15.42000, 98.61000),
(5, 3, 'บ้านพุจือ', 'Ban Phu Chue', 200, 43, 15.44200, 98.62500),
(6, 3, 'บ้านวาชุคุ', 'Ban Wachukhu', 100, 21, 15.45800, 98.64000),
(7, 3, 'บ้านแปดหลัง', 'Ban Paet Lang', 100, 21, 15.47100, 98.65500),
(8, 3, 'บ้านจะแก', 'Ban Chakae', 300, 64, 15.49500, 98.68000);

-- 3. [Upgrade ด้านที่ 2] ตารางพิกัดสถานที่สำคัญในพื้นที่ (GIS Landmarks)
CREATE TABLE `gis_landmarks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `village_id` INT UNSIGNED NOT NULL,
  `landmark_type` ENUM('สุขศาลาพระราชทาน', 'ศูนย์การเรียนชุมชน (ศศช.)', 'โรงไฟฟ้าโซลาร์ไมโครกริด', 'ถังเก็บน้ำประปาภูเขากลาง', 'จุดจอด 4WD / ท่าเรือชุมชน', 'หน่วยพิทักษ์ป่า / จุดตรวจความมั่นคง') NOT NULL,
  `landmark_name` VARCHAR(180) NOT NULL,
  `operational_status` VARCHAR(100) NOT NULL DEFAULT 'เปิดใช้งานปกติ',
  `latitude` DECIMAL(9,5) NOT NULL,
  `longitude` DECIMAL(9,5) NOT NULL,
  `detail_note` TEXT NULL,
  CONSTRAINT `fk_landmark_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `gis_landmarks` (`village_id`, `landmark_type`, `landmark_name`, `operational_status`, `latitude`, `longitude`, `detail_note`) VALUES
(1, 'สุขศาลาพระราชทาน', 'สุขศาลาพระราชทานบ้านไล่โว่-สาละวะ', 'เปิดใช้งานปกติ (มี Telemedicine ดาวเทียม)', 15.32420, 98.52950, 'ให้บริการปฐมพภูมิ ฝากครรภ์ วัคซีนเด็ก และเชื่อมต่อแพทย์ รพ.สังขละบุรี'),
(1, 'ศูนย์การเรียนชุมชน (ศศช.)', 'ศูนย์การเรียนชุมชนชาวไทยภูเขาแม่ฟ้าหลวง บ้านสาละวะ', 'เปิดใช้งานปกติ', 15.29310, 98.50890, 'จัดการศึกษาเด็กประถมและผู้ใหญ่ พร้อมจุด Wi-Fi ดาวเทียมชุมชน'),
(1, 'โรงไฟฟ้าโซลาร์ไมโครกริด', 'สถานีพลังงานแสงอาทิตย์ชุมชนบ้านไล่โว่', 'เปิดใช้งานปกติ (ขนาด 35 kW)', 15.32610, 98.53110, 'จ่ายไฟให้ศูนย์ทอผ้า โรงเรียน และครัวเรือนหนาแน่น'),
(2, 'สุขศาลาพระราชทาน', 'จุดบริการสาธารณสุขเคลื่อนที่และสุขศาลาบ้านทิไล่ป้า', 'เปิดใช้งานตามรอบหน่วยแพทย์', 15.38850, 98.56240, 'จุดคัดกรองมาลาเรียและจ่ายยาสามัญประจำบ้าน'),
(2, 'ถังเก็บน้ำประปาภูเขากลาง', 'ระบบประปาภูเขากรองน้ำสะอาดบ้านทิไล่ป้า', 'เปิดใช้งานปกติ', 15.39010, 98.56400, 'จ่ายน้ำตามแรงโน้มถ่วงครอบคลุม 450 หลังคาเรือน'),
(2, 'หน่วยพิทักษ์ป่า / จุดตรวจความมั่นคง', 'จุดสกัดและประสานงานพิทักษ์ป่าทุ่งใหญ่นเรศวร (ทิไล่ป้า)', 'ปฎิบัติงาน 24 ชม.', 15.38520, 98.55900, 'จุดรวมพลลาดตระเวนร่วมเจ้าหน้าที่อุทยานฯ และอาสาชุมชน'),
(3, 'ศูนย์การเรียนชุมชน (ศศช.)', 'ศูนย์การเรียนชุมชนบ้านจะแก', 'เปิดใช้งานปกติ', 15.49540, 98.68050, 'ศูนย์กลางการศึกษาและฝึกอบรมภาษาไทยของกลุ่มบ้านทั้ง 5 แห่ง'),
(3, 'ถังเก็บน้ำประปาภูเขากลาง', 'สถานีพักน้ำประปาภูเขาบ้านปางสนุก-พุจือ', 'ต้องซ่อมบำรุงท่อส่งน้ำบางส่วน', 15.43100, 98.61800, 'ท่อส่งน้ำชำรุดบางจุดในช่วงน้ำป่าหลาก อยู่ระหว่างเสนอของบซ่อมแซม'),
(3, 'จุดจอด 4WD / ท่าเรือชุมชน', 'จุดเปลี่ยนถ่ายการสัญจรและลานจอดฉุกเฉินบ้านจะแก', 'เฝ้าระวังช่วงฤดูฝน (พ.ค.-ต.ค.)', 15.49200, 98.67750, 'จุดนัดรับส่งผู้ป่วยฉุกเฉินและลำเลียงผลผลิตวนเกษตรออกสู่ตลาด');

-- 4. [Upgrade ด้านที่ 2] ตารางจุดเสี่ยงภัยพิบัติและแนวกันไฟ (GIS Hazard & Firebreak Zones)
CREATE TABLE `gis_hazard_zones` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `village_id` INT UNSIGNED NOT NULL,
  `hazard_type` ENUM('จุดเสี่ยงทางขาด/ดินโคลนถล่มฤดูฝน', 'พื้นที่เสี่ยงน้ำป่าไหลหลาก', 'แนวกันไฟป่ามรดกโลก', 'จุดอับสัญญาณสื่อสารวิกฤต') NOT NULL,
  `zone_name` VARCHAR(180) NOT NULL,
  `severity_level` ENUM('สูงมาก (สีแดง)', 'ปานกลาง (สีส้ม)', 'เฝ้าระวัง (สีเหลือง)') NOT NULL,
  `radius_meters` INT UNSIGNED NOT NULL DEFAULT 800,
  `center_lat` DECIMAL(9,5) NOT NULL,
  `center_lng` DECIMAL(9,5) NOT NULL,
  `mitigation_plan` TEXT NOT NULL,
  CONSTRAINT `fk_hazard_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `gis_hazard_zones` (`village_id`, `hazard_type`, `zone_name`, `severity_level`, `radius_meters`, `center_lat`, `center_lng`, `mitigation_plan`) VALUES
(1, 'พื้นที่เสี่ยงน้ำป่าไหลหลาก', 'ร่องน้ำห้วยซองกาเลีย-ทางเข้าบ้านสาละวะ', 'ปานกลาง (สีส้ม)', 900, 15.30100, 98.51400, 'ติดตั้งเสาวัดระดับน้ำเตือนภัยล่วงหน้าและจัดเตรียมเรือท้องแบนประจำชุมชน'),
(2, 'แนวกันไฟป่ามรดกโลก', 'แนวกันไฟป่าชุมชนบ้านทิไล่ป้า (ระยะทาง 12 กม.)', 'เฝ้าระวัง (สีเหลือง)', 1500, 15.39200, 98.56700, 'จัดชุดอาสาสมัครชาวบ้านลาดตระเวนร่วมกับเขตรักษาพันธุ์สัตว์ป่าช่วงฤดูแล้ง (ก.พ.-เม.ย.)'),
(3, 'จุดเสี่ยงทางขาด/ดินโคลนถล่มฤดูฝน', 'เนินชันทางขึ้นกลุ่มบ้านวาชุคุ-บ้านแปดหลัง', 'สูงมาก (สีแดง)', 1200, 15.46450, 98.64750, 'ประสานทหารช่างและกรมอุทยานฯ บดอัดผิวจราจรเฉพาะจุดเสี่ยงและสำรองเวชภัณฑ์ก่อนเข้าฤดูฝน'),
(3, 'จุดอับสัญญาณสื่อสารวิกฤต', 'หุบเขากลุ่มบ้านปางสนุก-พุจือ', 'ปานกลาง (สีส้ม)', 1100, 15.43200, 98.61600, 'ติดตั้งวิทยุสื่อสารประจำหมู่บ้านและจุดกระจายสัญญาณอินเทอร์เน็ตดาวเทียมเพิ่มเติม');

-- 5. [Upgrade ด้านที่ 3] ตารางหน่วยงานภาคีบูรณาการ (Partner Agencies)
CREATE TABLE `partner_agencies` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `agency_code` VARCHAR(30) NOT NULL UNIQUE,
  `agency_name_th` VARCHAR(180) NOT NULL,
  `ministry_group` VARCHAR(150) NOT NULL,
  `core_mission` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `partner_agencies` (`agency_code`, `agency_name_th`, `ministry_group`, `core_mission`) VALUES
('PHUBODIN', 'มูลนิธิภูบดินทร์ ในพระบรมราชูปถัมภ์', 'องค์กรสาธารณกุศลในพระบรมราชูปถัมภ์', 'แกนกลางขับเคลื่อนการพัฒนาคุณภาพชีวิต อาชีพวนเกษตร ผ้าทอ และสุขศาลาพระราชทาน'),
('SBPAC', 'ศูนย์อำนวยการบริหารจังหวัดชายแดนภาคใต้ (ศอ.บต.) / ศูนย์บูรณาการพื้นที่พิเศษ', 'สำนักนายกรัฐมนตรี / หน่วยงานความมั่นคงพัฒนา', 'บริหารระบบสารสนเทศกลาง บูรณาการแผนงาน งบประมาณ และตัวชี้วัดความมั่นคงพื้นที่ชายแดน'),
('DNP', 'กรมอุทยานแห่งชาติ สัตว์ป่า และพันธุ์พืช', 'กระทรวงทรัพยากรธรรมชาติและสิ่งแวดล้อม', 'บริหารจัดการพื้นที่อนุรักษ์มรดกโลก แนวกันไฟป่า และการใช้พื้นที่ทำกินอย่างสมดุล'),
('MOPH', 'สำนักงานสาธารณสุขจังหวัด / รพ.สังขละบุรี', 'กระทรวงสาธารณสุข', 'ดูแลหน่วยแพทย์เคลื่อนที่ ระบบ Telemedicine โภชนาการแม่และเด็ก และสิทธิ ท.99'),
('DOPA', 'กรมการปกครอง (ที่ว่าการอำเภอสังขละบุรี)', 'กระทรวงมหาดไทย', 'สำรวจและพิสูจน์สถานะทางทะเบียนราษฎร (บัตรเลข 0, 6, 7 และการขอสัญชาติไทย)'),
('MOAC_DOAE', 'กรมส่งเสริมการเกษตร / กรมพัฒนาชุมชน', 'กระทรวงเกษตรและสหกรณ์ / มหาดไทย', 'ส่งเสริมการแปรรูปกาแฟ บุก พริกกะเหรี่ยง และการตลาดผ้าทอพื้นเมือง'),
('DEDE_DWR', 'กรมพัฒนาพลังงานทดแทนฯ / กรมทรัพยากรน้ำ', 'กระทรวงพลังงาน / ทส.', 'ติดตั้งและบำรุงรักษาระบบ Solar Home, Microgrid และระบบประปาภูเขา');

-- 6. [Upgrade ด้านที่ 3] ตารางโครงการพัฒนาและงบประมาณบูรณาการ (Development Projects & Budgets)
CREATE TABLE `development_projects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_code` VARCHAR(25) NOT NULL UNIQUE,
  `fiscal_year_be` SMALLINT UNSIGNED NOT NULL DEFAULT 2569,
  `project_name` VARCHAR(200) NOT NULL,
  `lead_agency_code` VARCHAR(30) NOT NULL,
  `target_moo` VARCHAR(50) NOT NULL COMMENT 'เช่น ม.4, ม.5, ม.6 หรือ ทุกหมู่บ้าน',
  `budget_allocated_thb` DECIMAL(12,2) NOT NULL,
  `budget_disbursed_thb` DECIMAL(12,2) NOT NULL,
  `target_beneficiaries` INT UNSIGNED NOT NULL,
  `actual_beneficiaries` INT UNSIGNED NOT NULL,
  `progress_percent` TINYINT UNSIGNED NOT NULL,
  `project_status` ENUM('กำลังดำเนินการ', 'ดำเนินการเสร็จสิ้น', 'เตรียมเสนอของบประมาณ') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `development_projects` (`project_code`, `fiscal_year_be`, `project_name`, `lead_agency_code`, `target_moo`, `budget_allocated_thb`, `budget_disbursed_thb`, `target_beneficiaries`, `actual_beneficiaries`, `progress_percent`, `project_status`) VALUES
('PJ-2569-01', 2569, 'โครงการส่งเสริมวนเกษตรปลูกกาแฟและบุกใต้ร่มเงาป่าลดไร่หมุนเวียน', 'PHUBODIN', 'ม.4, ม.5, ม.6', 4500000.00, 3825000.00, 650, 580, 85, 'กำลังดำเนินการ'),
('PJ-2569-02', 2569, 'โครงการยกระดับกลุ่มทอผ้าพื้นเมืองกะเหรี่ยงและตลาดศิลปาชีพชายแดน', 'MOAC_DOAE', 'ม.4, ม.6', 2200000.00, 1980000.00, 320, 305, 90, 'กำลังดำเนินการ'),
('PJ-2569-03', 2569, 'โครงการขยายระบบพลังงานแสงอาทิตย์ Solar Home และกรองน้ำสะอาดประปาภูเขา', 'DEDE_DWR', 'ม.4, ม.5, ม.6', 6800000.00, 5100000.00, 850, 640, 75, 'กำลังดำเนินการ'),
('PJ-2569-04', 2569, 'โครงการพัฒนาระบบ Telemedicine สุขศาลาพระราชทานและโภชนาการแม่-เด็ก', 'MOPH', 'ม.4, ม.5, ม.6', 3100000.00, 2945000.00, 1200, 1150, 95, 'กำลังดำเนินการ'),
('PJ-2569-05', 2569, 'โครงการเร่งรัดสำรวจและพิสูจน์สิทธิสถานะบุคคลบนพื้นที่สูงเคลื่อนที่', 'DOPA', 'ม.4, ม.5, ม.6', 1500000.00, 975000.00, 500, 310, 65, 'กำลังดำเนินการ'),
('PJ-2569-06', 2569, 'โครงการปรับปรุงจุดเสี่ยงเส้นทางสัญจรฤดูฝนเพื่อส่งต่อผู้ป่วยฉุกเฉินและแนวกันไฟ', 'SBPAC', 'ม.5, ม.6', 5400000.00, 2700000.00, 2000, 1000, 50, 'กำลังดำเนินการ');

-- 7. [Upgrade ด้านที่ 1] ตารางเป้าหมายตัวชี้วัดยุทธศาสตร์ ศอ.บต. (SBPAC Policy KPIs)
CREATE TABLE `policy_kpis` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kpi_code` VARCHAR(20) NOT NULL UNIQUE,
  `kpi_dimension` VARCHAR(100) NOT NULL,
  `kpi_title` VARCHAR(220) NOT NULL,
  `unit_name` VARCHAR(40) NOT NULL,
  `baseline_value` DECIMAL(8,2) NOT NULL,
  `target_value` DECIMAL(8,2) NOT NULL,
  `current_sample_value` DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `policy_kpis` (`kpi_code`, `kpi_dimension`, `kpi_title`, `unit_name`, `baseline_value`, `target_value`, `current_sample_value`) VALUES
('KPI-01', 'ความมั่นคงทางเศรษฐกิจ', 'ร้อยละของครัวเรือนวัยทำงานที่มีรายได้ผ่านเกณฑ์พื้นฐานชนบท (38,000 บาท/ปี)', 'ร้อยละ', 52.00, 80.00, 68.50),
('KPI-02', 'สาธารณูปโภคพื้นฐาน', 'ร้อยละของครัวเรือนที่เข้าถึงไฟฟ้าพลังงานสะอาด (Solar Home / Microgrid)', 'ร้อยละ', 65.00, 95.00, 82.50),
('KPI-03', 'สาธารณูปโภคพื้นฐาน', 'ร้อยละของครัวเรือนที่มีน้ำสะอาดอุปโภคบริโภคตลอดปี (ประปาภูเขา/ถังเก็บมาตรฐาน)', 'ร้อยละ', 70.00, 95.00, 87.00),
('KPI-04', 'สิทธิและสถานะบุคคล', 'ร้อยละของผู้ไม่มีสัญชาติไทยที่ได้รับบัตรประจำตัวและเข้าถึงสิทธิรักษาพยาบาล (ท.99/ประกันสุขภาพ)', 'ร้อยละ', 60.00, 95.00, 79.63),
('KPI-05', 'คนอยู่กับป่าอย่างยั่งยืน', 'ร้อยละของครัวเรือนที่เปลี่ยนผ่านสู่เกษตรยั่งยืน/วนเกษตร/พิทักษ์ป่า แทนการขยายไร่เลื่อนลอย', 'ร้อยละ', 45.00, 85.00, 76.00);

-- 8. [Upgrade ด้านที่ 4 & 6] ตารางผู้ใช้งานระบบ (RBAC Users) และตารางบันทึกประวัติการเข้าถึงข้อมูลส่วนบุคคล (PDPA Audit Logs)
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `role` ENUM('super_admin', 'registrar_analyst', 'field_officer', 'executive_viewer') NOT NULL DEFAULT 'executive_viewer',
  `agency_code` VARCHAR(30) NOT NULL DEFAULT 'SBPAC',
  `assigned_moo` TINYINT UNSIGNED NULL COMMENT 'NULL = ดูได้ทุกหมู่บ้าน, 4/5/6 = เฉพาะหมู่บ้านที่รับผิดชอบ',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pdpa_audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action_type` VARCHAR(80) NOT NULL COMMENT 'เช่น VIEW_UNMASKED_CID, EXPORT_CSV, APPROVE_RECORD, OFFLINE_SYNC',
  `target_sample_code` VARCHAR(15) NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ตารางข้อมูลประชากรกลุ่มตัวอย่าง 400 คน (อัปเกรดเพิ่ม Masked CID, ดัชนีความเปราะบาง, ระดับแจ้งเตือน, หน่วยงานรับผิดชอบ และสถานะอนุมัติ)
CREATE TABLE `sample_residents` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sample_code` VARCHAR(15) NOT NULL UNIQUE COMMENT 'SP-001 ถึง SP-400',
  `village_id` INT UNSIGNED NOT NULL,
  `subvillage_id` INT UNSIGNED NOT NULL,
  `house_no` VARCHAR(30) NOT NULL,
  `masked_cid` VARCHAR(25) NOT NULL COMMENT 'เลขประจำตัวแบบซ่อนตามมาตรฐาน PDPA',
  `encrypted_cid` VARBINARY(255) NULL COMMENT 'เก็บเลข 13 หลักเข้ารหัส AES-256 ในระบบจริง',
  `prefix` VARCHAR(20) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `gender` ENUM('ชาย', 'หญิง') NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `birth_year_be` SMALLINT UNSIGNED NOT NULL,
  `nationality` ENUM('ไทย', 'ไม่ใช่สัญชาติไทย') NOT NULL,
  `legal_card_type` VARCHAR(120) NOT NULL,
  `ethnicity` VARCHAR(80) NOT NULL,
  `education_level` VARCHAR(100) NOT NULL,
  `thai_literacy` VARCHAR(100) NOT NULL,
  `occupation` VARCHAR(120) NOT NULL,
  `monthly_income_thb` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `jpt_income_pass` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=ผ่านเกณฑ์ จปฐ., 0=ต่ำกว่าเกณฑ์',
  `household_size` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `health_right` VARCHAR(120) NOT NULL,
  `chronic_disease` VARCHAR(120) NOT NULL,
  `vulnerability_group` VARCHAR(120) NOT NULL,
  `vuln_score` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'คะแนนความเปราะบางอัตโนมัติ 0-100',
  `alert_tier` VARCHAR(60) NOT NULL COMMENT 'แดง / เหลือง / เขียว',
  `electricity_source` VARCHAR(120) NOT NULL,
  `water_source` VARCHAR(120) NOT NULL,
  `road_access` VARCHAR(120) NOT NULL,
  `telecom_signal` VARCHAR(120) NOT NULL,
  `foundation_project` VARCHAR(150) NOT NULL,
  `primary_urgent_need` VARCHAR(150) NOT NULL,
  `lead_agency` VARCHAR(150) NOT NULL COMMENT 'หน่วยงานเจ้าภาพบูรณาการให้ความช่วยเหลือ',
  `workflow_status` VARCHAR(80) NOT NULL DEFAULT 'อนุมัติขึ้นแดชบอร์ดแล้ว (Approved)',
  `latitude` DECIMAL(9,5) NOT NULL,
  `longitude` DECIMAL(9,5) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_village_sub` (`village_id`, `subvillage_id`),
  INDEX `idx_alert_score` (`alert_tier`, `vuln_score`),
  INDEX `idx_workflow` (`workflow_status`),
  CONSTRAINT `fk_res_village` FOREIGN KEY (`village_id`) REFERENCES `villages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_subv` FOREIGN KEY (`subvillage_id`) REFERENCES `subvillages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

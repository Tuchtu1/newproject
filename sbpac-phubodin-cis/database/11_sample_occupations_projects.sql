-- ข้อมูลตัวอย่าง: อาชีพหลายอาชีพ / การเข้าร่วมโครงการ 8 โครงการ / ประเภทบ้าน
-- สุ่มแบบกำหนดผลได้ (CRC32 ของ id) รันซ้ำได้ (INSERT IGNORE) · ล้างก่อนรันใหม่: DELETE FROM project_participants;

-- อาชีพอื่นที่ทำร่วม: ผู้ใหญ่ ~40% มีอาชีพที่ 2, ~12% มีอาชีพที่ 3 · ผู้สูงอายุบางส่วนทอผ้า
INSERT IGNORE INTO resident_occupations (resident_id, occupation)
SELECT r.id, ELT(1 + CRC32(CONCAT(r.id,'o2')) % 9, 'วนเกษตรยั่งยืน (กาแฟ/บุก/พริก)', 'วนเกษตรยั่งยืน (กาแฟ/บุก/สมุนไพร)', 'ทอผ้ากะเหรี่ยง/ศิลปาชีพ', 'อาสาพิทักษ์ป่า/ทำแนวกันไฟ', 'ทำไร่หมุนเวียน/ข้าวไร่ยังชีพ', 'ปศุสัตว์พื้นบ้าน/เพาะเลี้ยงสัตว์น้ำ', 'รับจ้างเกษตร/ช่างชุมชน', 'รับจ้างทั่วไป/ค้าขายชุมชน', 'อสม. / อาสาพัฒนาชุมชน') FROM sample_residents r WHERE r.age BETWEEN 18 AND 70 AND r.occupation NOT IN ('นักเรียน / เยาวชน','ผู้สูงอายุ (พึ่งพิงครัวเรือน)') AND CRC32(CONCAT(r.id,'o2p')) % 100 < 40;
INSERT IGNORE INTO resident_occupations (resident_id, occupation)
SELECT r.id, ELT(1 + CRC32(CONCAT(r.id,'o3')) % 9, 'วนเกษตรยั่งยืน (กาแฟ/บุก/พริก)', 'วนเกษตรยั่งยืน (กาแฟ/บุก/สมุนไพร)', 'ทอผ้ากะเหรี่ยง/ศิลปาชีพ', 'อาสาพิทักษ์ป่า/ทำแนวกันไฟ', 'ทำไร่หมุนเวียน/ข้าวไร่ยังชีพ', 'ปศุสัตว์พื้นบ้าน/เพาะเลี้ยงสัตว์น้ำ', 'รับจ้างเกษตร/ช่างชุมชน', 'รับจ้างทั่วไป/ค้าขายชุมชน', 'อสม. / อาสาพัฒนาชุมชน') FROM sample_residents r WHERE r.age BETWEEN 18 AND 70 AND r.occupation NOT IN ('นักเรียน / เยาวชน','ผู้สูงอายุ (พึ่งพิงครัวเรือน)') AND CRC32(CONCAT(r.id,'o2p')) % 100 < 12;
INSERT IGNORE INTO resident_occupations (resident_id, occupation)
SELECT r.id, 'ทอผ้ากะเหรี่ยง/ศิลปาชีพ' FROM sample_residents r WHERE r.occupation = 'ผู้สูงอายุ (พึ่งพิงครัวเรือน)' AND CRC32(CONCAT(r.id,'el')) % 100 < 18;
INSERT IGNORE INTO resident_occupations (resident_id, occupation)
SELECT r.id, 'รับจ้างทั่วไป/ค้าขายชุมชน' FROM sample_residents r WHERE r.occupation = 'นักเรียน / เยาวชน' AND r.age BETWEEN 15 AND 17 AND CRC32(CONCAT(r.id,'st')) % 100 < 15;

-- nawruam
INSERT IGNORE INTO project_participants (project_key, resident_id, rai_mou, rai_common, rai_other, rai_total, yield_qty, yield_unit, income_year, crops)
SELECT 'nawruam', id, m, c, o, m + c + o, ROUND((m + c + o) * yr), 'กก.', ROUND((m + c + o) * yr * pr, -2), cr FROM (
  SELECT id, cr, yr, pr,
    CASE WHEN t < 40 THEN a WHEN t < 65 THEN 0 WHEN t < 85 THEN ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS m,
    CASE WHEN t < 40 THEN 0 WHEN t < 65 THEN a WHEN t < 85 THEN a - ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS c,
    CASE WHEN t >= 85 THEN a ELSE 0 END AS o
  FROM (SELECT r.id, CRC32(CONCAT(r.id,'nawruamt')) % 100 AS t, 1 + (CRC32(CONCAT(r.id,'nawruama')) % 21) / 4 AS a,
               320 * (80 + CRC32(CONCAT(r.id,'nawruamy')) % 41) / 100 AS yr, 10 + CRC32(CONCAT(r.id,'nawruamp')) % 5 AS pr, NULL AS cr
        FROM sample_residents r WHERE r.resident_status = 'active' AND r.occupation IN ('ทำไร่หมุนเวียน/ข้าวไร่ยังชีพ','รับจ้างเกษตร/ช่างชุมชน','ปศุสัตว์พื้นบ้าน/เพาะเลี้ยงสัตว์น้ำ','วนเกษตรยั่งยืน (กาแฟ/บุก/พริก)','วนเกษตรยั่งยืน (กาแฟ/บุก/สมุนไพร)') AND CRC32(CONCAT(r.id,'nawruam')) % 100 < 40) x
) y;

-- coffee
INSERT IGNORE INTO project_participants (project_key, resident_id, rai_mou, rai_common, rai_other, rai_total, yield_qty, yield_unit, income_year, crops)
SELECT 'coffee', id, m, c, o, m + c + o, ROUND((m + c + o) * yr), 'กก.', ROUND((m + c + o) * yr * pr, -2), cr FROM (
  SELECT id, cr, yr, pr,
    CASE WHEN t < 40 THEN a WHEN t < 65 THEN 0 WHEN t < 85 THEN ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS m,
    CASE WHEN t < 40 THEN 0 WHEN t < 65 THEN a WHEN t < 85 THEN a - ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS c,
    CASE WHEN t >= 85 THEN a ELSE 0 END AS o
  FROM (SELECT r.id, CRC32(CONCAT(r.id,'coffeet')) % 100 AS t, 1 + (CRC32(CONCAT(r.id,'coffeea')) % 29) / 4 AS a,
               90 * (80 + CRC32(CONCAT(r.id,'coffeey')) % 41) / 100 AS yr, 85 + CRC32(CONCAT(r.id,'coffeep')) % 36 AS pr, NULL AS cr
        FROM sample_residents r WHERE r.resident_status = 'active' AND r.occupation LIKE 'วนเกษตร%' AND r.age BETWEEN 18 AND 75 AND CRC32(CONCAT(r.id,'coffee')) % 100 < 55) x
) y;

-- veg
INSERT IGNORE INTO project_participants (project_key, resident_id, rai_mou, rai_common, rai_other, rai_total, yield_qty, yield_unit, income_year, crops)
SELECT 'veg', id, m, c, o, m + c + o, ROUND((m + c + o) * yr), 'กก.', ROUND((m + c + o) * yr * pr, -2), cr FROM (
  SELECT id, cr, yr, pr,
    CASE WHEN t < 40 THEN a WHEN t < 65 THEN 0 WHEN t < 85 THEN ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS m,
    CASE WHEN t < 40 THEN 0 WHEN t < 65 THEN a WHEN t < 85 THEN a - ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS c,
    CASE WHEN t >= 85 THEN a ELSE 0 END AS o
  FROM (SELECT r.id, CRC32(CONCAT(r.id,'vegt')) % 100 AS t, 0.25 + (CRC32(CONCAT(r.id,'vega')) % 8) / 4 AS a,
               600 * (80 + CRC32(CONCAT(r.id,'vegy')) % 41) / 100 AS yr, 20 + CRC32(CONCAT(r.id,'vegp')) % 16 AS pr, NULL AS cr
        FROM sample_residents r WHERE r.resident_status = 'active' AND r.age BETWEEN 18 AND 70 AND r.occupation NOT IN ('นักเรียน / เยาวชน','ผู้สูงอายุ (พึ่งพิงครัวเรือน)') AND CRC32(CONCAT(r.id,'veg')) % 100 < 18) x
) y;

-- passion
INSERT IGNORE INTO project_participants (project_key, resident_id, rai_mou, rai_common, rai_other, rai_total, yield_qty, yield_unit, income_year, crops)
SELECT 'passion', id, m, c, o, m + c + o, ROUND((m + c + o) * yr), 'กก.', ROUND((m + c + o) * yr * pr, -2), cr FROM (
  SELECT id, cr, yr, pr,
    CASE WHEN t < 40 THEN a WHEN t < 65 THEN 0 WHEN t < 85 THEN ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS m,
    CASE WHEN t < 40 THEN 0 WHEN t < 65 THEN a WHEN t < 85 THEN a - ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS c,
    CASE WHEN t >= 85 THEN a ELSE 0 END AS o
  FROM (SELECT r.id, CRC32(CONCAT(r.id,'passiont')) % 100 AS t, 0.5 + (CRC32(CONCAT(r.id,'passiona')) % 11) / 4 AS a,
               1100 * (80 + CRC32(CONCAT(r.id,'passiony')) % 41) / 100 AS yr, 18 + CRC32(CONCAT(r.id,'passionp')) % 13 AS pr, NULL AS cr
        FROM sample_residents r WHERE r.resident_status = 'active' AND (r.occupation LIKE 'วนเกษตร%' OR r.occupation = 'รับจ้างเกษตร/ช่างชุมชน') AND r.age BETWEEN 18 AND 70 AND CRC32(CONCAT(r.id,'passion')) % 100 < 22) x
) y;

-- wateragri
INSERT IGNORE INTO project_participants (project_key, resident_id, rai_mou, rai_common, rai_other, rai_total, yield_qty, yield_unit, income_year, crops)
SELECT 'wateragri', id, m, c, o, m + c + o, ROUND((m + c + o) * yr), 'กก.', ROUND((m + c + o) * yr * pr, -2), cr FROM (
  SELECT id, cr, yr, pr,
    CASE WHEN t < 40 THEN a WHEN t < 65 THEN 0 WHEN t < 85 THEN ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS m,
    CASE WHEN t < 40 THEN 0 WHEN t < 65 THEN a WHEN t < 85 THEN a - ROUND(a * 0.6 * 4) / 4 ELSE 0 END AS c,
    CASE WHEN t >= 85 THEN a ELSE 0 END AS o
  FROM (SELECT r.id, CRC32(CONCAT(r.id,'wateragrit')) % 100 AS t, 1 + (CRC32(CONCAT(r.id,'wateragria')) % 37) / 4 AS a,
               400 * (80 + CRC32(CONCAT(r.id,'wateragriy')) % 41) / 100 AS yr, 12 + CRC32(CONCAT(r.id,'wateragrip')) % 14 AS pr, ELT(1 + CRC32(CONCAT(r.id,'wateragricr')) % 10, 'ข้าวไร่', 'ข้าวโพด', 'พริก', 'กาแฟ', 'ผักสวนครัว', 'เสาวรส', 'ข้าวไร่, พริก', 'กาแฟ, บุก', 'ข้าวโพด, ฟักทอง', 'ผักสวนครัว, พริก') AS cr
        FROM sample_residents r WHERE r.resident_status = 'active' AND r.occupation IN ('ทำไร่หมุนเวียน/ข้าวไร่ยังชีพ','รับจ้างเกษตร/ช่างชุมชน','ปศุสัตว์พื้นบ้าน/เพาะเลี้ยงสัตว์น้ำ','วนเกษตรยั่งยืน (กาแฟ/บุก/พริก)','วนเกษตรยั่งยืน (กาแฟ/บุก/สมุนไพร)') AND r.age BETWEEN 18 AND 75 AND CRC32(CONCAT(r.id,'wateragri')) % 100 < 25) x
) y;

-- น้ำเพื่อบริโภค (หัวหน้าครัวเรือน ~70%) / ไฟฟ้าโซล่าเซลล์ (หัวหน้าครัวเรือน ~35%)
INSERT IGNORE INTO project_participants (project_key, resident_id, note)
SELECT 'waterdrink', r.id, ELT(1 + CRC32(CONCAT(r.id,'wdn')) % 5, NULL, 'ถังเก็บน้ำ 2,000 ลิตร', 'ระบบประปาภูเขา', 'เครื่องกรองน้ำชุมชน', NULL)
FROM sample_residents r WHERE r.relation_to_head = 'หัวหน้าครัวเรือน' AND CRC32(CONCAT(r.id,'wd')) % 100 < 70;
INSERT IGNORE INTO project_participants (project_key, resident_id, note)
SELECT 'solar', r.id, ELT(1 + CRC32(CONCAT(r.id,'sln')) % 4, 'แผง 300W + แบตเตอรี่', 'แผง 150W + หลอด LED 3 ดวง', 'ระบบสูบน้ำโซล่าเซลล์', NULL)
FROM sample_residents r WHERE r.relation_to_head = 'หัวหน้าครัวเรือน' AND CRC32(CONCAT(r.id,'sl')) % 100 < 35;

-- ยุววิจัย: นักเรียนอายุ 12–18 ปีที่กำลังเรียน ~40%
INSERT IGNORE INTO project_participants (project_key, resident_id, school_name, note)
SELECT 'youth', r.id, COALESCE(s.school_name, 'โรงเรียนบ้านไล่โว่ (ขยายโอกาส)'),
       ELT(1 + CRC32(CONCAT(r.id,'yn')) % 5, 'หัวข้อ: พันธุ์ข้าวไร่ท้องถิ่น', 'หัวข้อ: ผ้าทอกะเหรี่ยง', 'หัวข้อ: สมุนไพรในชุมชน', 'หัวข้อ: แหล่งน้ำชุมชน', 'หัวข้อ: กาแฟใต้ร่มไม้')
FROM sample_residents r LEFT JOIN schools s ON s.id = r.school_id
WHERE r.age BETWEEN 12 AND 18 AND r.school_status = 'กำลังเรียน' AND CRC32(CONCAT(r.id,'yt')) % 100 < 40;

-- ประเภทบ้าน (ส่วนใหญ่ยังเป็น “บ้าน”)
UPDATE households SET building_type = CASE
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 3 THEN 'วัด'
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 6 THEN 'โรงเรียน'
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 12 THEN 'บ้านพักครู'
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 15 THEN 'สถานีอนามัย'
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 40 THEN 'บ้านที่ไม่มีบ้านเลขที่'
    WHEN CRC32(CONCAT(id,'bt')) % 1000 < 50 THEN 'อื่น ๆ'
    ELSE 'บ้าน' END
WHERE building_type = 'บ้าน';

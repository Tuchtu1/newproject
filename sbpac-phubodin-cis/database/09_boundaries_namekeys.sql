-- 09: ขอบเขตแปลงกลุ่มบ้าน (GeoJSON) + คีย์เสียงของชื่อ (ตรวจข้อมูลซ้ำที่สะกดต่างกัน)
-- รันครั้งเดียว:  mysql -uroot sbpac_phubodin_db < database/09_boundaries_namekeys.sql
-- คีย์เสียงของระเบียนเดิมถูกเติมอัตโนมัติเมื่อเปิดหน้า “คุณภาพข้อมูล” ครั้งแรก (หรือ php spark names:rekey)

ALTER TABLE subvillages
    ADD COLUMN boundary_geojson    MEDIUMTEXT  NULL COMMENT 'GeoJSON geometry (Polygon/MultiPolygon, พิกัด lng,lat)',
    ADD COLUMN boundary_source     VARCHAR(20) NULL COMMENT 'drawn = วาดบนแผนที่ · import = นำเข้าไฟล์ · auto = ประมาณจากหมุดครัวเรือน',
    ADD COLUMN boundary_area_rai   DECIMAL(10,1) NULL,
    ADD COLUMN boundary_updated_by INT UNSIGNED NULL,
    ADD COLUMN boundary_updated_at DATETIME    NULL;

ALTER TABLE sample_residents
    ADD COLUMN first_key VARCHAR(80) NULL COMMENT 'คีย์เสียงของชื่อ (App\\Libraries\\ThaiName)',
    ADD COLUMN last_key  VARCHAR(80) NULL,
    ADD KEY ix_name_key (village_id, first_key);

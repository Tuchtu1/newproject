USE `sbpac_phubodin_db`;
-- ส่วนขยายสำหรับระบบจริง: กันข้อมูลออฟไลน์ซ้ำ และระบุผู้บันทึก
ALTER TABLE `sample_residents`
  ADD COLUMN `offline_uuid` VARCHAR(40) NULL AFTER `workflow_status`,
  ADD COLUMN `created_by` INT UNSIGNED NULL AFTER `offline_uuid`,
  ADD UNIQUE KEY `uq_offline_uuid` (`offline_uuid`);

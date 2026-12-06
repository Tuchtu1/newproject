<?php

namespace App\Commands;

use App\Libraries\ThaiName;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * คำนวณคีย์เสียงของชื่อ (first_key/last_key) ใหม่
 *   php spark names:rekey          เติมเฉพาะระเบียนที่ยังไม่มีคีย์
 *   php spark names:rekey --all    คำนวณใหม่ทั้งหมด (หลังปรับกฎใน ThaiName)
 */
class NamesRekey extends BaseCommand
{
    protected $group       = 'SBPAC';
    protected $name        = 'names:rekey';
    protected $description = 'คำนวณคีย์เสียงของชื่อสำหรับตรวจข้อมูลซ้ำที่สะกดต่างกัน';
    protected $usage       = 'names:rekey [--all]';

    public function run(array $params)
    {
        $db = db_connect();
        if (! $db->fieldExists('first_key', 'sample_residents')) {
            CLI::error('ยังไม่มีคอลัมน์ first_key — รัน database/09_boundaries_namekeys.sql ก่อน');

            return;
        }
        if (array_key_exists('all', $params) || CLI::getOption('all')) {
            $db->query('UPDATE sample_residents SET first_key = NULL, last_key = NULL');
        }
        $total = 0;
        while ($n = ThaiName::backfill(2000)) {
            $total += $n;
        }
        CLI::write('เติมคีย์เสียงแล้ว ' . number_format($total) . ' ระเบียน', 'green');
    }
}

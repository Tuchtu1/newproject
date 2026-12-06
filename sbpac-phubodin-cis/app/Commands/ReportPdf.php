<?php

namespace App\Commands;

use App\Controllers\MonitoringController;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * สร้างไฟล์ PDF รายงานประจำเดือนฝั่งเซิร์ฟเวอร์
 *   php spark report:pdf                     เดือนที่แล้ว → writable/reports/
 *   php spark report:pdf 2026-11 --out C:/x  ระบุเดือนและโฟลเดอร์ปลายทาง
 */
class ReportPdf extends BaseCommand
{
    protected $group       = 'SBPAC';
    protected $name        = 'report:pdf';
    protected $description = 'สร้าง PDF รายงานประจำเดือน (A4, ฟอนต์ Sarabun)';
    protected $usage       = 'report:pdf [YYYY-MM] [--out folder]';

    public function run(array $params)
    {
        $ym  = $params[0] ?? null;
        $dir = rtrim((string) (CLI::getOption('out') ?: WRITEPATH . 'reports'), '/\\');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $t = microtime(true);
        [$pdf, $name] = MonitoringController::monthlyPdf($ym);
        file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $pdf);
        CLI::write(sprintf('บันทึก %s (%s KB, %.1f วินาที)', $dir . DIRECTORY_SEPARATOR . $name, number_format(strlen($pdf) / 1024), microtime(true) - $t), 'green');
    }
}

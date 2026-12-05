<?php

namespace App\Commands;

use App\Libraries\Notifier;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * ส่งอีเมลตามรอบ (สรุปรายวัน/รายสัปดาห์, ข้อมูลค้างอนุมัติ)
 *   php spark notify:run            ตรวจรอบที่ถึงกำหนด (ตั้งใน Windows Task Scheduler ทุกชั่วโมง)
 *   php spark notify:run weekly     ส่งสรุปรายสัปดาห์ทันที
 *   php spark notify:run monthly    ส่งรายงานประจำเดือน (เดือนที่แล้ว) ทันที
 *   php spark notify:run rules      ส่งสรุปกฎเตือนภัยทันที
 */
class NotifyRun extends BaseCommand
{
    protected $group       = 'SBPAC';
    protected $name        = 'notify:run';
    protected $description = 'ส่งอีเมลแจ้งเตือน/สรุปผู้บริหารตามรอบที่ตั้งไว้';
    protected $usage       = 'notify:run [daily|weekly|monthly|rules]';

    public function run(array $params)
    {
        helper(['url', 'text', 'ui']);
        if (! Notifier::enabled()) {
            CLI::write('อีเมลยังไม่ได้เปิดใช้งาน (ตั้งค่าระบบ → อีเมลแจ้งเตือน)', 'yellow');

            return;
        }
        if (in_array($params[0] ?? '', ['daily', 'weekly'], true)) {
            $r = Notifier::sendDigest($params[0]);
            CLI::write($r['ok'] ? 'ส่งแล้ว' : 'ล้มเหลว: ' . $r['error'], $r['ok'] ? 'green' : 'red');

            return;
        }
        if (in_array($params[0] ?? '', ['monthly', 'rules'], true)) {
            $r = $params[0] === 'monthly' ? Notifier::sendMonthly() : Notifier::sendAlertRules(true);
            CLI::write($r['ok'] ? 'ส่งแล้ว' : 'ไม่ได้ส่ง: ' . ($r['error'] ?? ''), $r['ok'] ? 'green' : 'yellow');

            return;
        }
        $done = Notifier::runScheduled(true);
        CLI::write($done ? 'ส่ง: ' . implode(', ', $done) : 'ยังไม่มีงานที่ถึงกำหนด', 'green');
    }
}

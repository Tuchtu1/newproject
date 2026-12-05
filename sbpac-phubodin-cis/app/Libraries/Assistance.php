<?php

namespace App\Libraries;

/**
 * การติดตามช่วยเหลือรายบุคคล (Case Management)
 */
class Assistance
{
    public const STATUSES = ['วางแผน', 'กำลังดำเนินการ', 'ช่วยเหลือแล้ว'];
    public const TYPES    = ['ลงพื้นที่เยี่ยมบ้าน/ประเมินซ้ำ', 'ส่งต่อรักษาพยาบาล/หน่วยแพทย์', 'ยื่นเรื่องพิสูจน์สถานะ/สิทธิ', 'ติดตั้งโซลาร์/ระบบน้ำสะอาด', 'ส่งเสริมอาชีพ/รายได้', 'ปรับปรุงเส้นทาง/การเดินทาง', 'มอบถุงยังชีพ/สิ่งของจำเป็น', 'อื่น ๆ'];

    /** สถานะรวมรายบุคคล: none | planned | progress | done */
    public static function caseStatus(): array
    {
        $rows = db_connect()->query("SELECT resident_id, COUNT(*) n, MAX(action_date) last_date,
            MAX(CASE status WHEN 'ช่วยเหลือแล้ว' THEN 3 WHEN 'กำลังดำเนินการ' THEN 2 ELSE 1 END) lvl
            FROM assistance_actions GROUP BY resident_id")->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['resident_id']] = ['status' => [1 => 'planned', 2 => 'progress', 3 => 'done'][(int) $r['lvl']], 'n' => (int) $r['n'], 'last' => $r['last_date']];
        }

        return $out;
    }

    public static function forResident(int $residentId): array
    {
        return db_connect()->table('assistance_actions a')->select('a.*, u.full_name')
            ->join('users u', 'u.id = a.created_by', 'left')->where('a.resident_id', $residentId)
            ->orderBy('a.action_date', 'DESC')->orderBy('a.id', 'DESC')->get()->getResultArray();
    }

    public static function agencies(): array
    {
        $names = array_column(db_connect()->table('partner_agencies')->select('agency_name_th')->get()->getResultArray(), 'agency_name_th');

        return array_values(array_unique(array_merge(array_values(FormOptions::all()['primary_urgent_need']), $names)));
    }

    /** สรุปผลสำหรับผู้บริหาร: กลุ่มแดงได้รับการช่วยเหลือแล้วกี่ราย */
    public static function summary(array $residentRows): array
    {
        $cs  = self::caseStatus();
        $out = ['red' => ['none' => 0, 'planned' => 0, 'progress' => 0, 'done' => 0, 'total' => 0], 'actions' => 0, 'touched' => 0];
        foreach ($residentRows as $r) {
            $st = $cs[(int) $r['id']]['status'] ?? 'none';
            if ($st !== 'none') {
                $out['touched']++;
                $out['actions'] += $cs[(int) $r['id']]['n'];
            }
            if (str_starts_with($r['alert_tier'], 'แดง')) {
                $out['red'][$st]++;
                $out['red']['total']++;
            }
        }

        return $out;
    }
}

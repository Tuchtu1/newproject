<?php

namespace App\Libraries;

/**
 * กฎเตือนภัยที่ผู้ดูแลตั้งเอง: เงื่อนไขหลายข้อ (และ) → นับคนที่เข้าเงื่อนไข → แสดงบนแดชบอร์ด/ส่งอีเมล
 * เงื่อนไขเป็นรายการที่กำหนดไว้ล่วงหน้าเท่านั้น (ไม่มี SQL จากผู้ใช้)
 */
class AlertRules
{
    /** key => [ชื่อ, ชนิด (flag|int|choice), ตัวเลือก] */
    public const CONDITIONS = [
        'age_min'       => ['อายุตั้งแต่ (ปี)', 'int'],
        'age_max'       => ['อายุไม่เกิน (ปี)', 'int'],
        'gender'        => ['เพศ', 'choice', ['ชาย', 'หญิง']],
        'moo'           => ['หมู่ที่', 'choice', ['4', '5', '6']],
        'tier_red'      => ['อยู่ในกลุ่มวิกฤต (แดง)', 'flag'],
        'out_of_school' => ['อยู่นอกระบบการศึกษา (ออกกลางคัน/ไม่เคยเรียน)', 'flag'],
        'no_power'      => ['ไม่มีไฟฟ้า', 'flag'],
        'no_water'      => ['ใช้น้ำจากลำห้วย', 'flag'],
        'no_road'       => ['เข้าถึงได้เฉพาะทางเดินเท้า', 'flag'],
        'no_health'     => ['ไม่มีสิทธิการรักษาพยาบาล', 'flag'],
        'chronic'       => ['มีโรคประจำตัว', 'flag'],
        'low_income'    => ['รายได้ต่ำกว่าเกณฑ์ จปฐ.', 'flag'],
        'non_thai'      => ['ไม่มีสัญชาติไทย', 'flag'],
        'no_signal'     => ['อยู่ในจุดไม่มีสัญญาณ', 'flag'],
        'alone'         => ['อยู่ลำพัง (ครัวเรือน 1 คน)', 'flag'],
        'no_assist'     => ['ยังไม่เคยได้รับการช่วยเหลือ', 'flag'],
        'vgroup'        => ['กลุ่มเปราะบาง', 'choice', 'vulnerability_group'],
    ];

    public const SEVERITY = ['high' => ['สูง', '#dc3c3d'], 'medium' => ['กลาง', '#d08a00'], 'low' => ['ต่ำ', '#257de0']];

    public static function choices(string $key): array
    {
        $c = self::CONDITIONS[$key][2] ?? [];

        return is_string($c) ? FormOptions::all()[$c] : $c;
    }

    /** ตรวจ/จัดรูปเงื่อนไขจากฟอร์ม @return list<array{0:string,1:mixed}> */
    public static function clean(array $conds): array
    {
        $out = [];
        foreach ($conds as $c) {
            [$k, $v] = [$c[0] ?? ($c['k'] ?? ''), $c[1] ?? ($c['v'] ?? null)];
            if (! isset(self::CONDITIONS[$k])) {
                continue;
            }
            $type = self::CONDITIONS[$k][1];
            if ($type === 'int') {
                $v = max(0, min(120, (int) $v));
            } elseif ($type === 'choice') {
                if (! in_array((string) $v, array_map('strval', self::choices($k)), true)) {
                    continue;
                }
            } else {
                $v = 1;
            }
            $out[] = [$k, $v];
        }

        return $out;
    }

    /** @return array{0:string,1:array} */
    private static function sql(array $conds): array
    {
        $w = [];
        $p = [];
        foreach ($conds as [$k, $v]) {
            switch ($k) {
                case 'age_min': $w[] = 'r.age >= ?'; $p[] = (int) $v; break;
                case 'age_max': $w[] = 'r.age <= ?'; $p[] = (int) $v; break;
                case 'gender': $w[] = 'r.gender = ?'; $p[] = $v; break;
                case 'moo': $w[] = 'v.moo_no = ?'; $p[] = (int) $v; break;
                case 'vgroup': $w[] = 'r.vulnerability_group = ?'; $p[] = $v; break;
                case 'tier_red': $w[] = "r.alert_tier LIKE 'แดง%'"; break;
                case 'out_of_school': $w[] = "r.school_status IN ('ออกกลางคัน','ไม่เคยเข้าเรียน')"; break;
                case 'no_power': $w[] = "r.electricity_source LIKE '%ไม่มีไฟฟ้า%'"; break;
                case 'no_water': $w[] = "r.water_source LIKE '%ลำห้วย%'"; break;
                case 'no_road': $w[] = "r.road_access LIKE '%ทางเดินเท้า%'"; break;
                case 'no_health': $w[] = "r.health_right LIKE '%ไม่มีสิทธิ%'"; break;
                case 'chronic': $w[] = "r.chronic_disease <> 'ไม่มีโรคประจำตัว'"; break;
                case 'low_income': $w[] = 'r.age >= 18 AND r.jpt_income_pass = 0'; break;
                case 'non_thai': $w[] = "r.nationality <> 'ไทย'"; break;
                case 'no_signal': $w[] = "r.telecom_signal LIKE '%ไม่มีสัญญาณ%'"; break;
                case 'alone': $w[] = "(SELECT COUNT(*) FROM sample_residents m WHERE m.household_id = r.household_id AND m.resident_status = 'active') = 1"; break;
                case 'no_assist': $w[] = 'NOT EXISTS (SELECT 1 FROM assistance_actions a WHERE a.resident_id = r.id)'; break;
            }
        }

        return [$w ? implode(' AND ', $w) : '1=0', $p];
    }

    public static function describe(array $conds): string
    {
        return implode(' · ', array_map(static function ($c) {
            [$k, $v] = $c;
            $def = self::CONDITIONS[$k] ?? [$k, 'flag'];

            return $def[1] === 'flag' ? $def[0] : $def[0] . ' ' . $v;
        }, $conds));
    }

    /** @return list<array{code:string, id:int}> */
    public static function match(array $conds, ?int $scopeMoo = null): array
    {
        [$w, $p] = self::sql($conds);
        if ($scopeMoo !== null) {
            $w .= ' AND v.moo_no = ?';
            $p[] = $scopeMoo;
        }

        return db_connect()->query("SELECT r.id, r.sample_code code FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active' AND {$w} ORDER BY r.vuln_score DESC", $p)->getResultArray();
    }

    public static function all(bool $enabledOnly = false): array
    {
        try {
            $b = db_connect()->table('alert_rules')->orderBy("FIELD(severity,'high','medium','low')", '', false)->orderBy('id');
            if ($enabledOnly) {
                $b->where('enabled', 1);
            }
            $rows = $b->get()->getResultArray();
        } catch (\Throwable) {
            return [];
        }
        foreach ($rows as &$r) {
            $r['cond'] = self::clean(json_decode($r['conditions'], true) ?: []);
            $r['text'] = self::describe($r['cond']);
        }

        return $rows;
    }

    /** สรุปกฎที่เปิดใช้ + จำนวนคนที่เข้าเงื่อนไข (ตามสิทธิ์หมู่ของผู้ใช้) */
    public static function evaluate(?int $scopeMoo = null): array
    {
        $out = [];
        foreach (self::all(true) as $r) {
            $m     = self::match($r['cond'], $scopeMoo);
            $out[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'severity' => $r['severity'], 'text' => $r['text'], 'count' => count($m), 'codes' => array_column(array_slice($m, 0, 12), 'code')];
        }

        return $out;
    }
}

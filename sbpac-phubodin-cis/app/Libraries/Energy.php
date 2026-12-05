<?php

namespace App\Libraries;

/**
 * พลังงานและการเข้าถึงไฟฟ้า
 * บริบท (จากการสอบถามพื้นที่): ไม่มีไฟฟ้า กฟภ. · ใช้โซลาร์เซลล์เป็นหลัก · อยู่ในพื้นที่ป่าทุ่งใหญ่นเรศวร
 * แหล่งไฟฟ้าระดับครัวเรือนผูกกับ sample_residents.electricity_source (ค่าเดียวกับฟอร์มสำรวจ) เพื่อให้คะแนนเปราะบางสอดคล้องกัน
 */
class Energy
{
    /** key => [ป้าย, ค่าใน sample_residents.electricity_source] */
    public const SOURCES = [
        'solar_home' => ['โซลาร์เซลล์ครัวเรือน (Solar Home)', 'โซลาร์เซลล์ครัวเรือน (Solar Home)'],
        'microgrid'  => ['ไมโครกริดพลังงานแสงอาทิตย์ชุมชน', 'ไมโครกริดพลังงานแสงอาทิตย์ชุมชน'],
        'none'       => ['ไม่มีไฟฟ้า (ตะเกียง/ไฟฉาย)', 'ไม่มีไฟฟ้า (ตะเกียง/ไฟฉาย)'],
    ];
    public const STATUS = [
        'working' => 'ใช้งานได้ดี',
        'partial' => 'ใช้ได้บางส่วน (ไฟไม่พอ)',
        'broken'  => 'ชำรุด/ใช้ไม่ได้',
        'none'    => 'ไม่มีระบบ',
    ];
    public const BATTERY = ['good' => 'ดี', 'weak' => 'เสื่อม (เก็บไฟได้น้อย)', 'dead' => 'เสีย', 'none' => 'ไม่มีแบตเตอรี่'];
    public const FUNDERS = ['หน่วยงานภาครัฐ', 'มูลนิธิ/องค์กรเอกชน', 'ซื้อเอง', 'ไม่ทราบ'];
    public const USES    = [
        'light' => 'ไฟส่องสว่าง', 'phone' => 'ชาร์จโทรศัพท์', 'radio' => 'วิทยุ/โทรทัศน์', 'fridge' => 'ตู้เย็น',
        'pump'  => 'ปั๊มน้ำ', 'tools' => 'เครื่องมือประกอบอาชีพ', 'medical' => 'อุปกรณ์การแพทย์',
    ];
    public const BACKUP = ['ตะเกียง/เทียน', 'ไฟฉายใช้ถ่าน', 'เครื่องปั่นไฟ', 'ไม่มี'];
    public const GRID   = [
        'none'    => 'ไม่มีระบบไฟฟ้า กฟภ.',
        'planned' => 'อยู่ระหว่างขออนุญาต/วางแผน',
        'partial' => 'เข้าถึงบางส่วน',
        'full'    => 'เข้าถึงทั่วถึง',
    ];

    public static function sourceKey(?string $residentValue): string
    {
        $v = (string) $residentValue;

        return str_contains($v, 'ไม่มีไฟฟ้า') ? 'none' : (str_contains($v, 'ไมโครกริด') ? 'microgrid' : (str_contains($v, 'โซลาร์') ? 'solar_home' : 'none'));
    }

    /** บริบทพื้นที่ (แก้ได้โดยผู้ดูแล) */
    public static function context(): array
    {
        return [
            ['leaf', 'ที่ดิน', Branding::get('area_land')],
            ['bolt', 'ไฟฟ้า', Branding::get('area_power')],
            ['droplet', 'น้ำใช้', Branding::get('area_water')],
            ['road', 'ถนน', Branding::get('area_road')],
        ];
    }

    /** สรุปทั้งหมดสำหรับหน้า “พลังงานและไฟฟ้า” */
    public static function summary(?int $moo = null): array
    {
        $db  = db_connect();
        $sql = "SELECT h.id, h.house_code, h.house_no, h.subvillage_id, v.moo_no, s.subvillage_name_th sub,
                    e.power_source, e.system_status, e.hours_per_day, e.panel_watt, e.battery_status, e.installed_year, e.funded_by, e.uses, e.backup, e.is_synthetic,
                    m.n, m.red, m.head, m.res_src
                FROM households h
                JOIN villages v ON v.id = h.village_id
                JOIN subvillages s ON s.id = h.subvillage_id
                JOIN (SELECT household_id, COUNT(*) n, SUM(alert_tier LIKE 'แดง%') red,
                        MAX(CASE WHEN relation_to_head = 'หัวหน้าครัวเรือน' THEN CONCAT(prefix, first_name, ' ', last_name) END) head,
                        MAX(electricity_source) res_src
                      FROM sample_residents WHERE resident_status = 'active' AND household_id IS NOT NULL GROUP BY household_id) m ON m.household_id = h.id
                LEFT JOIN household_energy e ON e.household_id = h.id"
            . ($moo ? ' WHERE v.moo_no = ' . (int) $moo : '') . ' ORDER BY v.moo_no, s.id';
        $rows = $db->query($sql)->getResultArray();
        $area = array_column($db->table('subvillage_energy')->get()->getResultArray(), null, 'subvillage_id');

        $k = ['hh' => 0, 'people' => 0, 'solar_home' => 0, 'microgrid' => 0, 'none' => 0, 'working' => 0, 'partial' => 0, 'broken' => 0,
            'people_dark' => 0, 'hours_sum' => 0, 'hours_n' => 0, 'synthetic' => 0, 'grid_hh' => 0, 'unrecorded' => 0];
        $sub = [];
        $hist = ['0' => 0, '1–2' => 0, '3–4' => 0, '5–6' => 0, '7–8' => 0, '9+' => 0];
        $uses = array_fill_keys(array_keys(self::USES), 0);
        $bat  = array_fill_keys(array_keys(self::BATTERY), 0);
        $fund = array_fill_keys(self::FUNDERS, 0);
        $withSys = 0;
        $needs = [];

        foreach ($rows as $r) {
            $src = $r['power_source'] ?? null;
            if ($src === null) {
                $k['unrecorded']++;
                $src = self::sourceKey($r['res_src']);
            }
            $st  = $r['system_status'] ?? ($src === 'none' ? 'none' : 'working');
            $hrs = $r['hours_per_day'] === null ? null : (int) $r['hours_per_day'];
            $n   = (int) $r['n'];
            $sid = (int) $r['subvillage_id'];
            $a   = $area[$sid] ?? null;

            $sub[$sid] ??= [
                'id' => $sid, 'moo' => (int) $r['moo_no'], 'name' => $r['sub'], 'hh' => 0, 'people' => 0,
                'solar_home' => 0, 'microgrid' => 0, 'none' => 0, 'working' => 0, 'partial' => 0, 'broken' => 0, 'hours_sum' => 0, 'hours_n' => 0,
                'grid_status' => $a['grid_status'] ?? 'none', 'grid_km' => $a['grid_distance_km'] ?? null, 'mg_kw' => $a['microgrid_kw'] ?? null,
                'mg_status' => $a['microgrid_status'] ?? null, 'note' => $a['constraint_note'] ?? '', 'area_synthetic' => (int) ($a['is_synthetic'] ?? 0),
            ];
            $s = &$sub[$sid];
            foreach ([&$k, &$s] as &$t) {
                $t['hh']++;
                $t['people'] += $n;
                $t[$src]++;
                if ($st !== 'none') {
                    $t[$st]++;
                }
                if ($hrs !== null && $src !== 'none') {
                    $t['hours_sum'] += $hrs;
                    $t['hours_n']++;
                }
            }
            unset($t, $s);
            if (($sub[$sid]['grid_status']) !== 'none') {
                $k['grid_hh']++;
            }
            $k['synthetic'] += (int) $r['is_synthetic'];
            $dark = $src === 'none' || $st === 'broken';
            if ($dark) {
                $k['people_dark'] += $n;
            }
            if ($src !== 'none') {
                $withSys++;
                $hist[$hrs === null ? '0' : ($hrs === 0 ? '0' : ($hrs <= 2 ? '1–2' : ($hrs <= 4 ? '3–4' : ($hrs <= 6 ? '5–6' : ($hrs <= 8 ? '7–8' : '9+')))))]++;
                foreach (array_filter(explode(',', (string) $r['uses'])) as $u) {
                    if (isset($uses[$u])) {
                        $uses[$u]++;
                    }
                }
                if ($r['battery_status'] && isset($bat[$r['battery_status']])) {
                    $bat[$r['battery_status']]++;
                }
                if ($r['funded_by'] && isset($fund[$r['funded_by']])) {
                    $fund[$r['funded_by']]++;
                }
            }
            if ($dark || ($st === 'partial' && $hrs !== null && $hrs <= 2)) {
                $needs[] = [
                    'id' => (int) $r['id'], 'code' => $r['house_code'], 'house_no' => $r['house_no'], 'moo' => (int) $r['moo_no'], 'sub' => $r['sub'], 'sub_id' => $sid,
                    'head' => $r['head'] ?: '—', 'n' => $n, 'red' => (int) $r['red'],
                    'reason' => $src === 'none' ? 'none' : ($st === 'broken' ? 'broken' : 'low'), 'hours' => $hrs, 'battery' => $r['battery_status'],
                ];
            }
        }
        usort($needs, static fn ($a, $b) => [$a['reason'] === 'low', -$a['red'], -$a['n']] <=> [$b['reason'] === 'low', -$b['red'], -$b['n']]);

        return [
            'kpi'   => $k + ['avg_hours' => $k['hours_n'] ? round($k['hours_sum'] / $k['hours_n'], 1) : null, 'with_sys' => $withSys],
            'sub'   => array_values($sub),
            'hist'  => $hist,
            'uses'  => array_map(static fn ($v) => $withSys ? round($v / $withSys * 100, 1) : 0, $uses),
            'battery' => $bat,
            'funders' => $fund,
            'needs' => $needs,
        ];
    }

    /**
     * บันทึกข้อมูลพลังงานของครัวเรือน และปรับแหล่งไฟฟ้าของสมาชิกทุกคนให้ตรงกัน (คำนวณคะแนนเปราะบางใหม่)
     * คืนจำนวนสมาชิกที่คะแนนเปลี่ยน
     */
    public static function saveHousehold(int $householdId, array $in): int
    {
        $db  = db_connect();
        $src = isset(self::SOURCES[$in['power_source'] ?? '']) ? $in['power_source'] : 'none';
        $st  = $src === 'none' ? 'none' : (isset(self::STATUS[$in['system_status'] ?? '']) && $in['system_status'] !== 'none' ? $in['system_status'] : 'working');
        $int = static fn ($v, $min, $max) => ($v === '' || $v === null || ! is_numeric($v)) ? null : max($min, min($max, (int) $v));
        $uses = array_values(array_intersect(array_keys(self::USES), (array) ($in['uses'] ?? [])));
        $row = [
            'household_id'   => $householdId,
            'power_source'   => $src,
            'system_status'  => $st,
            'hours_per_day'  => $src === 'none' ? 0 : ($st === 'broken' ? 0 : $int($in['hours_per_day'] ?? null, 0, 24)),
            'panel_watt'     => $src === 'solar_home' ? $int($in['panel_watt'] ?? null, 0, 20000) : null,
            'battery_status' => $src === 'solar_home' && isset(self::BATTERY[$in['battery_status'] ?? '']) ? $in['battery_status'] : null,
            'installed_year' => $src === 'none' ? null : $int($in['installed_year'] ?? null, 2500, 2700),
            'funded_by'      => $src !== 'none' && in_array($in['funded_by'] ?? '', self::FUNDERS, true) ? $in['funded_by'] : null,
            'uses'           => $src === 'none' ? null : (implode(',', $uses) ?: null),
            'backup'         => in_array($in['backup'] ?? '', self::BACKUP, true) ? $in['backup'] : null,
            'note'           => mb_substr(trim((string) ($in['note'] ?? '')), 0, 300) ?: null,
            'is_synthetic'   => 0,
            'updated_by'     => session('user')['id'] ?? null,
        ];
        $db->table('household_energy')->replace($row);

        // ให้แหล่งไฟฟ้าของสมาชิกตรงกับบ้าน → คะแนนเปราะบางสอดคล้อง
        $value   = self::SOURCES[$src][1];
        $changed = 0;
        foreach ($db->table('sample_residents')->where(['household_id' => $householdId, 'resident_status' => 'active'])->get()->getResultArray() as $m) {
            if ($m['electricity_source'] === $value) {
                continue;
            }
            $m2 = array_merge($m, ['electricity_source' => $value]);
            $ev = VulnerabilityScorer::evaluate($m2);
            $db->table('sample_residents')->where('id', $m['id'])->update(['electricity_source' => $value, 'vuln_score' => $ev['score'], 'alert_tier' => $ev['tier']]);
            Monitoring::logChanges((int) $m['id'], ['electricity_source' => $m['electricity_source'], 'vuln_score' => $m['vuln_score']], ['electricity_source' => $value, 'vuln_score' => $ev['score']]);
            if ((int) $ev['score'] !== (int) $m['vuln_score']) {
                Monitoring::recordScore((int) $m['id'], $ev['score'], $ev['tier'], 'energy');
                $changed++;
            }
        }

        return $changed;
    }

    public static function household(int $householdId): ?array
    {
        return db_connect()->table('household_energy')->where('household_id', $householdId)->get()->getRowArray();
    }
}

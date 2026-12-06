<?php

namespace App\Libraries;

/**
 * ตรวจคุณภาพข้อมูล: ช่องว่าง ข้อมูลซ้ำ ค่าผิดปกติ ข้อมูลเก่า ความยินยอม และค้างอนุมัติ
 * แต่ละรายการคืน [key, label, group, severity, hint, count, rows(ตัวอย่างไม่เกิน $limit แถว)]
 */
class DataQuality
{
    public const GROUPS = [
        'missing'  => 'ข้อมูลไม่ครบ',
        'dup'      => 'อาจซ้ำกัน',
        'logic'    => 'ค่าขัดแย้ง/ผิดปกติ',
        'stale'    => 'ข้อมูลเก่า / ค้างดำเนินการ',
        'consent'  => 'ความยินยอม PDPA',
    ];

    private ?int $scopeMoo;

    public function __construct(?int $scopeMoo = null)
    {
        $this->scopeMoo = $scopeMoo;
    }

    public static function forCurrentUser(): self
    {
        $u = session('user');

        return new self(isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null);
    }

    /** นิยามการตรวจ: [key, กลุ่ม, ระดับ, ชื่อ, คำแนะนำ, เงื่อนไข SQL บน r] */
    private function checks(): array
    {
        $round = Monitoring::currentRound();
        $since = $round['start_date'] ?? date('Y-m-d', strtotime('-12 months'));
        $year  = (int) date('Y') + 543;
        $db    = db_connect();
        $s     = static fn (string $v) => $db->escape($v);

        // ชื่อที่ออกเสียงเหมือนกันแต่สะกดต่างกัน (ต้องมีคอลัมน์ first_key/last_key จาก database/09_*.sql)
        static $keys = null;
        $keys ??= $db->fieldExists('first_key', 'sample_residents');
        $sound = $keys ? [['dup_sound', 'dup', 'medium', 'ชื่อออกเสียงเหมือนกันแต่สะกดต่างกัน (หมู่บ้านเดียวกัน อายุต่างไม่เกิน 2 ปี)', 'ชื่อชาติพันธุ์ถอดเป็นอักษรไทยได้หลายแบบ — ตรวจว่าเป็นคนเดียวกันหรือไม่ แล้วแก้ให้สะกดตรงกับเอกสาร',
            "r.first_key <> '' AND r.last_key <> '' AND EXISTS (SELECT 1 FROM sample_residents d WHERE d.id <> r.id AND d.resident_status = 'active' AND d.village_id = r.village_id AND d.first_key = r.first_key AND d.last_key = r.last_key AND NOT (d.first_name = r.first_name AND d.last_name = r.last_name) AND ABS(CAST(d.age AS SIGNED) - CAST(r.age AS SIGNED)) <= 2)"]] : [];

        return [
            ['no_gps', 'missing', 'medium', 'ไม่มีพิกัดบ้าน', 'เปิดแก้ไขแล้วกด “ใช้ตำแหน่งปัจจุบัน” ขณะอยู่ที่บ้าน', 'r.latitude IS NULL OR r.longitude IS NULL OR r.latitude = 0'],
            ['no_house', 'missing', 'low', 'ไม่มีบ้านเลขที่', 'ระบุบ้านเลขที่ เพื่อจัดคนเข้าครัวเรือนได้ถูกต้อง', "r.house_no LIKE '-/%'"],
            ['no_lastname', 'missing', 'low', 'ไม่มีนามสกุล', 'ตรวจเอกสารทะเบียน หากไม่มีนามสกุลจริงให้คงไว้', "r.last_name = '(ไม่มีนามสกุล)' OR r.last_name = ''"],
            ['no_income', 'missing', 'medium', 'ผู้ใหญ่มีอาชีพแต่รายได้เป็น 0', 'สอบถามรายได้เฉลี่ยต่อเดือน (รวมรายได้ที่ไม่เป็นตัวเงินโดยประมาณ)', "r.age >= 18 AND (r.monthly_income_thb IS NULL OR r.monthly_income_thb = 0) AND r.occupation NOT LIKE '%ไม่มีอาชีพ%' AND r.occupation NOT LIKE '%นักเรียน%'"],
            ['no_school', 'missing', 'medium', 'เด็ก 3–17 ปี ไม่มีสถานะการเรียน', 'บันทึกสถานะการเรียน/สถานศึกษา', 'r.age BETWEEN 3 AND 17 AND (r.school_status IS NULL OR r.school_status = \'\')'],

            ['dup_name', 'dup', 'high', 'ชื่อ–นามสกุล–ปีเกิดตรงกันในหมู่บ้านเดียวกัน', 'ตรวจว่าเป็นคนเดียวกันหรือไม่ หากซ้ำให้แจ้งผู้ดูแลเพื่อรวมข้อมูล',
                "EXISTS (SELECT 1 FROM sample_residents d WHERE d.id <> r.id AND d.resident_status = 'active' AND d.village_id = r.village_id AND d.first_name = r.first_name AND d.last_name = r.last_name AND ABS(CAST(d.birth_year_be AS SIGNED) - CAST(r.birth_year_be AS SIGNED)) <= 1)"],
            ...$sound,
            ['age_odd', 'logic', 'high', 'อายุผิดปกติ (มากกว่า 100 ปี)', 'ตรวจปีเกิดจากเอกสาร', 'r.age > 100'],
            ['birth_mismatch', 'logic', 'medium', 'อายุไม่ตรงกับปีเกิด', 'แก้อายุหรือปีเกิดให้สอดคล้องกัน', "r.birth_year_be IS NOT NULL AND ABS(({$year} - CAST(r.birth_year_be AS SIGNED)) - CAST(r.age AS SIGNED)) > 1"],
            ['kid_degree', 'logic', 'high', 'อายุต่ำกว่า 15 ปี แต่ระดับการศึกษาสูงกว่า ม.3', 'ตรวจระดับการศึกษา', "r.age < 15 AND (r.education_level LIKE '%ม.6%' OR r.education_level LIKE '%ปวช%' OR r.education_level LIKE '%ปริญญา%' OR r.education_level LIKE '%อนุปริญญา%')"],
            ['adult_preschool', 'logic', 'medium', 'อายุ 18 ปีขึ้นไป แต่สถานะ “ยังไม่ถึงวัยเรียน”', 'แก้สถานะการเรียน', "r.age >= 18 AND r.school_status = 'ยังไม่ถึงวัยเรียน'"],
            ['elder_group', 'logic', 'low', 'กลุ่ม “ผู้สูงอายุ” แต่อายุต่ำกว่า 60 ปี', 'ตรวจกลุ่มเปราะบางหรืออายุ', "r.vulnerability_group LIKE 'ผู้สูงอายุ%' AND r.age < 60"],
            ['income_odd', 'logic', 'medium', 'รายได้สูงผิดปกติ (เกิน 100,000 บาท/เดือน)', 'อาจกรอกเป็นรายปี — แปลงเป็นรายเดือน', 'r.monthly_income_thb > 100000'],
            ['gps_far', 'logic', 'medium', 'พิกัดอยู่นอกพื้นที่โครงการ', 'พิกัดอาจคลาดเคลื่อน ตรวจแล้วบันทึกใหม่', 'r.latitude IS NOT NULL AND r.latitude <> 0 AND (r.latitude NOT BETWEEN 14.9 AND 15.9 OR r.longitude NOT BETWEEN 98.1 AND 99.0)'],

            ['stale', 'stale', 'medium', 'ไม่ได้สำรวจในรอบปัจจุบัน' . ($round ? ' (' . $round['code'] . ')' : ''), 'มอบหมายงานภาคสนามเพื่อสำรวจซ้ำ', 'r.last_surveyed_at IS NULL OR r.last_surveyed_at < ' . $s($since)],
            ['pending_old', 'stale', 'high', 'รออนุมัติเกิน 14 วัน', 'นักวิเคราะห์ตรวจสอบและอนุมัติ', "r.workflow_status LIKE '%Pending%' AND r.created_at < " . $s(date('Y-m-d H:i:s', strtotime('-14 days')))],

            ['consent_pending', 'consent', 'high', 'ยังไม่มีบันทึกความยินยอม', 'ขอความยินยอมในการสำรวจครั้งถัดไป แล้วบันทึกในโปรไฟล์', "r.consent_status = 'pending'"],
            ['consent_refused', 'consent', 'high', 'ปฏิเสธ/ถอนความยินยอม', 'จำกัดการใช้ข้อมูลเฉพาะที่กฎหมายอนุญาต และพิจารณาลบข้อมูลที่ไม่จำเป็น', "r.consent_status IN ('refused','withdrawn')"],
        ];
    }

    /** รหัสทั้งหมดที่เข้ารายการตรวจ (ใช้กรองหน้าทะเบียน ?dq=) */
    public function codes(string $key): array
    {
        foreach ($this->checks() as $c) {
            if ($c[0] === $key) {
                $scope = $this->scopeMoo !== null ? ' AND v.moo_no = ' . (int) $this->scopeMoo : '';

                return ['label' => $c[3], 'codes' => array_column(db_connect()->query("SELECT r.sample_code FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$scope} AND ({$c[5]})")->getResultArray(), 'sample_code')];
            }
        }

        return ['label' => '', 'codes' => []];
    }

    public function run(bool $withRows = true, int $limit = 40): array
    {
        $db    = db_connect();
        $scope = $this->scopeMoo !== null ? ' AND v.moo_no = ' . (int) $this->scopeMoo : '';
        $out   = [];
        ThaiName::backfill(); // ระเบียนที่ยังไม่มีคีย์เสียง (เช่น นำเข้าตรงเข้าฐานข้อมูล)
        $total = $db->query("SELECT COUNT(*) n FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$scope}")->getRow('n');
        foreach ($this->checks() as [$key, $group, $sev, $label, $hint, $cond]) {
            $base = "FROM sample_residents r JOIN villages v ON v.id = r.village_id JOIN subvillages s ON s.id = r.subvillage_id WHERE r.resident_status = 'active'{$scope} AND ({$cond})";
            $n    = (int) $db->query("SELECT COUNT(*) n {$base}")->getRow('n');
            $rows = [];
            if ($withRows && $n) {
                $rows = array_map(static fn ($r) => [
                    'code' => $r['sample_code'], 'name' => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'], 'moo' => (int) $r['moo_no'],
                    'sub' => $r['subvillage_name_th'], 'age' => (int) $r['age'], 'house' => $r['house_no'], 'hh' => (int) $r['household_id'],
                    'detail' => self::detail($key, $r),
                ], $db->query("SELECT r.*, v.moo_no, s.subvillage_name_th {$base} ORDER BY v.moo_no, r.first_name LIMIT " . max(1, $limit))->getResultArray());
            }
            $out[] = ['key' => $key, 'group' => $group, 'severity' => $sev, 'label' => $label, 'hint' => $hint, 'count' => $n, 'rows' => $rows];
        }

        // คะแนนคุณภาพ: สัดส่วนคนที่ไม่มีปัญหาระดับ high/medium (นับไม่ซ้ำ)
        $conds = array_map(static fn ($c) => '(' . $c[5] . ')', array_filter($this->checks(), static fn ($c) => $c[2] !== 'low'));
        $bad   = (int) $db->query("SELECT COUNT(*) n FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$scope} AND (" . implode(' OR ', $conds) . ')')->getRow('n');

        return ['checks' => $out, 'total' => (int) $total, 'clean' => (int) $total - $bad, 'score' => $total ? round(($total - $bad) / $total * 100, 1) : 100];
    }

    /** รายชื่อที่ออกเสียงเหมือนกับระเบียนนี้ (แสดงในหน้าคุณภาพข้อมูล) */
    private static function soundMates(array $r): string
    {
        $rows = db_connect()->query("SELECT sample_code, first_name, last_name, age FROM sample_residents WHERE id <> ? AND resident_status = 'active' AND village_id = ? AND first_key = ? AND last_key = ? AND NOT (first_name = ? AND last_name = ?) AND ABS(CAST(age AS SIGNED) - ?) <= 2 LIMIT 3",
            [$r['id'], $r['village_id'], $r['first_key'], $r['last_key'], $r['first_name'], $r['last_name'], (int) $r['age']])->getResultArray();

        return 'คล้าย ' . implode(', ', array_map(static fn ($d) => $d['sample_code'] . ' ' . $d['first_name'] . ' ' . $d['last_name'] . ' (' . $d['age'] . ')', $rows));
    }

    private static function detail(string $key, array $r): string
    {
        return match ($key) {
            'no_income', 'income_odd' => $r['occupation'] . ' · ' . number_format((float) $r['monthly_income_thb']) . ' บาท',
            'birth_mismatch' => 'อายุ ' . $r['age'] . ' · ปีเกิด ' . $r['birth_year_be'],
            'kid_degree' => $r['education_level'],
            'adult_preschool', 'no_school' => (string) ($r['school_status'] ?: 'ว่าง'),
            'elder_group' => $r['vulnerability_group'],
            'gps_far' => $r['latitude'] . ', ' . $r['longitude'],
            'stale' => $r['last_surveyed_at'] ? 'สำรวจล่าสุด ' . thdate(substr($r['last_surveyed_at'], 0, 10)) : 'ยังไม่เคยบันทึกวันที่สำรวจ',
            'pending_old' => 'บันทึกเมื่อ ' . thdate(substr($r['created_at'], 0, 10)),
            'consent_pending', 'consent_refused' => Monitoring::CONSENT[$r['consent_status']] ?? $r['consent_status'],
            'dup_cid' => $r['masked_cid'],
            'dup_sound' => self::soundMates($r),
            default => $r['legal_card_type'] ?? '',
        };
    }
}

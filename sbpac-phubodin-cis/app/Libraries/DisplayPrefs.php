<?php

namespace App\Libraries;

/**
 * ผู้ดูแลเลือกซ่อน ส่วน/กราฟ · คอลัมน์ตาราง · ช่องข้อมูลในโปรไฟล์ ในหน้าหมวด “ข้อมูลพื้นที่” (ตั้งค่า → การแสดงผล)
 *
 * วิธีทำเครื่องหมายใน view (รายการในหน้าตั้งค่าอ่านจากเครื่องหมายเหล่านี้เอง ไม่ต้องลงทะเบียนซ้ำ):
 *   <section<?= hide_attr('villages.sampling', 'ตารางจัดสรรกลุ่มตัวอย่าง') ?> ...>   ส่วนหรือการ์ด
 *   <th<?= col_attr('residents.age', 'อายุ') ?>>อายุ</th>                           คอลัมน์ (ใส่ที่หัวตาราง ช่องในแถวซ่อนตามตำแหน่งเอง)
 *   chart_card('popLine', 'ชื่อกราฟ', ...)                                         กราฟ (คีย์ chart.popLine อัตโนมัติ)
 * ตารางที่มีคอลัมน์ซ่อนได้ ต้องมี data-tbl="ชื่อ" ที่ <table>
 * ซ่อนสำหรับทุกบทบาท (รวมผู้ดูแล) · ผู้ดูแลเห็นแถบแจ้งจำนวนที่ซ่อนพร้อมลิงก์ไปตั้งค่า
 */
class DisplayPrefs
{
    /** หน้าที่ตั้งค่าการแสดงผลได้ (แดชบอร์ดสถานการณ์ + หมวด “ข้อมูลพื้นที่”) → [ชื่อ, ไฟล์ view ที่อ่านเครื่องหมาย] */
    public const PAGES = [
        'dashboard'  => ['แดชบอร์ดสถานการณ์', ['dashboard/index']],
        'villages'   => ['ข้อมูลหมู่บ้าน', ['villages/index', 'villages/detail']],
        'residents'  => ['ข้อมูลประชากรรายบุคคล', ['residents/index']],
        'households' => ['บ้านและครัวเรือน', ['households/index', 'households/show', 'energy/_household_card']],
        'population' => ['การเปลี่ยนแปลงประชากร', ['population/index']],
        'education'  => ['การศึกษา', ['education/index', 'education/_overview']],
        'energy'     => ['พลังงานและไฟฟ้า', ['energy/index']],
        'occupations'   => ['อาชีพ', ['participation/occupations']],
        'participation' => ['การเข้าร่วมโครงการ', ['participation/projects']],
    ];

    /** ช่องข้อมูลในโปรไฟล์ 360° (หน้าทะเบียนประชากร) — ใช้ทั้งแสดงผลและรายการในหน้าตั้งค่า */
    public const PROFILE_LABELS = [
        'house_no' => 'บ้านเลขที่', 'prefix' => 'คำนำหน้า', 'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'birth_year_be' => 'ปีเกิด (พ.ศ.)', 'ethnicity' => 'ชาติพันธุ์',
        'nationality' => 'สัญชาติ', 'legal_card_type' => 'เอกสารทะเบียนราษฎร', 'education_level' => 'ระดับการศึกษา', 'thai_literacy' => 'การใช้ภาษาไทย',
        'school_status' => 'สถานะการเรียน', 'grade_level' => 'ชั้นที่เรียน', 'school_name' => 'สถานศึกษา', 'travel_mode' => 'การเดินทางไปเรียน',
        'travel_minutes' => 'เวลาเดินทาง (นาที)', 'dropout_reason' => 'สาเหตุที่ไม่ได้เรียน', 'edu_support' => 'การสนับสนุนการศึกษา',
        'occ_detail' => 'อาชีพ (ประเภท › อาชีพ)', 'occupation' => 'กลุ่มอาชีพมาตรฐาน', 'monthly_income_thb' => 'รายได้ต่อเดือน', 'jpt_income_pass' => 'เกณฑ์รายได้ จปฐ.', 'household_size' => 'สมาชิกครัวเรือน',
        'health_right' => 'สิทธิการรักษาพยาบาล', 'chronic_disease' => 'โรคประจำตัว', 'vulnerability_group' => 'กลุ่มเปราะบาง',
        'electricity_source' => 'แหล่งไฟฟ้า', 'water_source' => 'แหล่งน้ำ', 'road_access' => 'การสัญจร', 'telecom_signal' => 'สัญญาณสื่อสาร',
        'foundation_project' => 'โครงการมูลนิธิฯ ที่เข้าร่วม', 'alert_tier' => 'ระดับแจ้งเตือน', 'workflow_status' => 'สถานะการตรวจสอบ',
        'latitude' => 'ละติจูด', 'longitude' => 'ลองจิจูด', 'created_at' => 'บันทึกเมื่อ', 'updated_at' => 'แก้ไขล่าสุด', 'gender' => 'เพศ', 'age' => 'อายุ',
    ];

    public const PROFILE_GROUPS = [
        ['t' => 'ข้อมูลบุคคลและสถานะทางทะเบียน', 'k' => ['prefix', 'first_name', 'last_name', 'gender', 'age', 'birth_year_be', 'nationality', 'legal_card_type', 'ethnicity', 'house_no']],
        ['t' => 'การศึกษา', 'k' => ['school_status', 'grade_level', 'school_name', 'travel_mode', 'travel_minutes', 'dropout_reason', 'edu_support', 'education_level', 'thai_literacy']],
        ['t' => 'อาชีพและเศรษฐกิจครัวเรือน', 'k' => ['occ_detail', 'occupation', 'monthly_income_thb', 'jpt_income_pass', 'household_size']],
        ['t' => 'สุขภาพและกลุ่มเปราะบาง', 'k' => ['health_right', 'chronic_disease', 'vulnerability_group', 'alert_tier']],
        ['t' => 'โครงสร้างพื้นฐานและการบูรณาการ', 'k' => ['electricity_source', 'water_source', 'road_access', 'telecom_signal', 'foundation_project', 'workflow_status']],
        ['t' => 'พิกัดและประวัติข้อมูล', 'k' => ['latitude', 'longitude', 'created_at', 'updated_at']],
    ];

    private static ?array $hidden = null;

    /**
     * คีย์ที่ซ่อนอยู่สำหรับผู้ใช้คนปัจจุบัน (เป็น set: key => true)
     *  1) โหมดดูตัวอย่างของผู้ดูแล (ยังไม่บันทึก) — เฉพาะคำขอที่มี ?dp_preview=1
     *  2) ชุดเฉพาะบทบาทของผู้ใช้ (display_roles) ถ้าผู้ดูแลตั้งไว้
     *  3) ชุดหลักของทุกบทบาท (display_hidden)
     */
    public static function hidden(): array
    {
        if (self::$hidden === null) {
            $preview = self::preview();
            $list    = $preview !== null ? $preview['keys'] : (self::roleSets()[session('user')['role'] ?? ''] ?? self::baseList());
            self::$hidden = array_fill_keys(array_filter($list, 'is_string'), true);
        }

        return self::$hidden;
    }

    /** ชุดหลัก (ทุกบทบาท) */
    public static function baseList(): array
    {
        $list = json_decode(Branding::get('display_hidden') ?: '[]', true);

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    /** ชุดเฉพาะบทบาท: role => [keys] (บทบาทที่ไม่มีในนี้ใช้ชุดหลัก) */
    public static function roleSets(): array
    {
        $m = json_decode(Branding::get('display_roles') ?: '{}', true);
        $out = [];
        foreach (is_array($m) ? $m : [] as $r => $keys) {
            if (isset(NavMenu::ROLES[$r]) && is_array($keys)) {
                $out[$r] = array_values(array_filter($keys, 'is_string'));
            }
        }

        return $out;
    }

    /** ชุดที่ใช้กับบทบาทหนึ่ง ('' = ชุดหลัก) */
    public static function listFor(string $role): array
    {
        return $role !== '' ? (self::roleSets()[$role] ?? self::baseList()) : self::baseList();
    }

    /** ข้อมูลโหมดดูตัวอย่าง ['keys' => [...], 'role' => '', 'page' => ''] หรือ null */
    public static function preview(): ?array
    {
        if ((session('user')['role'] ?? '') !== 'super_admin' || service('request')->getGet('dp_preview') !== '1') {
            return null;
        }
        $p = session('dp_preview');

        return is_array($p) && isset($p['keys']) ? $p : null;
    }

    public static function isHidden(string $key): bool
    {
        return isset(self::hidden()[$key]);
    }

    /** คีย์ที่ถูกต้องทั้งหมด (กันค่าแปลกปลอม) */
    public static function clean(array $keys): array
    {
        $valid = [];
        foreach (self::catalog() as $p) {
            foreach ($p['groups'] as $items) {
                $valid += $items;
            }
        }
        $keep = array_values(array_unique(array_filter($keys, static fn ($k) => is_string($k) && isset($valid[$k]))));
        sort($keep);

        return $keep;
    }

    /**
     * บันทึก: $role = '' → ชุดหลัก · $role = บทบาท + $own = true → ชุดเฉพาะบทบาท · $own = false → บทบาทนั้นกลับไปใช้ชุดหลัก
     */
    public static function save(array $keys, string $role = '', bool $own = true): int
    {
        $keep = self::clean($keys);
        if ($role === '') {
            Branding::save(['display_hidden' => json_encode($keep, JSON_UNESCAPED_UNICODE)]);
        } elseif (isset(NavMenu::ROLES[$role])) {
            $sets = self::roleSets();
            if ($own) {
                $sets[$role] = $keep;
            } else {
                unset($sets[$role]);
            }
            ksort($sets);
            Branding::save(['display_roles' => $sets ? json_encode($sets, JSON_UNESCAPED_UNICODE) : '{}']);
        }
        self::$hidden = null;

        return count($keep);
    }

    /** คอลัมน์ตารางรายชื่อ → ฟิลด์ข้อมูลจริง (ใช้ตัดออกจาก CSV / API / รายงาน) */
    public const COL_FIELDS = [
        'residents.col_area'   => ['moo_no', 'subvillage_name_th'],
        'residents.col_age'    => ['age', 'gender'],
        'residents.col_nat'    => ['nationality'],
        'residents.col_occ'    => ['occupation'],
        'residents.col_income' => ['monthly_income_thb'],
        'residents.col_score'  => ['vuln_score'],
        'residents.col_status' => ['workflow_status'],
    ];

    /** ฟิลด์ใน ResidentService::present() ที่ตรงกับฟิลด์ฐานข้อมูล */
    private const PRESENT_KEYS = [
        'moo_no' => 'moo', 'subvillage_name_th' => 'subvillage', 'house_no' => 'house_no', 'gender' => 'gender', 'age' => 'age',
        'nationality' => 'nationality', 'occupation' => 'occupation', 'monthly_income_thb' => 'income', 'vuln_score' => 'score',
        'legal_card_type' => 'legal', 'vulnerability_group' => 'vgroup', 'latitude' => 'lat', 'longitude' => 'lng',
    ];

    /** ส่วนในโปรไฟล์ → คีย์ในคำตอบ API รายบุคคล และค่าว่างที่ใส่แทน (หน้าเว็บอ่านค่าเหล่านี้ได้โดยไม่ error) */
    private const PROFILE_PARTS = [
        'residents.p_score' => ['breakdown' => []], 'residents.p_household' => ['household' => null], 'residents.p_changes' => ['changes' => null],
        'residents.p_history' => ['history' => [], 'consent' => null], 'residents.p_registry' => ['registry' => null],
    ];

    /** ฟิลด์ข้อมูลบุคคลที่ถูกซ่อน (จากคอลัมน์ตาราง + ช่องโปรไฟล์) — set: field => true */
    public static function hiddenFields(): array
    {
        $out = [];
        foreach (array_keys(self::hidden()) as $k) {
            if (str_starts_with($k, 'residents.profile.')) {
                $out[substr($k, 18)] = true;
            } elseif (isset(self::COL_FIELDS[$k])) {
                $out += array_fill_keys(self::COL_FIELDS[$k], true);
            }
        }

        return $out;
    }

    /** ลบข้อมูลที่ซ่อนออกจากผลของ ResidentService::present() ก่อนส่งให้เบราว์เซอร์ */
    public static function scrubResident(array $r): array
    {
        foreach (self::hiddenFields() as $f => $_) {
            unset($r['fields'][$f]);
            if (isset(self::PRESENT_KEYS[$f]) && array_key_exists(self::PRESENT_KEYS[$f], $r)) {
                $r[self::PRESENT_KEYS[$f]] = null;
            }
        }
        if (isset($r['fields']) && ! empty(self::hiddenFields()['first_name']) && ! empty(self::hiddenFields()['last_name'])) {
            // ชื่อ-สกุลซ่อนทั้งคู่ → ไม่ส่งชื่อเต็มด้วย
            $r['name'] = '';
        }
        foreach (self::PROFILE_PARTS as $k => $parts) {
            if (self::isHidden($k)) {
                foreach ($parts as $part => $empty) {
                    if (array_key_exists($part, $r)) {
                        $r[$part] = $empty;
                    }
                }
            }
        }

        return $r;
    }

    /** กลุ่มช่องโปรไฟล์ที่เหลือหลังซ่อน (กลุ่มที่ว่างทั้งกลุ่มถูกตัดออก) */
    public static function profileGroups(): array
    {
        $out = [];
        foreach (self::PROFILE_GROUPS as $g) {
            // ซ่อนทั้งช่องที่เลือกซ่อนตรง ๆ และฟิลด์ที่ถูกซ่อนผ่านคอลัมน์ตาราง (เช่น ซ่อนคอลัมน์อายุ → ไม่แสดงอายุในโปรไฟล์ด้วย)
            $k = array_values(array_filter($g['k'], static fn ($f) => ! isset(self::hiddenFields()[$f])));
            if ($k) {
                $out[] = ['t' => $g['t'], 'k' => $k];
            }
        }

        return $out;
    }

    /**
     * รายการที่ซ่อนได้ทั้งหมด อ่านจากเครื่องหมายในไฟล์ view
     *
     * @return array<string, array{label:string, groups:array<string, array<string,string>>}>
     *         page => [label, groups => ['ส่วนและกราฟ' => [key => label], 'คอลัมน์ในตาราง' => ..., 'ช่องข้อมูลในโปรไฟล์' => ...]]
     */
    public static function catalog(): array
    {
        $out = [];
        foreach (self::PAGES as $page => [$label, $views]) {
            $sec = $col = [];
            foreach ($views as $v) {
                $src = (string) @file_get_contents(APPPATH . 'Views/' . $v . '.php');
                preg_match_all("/hide_attr\\('([^']+)',\\s*'([^']+)'/u", $src, $m, PREG_SET_ORDER);
                foreach ($m as [, $k, $l]) {
                    $sec[$k] = $l;
                }
                preg_match_all("/chart_card\\('([^']+)',\\s*'([^']+)'/u", $src, $m, PREG_SET_ORDER);
                foreach ($m as [, $id, $t]) {
                    $sec['chart.' . $id] = 'กราฟ: ' . $t;
                }
                // ตัวช่วย $chart('id', 'ลำดับ', 'ชื่อกราฟ', ...) ในหน้าแดชบอร์ด
                preg_match_all("/\\\$chart\\('([^']+)',\\s*'(\\d+)',\\s*'([^']+)'/u", $src, $m, PREG_SET_ORDER);
                foreach ($m as [, $id, $no, $t]) {
                    $sec['chart.' . $id] = 'กราฟที่ ' . (int) $no . ': ' . $t;
                }
                preg_match_all("/col_attr\\('([^']+)',\\s*'([^']+)'/u", $src, $m, PREG_SET_ORDER);
                foreach ($m as [, $k, $l]) {
                    $col[$k] = $l;
                }
            }
            $groups = array_filter(['ส่วนและกราฟ' => $sec, 'คอลัมน์ในตาราง' => $col]);
            if ($page === 'residents') {
                $groups['ช่องข้อมูลในโปรไฟล์รายบุคคล'] = [];
                foreach (self::PROFILE_GROUPS as $g) {
                    foreach ($g['k'] as $f) {
                        $groups['ช่องข้อมูลในโปรไฟล์รายบุคคล']['residents.profile.' . $f] = $g['t'] . ' › ' . (self::PROFILE_LABELS[$f] ?? $f);
                    }
                }
            }
            $out[$page] = ['label' => $label, 'groups' => $groups];
        }

        return $out;
    }
}

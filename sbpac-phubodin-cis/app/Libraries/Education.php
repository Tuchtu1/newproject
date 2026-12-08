<?php

namespace App\Libraries;

/**
 * การศึกษาในพื้นที่: สถานะการเรียนรายบุคคล สถานศึกษา การเดินทาง เด็กนอกระบบ และการรู้หนังสือ
 */
class Education
{
    public const STATUSES = ['ยังไม่ถึงวัยเรียน', 'กำลังเรียน', 'ออกกลางคัน', 'ไม่เคยเข้าเรียน', 'จบการศึกษา/ไม่ได้เรียนต่อ'];

    public const REASONS = [
        'ช่วยงานครอบครัว/ทำไร่',
        'ออกไปทำงานรับจ้างนอกพื้นที่',
        'ค่าใช้จ่ายในการเรียน/การเดินทาง',
        'โรงเรียนไกล/ไม่มีระดับชั้นที่ต่อได้ใกล้บ้าน',
        'ปัญหาสถานะบุคคล/เอกสาร',
        'แต่งงาน/ตั้งครรภ์ก่อนวัยอันควร',
        'เรียนไม่ทัน/อุปสรรคด้านภาษา',
        'เจ็บป่วย/ความพิการ',
    ];

    /** แนวทางช่วยเหลือที่แนะนำตามสาเหตุ (หน่วยงานหลัก) */
    public const ACTIONS = [
        'ช่วยงานครอบครัว/ทำไร่'                      => ['ทุนเสมอภาค + ครูเยี่ยมบ้าน ทำข้อตกลงกับผู้ปกครอง', 'โรงเรียน / กสศ.'],
        'ออกไปทำงานรับจ้างนอกพื้นที่'                 => ['ชวนกลับเรียน กศน. แบบเรียนควบคู่ทำงาน + เทียบโอนประสบการณ์', 'สกร./กศน.'],
        'ค่าใช้จ่ายในการเรียน/การเดินทาง'             => ['ทุนการศึกษา + ค่าเดินทาง/อุปกรณ์', 'กสศ. / มูลนิธิภูบดินทร์ฯ'],
        'โรงเรียนไกล/ไม่มีระดับชั้นที่ต่อได้ใกล้บ้าน' => ['หอพักนักเรียน / รถรับส่ง / ทุนค่าเดินทาง', 'สพฐ. / อบต.'],
        'ปัญหาสถานะบุคคล/เอกสาร'                      => ['ประสานอำเภอพิสูจน์สถานะ · โรงเรียนรับเข้าเรียนได้แม้ไม่มีหลักฐานทะเบียนราษฎร', 'อำเภอ / โรงเรียน'],
        'แต่งงาน/ตั้งครรภ์ก่อนวัยอันควร'              => ['กศน./เรียนทางไกล + ดูแลสุขภาพแม่และเด็ก', 'สกร./กศน. / รพ.สต.'],
        'เรียนไม่ทัน/อุปสรรคด้านภาษา'                 => ['สอนซ่อมเสริม + ครูผู้ช่วยภาษาแม่ (ทวิภาษา)', 'โรงเรียน / ศศช.'],
        'เจ็บป่วย/ความพิการ'                          => ['ส่งต่อศูนย์การศึกษาพิเศษ + บริการสุขภาพ', 'ศูนย์การศึกษาพิเศษ / สาธารณสุข'],
    ];

    public const MODES = ['เดินเท้า', 'รถจักรยานยนต์ (ผู้ปกครองรับส่ง)', 'รถรับส่งนักเรียน', 'เรือ', 'พักหอพัก/โรงเรียนประจำ', 'เรียนทางไกล/ออนไลน์'];

    public const SUPPORTS = ['อาหารกลางวัน', 'ทุนเสมอภาค กสศ.', 'ทุนมูลนิธิภูบดินทร์ฯ', 'อุปกรณ์การเรียน/ชุดนักเรียน', 'หอพัก/ค่าเดินทาง', 'ทุน อบต./หน่วยงานอื่น'];

    /** สถานะการเรียนที่ “ไม่อยู่ในระบบการศึกษา” */
    public const OUT = ['ออกกลางคัน', 'ไม่เคยเข้าเรียน'];

    /** การรู้หนังสือภาษาไทย 3 กลุ่ม */
    public const LIT_GROUPS = [
        'อ่านเขียนได้'        => ['ฟัง-พูด-อ่าน-เขียนคล่อง', 'ฟัง-พูด-อ่าน-เขียนได้'],
        'อ่านเขียนได้บ้าง'     => ['ฟัง-พูดได้ อ่านเขียนเล็กน้อย', 'ฟัง-พูดได้ อ่านเขียนติดขัด'],
        'อ่านเขียนไม่ได้'      => ['ฟัง-พูดไทยได้ อ่านเขียนไม่ได้', 'ภาษากะเหรี่ยงเป็นหลัก', 'สื่อสารภาษากะเหรี่ยงเป็นหลัก'],
    ];

    /** ลำดับระดับการศึกษา (ใช้หาการศึกษาสูงสุดของครอบครัว) */
    public const LEVEL_RANK = [
        'ไม่ได้รับการศึกษาในระบบ' => 0, 'กำลังศึกษาประถม / ศศช.' => 1, 'ศศช. / กศน.พื้นที่สูง' => 1, 'ประถมศึกษา' => 2,
        'มัธยมต้น' => 3, 'มัธยมต้น / กศน.' => 3, 'มัธยมปลาย / ปวช.' => 4, 'อนุปริญญา / ป.ตรี' => 5,
    ];
    public const RANK_LABEL = ['ไม่ได้เรียนในระบบ', 'ศศช./กำลังเรียนประถม', 'ประถมศึกษา', 'มัธยมต้น', 'มัธยมปลาย/ปวช.', 'อนุปริญญา/ป.ตรี'];

    /** ชั้นเรียนตามอายุ (ล่าช้าได้ $lag ปี) */
    public static function gradeFor(int $age, int $lag = 0, bool $vocational = false): ?string
    {
        $a = $age - $lag;

        return match (true) {
            $a >= 3 && $a <= 5   => 'อนุบาล/ศพด. ' . ($a - 2),
            $a >= 6 && $a <= 11  => 'ป.' . ($a - 5),
            $a >= 12 && $a <= 14 => 'ม.' . ($a - 11),
            $a >= 15 && $a <= 17 => ($vocational ? 'ปวช.' : 'ม.') . ($vocational ? $a - 14 : $a - 11),
            $a >= 18 && $a <= 22 => 'อุดมศึกษา ปี ' . ($a - 17),
            default              => null,
        };
    }

    /** ระดับการศึกษาที่สอดคล้องกับชั้นที่กำลังเรียน */
    public static function levelForGrade(?string $g): ?string
    {
        return match (true) {
            $g === null                    => null,
            str_starts_with($g, 'อนุบาล')  => 'ไม่ได้รับการศึกษาในระบบ',
            str_starts_with($g, 'ป.')      => 'กำลังศึกษาประถม / ศศช.',
            in_array($g, ['ม.1', 'ม.2', 'ม.3'], true) => 'มัธยมต้น',
            str_starts_with($g, 'ม.') || str_starts_with($g, 'ปวช.') => 'มัธยมปลาย / ปวช.',
            str_starts_with($g, 'อุดม')     => 'อนุปริญญา / ป.ตรี',
            str_starts_with($g, 'กศน.')     => 'มัธยมต้น / กศน.',
            default                        => null,
        };
    }

    /** ระดับการศึกษาสูงสุดที่เป็นไปได้ตามอายุ (ใช้ตรวจความสอดคล้องข้อมูล) */
    public static function maxRankForAge(int $age): int
    {
        return match (true) {
            $age < 6   => 0,
            $age <= 12 => 1,
            $age <= 15 => 3,
            $age <= 21 => 4,
            default    => 5,
        };
    }

    public static function litGroup(?string $lit): string
    {
        foreach (self::LIT_GROUPS as $g => $list) {
            if (in_array($lit, $list, true)) {
                return $g;
            }
        }

        return 'อ่านเขียนไม่ได้';
    }

    // ================================================================ analysis
    private $db;

    public function __construct(private ?int $scopeMoo = null)
    {
        $this->db = db_connect();
    }

    public static function forCurrentUser(): self
    {
        $moo = session('user')['assigned_moo'] ?? null;

        return new self($moo !== null ? (int) $moo : null);
    }

    private function rows(): array
    {
        $b = $this->db->table('sample_residents r')
            ->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.age, r.gender, r.nationality, r.legal_card_type, r.education_level, r.thai_literacy, r.school_status, r.school_id, r.grade_level, r.travel_mode, r.travel_minutes, r.dropout_reason, r.edu_support, r.alert_tier, r.vuln_score, r.household_id, r.monthly_income_thb, v.moo_no, s.subvillage_name_th, h.house_code')
            ->join('villages v', 'v.id = r.village_id')->join('subvillages s', 's.id = r.subvillage_id')->join('households h', 'h.id = r.household_id', 'left')
            ->where('r.resident_status', 'active');
        if ($this->scopeMoo) {
            $b->where('v.moo_no', $this->scopeMoo);
        }

        return $b->get()->getResultArray();
    }

    /** กลุ่มระดับชั้นสำหรับนับจำนวนเด็กแต่ละระดับ */
    public const GRADE_GROUPS = ['ศพด./อนุบาล', 'ประถมศึกษา', 'มัธยมศึกษาตอนต้น', 'มัธยมศึกษาตอนปลาย', 'อาชีวศึกษา (ปวช.)', 'กศน.', 'อุดมศึกษา'];

    public static function gradeGroup(?string $g): ?string
    {
        $g = (string) $g;

        return match (true) {
            $g === ''                       => null,
            str_starts_with($g, 'อนุบาล'), str_contains($g, 'ศพด') => 'ศพด./อนุบาล',
            str_starts_with($g, 'ป.')       => 'ประถมศึกษา',
            in_array($g, ['ม.1', 'ม.2', 'ม.3'], true) => 'มัธยมศึกษาตอนต้น',
            str_starts_with($g, 'ม.')       => 'มัธยมศึกษาตอนปลาย',
            str_starts_with($g, 'ปวช')      => 'อาชีวศึกษา (ปวช.)',
            str_contains($g, 'กศน')         => 'กศน.',
            str_starts_with($g, 'อุดมศึกษา') => 'อุดมศึกษา',
            default                         => null,
        };
    }

    /**
     * ภาพรวมการศึกษา (ปรับแก้ครั้งที่ 1): ทั้งพื้นที่ + รายหมู่บ้าน
     * นับเป็นจำนวนคน แยกเพศ / สัญชาติ — [total, male, female, thai, non]
     */
    public function overview(): array
    {
        $rows    = $this->rows();
        $blank   = static fn () => ['total' => 0, 'male' => 0, 'female' => 0, 'thai' => 0, 'non' => 0];
        $add     = static function (array &$c, array $r): void {
            $c['total']++;
            if ($r['gender'] === 'ชาย') {
                $c['male']++;
            } elseif ($r['gender'] === 'หญิง') {
                $c['female']++;
            }
            $r['nationality'] === 'ไทย' ? $c['thai']++ : $c['non']++;
        };
        $schools = $this->db->table('schools s')->select('s.id, s.school_name, s.school_type, s.levels, s.in_area, v.moo_no')
            ->join('villages v', 'v.id = s.village_id', 'left')->orderBy('v.moo_no')->orderBy('s.min_age')->get()->getResultArray();
        $scopes  = ['all' => 'ภาพรวมทั้งสามหมู่บ้าน'];
        foreach ($this->db->table('villages')->select('moo_no, village_name_th')->orderBy('moo_no')->get()->getResultArray() as $v) {
            if (! $this->scopeMoo || (int) $v['moo_no'] === $this->scopeMoo) {
                $scopes[(int) $v['moo_no']] = $v['village_name_th'];
            }
        }
        if ($this->scopeMoo) {
            unset($scopes['all']);
        }

        $out = [];
        foreach ($scopes as $key => $label) {
            $o = ['label' => $label, 'school_age' => $blank(), 'in' => $blank(), 'out' => $blank(), 'under3' => $blank(), 'higher' => $blank(),
                'grades' => array_fill_keys(self::GRADE_GROUPS, $blank()), 'schools' => [], 'students' => $blank()];
            $bySchool = [];
            foreach ($rows as $r) {
                if ($key !== 'all' && (int) $r['moo_no'] !== $key) {
                    continue;
                }
                $age = (int) $r['age'];
                $in  = $r['school_status'] === 'กำลังเรียน';
                if ($age >= 3 && $age <= 18) {
                    $add($o['school_age'], $r);
                    $add($o[$in ? 'in' : 'out'], $r);
                }
                if ($age < 3 && ! $in) {
                    $add($o['under3'], $r);
                }
                $grp = $in ? self::gradeGroup($r['grade_level']) : null;
                if ($grp === 'อุดมศึกษา') {
                    $add($o['higher'], $r);
                }
                if ($grp) {
                    $add($o['grades'][$grp], $r);
                }
                if ($in && $r['school_id']) {
                    $bySchool[(int) $r['school_id']] ??= $blank();
                    $add($bySchool[(int) $r['school_id']], $r);
                }
            }
            foreach ($schools as $sc) {
                $mine = $key === 'all' ? (int) $sc['in_area'] === 1 : (int) $sc['moo_no'] === $key;
                if ($mine) {
                    $o['schools'][] = $sc + ['n' => $bySchool[(int) $sc['id']] ?? $blank()];
                    foreach ($bySchool[(int) $sc['id']] ?? [] as $k => $v) {
                        $o['students'][$k] += $v;
                    }
                }
            }
            $out[$key] = $o;
        }

        return $out;
    }

    public function analyze(): array
    {
        $rows = $this->rows();
        $pct  = static fn ($a, $b) => $b ? round($a / $b * 100, 1) : 0.0;

        $byAge = [];
        for ($a = 3; $a <= 24; $a++) {
            $byAge[$a] = ['age' => $a, 'กำลังเรียน' => 0, 'ออกกลางคัน' => 0, 'ไม่เคยเข้าเรียน' => 0, 'จบการศึกษา/ไม่ได้เรียนต่อ' => 0, 'ยังไม่ถึงวัยเรียน' => 0];
        }
        $vill = $reasons = $modes = $supports = $hh = $schoolUse = [];
        $travel = ['< 15 นาที' => 0, '15–30 นาที' => 0, '30–60 นาที' => 0, '1–2 ชั่วโมง' => 0, '> 2 ชั่วโมง' => 0, 'พักหอพัก' => 0];
        $litBands = [];
        $gap = ['gender' => [], 'nat' => []];
        $k = ['school_age' => 0, 'enr_6_14' => 0, 'n_6_14' => 0, 'enr_15_17' => 0, 'n_15_17' => 0, 'pre_n' => 0, 'pre_enr' => 0, 'oos' => 0, 'oos_red' => 0,
            'travel_sum' => 0, 'travel_n' => 0, 'long' => 0, 'dorm' => 0, 'adult_n' => 0, 'adult_lit' => 0, 'support' => 0, 'enrolled' => 0];
        $priority = [];

        foreach ($rows as $r) {
            $age = (int) $r['age'];
            $st  = $r['school_status'] ?? '';
            $moo = (int) $r['moo_no'];
            $hid = (int) $r['household_id'];
            $vill[$moo] ??= ['moo' => $moo, 'n_6_14' => 0, 'e_6_14' => 0, 'n_15_17' => 0, 'e_15_17' => 0, 'pre_n' => 0, 'pre_e' => 0, 'oos' => 0, 't_sum' => 0, 't_n' => 0, 'adult_n' => 0, 'adult_lit' => 0];
            $hh[$hid] ??= ['rank' => 0, 'oos' => 0, 'kids' => 0, 'adults' => 0, 'lit_adults' => 0, 'enrolled' => 0];
            $h = &$hh[$hid];
            $v = &$vill[$moo];

            if (isset($byAge[$age]) && $st !== '') {
                $byAge[$age][$st]++;
            }
            if ($st === 'กำลังเรียน') {
                $k['enrolled']++;
                $h['enrolled']++;
            }
            $h['rank'] = max($h['rank'], self::LEVEL_RANK[$r['education_level']] ?? 0);

            if ($age >= 3 && $age <= 5) {
                $k['pre_n']++;
                $v['pre_n']++;
                if ($st === 'กำลังเรียน') {
                    $k['pre_enr']++;
                    $v['pre_e']++;
                }
            }
            if ($age >= 6 && $age <= 17) {
                $k['school_age']++;
                $h['kids']++;
                $in  = $st === 'กำลังเรียน';
                $key = $age <= 14 ? '6_14' : '15_17';
                $k['n_' . $key]++;
                $v['n_' . $key]++;
                if ($in) {
                    $k['enr_' . $key]++;
                    $v['e_' . $key]++;
                }
                $g = $r['gender'];
                $gap['gender'][$g] ??= [0, 0];
                $gap['gender'][$g][0]++;
                $gap['gender'][$g][1] += $in ? 1 : 0;
                $nat = $r['nationality'] === 'ไทย' ? 'สัญชาติไทย' : 'ไม่มีสัญชาติไทย';
                $gap['nat'][$nat] ??= [0, 0];
                $gap['nat'][$nat][0]++;
                $gap['nat'][$nat][1] += $in ? 1 : 0;
                if (in_array($st, self::OUT, true)) {
                    $k['oos']++;
                    $v['oos']++;
                    $h['oos']++;
                    $red = str_starts_with($r['alert_tier'], 'แดง');
                    $k['oos_red'] += $red ? 1 : 0;
                    $priority[] = [
                        'code' => $r['sample_code'], 'name' => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'], 'first' => $r['first_name'], 'age' => $age, 'gender' => $r['gender'],
                        'status' => $st, 'reason' => $r['dropout_reason'], 'moo' => $moo, 'sub' => $r['subvillage_name_th'], 'hh' => $hid, 'house' => $r['house_code'],
                        'nat' => $r['nationality'], 'tier' => VulnerabilityScorer::tierKey($r['alert_tier']), 'score' => (int) $r['vuln_score'], 'edu' => $r['education_level'],
                    ];
                }
            }
            if (in_array($st, self::OUT, true) && $age >= 6 && $age <= 24) {
                $rs = $r['dropout_reason'] ?: ($st === 'ไม่เคยเข้าเรียน' ? 'ไม่ระบุ (ไม่เคยเข้าเรียน)' : 'ไม่ระบุ');
                $reasons[$rs] = ($reasons[$rs] ?? 0) + 1;
            }
            if ($st === 'กำลังเรียน' && $age >= 3) {
                if ($r['school_id']) {
                    $schoolUse[(int) $r['school_id']] ??= ['n' => 0, 't' => 0, 'tn' => 0, 'oos_near' => 0];
                    $schoolUse[(int) $r['school_id']]['n']++;
                }
                if ($r['travel_mode']) {
                    $modes[$r['travel_mode']] = ($modes[$r['travel_mode']] ?? 0) + 1;
                }
                if ($r['travel_mode'] === 'พักหอพัก/โรงเรียนประจำ') {
                    $travel['พักหอพัก']++;
                    $k['dorm']++;
                } elseif ($r['travel_minutes'] !== null) {
                    $t = (int) $r['travel_minutes'];
                    $travel[match (true) { $t < 15 => '< 15 นาที', $t < 30 => '15–30 นาที', $t < 60 => '30–60 นาที', $t <= 120 => '1–2 ชั่วโมง', default => '> 2 ชั่วโมง' }]++;
                    $k['travel_sum'] += $t;
                    $k['travel_n']++;
                    $v['t_sum'] += $t;
                    $v['t_n']++;
                    $k['long'] += $t >= 60 ? 1 : 0;
                    if ($r['school_id']) {
                        $schoolUse[(int) $r['school_id']]['t'] += $t;
                        $schoolUse[(int) $r['school_id']]['tn']++;
                    }
                }
                foreach (array_filter(explode(',', (string) $r['edu_support'])) as $sp) {
                    $supports[trim($sp)] = ($supports[trim($sp)] ?? 0) + 1;
                }
                $k['support'] += $r['edu_support'] ? 1 : 0;
            }
            if ($age >= 15) {
                $lg   = self::litGroup($r['thai_literacy']);
                $band = match (true) { $age < 25 => '15–24 ปี', $age < 40 => '25–39 ปี', $age < 60 => '40–59 ปี', default => '60 ปีขึ้นไป' };
                $litBands[$band] ??= array_fill_keys(array_keys(self::LIT_GROUPS), 0);
                $litBands[$band][$lg]++;
                $k['adult_n']++;
                $v['adult_n']++;
                $h['adults']++;
                if ($lg === 'อ่านเขียนได้') {
                    $k['adult_lit']++;
                    $v['adult_lit']++;
                    $h['lit_adults']++;
                }
            }
            unset($h, $v);
        }

        // ครัวเรือน
        $hhHighest = array_fill(0, 6, 0);
        $hhOos = $hhNoLit = $hhKids = 0;
        foreach ($hh as $h) {
            $hhHighest[$h['rank']]++;
            $hhOos   += $h['oos'] > 0 ? 1 : 0;
            $hhKids  += $h['kids'] > 0 ? 1 : 0;
            $hhNoLit += ($h['adults'] > 0 && $h['lit_adults'] === 0) ? 1 : 0;
        }

        // สถานศึกษา
        $schools = $this->db->table('schools s')->select('s.*, v.moo_no')->join('villages v', 'v.id = s.village_id', 'left')->orderBy('s.in_area', 'DESC')->orderBy('s.min_age')->get()->getResultArray();
        foreach ($schools as &$s) {
            $u            = $schoolUse[(int) $s['id']] ?? ['n' => 0, 't' => 0, 'tn' => 0];
            $s['n']       = $u['n'];
            $s['avg_t']   = $u['tn'] ? round($u['t'] / $u['tn']) : null;
            $s['load']    = $s['capacity'] ? round($u['n'] / $s['capacity'] * 100) : null;
            $s['ratio']   = $s['teachers'] ? round($u['n'] / $s['teachers'], 1) : null;
        }
        unset($s);
        if ($this->scopeMoo) {
            $moo     = $this->scopeMoo;
            $schools = array_values(array_filter($schools, static fn ($s) => $s['n'] > 0 || (int) $s['moo_no'] === $moo));
        }

        ksort($vill);
        $villages = array_map(static fn ($v) => $v + [
            'r_6_14'  => $pct($v['e_6_14'], $v['n_6_14']), 'r_15_17' => $pct($v['e_15_17'], $v['n_15_17']),
            'r_pre'   => $pct($v['pre_e'], $v['pre_n']), 'avg_t' => $v['t_n'] ? round($v['t_sum'] / $v['t_n']) : 0,
            'r_lit'   => $pct($v['adult_lit'], $v['adult_n']),
        ], array_values($vill));

        arsort($reasons);
        arsort($modes);
        arsort($supports);
        usort($priority, static fn ($a, $b) => [$b['tier'] === 'red', $a['age'] >= 15, $a['age']] <=> [$a['tier'] === 'red', $b['age'] >= 15, $b['age']]);
        $order = ['15–24 ปี', '25–39 ปี', '40–59 ปี', '60 ปีขึ้นไป'];
        $lit   = [];
        foreach ($order as $b) {
            if (isset($litBands[$b])) {
                $lit[] = ['band' => $b] + $litBands[$b];
            }
        }
        $gapOut = [];
        foreach ($gap as $dim => $list) {
            foreach ($list as $label => [$n, $e]) {
                $gapOut[$dim][$label] = ['n' => $n, 'rate' => $pct($e, $n)];
            }
        }

        $out = [
            'kpi' => [
                'school_age' => $k['school_age'], 'enrolled' => $k['enrolled'],
                'r_6_14' => $pct($k['enr_6_14'], $k['n_6_14']), 'n_6_14' => $k['n_6_14'],
                'r_15_17' => $pct($k['enr_15_17'], $k['n_15_17']), 'n_15_17' => $k['n_15_17'],
                'r_pre' => $pct($k['pre_enr'], $k['pre_n']), 'pre_n' => $k['pre_n'],
                'oos' => $k['oos'], 'oos_red' => $k['oos_red'],
                'avg_travel' => $k['travel_n'] ? round($k['travel_sum'] / $k['travel_n']) : 0, 'long' => $k['long'], 'dorm' => $k['dorm'],
                'adult_lit' => $pct($k['adult_lit'], $k['adult_n']), 'support' => $k['support'],
                'hh_total' => count($hh), 'hh_kids' => $hhKids, 'hh_oos' => $hhOos, 'hh_nolit' => $hhNoLit,
            ],
            'by_age'    => array_values($byAge),
            'villages'  => $villages,
            'reasons'   => $reasons,
            'modes'     => $modes,
            'supports'  => $supports,
            'travel'    => $travel,
            'literacy'  => $lit,
            'gap'       => $gapOut,
            'hh_highest' => array_combine(self::RANK_LABEL, $hhHighest),
            'schools'   => $schools,
            'priority'  => $priority,
        ];
        $out['insights'] = self::insights($out);

        return $out;
    }

    private static function insights(array $a): array
    {
        $k   = $a['kpi'];
        $out = [];
        $out[] = ['icon' => 'alert', 'tone' => $k['oos'] > 0 ? 'bad' : 'good', 'title' => 'เด็กและเยาวชนนอกระบบการศึกษา',
            'text' => sprintf('เด็กอายุ 6–17 ปี %s คน อยู่นอกระบบ %s คน (%s ครัวเรือน)%s', nf($k['school_age']), nf($k['oos']), nf($k['hh_oos']), $k['oos_red'] ? ' — ในจำนวนนี้ ' . $k['oos_red'] . ' คนอยู่ในกลุ่มวิกฤต ควรติดตามเป็นรายกรณี' : '')];
        $drop = $k['r_6_14'] - $k['r_15_17'];
        $out[] = ['icon' => 'chart', 'tone' => $drop > 15 ? 'bad' : 'warn', 'title' => 'รอยต่อ ม.ต้น → ม.ปลาย',
            'text' => sprintf('อัตราเข้าเรียนช่วง 6–14 ปี %s%% ลดลงเหลือ %s%% ในช่วง 15–17 ปี (ต่างกัน %s จุด) สอดคล้องกับระยะทางไปโรงเรียนมัธยมนอกพื้นที่', $k['r_6_14'], $k['r_15_17'], round($drop, 1))];
        $reason = array_key_first($a['reasons']);
        if ($reason) {
            $out[] = ['icon' => 'target', 'tone' => 'warn', 'title' => 'สาเหตุหลักที่ออกจากระบบ', 'text' => sprintf('“%s” %s คน จากผู้ออกจากระบบทั้งหมด %s คน', $reason, $a['reasons'][$reason], array_sum($a['reasons']))];
        }
        $nat = $a['gap']['nat'] ?? [];
        if (isset($nat['สัญชาติไทย'], $nat['ไม่มีสัญชาติไทย'])) {
            $out[] = ['icon' => 'id', 'tone' => $nat['สัญชาติไทย']['rate'] - $nat['ไม่มีสัญชาติไทย']['rate'] > 5 ? 'bad' : 'good', 'title' => 'ช่องว่างตามสถานะบุคคล',
                'text' => sprintf('เด็กสัญชาติไทยเข้าเรียน %s%% เทียบกับเด็กที่ยังไม่มีสัญชาติไทย %s%% — การพิสูจน์สถานะช่วยลดอุปสรรคการศึกษาต่อ/ทุน', $nat['สัญชาติไทย']['rate'], $nat['ไม่มีสัญชาติไทย']['rate'])];
        }
        $out[] = ['icon' => 'users', 'tone' => $k['adult_lit'] < 60 ? 'warn' : 'good', 'title' => 'การรู้หนังสือของผู้ใหญ่',
            'text' => sprintf('ผู้มีอายุ 15 ปีขึ้นไปอ่านเขียนภาษาไทยได้ %s%% · %s ครัวเรือนไม่มีผู้ใหญ่ที่อ่านเขียนไทยได้ (เสี่ยงเข้าไม่ถึงข้อมูลสิทธิ/บริการรัฐ)', $k['adult_lit'], nf($k['hh_nolit']))];

        return $out;
    }

    /** สรุปการศึกษาของครอบครัวเดียว (หน้า households/show) */
    public static function family(array $members): array
    {
        $rank = 0;
        $kids = $in = $out = $pre = $lit = $adults = 0;
        foreach ($members as $m) {
            $rank = max($rank, self::LEVEL_RANK[$m['education_level']] ?? 0);
            $age  = (int) $m['age'];
            if ($age >= 6 && $age <= 17) {
                $kids++;
                $in  += $m['school_status'] === 'กำลังเรียน' ? 1 : 0;
                $out += in_array($m['school_status'], self::OUT, true) ? 1 : 0;
            }
            if ($age >= 3 && $age <= 5) {
                $pre++;
            }
            if ($age >= 15) {
                $adults++;
                $lit += self::litGroup($m['thai_literacy']) === 'อ่านเขียนได้' ? 1 : 0;
            }
        }

        return ['highest' => self::RANK_LABEL[$rank], 'kids' => $kids, 'in' => $in, 'out' => $out, 'pre' => $pre, 'adults' => $adults, 'lit' => $lit];
    }
}

<?php

namespace App\Database\Seeds;

use App\Libraries\Education;
use App\Libraries\FormOptions;
use CodeIgniter\Database\Seeder;

/**
 * ข้อมูลการศึกษา (สังเคราะห์เพื่อสาธิต): สถานศึกษาตัวอย่าง + สถานะการเรียนรายบุคคล
 *   php spark db:seed EducationSeeder
 * ข้อมูลสถานศึกษาเป็นตัวอย่าง — ควรแก้ไขให้ตรงข้อมูลจริงที่หน้า “การศึกษา → สถานศึกษา”
 */
class EducationSeeder extends Seeder
{
    private const TOWN = [15.16000, 98.45300]; // ตัวอำเภอ (นอกพื้นที่)

    public function run()
    {
        $db = $this->db;
        if ($db->table('schools')->countAllResults() > 0) {
            echo "schools exist — skip\n";

            return;
        }
        helper('ui');
        mt_srand(25700);
        $subs = $db->table('subvillages')->get()->getResultArray();
        $sub  = array_column($subs, null, 'id');
        $name = static fn (int $id) => $sub[$id]['subvillage_name_th'];
        $at   = static fn (int $id, float $dx = 0.004, float $dy = 0.003) => [(float) $sub[$id]['base_lat'] + $dy, (float) $sub[$id]['base_lng'] + $dx];

        $schools = [];
        $add = static function (array $s) use (&$schools) {
            $schools[] = $s + ['in_area' => 1, 'has_lunch' => 1, 'has_dorm' => 0, 'has_internet' => 0, 'has_transport' => 0, 'note' => 'ข้อมูลตัวอย่าง — โปรดแก้ไขให้ตรงข้อมูลจริง'];
        };
        foreach ([1, 2, 3, 4, 5, 8] as $i => $sid) {
            [$la, $ln] = $at($sid, -0.003, 0.002);
            $add(['school_code' => 'ECD-0' . ($i + 1), 'school_name' => 'ศูนย์พัฒนาเด็กเล็กบ้าน' . $name($sid), 'school_type' => 'ศูนย์พัฒนาเด็กเล็ก', 'affiliation' => 'องค์การบริหารส่วนตำบลไล่โว่',
                'levels' => 'ปฐมวัย (3–5 ปี)', 'min_age' => 3, 'max_age' => 5, 'village_id' => $sub[$sid]['village_id'], 'latitude' => $la, 'longitude' => $ln,
                'teachers' => $sub[$sid]['total_households'] >= 300 ? 4 : 2, 'capacity' => $sub[$sid]['total_households'] >= 300 ? 80 : 40]);
        }
        foreach ([1, 8] as $i => $sid) {
            [$la, $ln] = $at($sid, 0.0011, 0.0013);
            $add(['school_code' => 'CLC-0' . ($i + 1), 'school_name' => 'ศูนย์การเรียนชุมชน (ศศช.) บ้าน' . $name($sid), 'school_type' => 'ศศช.', 'affiliation' => 'สำนักงานส่งเสริมการเรียนรู้ (สกร.)',
                'levels' => 'ประถมศึกษา และการศึกษาผู้ใหญ่', 'min_age' => 6, 'max_age' => 12, 'village_id' => $sub[$sid]['village_id'], 'latitude' => $la, 'longitude' => $ln,
                'teachers' => 3, 'capacity' => 90, 'has_internet' => 1]);
        }
        foreach ([3, 5] as $i => $sid) {
            [$la, $ln] = $at($sid);
            $add(['school_code' => 'PRI-0' . ($i + 1), 'school_name' => 'โรงเรียนบ้าน' . $name($sid), 'school_type' => 'โรงเรียนประถมศึกษา', 'affiliation' => 'สำนักงานเขตพื้นที่การศึกษาประถมศึกษา (สพฐ.)',
                'levels' => 'อนุบาล 2 – ป.6', 'min_age' => 6, 'max_age' => 12, 'village_id' => $sub[$sid]['village_id'], 'latitude' => $la, 'longitude' => $ln,
                'teachers' => $sid === 3 ? 9 : 6, 'capacity' => $sid === 3 ? 260 : 160, 'has_internet' => $sid === 3 ? 1 : 0]);
        }
        [$la, $ln] = $at(2);
        $add(['school_code' => 'EXT-01', 'school_name' => 'โรงเรียนบ้าน' . $name(2) . ' (ขยายโอกาส)', 'school_type' => 'โรงเรียนขยายโอกาส', 'affiliation' => 'สำนักงานเขตพื้นที่การศึกษาประถมศึกษา (สพฐ.)',
            'levels' => 'อนุบาล – ม.3', 'min_age' => 6, 'max_age' => 15, 'village_id' => $sub[2]['village_id'], 'latitude' => $la, 'longitude' => $ln,
            'teachers' => 16, 'capacity' => 460, 'has_dorm' => 1, 'has_internet' => 1, 'has_transport' => 1]);
        [$la, $ln] = $at(2, 0.0025, -0.002);
        $add(['school_code' => 'NFE-01', 'school_name' => 'กศน.ตำบลไล่โว่', 'school_type' => 'กศน.ตำบล', 'affiliation' => 'สำนักงานส่งเสริมการเรียนรู้ (สกร.)',
            'levels' => 'ประถม – ม.ปลาย (นอกระบบ) / อาชีพระยะสั้น', 'min_age' => 15, 'max_age' => 60, 'village_id' => $sub[2]['village_id'], 'latitude' => $la, 'longitude' => $ln,
            'teachers' => 2, 'capacity' => 150, 'has_lunch' => 0, 'has_internet' => 1]);
        $add(['school_code' => 'SEC-01', 'school_name' => 'โรงเรียนมัธยมศึกษาประจำอำเภอสังขละบุรี (ตัวอย่าง)', 'school_type' => 'โรงเรียนมัธยมศึกษา', 'affiliation' => 'สำนักงานเขตพื้นที่การศึกษามัธยมศึกษา (สพม.)',
            'levels' => 'ม.1 – ม.6', 'min_age' => 12, 'max_age' => 17, 'village_id' => null, 'in_area' => 0, 'latitude' => self::TOWN[0], 'longitude' => self::TOWN[1],
            'teachers' => 58, 'capacity' => 1200, 'has_dorm' => 1, 'has_internet' => 1, 'has_lunch' => 0]);
        $add(['school_code' => 'VOC-01', 'school_name' => 'สถานศึกษาอาชีวะประจำอำเภอ (ตัวอย่าง)', 'school_type' => 'อาชีวศึกษา', 'affiliation' => 'สำนักงานคณะกรรมการการอาชีวศึกษา (สอศ.)',
            'levels' => 'ปวช. – ปวส.', 'min_age' => 15, 'max_age' => 22, 'village_id' => null, 'in_area' => 0, 'latitude' => self::TOWN[0] + 0.004, 'longitude' => self::TOWN[1] + 0.006,
            'teachers' => 24, 'capacity' => 500, 'has_dorm' => 1, 'has_internet' => 1, 'has_lunch' => 0]);
        $db->table('schools')->insertBatch($schools);
        $S = $db->table('schools')->get()->getResultArray();

        // ---------- ข้อมูลรายบุคคล ----------
        $people = $db->query("SELECT r.id, r.age, r.gender, r.nationality, r.legal_card_type, r.education_level, r.thai_literacy, r.alert_tier, r.road_access, r.household_id,
                r.monthly_income_thb, h.latitude lat, h.longitude lng
            FROM sample_residents r JOIN households h ON h.id = r.household_id")->getResultArray();
        $inc = [];
        foreach ($people as $p) {
            $inc[$p['household_id']][] = (float) $p['monthly_income_thb'];
        }
        $pcIncome = array_map(static fn ($l) => array_sum($l) / max(1, count($l)), $inc);

        $nearest = static function (array $p, callable $ok) use ($S) {
            $best = null;
            foreach ($S as $s) {
                if (! $ok($s)) {
                    continue;
                }
                $d = self::km((float) $p['lat'], (float) $p['lng'], (float) $s['latitude'], (float) $s['longitude']);
                if (! $best || $d < $best[1]) {
                    $best = [$s, $d];
                }
            }

            return $best;
        };
        $byCode = array_column($S, null, 'school_code');
        $chance = static fn (float $p) => mt_rand() / mt_getrandmax() < max(0, min(1, $p));

        $updates = [];
        foreach ($people as $p) {
            $age   = (int) $p['age'];
            $noSt  = FormOptions::cidPrefix($p['legal_card_type']) === '0';
            $nonTh = $p['nationality'] !== 'ไทย';
            $poor  = ($pcIncome[$p['household_id']] ?? 0) < 1500;
            $red   = str_starts_with($p['alert_tier'], 'แดง');
            $karen = in_array($p['thai_literacy'], ['ภาษากะเหรี่ยงเป็นหลัก', 'สื่อสารภาษากะเหรี่ยงเป็นหลัก'], true);
            $boat  = str_contains((string) $p['road_access'], 'เรือ');
            $u     = ['school_status' => null, 'school_id' => null, 'grade_level' => null, 'travel_mode' => null, 'travel_minutes' => null, 'dropout_reason' => null, 'edu_support' => null, 'education_level' => $p['education_level']];
            $lag   = ($nonTh || $karen) ? (mt_rand(1, 100) <= 8 ? 2 : (mt_rand(1, 100) <= 25 ? 1 : 0)) : (mt_rand(1, 100) <= 6 ? 1 : 0);

            $enrol = function (?array $school, float $dist, ?string $grade, bool $dormOk = true) use (&$u, $p, $poor, $boat, $chance, $age) {
                $u['school_status'] = 'กำลังเรียน';
                $u['school_id']     = $school ? (int) $school['id'] : null;
                $u['grade_level']   = $grade;
                $lvl                = Education::levelForGrade($grade);
                if ($lvl) {
                    $u['education_level'] = $lvl;
                }
                if ($dist > 18 && $dormOk && ($school['has_dorm'] ?? 1)) {
                    $u['travel_mode'] = 'พักหอพัก/โรงเรียนประจำ';
                    $u['travel_minutes'] = (int) round($dist / 22 * 60 + mt_rand(20, 60)); // เวลากลับบ้านช่วงสุดสัปดาห์
                } elseif ($dist < 1.3) {
                    $u['travel_mode'] = 'เดินเท้า';
                    $u['travel_minutes'] = (int) round($dist / 3 * 60 + mt_rand(3, 8));
                } elseif ($boat && $chance(0.35)) {
                    $u['travel_mode'] = 'เรือ';
                    $u['travel_minutes'] = (int) round($dist / 12 * 60 + mt_rand(10, 25));
                } elseif (($school['has_transport'] ?? 0) && $chance(0.55)) {
                    $u['travel_mode'] = 'รถรับส่งนักเรียน';
                    $u['travel_minutes'] = (int) round($dist / 20 * 60 + mt_rand(10, 25));
                } else {
                    $u['travel_mode'] = 'รถจักรยานยนต์ (ผู้ปกครองรับส่ง)';
                    $u['travel_minutes'] = (int) round($dist / 18 * 60 + mt_rand(4, 12));
                }
                $sup = [];
                if (($school['has_lunch'] ?? 0) && $age <= 15) {
                    $sup[] = 'อาหารกลางวัน';
                }
                if ($poor && $age >= 6 && $chance(0.55)) {
                    $sup[] = 'ทุนเสมอภาค กสศ.';
                }
                if ($age >= 12 && $chance($poor ? 0.12 : 0.05)) {
                    $sup[] = 'ทุนมูลนิธิภูบดินทร์ฯ';
                }
                if ($age >= 6 && $chance(0.18)) {
                    $sup[] = 'อุปกรณ์การเรียน/ชุดนักเรียน';
                }
                if ($u['travel_mode'] === 'พักหอพัก/โรงเรียนประจำ' && $chance(0.5)) {
                    $sup[] = 'หอพัก/ค่าเดินทาง';
                }
                $u['edu_support'] = $sup ? implode(',', $sup) : null;
            };
            $reason = function (bool $never) use ($age, $p, $noSt, $poor, $karen) {
                $w = [];
                if ($age >= 13) {
                    $w['ช่วยงานครอบครัว/ทำไร่'] = 22;
                    $w['ออกไปทำงานรับจ้างนอกพื้นที่'] = $age >= 15 ? ($p['gender'] === 'ชาย' ? 30 : 16) : 6;
                    $w['โรงเรียนไกล/ไม่มีระดับชั้นที่ต่อได้ใกล้บ้าน'] = 18;
                    $w['แต่งงาน/ตั้งครรภ์ก่อนวัยอันควร'] = $age >= 15 && $p['gender'] === 'หญิง' ? 16 : 0;
                } else {
                    $w['ช่วยงานครอบครัว/ทำไร่'] = 10;
                    $w['โรงเรียนไกล/ไม่มีระดับชั้นที่ต่อได้ใกล้บ้าน'] = 14;
                    $w['เจ็บป่วย/ความพิการ'] = 8;
                }
                $w['ค่าใช้จ่ายในการเรียน/การเดินทาง'] = $poor ? 20 : 8;
                $w['ปัญหาสถานะบุคคล/เอกสาร'] = $noSt ? 30 : 2;
                $w['เรียนไม่ทัน/อุปสรรคด้านภาษา'] = $karen ? 16 : 6;
                if ($never) {
                    $w['เจ็บป่วย/ความพิการ'] = ($w['เจ็บป่วย/ความพิการ'] ?? 0) + 6;
                }
                $r = mt_rand(1, array_sum($w));
                foreach ($w as $k => $x) {
                    if (($r -= $x) <= 0) {
                        return $k;
                    }
                }

                return array_key_first($w);
            };
            $outOf = function (float $pEnrol) use (&$u, $age, $chance, $reason) {
                $never = $age < 9 || $chance($age <= 14 ? 0.25 : 0.12);
                $u['school_status']  = $never ? 'ไม่เคยเข้าเรียน' : 'ออกกลางคัน';
                $u['dropout_reason'] = $reason($never);
                $u['education_level'] = $never ? 'ไม่ได้รับการศึกษาในระบบ' : ($age <= 13 ? 'ประถมศึกษา' : ($age <= 15 ? ($chance(0.5) ? 'ประถมศึกษา' : 'มัธยมต้น') : ($chance(0.6) ? 'มัธยมต้น' : 'มัธยมต้น / กศน.')));
            };

            if ($age < 3) {
                $u['school_status'] = 'ยังไม่ถึงวัยเรียน';
                $u['education_level'] = 'ไม่ได้รับการศึกษาในระบบ';
            } elseif ($age <= 5) {
                [$s, $d] = $nearest($p, static fn ($s) => $s['school_type'] === 'ศูนย์พัฒนาเด็กเล็ก');
                $pr = 0.72 - ($nonTh ? 0.14 : 0) - ($d > 3 ? 0.25 : 0) - ($poor ? 0.06 : 0);
                if ($chance($pr)) {
                    $enrol($s, $d, Education::gradeFor($age), false);
                } else {
                    $u['school_status'] = 'ไม่เคยเข้าเรียน';
                }
                $u['education_level'] = 'ไม่ได้รับการศึกษาในระบบ';
            } elseif ($age <= 17) {
                $g = Education::gradeFor($age, $lag);
                $needSec = $age - $lag >= 12;
                if (! $needSec) {
                    [$s, $d] = $nearest($p, static fn ($s) => in_array($s['school_type'], ['ศศช.', 'โรงเรียนประถมศึกษา', 'โรงเรียนขยายโอกาส'], true));
                    $pr = 0.975 - ($noSt ? 0.07 : 0) - ($poor ? 0.02 : 0) - ($red ? 0.03 : 0) - ($d > 5 ? 0.05 : 0);
                } elseif ($age - $lag <= 14) {
                    [$s, $d] = $nearest($p, static fn ($s) => in_array($s['school_type'], ['โรงเรียนขยายโอกาส', 'โรงเรียนมัธยมศึกษา'], true));
                    $pr = 0.9 - ($noSt ? 0.1 : 0) - ($poor ? 0.04 : 0) - ($red ? 0.04 : 0) - ($d > 10 ? 0.1 : 0);
                } else {
                    $pick = mt_rand(1, 100);
                    $s    = $byCode[$pick <= 62 ? 'SEC-01' : ($pick <= 78 ? 'VOC-01' : 'NFE-01')];
                    $d    = self::km((float) $p['lat'], (float) $p['lng'], (float) $s['latitude'], (float) $s['longitude']);
                    if ($s['school_code'] === 'VOC-01') {
                        $g = Education::gradeFor($age, $lag, true);
                    } elseif ($s['school_code'] === 'NFE-01') {
                        $g = 'กศน. ม.ปลาย';
                    }
                    $pr = 0.74 - ($nonTh ? 0.12 : 0) - ($noSt ? 0.1 : 0) - ($poor ? 0.08 : 0) - ($red ? 0.05 : 0) - ($d > 20 ? 0.05 : 0) - ($p['gender'] === 'ชาย' ? 0.03 : 0);
                }
                $chance($pr) ? $enrol($s, $d, $g) : $outOf($pr);
                if ($g === 'กศน. ม.ปลาย' && $u['school_status'] === 'กำลังเรียน') {
                    $u['education_level'] = 'มัธยมต้น / กศน.';
                }
            } elseif ($age <= 22 && $chance(($nonTh ? 0.07 : 0.2) - ($poor ? 0.05 : 0))) {
                if ($chance(0.3)) {
                    $s = $byCode['NFE-01'];
                    $enrol($s, self::km((float) $p['lat'], (float) $p['lng'], (float) $s['latitude'], (float) $s['longitude']), 'กศน. ม.ปลาย');
                    $u['education_level'] = 'มัธยมต้น / กศน.';
                } else {
                    $enrol(null, 60, Education::gradeFor($age));
                    $u['travel_mode'] = 'พักหอพัก/โรงเรียนประจำ';
                }
            } else {
                $u['school_status'] = 'จบการศึกษา/ไม่ได้เรียนต่อ';
                if ($age >= 18 && $age <= 55 && $karen && $chance(0.06)) {
                    $s = $byCode['NFE-01'];
                    $enrol($s, self::km((float) $p['lat'], (float) $p['lng'], (float) $s['latitude'], (float) $s['longitude']), 'กศน. (ผู้ใหญ่)');
                    $u['education_level'] = $p['education_level'];
                }
                // ความสอดคล้องระดับการศึกษากับอายุ
                $rank = Education::LEVEL_RANK[$u['education_level']] ?? 0;
                if ($u['education_level'] === 'กำลังศึกษาประถม / ศศช.' && $u['school_status'] !== 'กำลังเรียน') {
                    $u['education_level'] = 'ประถมศึกษา';
                } elseif ($rank > Education::maxRankForAge($age)) {
                    $u['education_level'] = $age <= 21 ? 'มัธยมปลาย / ปวช.' : $u['education_level'];
                }
            }
            $updates[] = ['id' => $p['id']] + $u;
        }
        foreach (array_chunk($updates, 500) as $chunk) {
            $db->table('sample_residents')->updateBatch($chunk, 'id');
        }

        // ---------- ตัวชี้วัดนโยบายด้านการศึกษา ----------
        $a = (new Education())->analyze()['kpi'];
        $cur = round(($a['r_6_14'] * $a['n_6_14'] + $a['r_15_17'] * $a['n_15_17']) / max(1, $a['n_6_14'] + $a['n_15_17']), 2);
        if (! $db->table('policy_kpis')->where('kpi_code', 'KPI-06')->countAllResults()) {
            $db->table('policy_kpis')->insert(['kpi_code' => 'KPI-06', 'kpi_dimension' => 'การศึกษาและพัฒนาคน',
                'kpi_title' => 'ร้อยละของเด็กและเยาวชนอายุ 6–17 ปีที่อยู่ในระบบการศึกษา (รวม กศน.)', 'unit_name' => 'ร้อยละ',
                'baseline_value' => round($cur - 6.5, 2), 'target_value' => 95, 'current_sample_value' => $cur]);
        }
        echo 'schools ' . count($S) . ', residents ' . count($updates) . ", KPI-06 {$cur}\n";
    }

    public static function km(float $la1, float $lo1, float $la2, float $lo2): float
    {
        $r = 6371;
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin(deg2rad($lo2 - $lo1) / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a))) * 1.35; // คูณ 1.35 = เส้นทางจริงคดเคี้ยวกว่าเส้นตรง
    }
}

<?php

namespace App\Database\Seeds;

use App\Libraries\FormOptions;
use App\Libraries\Pdpa;
use App\Libraries\VulnerabilityScorer;
use CodeIgniter\Database\Seeder;

/**
 * ขยายข้อมูลสาธิตจากกลุ่มตัวอย่าง 400 คน → ประชากรครบทุกครัวเรือน (ตามยอด villages.total_population)
 *  1) จัดกลุ่มตัวอย่างเป็นครัวเรือน (บ้านเลขที่เดียวกัน = ครอบครัวเดียวกัน) และสร้างสมาชิกครอบครัวตาม household_size ที่สำรวจ
 *  2) สร้างครัวเรือนเพิ่มจนประชากรแต่ละหมู่ครบยอดทะเบียน (โครงสร้างพื้นฐานอ้างอิงกลุ่มตัวอย่างในกลุ่มบ้านเดียวกัน)
 *  3) สร้างเหตุการณ์ประชากร พ.ศ. 2564–2569 (เกิด/ตาย/ย้ายเข้า/ย้ายออก) — การเกิดอ้างอิงเด็กอายุ 0–5 ปีในทะเบียนจริง
 *  4) สร้างประวัติการติดตามช่วยเหลือตัวอย่าง
 * ข้อมูลทั้งหมดเป็นข้อมูลจำลองเพื่อการสาธิต (ไม่ใช่บุคคลจริง)
 *
 * php spark db:seed PopulationSeeder
 */
class PopulationSeeder extends Seeder
{
    private const NOW_BE = 2569;
    private const TODAY  = '2026-12-05';

    private array $opt;
    private array $maleNames   = [];
    private array $femaleNames = [];
    private array $lastNames   = [];
    private array $usedHouseNo = [];
    private array $villageStat = [];   // [village_id => ['pop'=>, 'male'=>, 'thai'=>]]
    private int $codeSeq       = 400;
    private array $newRows     = [];

    public function run()
    {
        if ($this->db->table('households')->countAllResults() > 0) {
            echo "households already exist — skip (truncate first to regenerate)\n";

            return;
        }
        mt_srand(25690);
        $this->opt = FormOptions::all();

        $samples = $this->db->table('sample_residents')->orderBy('id')->get()->getResultArray();
        foreach ($samples as $s) {
            $first = $s['first_name'];
            if ($s['gender'] === 'ชาย') {
                $this->maleNames[] = $first;
            } else {
                $this->femaleNames[] = $first;
            }
            if (! str_contains($s['last_name'], 'ไม่มีนามสกุล')) {
                $this->lastNames[] = $s['last_name'];
            }
            $this->usedHouseNo[$s['village_id']][$s['house_no']] = true;
            $v = &$this->villageStat[$s['village_id']];
            $v['pop']  = ($v['pop'] ?? 0) + 1;
            $v['male'] = ($v['male'] ?? 0) + ($s['gender'] === 'ชาย' ? 1 : 0);
            $v['thai'] = ($v['thai'] ?? 0) + ($s['nationality'] === 'ไทย' ? 1 : 0);
            unset($v);
        }
        $this->maleNames   = array_values(array_unique($this->maleNames));
        $this->femaleNames = array_values(array_unique($this->femaleNames));
        $this->lastNames   = array_values(array_unique($this->lastNames));

        $villages = array_column($this->db->table('villages')->get()->getResultArray(), null, 'id');
        $subs     = array_column($this->db->table('subvillages')->get()->getResultArray(), null, 'id');
        $bySub    = [];
        foreach ($samples as $s) {
            $bySub[$s['subvillage_id']][] = $s;
        }

        // ---------- 1) ครัวเรือนของกลุ่มตัวอย่าง ----------
        $groups = [];
        foreach ($samples as $s) {
            $groups[$s['subvillage_id'] . '|' . $s['house_no']][] = $s;
        }
        $hhSeq = 0;
        foreach ($groups as $members) {
            $base = $members[0];
            $hhId = $this->createHousehold(++$hhSeq, $base['village_id'], $base['subvillage_id'], $base['house_no'], (float) $base['latitude'], (float) $base['longitude']);
            $size = max(array_column($members, 'household_size'));
            $size = max($size, count($members));
            $this->buildFamily($hhId, $base, $members, $size);
        }
        echo 'sample households: ' . $hhSeq . "\n";

        // ---------- 2) ครัวเรือนเพิ่มจนครบยอดประชากร ----------
        foreach ($villages as $vid => $v) {
            $vSubs = array_values(array_filter($subs, static fn ($s) => (int) $s['village_id'] === (int) $vid));
            $weights = array_map(static fn ($s) => (int) $s['total_households'], $vSubs);
            $guard   = 0;
            while (($this->villageStat[$vid]['pop'] ?? 0) < (int) $v['total_population'] && $guard++ < 5000) {
                $remain = (int) $v['total_population'] - $this->villageStat[$vid]['pop'];
                $size   = min($remain, $this->pick([1 => 10, 2 => 19, 3 => 23, 4 => 21, 5 => 13, 6 => 8, 7 => 4, 8 => 2]));
                $sub    = $vSubs[$this->pickIndex($weights)];
                $tpl    = $bySub[$sub['id']][mt_rand(0, count($bySub[$sub['id']]) - 1)];
                $lat    = (float) $sub['base_lat'] + mt_rand(-90, 90) / 10000;
                $lng    = (float) $sub['base_lng'] + mt_rand(-90, 90) / 10000;
                $hhId   = $this->createHousehold(++$hhSeq, $vid, $sub['id'], $this->newHouseNo($vid, $v), $lat, $lng);
                // สัญชาติของครัวเรือน: ปรับให้เข้าใกล้สัดส่วนทะเบียน
                $thaiNeed = ((int) $v['pop_thai'] - $this->villageStat[$vid]['thai']) / max(1, $remain);
                $thai     = mt_rand() / mt_getrandmax() < max(0.05, min(0.95, $thaiNeed));
                $head     = $this->person($tpl, $vid, ['age' => mt_rand(22, 78), 'gender' => $this->genderFor($vid, $v), 'thai' => $thai, 'relation' => 'หัวหน้าครัวเรือน', 'hh' => $hhId, 'lat' => $lat, 'lng' => $lng]);
                $this->buildFamily($hhId, $head, [$head], $size, true);
            }
        }
        $this->flushRows();
        echo 'households total: ' . $hhSeq . ', residents: ' . $this->db->table('sample_residents')->countAllResults() . "\n";

        $this->updateHouseholdConditions();
        $this->seedEvents($villages);
        $this->seedAssistance();
    }

    // ================================================================= households
    private function createHousehold(int $seq, $vid, $sid, string $houseNo, float $lat, float $lng): int
    {
        $this->db->table('households')->insert([
            'house_code'    => sprintf('HH-%04d', $seq),
            'village_id'    => $vid,
            'subvillage_id' => $sid,
            'house_no'      => $houseNo,
            'house_type'    => $this->pick(['บ้านไม้ยกพื้น' => 46, 'บ้านไม้ไผ่/หลังคาใบตองตึง' => 24, 'บ้านครึ่งไม้ครึ่งปูน' => 22, 'บ้านปูนชั้นเดียว' => 8]),
            'ownership'     => $this->pick(['ของตนเอง (ไม่มีเอกสารสิทธิ์)' => 48, 'อยู่อาศัยในเขตป่าตามมติ ครม. (ได้รับอนุญาต)' => 34, 'อาศัยบ้านญาติ/ผู้อื่น' => 13, 'เช่า' => 5]),
            'has_toilet'    => mt_rand(1, 100) <= 82 ? 1 : 0,
            'latitude'      => round($lat, 5),
            'longitude'     => round($lng, 5),
        ]);

        return (int) $this->db->insertID();
    }

    private function newHouseNo($vid, array $v): string
    {
        $max = max(400, (int) $v['total_households'] + 100);
        do {
            $no = mt_rand(1, $max) . '/ม.' . $v['moo_no'];
        } while (isset($this->usedHouseNo[$vid][$no]));
        $this->usedHouseNo[$vid][$no] = true;

        return $no;
    }

    /**
     * สร้างสมาชิกครอบครัวจนครบ $size คน
     * @param array $base   ตัวแทนครอบครัว (ใช้คัดลอกสาธารณูปโภค/ชาติพันธุ์)
     * @param array $exists สมาชิกที่มีอยู่แล้ว (กลุ่มตัวอย่าง หรือหัวหน้าครัวเรือนที่เพิ่งสร้าง)
     */
    private function buildFamily(int $hhId, array $base, array $exists, int $size, bool $headIsNew = false): void
    {
        $vid  = $base['village_id'];
        $thai = $base['nationality'] === 'ไทย';
        $ctx  = ['hh' => $hhId, 'lat' => (float) $base['latitude'], 'lng' => (float) $base['longitude'], 'thai' => $thai, 'last' => $base['last_name']];

        // กำหนดหัวหน้าครัวเรือน
        $adults = array_values(array_filter($exists, static fn ($m) => (int) $m['age'] >= 18));
        $head   = null;
        if ($headIsNew) {
            $head = $exists[0];
        } elseif ($adults) {
            usort($adults, static fn ($a, $b) => ($b['gender'] === 'ชาย') <=> ($a['gender'] === 'ชาย') ?: (int) $b['age'] <=> (int) $a['age']);
            $head = $adults[0];
        }
        $count = count($exists);
        if (! $headIsNew) {
            foreach ($exists as $m) {
                $rel = $head && $m['id'] === $head['id'] ? 'หัวหน้าครัวเรือน' : ((int) $m['age'] < 18 ? 'บุตร' : ($head && $m['gender'] !== $head['gender'] && abs((int) $m['age'] - (int) $head['age']) <= 12 ? 'คู่สมรส' : 'ญาติ'));
                $this->db->table('sample_residents')->where('id', $m['id'])->update(['household_id' => $hhId, 'relation_to_head' => $rel, 'is_sample' => 1, 'household_size' => $size]);
            }
        }
        if (! $head) {  // กลุ่มตัวอย่างเป็นเด็ก → สร้างพ่อ/แม่เป็นหัวหน้าครัวเรือน
            $kid  = $exists[0];
            $head = $this->person($base, $vid, $ctx + ['age' => (int) $kid['age'] + mt_rand(20, 38), 'gender' => mt_rand(1, 100) <= 70 ? 'ชาย' : 'หญิง', 'relation' => 'หัวหน้าครัวเรือน', 'size' => $size]);
            $count++;
        }
        $ctx['last'] = $head['last_name'];
        $hAge        = (int) $head['age'];
        $hasSpouse   = false;
        foreach ($exists as $m) {
            if ($m !== $head && (int) $m['age'] >= 18 && $m['gender'] !== $head['gender']) {
                $hasSpouse = true;
            }
        }

        while ($count < $size) {
            if (! $hasSpouse && $hAge >= 20 && $hAge <= 80 && mt_rand(1, 100) <= 85) {
                $hasSpouse = true;
                $this->person($base, $vid, $ctx + ['age' => max(18, min(90, $hAge + mt_rand(-7, 4))), 'gender' => $head['gender'] === 'ชาย' ? 'หญิง' : 'ชาย', 'relation' => 'คู่สมรส', 'size' => $size, 'married' => true]);
            } elseif ($hAge >= 25 && $hAge <= 52 && $size - $count >= 3 && mt_rand(1, 100) <= 25) {
                $this->person($base, $vid, $ctx + ['age' => min(95, $hAge + mt_rand(22, 32)), 'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'relation' => 'บิดา/มารดา', 'size' => $size]);
            } elseif ($hAge >= 48 && mt_rand(1, 100) <= 45) {
                $this->person($base, $vid, $ctx + ['age' => $this->childAge(0, 14), 'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'relation' => 'หลาน', 'size' => $size]);
            } elseif ($hAge >= 19) {
                $max = min(40, $hAge - 17);
                $this->person($base, $vid, $ctx + ['age' => $this->childAge(0, $max), 'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'relation' => 'บุตร', 'size' => $size]);
            } else {
                $this->person($base, $vid, $ctx + ['age' => mt_rand(5, 40), 'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'relation' => 'ญาติ', 'size' => $size]);
            }
            $count++;
        }
        if (count($this->newRows) >= 300) {
            $this->flushRows();
        }
    }

    /** อายุบุตรแบบถ่วงน้ำหนัก: เด็กเล็ก (เกิดปีหลัง ๆ) น้อยลง สะท้อนอัตราเกิดที่ลดลง */
    private function childAge(int $min, int $max): int
    {
        $w = [];
        for ($a = $min; $a <= $max; $a++) {
            $w[$a] = $a <= 5 ? 55 + $a * 8 : ($a <= 20 ? 100 : 70);
        }

        return $this->pick($w);
    }

    private function genderFor($vid, array $v): string
    {
        $st   = $this->villageStat[$vid];
        $need = ((int) $v['pop_male'] - $st['male']) / max(1, (int) $v['total_population'] - $st['pop']);

        return mt_rand() / mt_getrandmax() < max(0.1, min(0.9, $need)) ? 'ชาย' : 'หญิง';
    }

    // ================================================================= person
    private function person(array $tpl, $vid, array $c): array
    {
        $age    = (int) $c['age'];
        $gender = $c['gender'];
        $thai   = $c['thai'] ?? ($tpl['nationality'] === 'ไทย');
        if (! $thai && $age <= 12 && mt_rand(1, 100) <= 15) {
            $thai = true; // บุตรที่ได้รับการพิสูจน์สัญชาติแล้ว
        }

        $legal = $thai ? $this->opt['legal_card_type'][0]
            : ($age < 18 ? $this->pick([$this->opt['legal_card_type'][3] => 45, $this->opt['legal_card_type'][2] => 25, $this->opt['legal_card_type'][1] => 30])
                : $this->pick([$this->opt['legal_card_type'][1] => 55, $this->opt['legal_card_type'][2] => 25, $this->opt['legal_card_type'][3] => 20]));

        $prefix = $age < 15 ? ($gender === 'ชาย' ? 'ด.ช.' : 'ด.ญ.') : ($gender === 'ชาย' ? 'นาย' : (! empty($c['married']) || ($age >= 25 && mt_rand(1, 100) <= 70) ? 'นาง' : 'น.ส.'));
        $first  = $gender === 'ชาย' ? $this->maleNames[mt_rand(0, count($this->maleNames) - 1)] : $this->femaleNames[mt_rand(0, count($this->femaleNames) - 1)];
        $last   = $c['last'] ?? (mt_rand(1, 100) <= 30 ? '(ไม่มีนามสกุล)' : $this->lastNames[mt_rand(0, count($this->lastNames) - 1)]);

        // การศึกษา / ภาษา
        $edu = match (true) {
            $age < 6   => 'ไม่ได้รับการศึกษาในระบบ',
            $age <= 12 => 'กำลังศึกษาประถม / ศศช.',
            $age <= 17 => $this->pick(['มัธยมต้น / กศน.' => 60, 'มัธยมต้น' => 25, 'มัธยมปลาย / ปวช.' => 15]),
            $age >= 60 => $this->pick(['ไม่ได้รับการศึกษาในระบบ' => 70, 'ประถมศึกษา' => 25, 'ศศช. / กศน.พื้นที่สูง' => 5]),
            default    => $this->pick(['ไม่ได้รับการศึกษาในระบบ' => 18, 'ศศช. / กศน.พื้นที่สูง' => 22, 'ประถมศึกษา' => 24, 'มัธยมต้น' => 15, 'มัธยมปลาย / ปวช.' => 15, 'อนุปริญญา / ป.ตรี' => 6]),
        };
        $lit = match (true) {
            $age < 6   => 'ภาษากะเหรี่ยงเป็นหลัก',
            $age <= 25 => $this->pick(['ฟัง-พูด-อ่าน-เขียนคล่อง' => 45, 'ฟัง-พูด-อ่าน-เขียนได้' => 40, 'ฟัง-พูดได้ อ่านเขียนเล็กน้อย' => 15]),
            $age >= 60 => $this->pick(['ภาษากะเหรี่ยงเป็นหลัก' => 45, 'ฟัง-พูดไทยได้ อ่านเขียนไม่ได้' => 40, 'ฟัง-พูดได้ อ่านเขียนติดขัด' => 15]),
            default    => $this->pick(['ฟัง-พูด-อ่าน-เขียนได้' => 30, 'ฟัง-พูดได้ อ่านเขียนเล็กน้อย' => 25, 'ฟัง-พูดได้ อ่านเขียนติดขัด' => 20, 'ฟัง-พูดไทยได้ อ่านเขียนไม่ได้' => 15, 'ฟัง-พูด-อ่าน-เขียนคล่อง' => 10]),
        };

        // อาชีพ / รายได้
        if ($age < 18) {
            $occ = 'นักเรียน / เยาวชน';
            $inc = 0;
        } elseif ($age >= 65 && mt_rand(1, 100) <= 75) {
            $occ = 'ผู้สูงอายุ (พึ่งพิงครัวเรือน)';
            $inc = mt_rand(0, 4) * 250;  // เบี้ยยังชีพ/รายได้เล็กน้อย
        } else {
            $occ = mt_rand(1, 100) <= 45 && ! str_contains($tpl['occupation'], 'นักเรียน') && ! str_contains($tpl['occupation'], 'ผู้สูงอายุ')
                ? $tpl['occupation']
                : $this->pick(['วนเกษตรยั่งยืน (กาแฟ/บุก/พริก)' => 18, 'วนเกษตรยั่งยืน (กาแฟ/บุก/สมุนไพร)' => 10, 'ทำไร่หมุนเวียน/ข้าวไร่ยังชีพ' => 20, 'ทอผ้ากะเหรี่ยง/ศิลปาชีพ' => $gender === 'หญิง' ? 16 : 1, 'รับจ้างเกษตร/ช่างชุมชน' => 14, 'รับจ้างทั่วไป/ค้าขายชุมชน' => 10, 'อาสาพิทักษ์ป่า/ทำแนวกันไฟ' => $gender === 'ชาย' ? 8 : 1, 'ปศุสัตว์พื้นบ้าน/เพาะเลี้ยงสัตว์น้ำ' => 6, 'อสม. / อาสาพัฒนาชุมชน' => 3]);
            $mean = match (true) {
                str_contains($occ, 'ไร่หมุนเวียน') => 2600,
                str_contains($occ, 'รับจ้าง')       => 4600,
                str_contains($occ, 'อาสา'), str_contains($occ, 'อสม') => 5200,
                str_contains($occ, 'ทอผ้า')         => 3900,
                default                              => 4200,
            };
            $mean *= $thai ? 1.0 : 0.78;
            $inc   = (int) round(max(0, $mean * (0.45 + (mt_rand(0, 1000) / 1000) * 1.1)) / 100) * 100;
        }

        // สิทธิสุขภาพ / โรค / กลุ่มเปราะบาง
        $health = $thai ? $this->pick(['บัตรทอง (UC)' => 88, 'ประกันสังคม / ข้าราชการ' => 9, 'ไม่มีสิทธิรักษา (ชำระเงินเอง)' => 3])
            : $this->pick(['สิทธิ ท.99 (บุคคลมีปัญหาสถานะและสิทธิ)' => 50, 'ประกันสุขภาพต่างด้าว (สธ.)' => 18, 'ไม่มีสิทธิรักษา (ชำระเงินเอง)' => 32]);
        $pd = $age >= 60 ? 55 : ($age >= 35 ? 20 : ($age >= 18 ? 8 : 6));
        $disease = mt_rand(1, 100) <= $pd
            ? ($age >= 45 ? $this->pick(['ความดันโลหิตสูง/เบาหวาน' => 60, 'กระดูกและกล้ามเนื้อ' => 30, 'ระบบทางเดินหายใจ/ภูมิแพ้' => 10]) : $this->pick(['ระบบทางเดินหายใจ/ภูมิแพ้' => 50, 'ประวัติมาลาเรีย/โรคเขตร้อน' => 50]))
            : 'ไม่มีโรคประจำตัว';
        $group = 'กลุ่มทั่วไป';
        if (mt_rand(1, 100) <= 2) {
            $group = 'ผู้พิการ/ทุพพลภาพ';
        } elseif ($age >= 60) {
            $group = $disease !== 'ไม่มีโรคประจำตัว' ? 'ผู้สูงอายุมีโรคเรื้อรัง' : (mt_rand(1, 100) <= 55 ? 'ผู้สูงอายุพื้นที่ห่างไกล' : 'กลุ่มทั่วไป');
        } elseif ($age >= 3 && $age <= 14 && mt_rand(1, 100) <= 11) {
            $group = 'เด็กวัยเรียนเฝ้าระวังโภชนาการ';
        } elseif ($gender === 'หญิง' && $age >= 18 && $age <= 40 && mt_rand(1, 100) <= 6) {
            $group = 'หญิงตั้งครรภ์/หลังคลอด';
        } elseif (! $thai && $age >= 15 && mt_rand(1, 100) <= 30) {
            $group = 'ผู้รอพิสูจน์สถานะทางทะเบียน';
        } elseif ($age >= 18 && $inc < VulnerabilityScorer::JPT_MONTHLY_LINE && mt_rand(1, 100) <= 25) {
            $group = 'ครัวเรือนรายได้น้อยต่ำกว่าเกณฑ์';
        }

        $row = [
            'village_id' => $vid, 'subvillage_id' => $tpl['subvillage_id'], 'household_id' => $c['hh'], 'relation_to_head' => $c['relation'], 'is_sample' => 0,
            'house_no' => $tpl['house_no'], 'prefix' => $prefix, 'first_name' => $first, 'last_name' => $last, 'gender' => $gender,
            'age' => $age, 'birth_year_be' => self::NOW_BE - $age - (mt_rand(1, 100) <= 8 ? 1 : 0),
            'nationality' => $thai ? 'ไทย' : 'ไม่ใช่สัญชาติไทย', 'legal_card_type' => $legal,
            'ethnicity' => mt_rand(1, 100) <= 92 ? $tpl['ethnicity'] : $this->opt['ethnicity'][mt_rand(0, 2)],
            'education_level' => $edu, 'thai_literacy' => $lit, 'occupation' => $occ, 'monthly_income_thb' => $inc,
            'household_size' => $c['size'] ?? 1, 'health_right' => $health, 'chronic_disease' => $disease, 'vulnerability_group' => $group,
            'electricity_source' => $tpl['electricity_source'], 'water_source' => $tpl['water_source'], 'road_access' => $tpl['road_access'],
            'telecom_signal' => $tpl['telecom_signal'],
            'foundation_project' => mt_rand(1, 100) <= 70 ? $tpl['foundation_project'] : $this->opt['foundation_project'][mt_rand(0, 5)],
            'workflow_status' => $this->pick(['อนุมัติขึ้นแดชบอร์ดแล้ว (Approved)' => 93, 'รอตรวจสอบโดยนายอำเภอ/ศอ.บต. (Pending Review)' => 4, 'ซิงก์จากโหมดออฟไลน์สำเร็จ (Synced Offline)' => 3]),
            'latitude' => round(($c['lat'] ?? (float) $tpl['latitude']) + mt_rand(-4, 4) / 100000, 5),
            'longitude' => round(($c['lng'] ?? (float) $tpl['longitude']) + mt_rand(-4, 4) / 100000, 5),
        ];
        $e = VulnerabilityScorer::evaluate($row);
        $row['vuln_score']      = $e['score'];
        $row['alert_tier']      = $e['tier'];
        $row['jpt_income_pass'] = $e['jpt_income_pass'];

        // ความต้องการเร่งด่วนหลัก ตามปัจจัยที่หนักที่สุด
        $needs = array_keys($this->opt['primary_urgent_need']);
        $need  = match (true) {
            str_contains($health, 'ไม่มีสิทธิ') || ($disease !== 'ไม่มีโรคประจำตัว' && $age >= 60) => $needs[3],
            ! $thai && $age >= 12                                                                     => $needs[4],
            str_contains($row['electricity_source'], 'ไม่มีไฟฟ้า') || str_contains($row['water_source'], 'ลำห้วย') => $needs[1],
            $age >= 18 && $inc < VulnerabilityScorer::JPT_NEAR_LINE                                  => $needs[2],
            $age < 18 && mt_rand(1, 100) <= 40                                                        => $needs[4],
            default                                                                                   => mt_rand(1, 100) <= 55 ? $tpl['primary_urgent_need'] : $needs[0],
        };
        $row['primary_urgent_need'] = $need;
        $row['lead_agency']         = $this->opt['primary_urgent_need'][$need] ?? $tpl['lead_agency'];

        $digit             = FormOptions::cidPrefix($legal);
        $row['masked_cid'] = sprintf('%s-7108-XXXXX-%02d-%02d', $digit, mt_rand(0, 99), mt_rand(0, 99));
        $full              = preg_replace_callback('/X+/', static fn ($m) => str_pad((string) mt_rand(0, 99999), 5, '0', STR_PAD_LEFT), $row['masked_cid']);
        $row['encrypted_cid'] = Pdpa::encryptCid($full);
        $row['sample_code']   = sprintf('SP-%03d', ++$this->codeSeq);
        $row['created_at']    = date('Y-m-d H:i:s', strtotime('2026-0' . mt_rand(6, 9) . '-' . sprintf('%02d', mt_rand(1, 28)) . ' ' . mt_rand(8, 17) . ':' . sprintf('%02d', mt_rand(0, 59))));
        $row['updated_at']    = $row['created_at'];

        $this->newRows[] = $row;
        $st = &$this->villageStat[$vid];
        $st['pop']++;
        $st['male'] += $gender === 'ชาย' ? 1 : 0;
        $st['thai'] += $thai ? 1 : 0;
        unset($st);

        return $row + ['id' => null];
    }

    private function flushRows(): void
    {
        if ($this->newRows) {
            $this->db->table('sample_residents')->insertBatch($this->newRows);
            $this->newRows = [];
        }
    }

    // ================================================================= house condition (ตามความเปราะบางของครัวเรือน)
    private function updateHouseholdConditions(): void
    {
        $rows = $this->db->query('SELECT household_id, MAX(vuln_score) mx, AVG(monthly_income_thb) inc FROM sample_residents GROUP BY household_id')->getResultArray();
        foreach ($rows as $r) {
            $mx   = (int) $r['mx'];
            $cond = $mx >= 70 ? $this->pick(['ทรุดโทรม/ต้องซ่อมด่วน' => 55, 'ชำรุดบางส่วน' => 35, 'มั่นคงแข็งแรง' => 10])
                : ($mx >= 45 ? $this->pick(['ทรุดโทรม/ต้องซ่อมด่วน' => 20, 'ชำรุดบางส่วน' => 50, 'มั่นคงแข็งแรง' => 30])
                    : $this->pick(['ทรุดโทรม/ต้องซ่อมด่วน' => 4, 'ชำรุดบางส่วน' => 26, 'มั่นคงแข็งแรง' => 70]));
            $upd = ['house_condition' => $cond];
            if ($cond === 'ทรุดโทรม/ต้องซ่อมด่วน') {
                $upd['house_type'] = $this->pick(['บ้านไม้ไผ่/หลังคาใบตองตึง' => 70, 'บ้านไม้ยกพื้น' => 30]);
                $upd['has_toilet'] = mt_rand(1, 100) <= 50 ? 1 : 0;
            }
            $this->db->table('households')->where('id', $r['household_id'])->update($upd);
        }
        // หัวหน้าครัวเรือน → บันทึกบ้านเลขที่ให้สมาชิกตรงกับครัวเรือน
        $this->db->query('UPDATE sample_residents r JOIN households h ON h.id = r.household_id SET r.house_no = h.house_no, r.subvillage_id = h.subvillage_id, r.village_id = h.village_id');
    }

    // ================================================================= population events 2564–2569
    private function seedEvents(array $villages): void
    {
        $ev = [];
        // การเกิด: อ้างอิงเด็กอายุ 0–5 ปีที่อยู่ในทะเบียนจริง
        $kids = $this->db->table('sample_residents')->select('id, village_id, household_id, gender, birth_year_be')->where('birth_year_be >=', 2564)->get()->getResultArray();
        foreach ($kids as $k) {
            $ev[] = ['village_id' => $k['village_id'], 'household_id' => $k['household_id'], 'resident_id' => $k['id'], 'event_type' => 'birth',
                'event_date' => $this->dateIn((int) $k['birth_year_be']), 'gender' => $k['gender'], 'age_at_event' => 0, 'detail' => $this->pick(['คลอดที่ รพ.สังขละบุรี' => 55, 'คลอดที่สุขศาลาพระราชทาน' => 25, 'คลอดที่บ้าน (หมอตำแย)' => 20])];
        }
        $hhByVillage = [];
        foreach ($this->db->table('households')->select('id, village_id')->get()->getResultArray() as $h) {
            $hhByVillage[$h['village_id']][] = (int) $h['id'];
        }
        $popShare = [];
        $tot      = array_sum(array_column($villages, 'total_population'));
        foreach ($villages as $vid => $v) {
            $popShare[$vid] = (int) $v['total_population'] / $tot;
        }
        $plan = [ // ทั้ง 3 หมู่: ตาย / ย้ายออก / ย้ายเข้า / เกิดแล้วย้ายออกภายหลัง
            2564 => [24, 22, 17, 3], 2565 => [29, 26, 15, 3], 2566 => [26, 31, 14, 4],
            2567 => [28, 36, 13, 4], 2568 => [30, 41, 12, 5], 2569 => [31, 45, 11, 4],
        ];
        foreach ($plan as $be => [$deaths, $out, $in, $lostBirths]) {
            foreach ($villages as $vid => $v) {
                $hh = $hhByVillage[$vid];
                for ($i = 0, $n = (int) round($deaths * $popShare[$vid] * (0.85 + mt_rand(0, 30) / 100)); $i < $n; $i++) {
                    $age   = $this->pick([mt_rand(70, 96) => 45, mt_rand(60, 69) => 22, mt_rand(30, 59) => 20, mt_rand(1, 14) => 6, 0 => 7]);
                    $ev[]  = ['village_id' => $vid, 'household_id' => $hh[array_rand($hh)], 'resident_id' => null, 'event_type' => 'death', 'event_date' => $this->dateIn($be),
                        'gender' => mt_rand(1, 100) <= 54 ? 'ชาย' : 'หญิง', 'age_at_event' => $age,
                        'detail' => $age >= 60 ? $this->pick(['โรคเรื้อรัง/ชราภาพ' => 70, 'ส่งต่อผู้ป่วยไม่ทันฤดูฝน' => 15, 'โรคติดเชื้อ' => 15]) : $this->pick(['อุบัติเหตุ' => 35, 'โรคติดเชื้อ/มาลาเรีย' => 35, 'ส่งต่อผู้ป่วยไม่ทันฤดูฝน' => 30])];
                }
                for ($i = 0, $n = (int) round($out * $popShare[$vid] * (0.85 + mt_rand(0, 30) / 100) * ($v['moo_no'] == 6 ? 1.15 : 0.9)); $i < $n; $i++) {
                    $age  = $this->pick([mt_rand(18, 29) => 58, mt_rand(30, 45) => 22, mt_rand(6, 17) => 14, mt_rand(46, 70) => 6]);
                    $ev[] = ['village_id' => $vid, 'household_id' => $hh[array_rand($hh)], 'resident_id' => null, 'event_type' => 'move_out', 'event_date' => $this->dateIn($be),
                        'gender' => mt_rand(1, 100) <= 57 ? 'ชาย' : 'หญิง', 'age_at_event' => $age,
                        'detail' => $age < 18 ? 'ย้ายตามผู้ปกครอง/เรียนต่อในเมือง' : $this->pick(['ไปทำงานในเมือง (กรุงเทพฯ/ภาคตะวันออก)' => 55, 'ศึกษาต่อ' => 15, 'สมรสย้ายออก' => 15, 'รับจ้างภาคเกษตรต่างอำเภอ' => 15])];
                }
                for ($i = 0, $n = (int) round($in * $popShare[$vid] * (0.85 + mt_rand(0, 30) / 100)); $i < $n; $i++) {
                    $age  = mt_rand(18, 55);
                    $ev[] = ['village_id' => $vid, 'household_id' => $hh[array_rand($hh)], 'resident_id' => null, 'event_type' => 'move_in', 'event_date' => $this->dateIn($be),
                        'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'age_at_event' => $age,
                        'detail' => $this->pick(['สมรสย้ายเข้า' => 40, 'กลับภูมิลำเนา' => 35, 'ย้ายตามครอบครัว' => 25])];
                }
                for ($i = 0, $n = (int) round($lostBirths * $popShare[$vid]); $i < $n; $i++) {
                    $ev[] = ['village_id' => $vid, 'household_id' => $hh[array_rand($hh)], 'resident_id' => null, 'event_type' => 'birth', 'event_date' => $this->dateIn($be),
                        'gender' => mt_rand(0, 1) ? 'ชาย' : 'หญิง', 'age_at_event' => 0, 'detail' => 'เกิดแล้วย้ายออกพร้อมครอบครัว'];
                }
            }
        }
        foreach (array_chunk($ev, 300) as $chunk) {
            $this->db->table('population_events')->insertBatch($chunk);
        }
        echo 'population events: ' . count($ev) . "\n";
    }

    private function dateIn(int $be): string
    {
        $y   = $be - 543;
        $max = $y === 2026 ? strtotime(self::TODAY) : strtotime("$y-12-31");
        $min = strtotime("$y-01-01");

        return date('Y-m-d', mt_rand($min, $max));
    }

    // ================================================================= assistance history
    private function seedAssistance(): void
    {
        $types = ['ลงพื้นที่เยี่ยมบ้าน/ประเมินซ้ำ', 'ส่งต่อรักษาพยาบาล/หน่วยแพทย์', 'ยื่นเรื่องพิสูจน์สถานะ/สิทธิ', 'ติดตั้งโซลาร์/ระบบน้ำสะอาด', 'ส่งเสริมอาชีพ/รายได้', 'ปรับปรุงเส้นทาง/การเดินทาง', 'มอบถุงยังชีพ/สิ่งของจำเป็น'];
        $byNeed = ['คมนาคม' => 5, 'สาธารณูปโภค' => 3, 'เศรษฐกิจ' => 4, 'สาธารณสุข' => 1, 'การศึกษา' => 2];
        $rows   = $this->db->table('sample_residents')->select('id, vuln_score, primary_urgent_need, lead_agency')->where('vuln_score >=', 30)->get()->getResultArray();
        $acts   = [];
        foreach ($rows as $r) {
            $p = $r['vuln_score'] >= 55 ? 46 : 14;
            if (mt_rand(1, 100) > $p) {
                continue;
            }
            $t = 1;
            foreach ($byNeed as $k => $idx) {
                if (str_starts_with($r['primary_urgent_need'], $k)) {
                    $t = $idx;
                }
            }
            $agency = trim(explode('/', $r['lead_agency'])[0]);
            $start  = strtotime('2026-0' . mt_rand(5, 9) . '-' . sprintf('%02d', mt_rand(1, 28)));
            $acts[] = ['resident_id' => $r['id'], 'action_date' => date('Y-m-d', $start), 'agency' => $agency, 'action_type' => $types[0], 'detail' => 'ประเมินความต้องการร่วมกับผู้นำชุมชน', 'status' => 'ช่วยเหลือแล้ว'];
            $st     = $this->pick(['วางแผน' => 25, 'กำลังดำเนินการ' => 35, 'ช่วยเหลือแล้ว' => 40]);
            $acts[] = ['resident_id' => $r['id'], 'action_date' => date('Y-m-d', min(strtotime(self::TODAY), $start + mt_rand(10, 70) * 86400)), 'agency' => $agency, 'action_type' => $types[$t], 'detail' => null, 'status' => $st];
        }
        foreach (array_chunk($acts, 300) as $chunk) {
            $this->db->table('assistance_actions')->insertBatch($chunk);
        }
        echo 'assistance actions: ' . count($acts) . "\n";
    }

    // ================================================================= utils
    private function pick(array $weights)
    {
        $sum = array_sum($weights);
        $r   = mt_rand(1, max(1, $sum));
        foreach ($weights as $k => $w) {
            if (($r -= $w) <= 0) {
                return $k;
            }
        }

        return array_key_first($weights);
    }

    private function pickIndex(array $weights): int
    {
        return (int) $this->pick($weights);
    }
}

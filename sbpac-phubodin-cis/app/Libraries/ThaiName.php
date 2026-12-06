<?php

namespace App\Libraries;

/**
 * เทียบชื่อภาษาไทยแบบ “ออกเสียงคล้ายกัน”
 *
 * ชื่อชาวกะเหรี่ยง/ชาติพันธุ์ในพื้นที่ถอดเป็นอักษรไทยได้หลายแบบ เช่น
 *   “หน่อเส่ง” / “หน่อเสง” / “น่อเส่ง”  ·  “พะตี” / “ภะตี” / “พาตี”  ·  “ลาดี” / “ราดี”
 * จึงแปลงชื่อเป็น “คีย์เสียง” ก่อนเทียบ:
 *   - ตัดวรรณยุกต์ ไม้ไต่คู้ พินทุ ไม้ยมก ตัวการันต์ (ตัวอักษรหน้า ์ ด้วย)
 *   - รวมพยัญชนะที่ออกเสียงเหมือนกันเป็นตัวแทนเดียว (ข/ค/ฆ, ท/ธ/ถ/ฑ/ฒ/ฐ, ส/ศ/ษ/ซ, พ/ภ/ผ, ร/ล/ฬ ฯลฯ)
 *   - ตัด ห นำ (หน หม หล หย หว หง) และ อ นำ ย
 *   - รวมสระเสียงสั้น–ยาว (ะ/ั/า, ิ/ี, ึ/ื, ุ/ู, ใ/ไ)
 *   - ตัดช่องว่าง จุด ขีด และตัวซ้ำติดกัน
 * แล้ววัดความต่างด้วย Levenshtein (นับเป็นตัวอักษร ไม่ใช่ไบต์)
 */
class ThaiName
{
    private const CLASSES = [
        'ข' => 'ค', 'ฃ' => 'ค', 'ฅ' => 'ค', 'ฆ' => 'ค',
        'ฉ' => 'ช', 'ฌ' => 'ช',
        'ซ' => 'ส', 'ศ' => 'ส', 'ษ' => 'ส',
        'ญ' => 'ย',
        'ฎ' => 'ด', 'ฏ' => 'ต',
        'ฐ' => 'ท', 'ฑ' => 'ท', 'ฒ' => 'ท', 'ถ' => 'ท', 'ธ' => 'ท',
        'ณ' => 'น',
        'ผ' => 'พ', 'ภ' => 'พ',
        'ฝ' => 'ฟ',
        'ร' => 'ล', 'ฬ' => 'ล',
        'ฮ' => 'ห',
        // สระ: รวมสั้น–ยาว
        'ะ' => 'า', 'ั' => 'า', 'ิ' => 'ี', 'ึ' => 'ื', 'ุ' => 'ู', 'ใ' => 'ไ',
    ];

    /** อักษรที่ตัดทิ้ง: วรรณยุกต์ ไม้ไต่คู้ พินทุ ไม้ยมก ไปยาลน้อย ลากข้าง และเครื่องหมายทั่วไป */
    private const DROP = '/[\x{0E47}-\x{0E4B}\x{0E3A}\x{0E46}\x{0E2F}\x{0E45}\s\.\-\'’"()]/u';

    /** คีย์เสียงของชื่อ ('' ถ้าว่าง/ไม่มีนามสกุล) */
    public static function key(?string $name): string
    {
        $s = trim((string) $name);
        if ($s === '' || $s === '(ไม่มีนามสกุล)' || $s === '-') {
            return '';
        }
        $s = mb_strtolower($s);
        // ตัวการันต์: ตัดอักษรหน้า ์ (และสระที่ติดมา เช่น “ติ์”) · ควบ ทร์/ตร์/ดร์ ตัดทั้งสองตัว (จันทร์, ศาสตร์)
        $s = preg_replace('/[ทตดสศษ]ร\x{0E4C}/u', '', $s);
        $s = preg_replace('/.[\x{0E34}-\x{0E3A}]?\x{0E4C}/u', '', $s);
        // ร ไม่ออกเสียง: ศร/สร (ศรี = สี) · ทร ต้นคำ = ซ (ทราย)
        $s = preg_replace('/[ศส]ร/u', 'ส', $s);
        $s = preg_replace('/^ทร/u', 'ส', $s);
        $s = preg_replace(self::DROP, '', $s);
        // ห นำ / อ นำ ย (ไม่ออกเสียง)
        $s = preg_replace('/ห(?=[งญนมยรลว])/u', '', $s);
        $s = preg_replace('/อ(?=ย)/u', '', $s);
        $s = strtr($s, self::CLASSES);
        // อักษรละติน (ชื่อที่สะกดเป็นภาษาอังกฤษ): เก็บเฉพาะตัวอักษร/ตัวเลข
        $s = preg_replace('/[^\p{Thai}a-z0-9]/u', '', $s);
        // ตัวซ้ำติดกัน (เช่น “าา” หลังรวม ะ/า)
        $s = preg_replace('/(.)\1+/u', '$1', $s);

        return mb_substr($s, 0, 80);
    }

    /** ระยะแก้ไข (Levenshtein) แบบนับตัวอักษร Unicode */
    public static function distance(string $a, string $b): int
    {
        if ($a === $b) {
            return 0;
        }
        $x = mb_str_split($a);
        $y = mb_str_split($b);
        $n = count($x);
        $m = count($y);
        if (! $n || ! $m) {
            return max($n, $m);
        }
        $prev = range(0, $m);
        for ($i = 1; $i <= $n; $i++) {
            $cur = [$i];
            for ($j = 1; $j <= $m; $j++) {
                $cur[$j] = min($prev[$j] + 1, $cur[$j - 1] + 1, $prev[$j - 1] + ($x[$i - 1] === $y[$j - 1] ? 0 : 1));
            }
            $prev = $cur;
        }

        return $prev[$m];
    }

    /**
     * ความต่างที่ยอมรับได้สำหรับระดับ “ชื่อคล้ายกัน”: ชื่อสั้น (≤ 4 ตัว) ต้องออกเสียงเหมือนเท่านั้น
     * เพราะ บุญมี/บุญมา มานพ/มานะ เป็นคนละชื่อกันจริง · 5–8 ตัว ต่างได้ 1 · 9 ตัวขึ้นไป ต่างได้ 2
     */
    public static function tolerance(string $key): int
    {
        $n = mb_strlen($key);

        return $n <= 4 ? 0 : ($n <= 8 ? 1 : 2);
    }

    /**
     * เทียบชื่อสองคน
     *
     * @return array{level:string, label:string, score:int}|null  level = exact | sound | close · null = ไม่คล้าย
     */
    public static function compare(string $f1, string $l1, string $f2, string $l2): ?array
    {
        $f1 = trim($f1);
        $f2 = trim($f2);
        $l1 = trim($l1);
        $l2 = trim($l2);
        $noLast = self::key($l1) === '' || self::key($l2) === '';
        if ($f1 === $f2 && ($l1 === $l2 || $noLast)) {
            return ['level' => 'exact', 'label' => 'ชื่อตรงกัน', 'score' => 100];
        }
        [$kf1, $kf2, $kl1, $kl2] = [self::key($f1), self::key($f2), self::key($l1), self::key($l2)];
        if ($kf1 === '' || $kf2 === '') {
            return null;
        }
        $df = self::distance($kf1, $kf2);
        $dl = $noLast ? 0 : self::distance($kl1, $kl2);
        if ($df === 0 && $dl === 0) {
            return ['level' => 'sound', 'label' => 'ออกเสียงเหมือนกัน (สะกดต่างกัน)', 'score' => 95];
        }
        if ($df <= self::tolerance($kf1) && $dl <= ($noLast ? 0 : max(1, self::tolerance($kl1)))) {
            $len = max(1, mb_strlen($kf1 . $kl1), mb_strlen($kf2 . $kl2));

            return ['level' => 'close', 'label' => 'ชื่อคล้ายกัน', 'score' => (int) max(50, round((1 - ($df + $dl) / $len) * 100))];
        }

        return null;
    }

    /** เติมคีย์เสียงให้ระเบียนที่ยังไม่มี (หลังเพิ่มคอลัมน์ หรือข้อมูลนำเข้าตรงเข้าฐานข้อมูล) · คืนจำนวนที่เติม */
    public static function backfill(int $limit = 5000): int
    {
        $db = db_connect();
        if (! $db->fieldExists('first_key', 'sample_residents')) {
            return 0;
        }
        $rows = $db->query('SELECT id, first_name, last_name FROM sample_residents WHERE first_key IS NULL LIMIT ' . max(1, $limit))->getResultArray();
        foreach ($rows as $r) {
            $db->table('sample_residents')->where('id', $r['id'])->update(['first_key' => self::key($r['first_name']), 'last_key' => self::key($r['last_name'])]);
        }

        return count($rows);
    }
}

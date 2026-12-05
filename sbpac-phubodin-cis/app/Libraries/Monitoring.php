<?php

namespace App\Libraries;

/**
 * การติดตามผลตามช่วงเวลา: รอบสำรวจ, ประวัติคะแนน (ไม่เขียนทับ), การย้ายระดับ, ผลของการช่วยเหลือ,
 * ความเคลื่อนไหวรายสัปดาห์, ตารางคะแนนรายหมู่บ้าน และประวัติการแก้ไขรายช่อง
 */
class Monitoring
{
    /** ช่องที่บันทึกประวัติการแก้ไข (ไม่รวมเลขประจำตัว) */
    public const TRACKED = [
        'prefix' => 'คำนำหน้า', 'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'gender' => 'เพศ', 'age' => 'อายุ', 'house_no' => 'บ้านเลขที่',
        'subvillage_id' => 'กลุ่มบ้าน', 'relation_to_head' => 'ความสัมพันธ์', 'legal_card_type' => 'เอกสารทะเบียน', 'ethnicity' => 'ชาติพันธุ์',
        'education_level' => 'ระดับการศึกษา', 'thai_literacy' => 'การใช้ภาษาไทย', 'school_status' => 'สถานะการเรียน', 'grade_level' => 'ชั้นเรียน',
        'occupation' => 'อาชีพ', 'monthly_income_thb' => 'รายได้/เดือน', 'household_size' => 'สมาชิกครัวเรือน', 'health_right' => 'สิทธิรักษา',
        'chronic_disease' => 'โรคประจำตัว', 'vulnerability_group' => 'กลุ่มเปราะบาง', 'electricity_source' => 'ไฟฟ้า', 'water_source' => 'น้ำ',
        'road_access' => 'การสัญจร', 'telecom_signal' => 'สัญญาณ', 'primary_urgent_need' => 'ความต้องการเร่งด่วน', 'vuln_score' => 'คะแนนเปราะบาง',
        'workflow_status' => 'สถานะตรวจสอบ', 'consent_status' => 'ความยินยอม PDPA', 'latitude' => 'ละติจูด', 'longitude' => 'ลองจิจูด',
    ];

    public const CONSENT = ['given' => 'ยินยอมแล้ว', 'pending' => 'ยังไม่บันทึก', 'refused' => 'ปฏิเสธ', 'withdrawn' => 'ถอนความยินยอม'];
    public const CONSENT_METHODS = ['ลงนามในแบบฟอร์มยินยอม', 'ยินยอมด้วยวาจาต่อหน้าพยาน (บันทึกในแบบฟอร์ม)', 'ลงลายมือชื่อ/พิมพ์ลายนิ้วมือ', 'ผู้ปกครองลงนามแทน (ผู้เยาว์)'];

    private static ?array $rounds = null;

    // ================================================================ rounds
    public static function rounds(): array
    {
        if (self::$rounds === null) {
            try {
                self::$rounds = db_connect()->table('survey_rounds')->orderBy('start_date')->get()->getResultArray();
            } catch (\Throwable) {
                self::$rounds = [];
            }
        }

        return self::$rounds;
    }

    public static function currentRound(): ?array
    {
        foreach (array_reverse(self::rounds()) as $r) {
            if ((int) $r['is_current'] === 1) {
                return $r;
            }
        }

        return self::rounds() ? end(self::$rounds) : null;
    }

    public static function previousRound(): ?array
    {
        $cur  = self::currentRound();
        $prev = null;
        foreach (self::rounds() as $r) {
            if ($cur && $r['id'] === $cur['id']) {
                return $prev;
            }
            $prev = $r;
        }

        return null;
    }

    public static function startRound(string $code, string $title, string $start): void
    {
        $db = db_connect();
        $db->table('survey_rounds')->update(['is_current' => 0, 'end_date' => date('Y-m-d', strtotime($start . ' -1 day'))], ['is_current' => 1]);
        $db->table('survey_rounds')->insert(['code' => $code, 'title' => $title, 'start_date' => $start, 'is_current' => 1]);
        self::$rounds = null;
    }

    // ================================================================ write hooks
    /** บันทึกคะแนนลงประวัติ (เรียกทุกครั้งที่เพิ่ม/แก้ไข/นำเข้า) */
    public static function recordScore(int $id, int $score, string $tier, string $source): void
    {
        try {
            $round = self::currentRound();
            db_connect()->table('resident_score_history')->insert([
                'resident_id' => $id, 'round_id' => $round['id'] ?? null, 'score' => $score,
                'tier' => VulnerabilityScorer::tierKey($tier), 'source' => $source, 'created_by' => session('user')['id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'recordScore: ' . $e->getMessage());
        }
    }

    /** เปรียบเทียบก่อน/หลัง แล้วบันทึกรายช่องที่เปลี่ยน @return int จำนวนช่องที่เปลี่ยน */
    public static function logChanges(int $id, array $before, array $after): int
    {
        $rows = [];
        $uid  = session('user')['id'] ?? null;
        foreach (self::TRACKED as $f => $_) {
            if (! array_key_exists($f, $after)) {
                continue;
            }
            $o = $before[$f] ?? null;
            $n = $after[$f];
            $num = is_numeric($o) && is_numeric($n);
            if (($num && (float) $o === (float) $n) || (! $num && (string) $o === (string) $n)) {
                continue;
            }
            $rows[] = ['resident_id' => $id, 'field' => $f, 'old_value' => $o === null ? null : mb_substr((string) $o, 0, 500), 'new_value' => $n === null ? null : mb_substr((string) $n, 0, 500), 'changed_by' => $uid];
        }
        if ($rows) {
            db_connect()->table('resident_changes')->insertBatch($rows);
        }

        return count($rows);
    }

    /** ประทับเวลาสำรวจล่าสุด + ปิดงานภาคสนามของครัวเรือนนั้นอัตโนมัติ */
    public static function markSurveyed(int $id, ?int $householdId): void
    {
        $db = db_connect();
        $db->table('sample_residents')->where('id', $id)->update(['last_surveyed_at' => date('Y-m-d H:i:s')]);
        if ($householdId) {
            $db->table('field_assignments')->where(['household_id' => $householdId, 'status' => 'assigned'])->update(['status' => 'done', 'done_at' => date('Y-m-d H:i:s')]);
        }
    }

    public static function history(int $id): array
    {
        return db_connect()->query('SELECT h.score, h.tier, h.source, h.recorded_at, r.code round_code FROM resident_score_history h LEFT JOIN survey_rounds r ON r.id = h.round_id WHERE h.resident_id = ? ORDER BY h.recorded_at, h.id', [$id])->getResultArray();
    }

    public static function changes(int $id, int $limit = 40): array
    {
        $rows = db_connect()->query('SELECT c.field, c.old_value, c.new_value, c.changed_at, u.full_name FROM resident_changes c LEFT JOIN users u ON u.id = c.changed_by WHERE c.resident_id = ? ORDER BY c.changed_at DESC, c.id DESC LIMIT ' . (int) $limit, [$id])->getResultArray();
        foreach ($rows as &$r) {
            $r['label'] = self::TRACKED[$r['field']] ?? $r['field'];
        }

        return $rows;
    }

    // ================================================================ scope (ตัวกรองแดชบอร์ด + สิทธิ์ตามหมู่)
    /** @return array{0:string,1:array} เงื่อนไข SQL บนตาราง r (sample_residents) และ v (villages) */
    public static function scope(array $f): array
    {
        $w = ['1=1'];
        $p = [];
        if (! empty($f['moo'])) {
            $w[] = 'v.moo_no = ?';
            $p[] = (int) $f['moo'];
        }
        if (! empty($f['subvillage'])) {
            $w[] = 'r.subvillage_id = ?';
            $p[] = (int) $f['subvillage'];
        }
        if (! empty($f['gender']) && in_array($f['gender'], ['ชาย', 'หญิง'], true)) {
            $w[] = 'r.gender = ?';
            $p[] = $f['gender'];
        }
        if (! empty($f['age']) && preg_match('/^(\d+)-(\d+|)$/', $f['age'], $m)) {
            $w[] = 'r.age >= ?';
            $p[] = (int) $m[1];
            if ($m[2] !== '') {
                $w[] = 'r.age <= ?';
                $p[] = (int) $m[2];
            }
        }

        return [implode(' AND ', $w), $p];
    }

    // ================================================================ trend
    /** จำนวนแดง/เหลือง/เขียว ต่อรอบสำรวจ (ใช้คะแนนล่าสุดของแต่ละคนในรอบนั้น) */
    public static function trend(array $f = []): array
    {
        [$w, $p] = self::scope($f);
        $rows = db_connect()->query("SELECT h.round_id, h.tier, COUNT(*) n, ROUND(AVG(h.score), 1) avg_score
            FROM resident_score_history h
            JOIN (SELECT resident_id, round_id, MAX(id) mid FROM resident_score_history WHERE round_id IS NOT NULL GROUP BY resident_id, round_id) x ON x.mid = h.id
            JOIN sample_residents r ON r.id = h.resident_id JOIN villages v ON v.id = r.village_id
            WHERE {$w} GROUP BY h.round_id, h.tier", $p)->getResultArray();
        $out = [];
        foreach (self::rounds() as $r) {
            $out[$r['id']] = ['id' => (int) $r['id'], 'code' => $r['code'], 'title' => $r['title'], 'current' => (int) $r['is_current'] === 1, 'red' => 0, 'yellow' => 0, 'green' => 0, 'n' => 0, 'sum' => 0];
        }
        foreach ($rows as $x) {
            if (! isset($out[$x['round_id']])) {
                continue;
            }
            $o = &$out[$x['round_id']];
            $o[$x['tier']] += (int) $x['n'];
            $o['n'] += (int) $x['n'];
            $o['sum'] += (float) $x['avg_score'] * (int) $x['n'];
            unset($o);
        }
        foreach ($out as &$o) {
            $o['avg'] = $o['n'] ? round($o['sum'] / $o['n'], 1) : null;
            $o['red_pct'] = $o['n'] ? round($o['red'] / $o['n'] * 100, 1) : null;
            unset($o['sum']);
        }

        return array_values($out);
    }

    /** การย้ายระดับระหว่าง 2 รอบ (คนที่มีข้อมูลทั้ง 2 รอบ) */
    public static function transitions(?int $from = null, ?int $to = null, array $f = []): array
    {
        $from ??= (int) (self::previousRound()['id'] ?? 0);
        $to   ??= (int) (self::currentRound()['id'] ?? 0);
        [$w, $p] = self::scope($f);
        $m = ['red' => ['red' => 0, 'yellow' => 0, 'green' => 0], 'yellow' => ['red' => 0, 'yellow' => 0, 'green' => 0], 'green' => ['red' => 0, 'yellow' => 0, 'green' => 0]];
        if (! $from || ! $to) {
            return ['matrix' => $m, 'from' => null, 'to' => null, 'n' => 0];
        }
        $rows = db_connect()->query("SELECT a.tier t1, b.tier t2, COUNT(*) n FROM
            (SELECT h.resident_id, h.tier FROM resident_score_history h JOIN (SELECT resident_id, MAX(id) mid FROM resident_score_history WHERE round_id = ? GROUP BY resident_id) x ON x.mid = h.id) a
            JOIN (SELECT h.resident_id, h.tier FROM resident_score_history h JOIN (SELECT resident_id, MAX(id) mid FROM resident_score_history WHERE round_id = ? GROUP BY resident_id) x ON x.mid = h.id) b ON b.resident_id = a.resident_id
            JOIN sample_residents r ON r.id = a.resident_id JOIN villages v ON v.id = r.village_id
            WHERE {$w} GROUP BY a.tier, b.tier", array_merge([$from, $to], $p))->getResultArray();
        $n = 0;
        foreach ($rows as $x) {
            $m[$x['t1']][$x['t2']] = (int) $x['n'];
            $n += (int) $x['n'];
        }
        $names = array_column(self::rounds(), 'code', 'id');

        return ['matrix' => $m, 'from' => $names[$from] ?? null, 'to' => $names[$to] ?? null, 'n' => $n,
            'improved' => $m['red']['yellow'] + $m['red']['green'] + $m['yellow']['green'],
            'worsened' => $m['green']['yellow'] + $m['green']['red'] + $m['yellow']['red']];
    }

    /** ผลของการช่วยเหลือ: กลุ่มวิกฤตในรอบก่อน → ได้รับการช่วยเหลือแล้ว vs ยังไม่ได้ */
    public static function impact(array $f = []): array
    {
        $prev = (int) (self::previousRound()['id'] ?? 0);
        $cur  = (int) (self::currentRound()['id'] ?? 0);
        $out  = ['assisted' => ['n' => 0, 'out' => 0], 'not' => ['n' => 0, 'out' => 0], 'from' => null, 'to' => null];
        if (! $prev || ! $cur) {
            return $out;
        }
        [$w, $p] = self::scope($f);
        $rows = db_connect()->query("SELECT a.resident_id, b.tier t2, (SELECT MAX(CASE aa.status WHEN 'ช่วยเหลือแล้ว' THEN 1 ELSE 0 END) FROM assistance_actions aa WHERE aa.resident_id = a.resident_id) helped
            FROM (SELECT h.resident_id, h.tier FROM resident_score_history h JOIN (SELECT resident_id, MAX(id) mid FROM resident_score_history WHERE round_id = ? GROUP BY resident_id) x ON x.mid = h.id) a
            JOIN (SELECT h.resident_id, h.tier FROM resident_score_history h JOIN (SELECT resident_id, MAX(id) mid FROM resident_score_history WHERE round_id = ? GROUP BY resident_id) x ON x.mid = h.id) b ON b.resident_id = a.resident_id
            JOIN sample_residents r ON r.id = a.resident_id JOIN villages v ON v.id = r.village_id
            WHERE a.tier = 'red' AND {$w}", array_merge([$prev, $cur], $p))->getResultArray();
        foreach ($rows as $x) {
            $k = (int) $x['helped'] === 1 ? 'assisted' : 'not';
            $out[$k]['n']++;
            $out[$k]['out'] += $x['t2'] !== 'red' ? 1 : 0;
        }
        foreach (['assisted', 'not'] as $k) {
            $out[$k]['rate'] = $out[$k]['n'] ? round($out[$k]['out'] / $out[$k]['n'] * 100, 1) : null;
        }
        $names = array_column(self::rounds(), 'code', 'id');
        $out['from'] = $names[$prev] ?? null;
        $out['to']   = $names[$cur] ?? null;

        return $out;
    }

    // ================================================================ weekly
    /** เกิดอะไรขึ้นในช่วง N วันที่ผ่านมา */
    public static function recent(int $days = 7, array $f = []): array
    {
        $db   = db_connect();
        $from = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        [$w, $p] = self::scope($f);
        $q = static fn (string $sql, array $extra = []) => $db->query($sql, array_merge($extra, $p))->getResultArray();

        // คะแนนที่บันทึกในช่วงนี้ เทียบกับรายการก่อนหน้าของคนเดียวกัน
        $moves = $q("SELECT h.resident_id, h.tier, r.sample_code, (SELECT h2.tier FROM resident_score_history h2 WHERE h2.resident_id = h.resident_id AND h2.id < h.id ORDER BY h2.id DESC LIMIT 1) prev
            FROM resident_score_history h JOIN sample_residents r ON r.id = h.resident_id JOIN villages v ON v.id = r.village_id
            WHERE h.recorded_at >= ? AND h.source <> 'seed' AND {$w}", [$from]);
        $rank = ['green' => 0, 'yellow' => 1, 'red' => 2];
        $newRed = $improved = $worse = [];
        foreach ($moves as $m) {
            if ($m['tier'] === 'red' && $m['prev'] !== 'red') {
                $newRed[$m['resident_id']] = $m['sample_code'];
            }
            if ($m['prev'] !== null && $rank[$m['tier']] < $rank[$m['prev']]) {
                $improved[$m['resident_id']] = $m['sample_code'];
            }
            if ($m['prev'] !== null && $rank[$m['tier']] > $rank[$m['prev']]) {
                $worse[$m['resident_id']] = $m['sample_code'];
            }
        }
        $closed  = $q("SELECT COUNT(DISTINCT a.resident_id) n FROM assistance_actions a JOIN sample_residents r ON r.id = a.resident_id JOIN villages v ON v.id = r.village_id WHERE a.status = 'ช่วยเหลือแล้ว' AND a.action_date >= ? AND {$w}", [substr($from, 0, 10)])[0]['n'] ?? 0;
        $actions = $q("SELECT COUNT(*) n FROM assistance_actions a JOIN sample_residents r ON r.id = a.resident_id JOIN villages v ON v.id = r.village_id WHERE a.action_date >= ? AND {$w}", [substr($from, 0, 10)])[0]['n'] ?? 0;
        $created = $q("SELECT COUNT(*) n FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.created_at >= ? AND {$w}", [$from])[0]['n'] ?? 0;
        $edited  = $q("SELECT COUNT(DISTINCT c.resident_id) n FROM resident_changes c JOIN sample_residents r ON r.id = c.resident_id JOIN villages v ON v.id = r.village_id WHERE c.changed_at >= ? AND {$w}", [$from])[0]['n'] ?? 0;
        $events  = array_column($q("SELECT e.event_type t, COUNT(*) n FROM population_events e JOIN sample_residents r ON r.id = e.resident_id JOIN villages v ON v.id = r.village_id WHERE e.event_date >= ? AND {$w} GROUP BY e.event_type", [substr($from, 0, 10)]), 'n', 't');

        return [
            'days' => $days, 'from' => $from,
            'new_red' => count($newRed), 'new_red_codes' => array_values(array_slice($newRed, 0, 30)),
            'improved' => count($improved), 'worsened' => count($worse),
            'closed' => (int) $closed, 'actions' => (int) $actions, 'created' => (int) $created, 'edited' => (int) $edited,
            'events' => ['birth' => (int) ($events['birth'] ?? 0), 'death' => (int) ($events['death'] ?? 0), 'move_in' => (int) ($events['move_in'] ?? 0), 'move_out' => (int) ($events['move_out'] ?? 0)],
        ];
    }

    // ================================================================ targets + scorecard
    public static function targets(): array
    {
        try {
            $rows = db_connect()->table('indicator_targets')->get()->getResultArray();
        } catch (\Throwable) {
            return [];
        }

        return array_column($rows, null, 'ind_key');
    }

    /** ตารางคะแนนรายหมู่บ้าน: แถว = หมู่บ้าน, คอลัมน์ = ตัวชี้วัด (%), พร้อมแถวรวม */
    public static function scorecard(array $f = []): array
    {
        [$w, $p] = self::scope($f);
        $round = self::currentRound();
        $since = $round['start_date'] ?? '1970-01-01';
        $rows  = db_connect()->query("SELECT v.moo_no moo, v.village_name_th name, COUNT(*) n,
            SUM(r.alert_tier LIKE 'แดง%') red,
            SUM(r.electricity_source NOT LIKE '%ไม่มีไฟฟ้า%') power,
            SUM(r.water_source NOT LIKE '%ลำห้วย%') water,
            SUM(r.road_access NOT LIKE '%ทางเดินเท้า%') road,
            SUM(r.health_right NOT LIKE '%ไม่มีสิทธิ%') health,
            SUM(r.age >= 18) adults, SUM(r.age >= 18 AND r.jpt_income_pass = 1) income,
            SUM(r.age BETWEEN 6 AND 14) kids, SUM(r.age BETWEEN 6 AND 14 AND r.school_status = 'กำลังเรียน') school,
            SUM(r.consent_status = 'given') consent,
            COUNT(DISTINCT r.household_id) hh,
            COUNT(DISTINCT r.household_id) - COUNT(DISTINCT CASE WHEN r.last_surveyed_at IS NULL OR r.last_surveyed_at < ? THEN r.household_id END) hh_done,
            ROUND(AVG(r.vuln_score), 1) avg_score
            FROM sample_residents r JOIN villages v ON v.id = r.village_id
            WHERE r.resident_status = 'active' AND {$w} GROUP BY v.moo_no, v.village_name_th ORDER BY v.moo_no", array_merge([$since], $p))->getResultArray();

        $pct  = static fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : null;
        $sum  = ['moo' => null, 'name' => 'รวมทุกหมู่บ้าน'];
        $keys = ['n', 'red', 'power', 'water', 'road', 'health', 'adults', 'income', 'kids', 'school', 'consent', 'hh', 'hh_done'];
        foreach ($keys as $k) {
            $sum[$k] = array_sum(array_map(static fn ($r) => (int) $r[$k], $rows));
        }
        $sum['avg_score'] = $sum['n'] ? round(array_sum(array_map(static fn ($r) => $r['avg_score'] * $r['n'], $rows)) / $sum['n'], 1) : null;
        $out = [];
        foreach (array_merge($rows, count($rows) > 1 ? [$sum] : []) as $r) {
            $out[] = [
                'moo' => $r['moo'], 'name' => $r['name'], 'n' => (int) $r['n'], 'avg_score' => $r['avg_score'],
                'v' => [
                    'red' => $pct($r['red'], $r['n']), 'power' => $pct($r['power'], $r['n']), 'water' => $pct($r['water'], $r['n']), 'road' => $pct($r['road'], $r['n']),
                    'health' => $pct($r['health'], $r['n']), 'income' => $pct($r['income'], $r['adults']), 'school' => $pct($r['school'], $r['kids']),
                    'consent' => $pct($r['consent'], $r['n']), 'coverage' => $pct($r['hh_done'], $r['hh']),
                ],
            ];
        }

        return $out;
    }

    /** ระดับสีเทียบเป้า: good | near | bad | null */
    public static function grade(?float $v, ?array $t): ?string
    {
        if ($v === null || ! $t || $t['target'] === null) {
            return null;
        }
        $target = (float) $t['target'];
        if ($t['direction'] === 'down') {
            return $v <= $target ? 'good' : ($v <= $target * 1.5 ? 'near' : 'bad');
        }

        return $v >= $target ? 'good' : ($v >= $target - 15 ? 'near' : 'bad');
    }
}

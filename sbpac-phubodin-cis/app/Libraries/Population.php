<?php

namespace App\Libraries;

/**
 * วิเคราะห์การเปลี่ยนแปลงประชากร: เกิด / ตาย / ย้ายเข้า / ย้ายออก (พ.ศ. 2564–ปัจจุบัน)
 * ประชากรย้อนหลังคำนวณจากสมการสมดุลประชากร: P(ปีก่อน) = P(ปีนี้) − เกิด + ตาย − ย้ายเข้า + ย้ายออก
 */
class Population
{
    public const TYPES = ['birth' => 'เกิด', 'death' => 'ตาย', 'move_in' => 'ย้ายเข้า', 'move_out' => 'ย้ายออก'];

    private $db;

    public function __construct(private ?int $scopeMoo = null)
    {
        $this->db = db_connect();
    }

    public static function forCurrentUser(): self
    {
        $u = session()->get('user');

        return new self(isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null);
    }

    private function where(string $alias = 'v'): string
    {
        return $this->scopeMoo !== null ? " AND {$alias}.moo_no = " . (int) $this->scopeMoo : '';
    }

    public function analyze(): array
    {
        $nowBe   = (int) date('Y') + 543;
        $current = (int) $this->db->query("SELECT COUNT(*) c FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'" . $this->where())->getRow('c');

        // ---------- รายปี ----------
        $rows  = $this->db->query('SELECT YEAR(e.event_date) + 543 y, e.event_type t, COUNT(*) n FROM population_events e JOIN villages v ON v.id = e.village_id WHERE 1' . $this->where() . ' GROUP BY y, t')->getResultArray();
        $years = [];
        foreach ($rows as $r) {
            $years[(int) $r['y']][$r['t']] = (int) $r['n'];
        }
        $first = $years ? min(array_keys($years)) : $nowBe;
        $series = [];
        $pEnd   = $current;
        for ($y = $nowBe; $y >= $first; $y--) {
            $e    = ($years[$y] ?? []) + ['birth' => 0, 'death' => 0, 'move_in' => 0, 'move_out' => 0];
            $pBeg = $pEnd - $e['birth'] + $e['death'] - $e['move_in'] + $e['move_out'];
            $mid  = max(1, ($pBeg + $pEnd) / 2);
            $series[$y] = $e + [
                'year' => $y, 'pop_start' => $pBeg, 'pop_end' => $pEnd,
                'natural' => $e['birth'] - $e['death'], 'net_mig' => $e['move_in'] - $e['move_out'],
                'cbr' => round($e['birth'] / $mid * 1000, 1), 'cdr' => round($e['death'] / $mid * 1000, 1),
                'nmr' => round(($e['move_in'] - $e['move_out']) / $mid * 1000, 1),
                'growth' => round(($pEnd - $pBeg) / max(1, $pBeg) * 100, 2),
                'partial' => $y === $nowBe,
            ];
            $pEnd = $pBeg;
        }
        ksort($series);
        $series = array_values($series);

        // ปีล่าสุดยังไม่ครบ 12 เดือน → ปรับเป็นอัตราต่อปี (annualized) เพื่อเทียบกับปีก่อน
        $last = end($series);
        $frac = (int) date('z') / (date('L') ? 366 : 365);
        if ($last && $frac > 0 && $frac < 1) {
            $k = count($series) - 1;
            foreach (['cbr', 'cdr', 'nmr'] as $m) {
                $series[$k][$m . '_annual'] = round($series[$k][$m] / $frac, 1);
            }
            $series[$k]['growth_annual'] = round($series[$k]['growth'] / $frac, 2);
        }

        // ---------- สรุป 12 เดือนล่าสุด ----------
        $from = date('Y-m-d', strtotime('-12 months'));
        $l12  = array_column($this->db->query("SELECT e.event_type t, COUNT(*) n FROM population_events e JOIN villages v ON v.id = e.village_id WHERE e.event_date > ?" . $this->where() . ' GROUP BY t', [$from])->getResultArray(), 'n', 't');
        $l12  = array_map('intval', $l12) + ['birth' => 0, 'death' => 0, 'move_in' => 0, 'move_out' => 0];

        // ---------- รายเดือน (24 เดือนล่าสุด) ----------
        $monthly = [];
        for ($i = 23; $i >= 0; $i--) {
            $monthly[date('Y-m', strtotime("first day of -{$i} months"))] = ['birth' => 0, 'death' => 0, 'move_in' => 0, 'move_out' => 0];
        }
        foreach ($this->db->query("SELECT DATE_FORMAT(e.event_date, '%Y-%m') m, e.event_type t, COUNT(*) n FROM population_events e JOIN villages v ON v.id = e.village_id WHERE e.event_date >= ?" . $this->where() . ' GROUP BY m, t', [array_key_first($monthly) . '-01'])->getResultArray() as $r) {
            if (isset($monthly[$r['m']])) {
                $monthly[$r['m']][$r['t']] = (int) $r['n'];
            }
        }

        // ---------- รายหมู่บ้าน (ทั้งช่วง) ----------
        $byVillage = $this->db->query("SELECT v.moo_no, v.village_name_th,
                (SELECT COUNT(*) FROM sample_residents r WHERE r.village_id = v.id AND r.resident_status = 'active') pop,
                SUM(e.event_type = 'birth') birth, SUM(e.event_type = 'death') death, SUM(e.event_type = 'move_in') move_in, SUM(e.event_type = 'move_out') move_out,
                SUM(e.event_type = 'move_out' AND e.age_at_event BETWEEN 15 AND 34) youth_out
            FROM villages v LEFT JOIN population_events e ON e.village_id = v.id WHERE 1" . $this->where() . ' GROUP BY v.id ORDER BY v.moo_no')->getResultArray();
        foreach ($byVillage as &$v) {
            $start       = (int) $v['pop'] - $v['birth'] + $v['death'] - $v['move_in'] + $v['move_out'];
            $v['start']  = $start;
            $v['change'] = (int) $v['pop'] - $start;
            $v['growth'] = round(((int) $v['pop'] - $start) / max(1, $start) * 100, 1);
        }
        unset($v);

        // ---------- พีระมิดประชากร ----------
        $pyr = [];
        foreach ($this->db->query("SELECT LEAST(FLOOR(r.age / 5), 16) b, r.gender g, COUNT(*) n FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'" . $this->where() . ' GROUP BY b, g')->getResultArray() as $r) {
            $pyr[(int) $r['b']][$r['g'] === 'ชาย' ? 'm' : 'f'] = (int) $r['n'];
        }
        $pyramid = [];
        for ($b = 16; $b >= 0; $b--) {
            $pyramid[] = ['label' => $b === 16 ? '80+' : ($b * 5) . '–' . ($b * 5 + 4), 'm' => $pyr[$b]['m'] ?? 0, 'f' => $pyr[$b]['f'] ?? 0];
        }

        // ---------- ภาระพึ่งพิง / ดัชนีผู้สูงอายุ ----------
        $ag   = $this->db->query("SELECT SUM(r.age < 15) young, SUM(r.age BETWEEN 15 AND 59) work, SUM(r.age >= 60) old, SUM(r.age >= 65) old65 FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'" . $this->where())->getRowArray();
        $work = max(1, (int) $ag['work']);
        $dep  = [
            'young' => (int) $ag['young'], 'work' => (int) $ag['work'], 'old' => (int) $ag['old'],
            'young_ratio' => round($ag['young'] / $work * 100, 1), 'old_ratio' => round($ag['old'] / $work * 100, 1),
            'total_ratio' => round(($ag['young'] + $ag['old']) / $work * 100, 1),
            'aging_index' => round($ag['old'] / max(1, $ag['young']) * 100, 1),
            'old_share' => round($ag['old'] / max(1, $current) * 100, 1),
            'old65_share' => round($ag['old65'] / max(1, $current) * 100, 1),
        ];

        // ---------- อายุ/สาเหตุ ----------
        $reasons = [];
        foreach (['move_out', 'death', 'move_in'] as $t) {
            $reasons[$t] = $this->db->query('SELECT e.detail d, COUNT(*) n FROM population_events e JOIN villages v ON v.id = e.village_id WHERE e.event_type = ?' . $this->where() . ' GROUP BY e.detail ORDER BY n DESC LIMIT 6', [$t])->getResultArray();
        }
        $outAge = $this->db->query("SELECT CASE WHEN e.age_at_event < 15 THEN '0–14' WHEN e.age_at_event < 25 THEN '15–24' WHEN e.age_at_event < 35 THEN '25–34' WHEN e.age_at_event < 60 THEN '35–59' ELSE '60+' END b, COUNT(*) n FROM population_events e JOIN villages v ON v.id = e.village_id WHERE e.event_type = 'move_out'" . $this->where() . ' GROUP BY b ORDER BY b')->getResultArray();

        // ---------- ประมาณการ 5 ปี (อัตราเฉลี่ย 3 ปีเต็มล่าสุด คงที่) ----------
        $full   = array_values(array_filter($series, static fn ($s) => ! $s['partial']));
        $recent = array_slice($full, -3);
        $rate   = $recent ? array_sum(array_column($recent, 'growth')) / count($recent) / 100 : 0;
        $proj   = [];
        $p      = $current;
        for ($i = 1; $i <= 5; $i++) {
            $p      = $p * (1 + $rate);
            $proj[] = ['year' => $nowBe + $i, 'pop' => (int) round($p)];
        }

        $out = [
            'current' => $current, 'series' => $series, 'last12' => $l12, 'monthly' => $monthly, 'by_village' => $byVillage,
            'pyramid' => $pyramid, 'dep' => $dep, 'reasons' => $reasons, 'out_age' => $outAge,
            'projection' => $proj, 'avg_growth' => round($rate * 100, 2), 'first_year' => $first, 'now_year' => $nowBe,
        ];
        $out['insights'] = $this->insights($out);

        return $out;
    }

    private function insights(array $a): array
    {
        $s   = $a['series'];
        $out = [];
        if (count($s) >= 3) {
            $f  = $s[0];
            $fy = array_values(array_filter($s, static fn ($x) => ! $x['partial']));
            $l  = end($fy);
            if ($l && $f['birth'] > 0) {
                $chg   = round(($l['birth'] - $f['birth']) / $f['birth'] * 100);
                $out[] = ['icon' => 'chart', 'tone' => $chg < 0 ? 'warn' : 'good', 'title' => 'แนวโน้มการเกิด', 'text' => sprintf('จำนวนเด็กเกิดใหม่ปี %d เทียบกับปี %d %s %d%% (%d → %d คน) อัตราเกิดหยาบ %.1f ต่อพันประชากร', $l['year'], $f['year'], $chg < 0 ? 'ลดลง' : 'เพิ่มขึ้น', abs($chg), $f['birth'], $l['birth'], $l['cbr'])];
            }
            $outTot = array_sum(array_column($s, 'move_out'));
            $inTot  = array_sum(array_column($s, 'move_in'));
            $youth  = array_sum(array_column($a['by_village'], 'youth_out'));
            $out[]  = ['icon' => 'arrow-right', 'tone' => 'warn', 'title' => 'การย้ายถิ่นของวัยแรงงาน', 'text' => sprintf('ย้ายออกสุทธิ %s คน ใน %d ปี (ออก %s / เข้า %s) โดย %d%% ของผู้ย้ายออกเป็นวัย 15–34 ปี — สัญญาณความเสี่ยงขาดแรงงานในชุมชน', nf($outTot - $inTot), count($s), nf($outTot), nf($inTot), round($youth / max(1, $outTot) * 100))];
        }
        $d     = $a['dep'];
        $out[] = ['icon' => 'users', 'tone' => $d['old_share'] >= 20 ? 'bad' : ($d['old_share'] >= 10 ? 'warn' : 'good'), 'title' => 'โครงสร้างอายุ', 'text' => sprintf('ผู้สูงอายุ 60+ คิดเป็น %.1f%% ของประชากร (%s) · ดัชนีผู้สูงอายุ %.1f · อัตราพึ่งพิงรวม %.1f คนต่อวัยแรงงาน 100 คน', $d['old_share'], $d['old_share'] >= 20 ? 'สังคมสูงวัยโดยสมบูรณ์' : ($d['old_share'] >= 10 ? 'เข้าสู่สังคมสูงวัย' : 'ยังไม่เข้าสู่สังคมสูงวัย'), $d['aging_index'], $d['total_ratio'])];
        $out[] = ['icon' => 'target', 'tone' => $a['avg_growth'] >= 0 ? 'good' : 'bad', 'title' => 'ประมาณการ 5 ปี', 'text' => sprintf('หากอัตราเพิ่มเฉลี่ย %.2f%% ต่อปีคงที่ ประชากรปี %d จะอยู่ที่ประมาณ %s คน (ปัจจุบัน %s คน)', $a['avg_growth'], end($a['projection'])['year'], nf(end($a['projection'])['pop']), nf($a['current']))];

        return $out;
    }
}

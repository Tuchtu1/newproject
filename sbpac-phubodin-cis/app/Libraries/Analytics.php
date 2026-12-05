<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;

/**
 * ศูนย์รวมการคำนวณสถิติสำหรับ War-Room Dashboard, Executive Briefing, API และรายงาน A4
 */
class Analytics
{
    private $db;

    /** หมู่บ้านที่ผู้ใช้ถูกจำกัดสิทธิ์ (null = ทุกหมู่บ้าน) */
    private ?int $scopeMoo;

    public function __construct(?int $scopeMoo = null)
    {
        $this->db       = db_connect();
        $this->scopeMoo = $scopeMoo;
    }

    /** ตัวกรองแดชบอร์ด (หมู่ กลุ่มบ้าน เพศ ช่วงอายุ) — ใช้กับสถิติระดับบุคคล */
    private array $f = [];

    public const AGE_BANDS = ['0-14' => '0–14 ปี', '15-24' => '15–24 ปี', '25-59' => '25–59 ปี', '60-' => '60 ปีขึ้นไป'];

    public static function cleanFilters(array $in): array
    {
        $out = [];
        if (! empty($in['moo']) && ctype_digit((string) $in['moo'])) {
            $out['moo'] = (int) $in['moo'];
        }
        if (! empty($in['subvillage']) && ctype_digit((string) $in['subvillage'])) {
            $out['subvillage'] = (int) $in['subvillage'];
        }
        if (in_array($in['gender'] ?? '', ['ชาย', 'หญิง'], true)) {
            $out['gender'] = $in['gender'];
        }
        if (isset(self::AGE_BANDS[$in['age'] ?? ''])) {
            $out['age'] = $in['age'];
        }

        return $out;
    }

    public function withFilters(array $f): self
    {
        $this->f = self::cleanFilters($f);
        if ($this->scopeMoo !== null) {
            unset($this->f['moo']);
        }

        return $this;
    }

    public function filters(): array
    {
        return $this->f;
    }

    public static function forCurrentUser(): self
    {
        $u = session()->get('user');

        return new self(isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null);
    }

    public function residents(): BaseBuilder
    {
        $b = $this->db->table('sample_residents r')
            ->join('villages v', 'v.id = r.village_id')
            ->join('subvillages s', 's.id = r.subvillage_id')
            ->where('r.resident_status', 'active');
        if ($this->scopeMoo !== null) {
            $b->where('v.moo_no', $this->scopeMoo);
        }
        if (isset($this->f['moo'])) {
            $b->where('v.moo_no', $this->f['moo']);
        }
        if (isset($this->f['subvillage'])) {
            $b->where('r.subvillage_id', $this->f['subvillage']);
        }
        if (isset($this->f['gender'])) {
            $b->where('r.gender', $this->f['gender']);
        }
        if (isset($this->f['age'])) {
            [$lo, $hi] = explode('-', $this->f['age']);
            $b->where('r.age >=', (int) $lo);
            if ($hi !== '') {
                $b->where('r.age <=', (int) $hi);
            }
        }

        return $b;
    }

    public function villages(): array
    {
        $b = $this->db->table('villages')->orderBy('moo_no');
        if ($this->scopeMoo !== null) {
            $b->where('moo_no', $this->scopeMoo);
        }
        if (isset($this->f['moo'])) {
            $b->where('moo_no', $this->f['moo']);
        }

        return $b->get()->getResultArray();
    }

    public function subvillages(): array
    {
        $b = $this->db->table('subvillages s')->select('s.*, v.moo_no')->join('villages v', 'v.id = s.village_id')->orderBy('s.id');
        if ($this->scopeMoo !== null) {
            $b->where('v.moo_no', $this->scopeMoo);
        }

        return $b->get()->getResultArray();
    }

    public function summary(): array
    {
        $villages = $this->villages();
        $rows     = $this->residents()->select('r.*, v.moo_no, s.subvillage_name_th')->get()->getResultArray();
        $n        = count($rows);

        $tier = ['red' => 0, 'yellow' => 0, 'green' => 0];
        $tierByVillage = [];
        $subv          = [];
        $legal         = [];
        $workflow      = ['approved' => 0, 'pending' => 0, 'synced' => 0];
        $vulnGroups    = [];
        $needs         = [];
        $needAgency    = [];
        $occ           = [];
        $ages          = ['0-14' => [0, 0], '15-24' => [0, 0], '25-34' => [0, 0], '35-44' => [0, 0], '45-59' => [0, 0], '60+' => [0, 0]];
        $infra         = [];
        $noSignal      = 0;
        $male          = 0;
        $thai          = 0;
        $scoreSum      = 0;
        $topRed        = [];

        foreach ($villages as $v) {
            $tierByVillage[$v['moo_no']] = ['red' => 0, 'yellow' => 0, 'green' => 0];
            $infra[$v['moo_no']]         = ['n' => 0, 'power' => 0, 'water' => 0, 'road' => 0, 'health' => 0, 'adults' => 0, 'income' => 0];
        }

        foreach ($rows as $r) {
            $t = VulnerabilityScorer::tierKey($r['alert_tier']);
            $tier[$t]++;
            $tierByVillage[$r['moo_no']][$t]++;
            $scoreSum += (int) $r['vuln_score'];

            $sid = (int) $r['subvillage_id'];
            $subv[$sid] ??= ['id' => $sid, 'name' => $r['subvillage_name_th'], 'moo' => (int) $r['moo_no'], 'n' => 0, 'red' => 0, 'yellow' => 0, 'green' => 0];
            $subv[$sid]['n']++;
            $subv[$sid][$t]++;

            $legal[$r['legal_card_type']] = ($legal[$r['legal_card_type']] ?? 0) + 1;

            $ws = $r['workflow_status'];
            if (str_contains($ws, 'Pending')) {
                $workflow['pending']++;
            } elseif (str_contains($ws, 'Synced')) {
                $workflow['synced']++;
            } else {
                $workflow['approved']++;
            }

            if ($r['vulnerability_group'] !== 'กลุ่มทั่วไป') {
                $vulnGroups[$r['vulnerability_group']] = ($vulnGroups[$r['vulnerability_group']] ?? 0) + 1;
            }

            $need = $r['primary_urgent_need'];
            $needs[$need][$r['moo_no']] = ($needs[$need][$r['moo_no']] ?? 0) + 1;
            $needAgency[$need][$r['lead_agency']] = ($needAgency[$need][$r['lead_agency']] ?? 0) + 1;

            $inc = (float) $r['monthly_income_thb'];
            if ($inc > 0) {
                $o = $r['occupation'];
                $occ[$o] ??= ['min' => PHP_INT_MAX, 'max' => 0, 'sum' => 0, 'n' => 0];
                $occ[$o]['min'] = min($occ[$o]['min'], $inc);
                $occ[$o]['max'] = max($occ[$o]['max'], $inc);
                $occ[$o]['sum'] += $inc;
                $occ[$o]['n']++;
            }

            $age  = (int) $r['age'];
            $band = $age < 15 ? '0-14' : ($age < 25 ? '15-24' : ($age < 35 ? '25-34' : ($age < 45 ? '35-44' : ($age < 60 ? '45-59' : '60+'))));
            $ages[$band][$r['gender'] === 'ชาย' ? 0 : 1]++;

            $f = &$infra[$r['moo_no']];
            $f['n']++;
            $f['power'] += str_contains($r['electricity_source'], 'ไม่มีไฟฟ้า') ? 0 : 1;
            $f['water'] += str_contains($r['water_source'], 'ลำห้วย') ? 0 : 1;
            $f['road'] += str_contains($r['road_access'], 'ทางเดินเท้า') ? 0 : 1;
            $f['health'] += str_contains($r['health_right'], 'ไม่มีสิทธิ') ? 0 : 1;
            if ($age >= 18) {
                $f['adults']++;
                $f['income'] += (int) $r['jpt_income_pass'];
            }
            unset($f);

            if (str_contains($r['telecom_signal'], 'ไม่มีสัญญาณ')) {
                $noSignal++;
            }
            $male += $r['gender'] === 'ชาย' ? 1 : 0;
            $thai += $r['nationality'] === 'ไทย' ? 1 : 0;

            if ($t === 'red') {
                $topRed[] = [
                    'id'         => (int) $r['id'],
                    'code'       => $r['sample_code'],
                    'name'       => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'],
                    'age'        => (int) $r['age'],
                    'moo'        => (int) $r['moo_no'],
                    'subvillage' => $r['subvillage_name_th'],
                    'subvillage_id' => $sid,
                    'score'      => (int) $r['vuln_score'],
                    'need'       => $r['primary_urgent_need'],
                    'agency'     => $r['lead_agency'],
                ];
            }
        }
        usort($topRed, static fn ($a, $b) => $b['score'] <=> $a['score']);
        ksort($subv);

        $radar = [];
        foreach ($infra as $moo => $f) {
            $den = max(1, $f['n']);
            $radar[$moo] = [
                round($f['power'] / $den * 100, 1),
                round($f['water'] / $den * 100, 1),
                round($f['road'] / $den * 100, 1),
                round($f['health'] / $den * 100, 1),
                round($f['income'] / max(1, $f['adults']) * 100, 1),
            ];
        }

        $occOut = [];
        foreach ($occ as $name => $o) {
            $occOut[] = ['name' => $name, 'min' => $o['min'], 'max' => $o['max'], 'avg' => round($o['sum'] / $o['n']), 'n' => $o['n']];
        }
        usort($occOut, static fn ($a, $b) => $b['avg'] <=> $a['avg']);

        $needOut = [];
        foreach ($needs as $need => $byMoo) {
            arsort($needAgency[$need]);
            $needOut[] = ['need' => $need, 'by_moo' => $byMoo, 'total' => array_sum($byMoo), 'agency' => array_key_first($needAgency[$need])];
        }
        usort($needOut, static fn ($a, $b) => $b['total'] <=> $a['total']);
        arsort($vulnGroups);
        arsort($legal);

        $projects  = $this->projects();
        $allocated = array_sum(array_column($projects, 'budget_allocated_thb'));
        $disbursed = array_sum(array_column($projects, 'budget_disbursed_thb'));

        $population = array_sum(array_column($villages, 'total_population'));
        $households = array_sum(array_column($villages, 'total_households'));

        $out = [
            'generated_at'  => date('Y-m-d H:i:s'),
            'scope_moo'     => $this->scopeMoo,
            'filters'       => $this->f,
            'population'    => $population,
            'households'    => $households,
            'pop_thai'      => array_sum(array_column($villages, 'pop_thai')),
            'pop_non_thai'  => array_sum(array_column($villages, 'pop_non_thai')),
            'pop_male'      => array_sum(array_column($villages, 'pop_male')),
            'pop_female'    => array_sum(array_column($villages, 'pop_female')),
            'sample'        => $n,
            'sample_male'   => $male,
            'sample_n'      => count(array_filter($rows, static fn ($r) => (int) $r['is_sample'] === 1)),
            'reg_households' => count(array_unique(array_filter(array_column($rows, 'household_id')))),
            'sample_thai'   => $thai,
            'avg_score'     => $n ? round($scoreSum / $n, 1) : 0,
            'no_signal'     => $noSignal,
            'tier'          => $tier,
            'tier_by_village' => $tierByVillage,
            'villages'      => $villages,
            'subvillages'   => array_values($subv),
            'legal'         => $legal,
            'workflow'      => $workflow,
            'vuln_groups'   => $vulnGroups,
            'needs'         => $needOut,
            'occupations'   => $occOut,
            'ages'          => $ages,
            'radar'         => $radar,
            'radar_labels'  => ['ไฟฟ้าโซลาร์/ไมโครกริด', 'น้ำสะอาด', 'ถนนสัญจรได้ฤดูฝน', 'มีสิทธิสุขภาพ', 'รายได้ผ่านเกณฑ์ จปฐ.'],
            'top_red'       => $topRed,
            'projects'      => $projects,
            'budget'        => ['allocated' => $allocated, 'disbursed' => $disbursed, 'rate' => $allocated ? round($disbursed / $allocated * 100, 1) : 0],
            'kpis'          => $this->db->table('policy_kpis')->orderBy('kpi_code')->get()->getResultArray(),
            'landmarks'     => $this->db->table('gis_landmarks')->countAllResults(),
            'hazards'       => $this->db->table('gis_hazard_zones')->get()->getResultArray(),
        ];
        $out['insights'] = $this->insights($out);

        return $out;
    }

    public function projects(): array
    {
        return $this->db->table('development_projects p')
            ->select('p.*, a.agency_name_th, a.ministry_group')
            ->join('partner_agencies a', 'a.agency_code = p.lead_agency_code', 'left')
            ->orderBy('p.project_code')->get()->getResultArray();
    }

    /** ข้อค้นพบสำคัญสำหรับผู้บริหาร (สร้างจากข้อมูลจริงอัตโนมัติ) */
    private function insights(array $s): array
    {
        $n = max(1, $s['sample']);
        $worstMoo = null;
        $worstRate = -1;
        foreach ($s['tier_by_village'] as $moo => $t) {
            $tot  = array_sum($t);
            $rate = $tot ? $t['red'] / $tot : 0;
            if ($rate > $worstRate) {
                $worstRate = $rate;
                $worstMoo  = $moo;
            }
        }
        $worstSub = null;
        foreach ($s['subvillages'] as $sv) {
            if ($sv['n'] && (! $worstSub || $sv['red'] / $sv['n'] > $worstSub['red'] / $worstSub['n'])) {
                $worstSub = $sv;
            }
        }
        $topNeed = $s['needs'][0] ?? null;
        $lagging = null;
        foreach ($s['projects'] as $p) {
            if (! $lagging || $p['progress_percent'] < $lagging['progress_percent']) {
                $lagging = $p;
            }
        }
        $kpiGap = null;
        foreach ($s['kpis'] as $k) {
            $gap = $k['target_value'] - $k['current_sample_value'];
            if (! $kpiGap || $gap > $kpiGap['gap']) {
                $kpiGap = $k + ['gap' => $gap];
            }
        }
        $nonThaiSample = $s['sample'] - $s['sample_thai'];

        $out = [];
        $out[] = [
            'tone'  => 'red',
            'icon'  => 'alert',
            'title' => 'กลุ่มวิกฤตต้องช่วยเหลือเร่งด่วน ' . number_format($s['tier']['red']) . ' คน',
            'text'  => sprintf('คิดเป็น %.2f%% ของกลุ่มตัวอย่าง โดยหมู่ที่ %d มีสัดส่วนกลุ่มสีแดงสูงสุด (%.1f%%)%s', $s['tier']['red'] / $n * 100, $worstMoo, $worstRate * 100, $worstSub ? ' และ' . $worstSub['name'] . 'วิกฤตที่สุดในระดับกลุ่มบ้าน' : ''),
        ];
        if ($topNeed) {
            $out[] = [
                'tone'  => 'amber',
                'icon'  => 'target',
                'title' => 'ความต้องการอันดับ 1: ' . preg_replace('/\s*\(.*$/u', '', $topNeed['need']),
                'text'  => sprintf('%d คน (%.1f%%) ระบุเป็นความต้องการเร่งด่วนหลัก เจ้าภาพหลักคือ %s', $topNeed['total'], $topNeed['total'] / $n * 100, $topNeed['agency']),
            ];
        }
        $out[] = [
            'tone'  => 'blue',
            'icon'  => 'wallet',
            'title' => sprintf('เบิกจ่ายงบบูรณาการแล้ว %.1f%%', $s['budget']['rate']),
            'text'  => sprintf('%s จาก %s ล้านบาท%s', number_format($s['budget']['disbursed'] / 1e6, 2), number_format($s['budget']['allocated'] / 1e6, 2), $lagging ? ' — โครงการที่ควรเร่งรัด: ' . $lagging['project_code'] . ' (ความก้าวหน้า ' . $lagging['progress_percent'] . '%)' : ''),
        ];
        if ($kpiGap) {
            $out[] = [
                'tone'  => 'violet',
                'icon'  => 'flag',
                'title' => 'ตัวชี้วัดที่ห่างเป้ามากที่สุด: ' . $kpiGap['kpi_code'],
                'text'  => sprintf('%s — ปัจจุบัน %.2f จากเป้าหมาย %.2f (ขาดอีก %.2f จุด)', $kpiGap['kpi_dimension'], $kpiGap['current_sample_value'], $kpiGap['target_value'], $kpiGap['gap']),
            ];
        }
        $out[] = [
            'tone'  => 'green',
            'icon'  => 'id',
            'title' => sprintf('ผู้ไม่มีสัญชาติไทย %d คน (%.1f%%)', $nonThaiSample, $nonThaiSample / $n * 100),
            'text'  => sprintf('ต้องเร่งพิสูจน์สถานะร่วมกับกรมการปกครอง และมี %d คน (%.0f%%) อยู่ในจุดไม่มีสัญญาณโทรศัพท์ จึงต้องใช้โหมดสำรวจออฟไลน์', $s['no_signal'], $s['no_signal'] / $n * 100),
        ];

        return $out;
    }
}

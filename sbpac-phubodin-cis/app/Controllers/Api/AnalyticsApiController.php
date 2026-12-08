<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Analytics;
use App\Libraries\Pdpa;
use App\Libraries\ResidentService;
use App\Libraries\VulnerabilityScorer;

class AnalyticsApiController extends BaseController
{
    public function summary()
    {
        return $this->response->setJSON(Analytics::forCurrentUser()->summary());
    }

    public function filterResidents()
    {
        $rows = ResidentService::applyFilters(Analytics::forCurrentUser()->residents(), $this->request->getGet())
            ->select('r.*, v.moo_no, s.subvillage_name_th')->orderBy('r.vuln_score', 'DESC')->orderBy('r.sample_code')
            ->get()->getResultArray();

        $cs  = \App\Libraries\Assistance::caseStatus();
        $occ = self::occMap(array_column($rows, 'id'));

        return $this->response->setJSON(['count' => count($rows), 'data' => array_map(static function ($r) use ($cs, $occ) {
            $out = \App\Libraries\DisplayPrefs::scrubResident(ResidentService::present($r) + ['assist' => $cs[(int) $r['id']]['status'] ?? 'none']);
            // อาชีพละเอียด (ประเภท → อาชีพ) — ไม่ส่งถ้าผู้ดูแลซ่อนคอลัมน์อาชีพ
            $out['occs'] = array_key_exists('occupation', $out) && $out['occupation'] === null ? [] : ($occ[(int) $r['id']] ?? []);

            return $out;
        }, $rows)]);
    }

    /** [resident_id => [['c' => ประเภท, 'n' => อาชีพ, 'm' => หลัก?], ...]] อาชีพหลักก่อน */
    private static function occMap(array $ids): array
    {
        $map = [];
        foreach (array_chunk($ids, 2000) as $chunk) {
            foreach (db_connect()->table('resident_occupations')->select('resident_id, category, occupation, is_main')->whereIn('resident_id', $chunk)
                ->orderBy('is_main', 'DESC')->orderBy('id')->get()->getResultArray() as $o) {
                $map[(int) $o['resident_id']][] = ['c' => $o['category'], 'n' => $o['occupation'], 'm' => (bool) $o['is_main']];
            }
        }

        return $map;
    }

    public function residentDetail(string $code)
    {
        $r = $this->find($code);
        if (! $r) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูล']);
        }
        Pdpa::audit('VIEW_PROFILE', $r['sample_code']);
        $out = ResidentService::present($r, true);
        $occ = \App\Libraries\Occupations::of((int) $r['id']);
        if ($occ) {
            $out['fields']['occ_detail'] = implode(', ', array_map(static fn ($o) => $o['c'] . ' › ' . $o['n'] . ($o['m'] && count($occ) > 1 ? ' (หลัก)' : ''), $occ));
        }
        if ($r['household_id']) {
            $h = db_connect()->table('households')->select('id, house_code, house_no, house_condition')->where('id', $r['household_id'])->get()->getRowArray();
            $h['members'] = array_map(static fn ($m) => ['code' => $m['sample_code'], 'name' => $m['prefix'] . $m['first_name'], 'age' => (int) $m['age'], 'rel' => $m['relation_to_head'], 'score' => (int) $m['vuln_score'], 'tier' => VulnerabilityScorer::tierKey($m['alert_tier'])],
                db_connect()->table('sample_residents')->select('sample_code, prefix, first_name, age, relation_to_head, vuln_score, alert_tier')->where(['household_id' => $r['household_id'], 'resident_status' => 'active'])->orderBy('age', 'DESC')->get()->getResultArray());
            $out['household'] = $h;
        }
        $out['consent'] = ['status' => $r['consent_status'] ?? 'pending', 'label' => \App\Libraries\Monitoring::CONSENT[$r['consent_status'] ?? 'pending'] ?? '', 'date' => $r['consent_date'] ?? null, 'method' => $r['consent_method'] ?? null];
        $out['last_surveyed'] = $r['last_surveyed_at'] ?? null;
        $out['history'] = \App\Libraries\Monitoring::history((int) $r['id']);
        $out['changes'] = can('super_admin', 'registrar_analyst') ? \App\Libraries\Monitoring::changes((int) $r['id'], 25) : null;
        $out['registry'] = ['mode' => \App\Libraries\CivilRegistry::mode(), 'status' => $r['registry_status'], 'label' => \App\Libraries\CivilRegistry::STATUS_LABEL[$r['registry_status'] ?? ''] ?? null, 'at' => $r['registry_checked_at']];

        // ตัดข้อมูลที่ผู้ดูแลซ่อน (ตั้งค่า → การแสดงผล) ออกก่อนส่งให้เบราว์เซอร์
        return $this->response->setJSON(\App\Libraries\DisplayPrefs::scrubResident($out));
    }

    public function revealCid(string $code)
    {
        $r = $this->find($code);
        if (! $r || ! Pdpa::canReveal($r)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'ไม่มีสิทธิ์ดูเลขประจำตัวเต็มของรายนี้']);
        }
        Pdpa::audit('VIEW_UNMASKED_CID', $r['sample_code']);
        $cid = Pdpa::decryptCid($r['encrypted_cid']);

        return $this->response->setJSON(['cid' => $cid ?? 'ไม่มีข้อมูลเลขเต็มในระบบ', 'logged' => true]);
    }

    public function scorePreview()
    {
        return $this->response->setJSON(VulnerabilityScorer::evaluate($this->input()));
    }

    public function gisLayers()
    {
        $db   = db_connect();
        $a    = Analytics::forCurrentUser();
        $rows = $a->residents()->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.relation_to_head, r.vuln_score, r.alert_tier, r.primary_urgent_need, r.household_id, v.moo_no, s.subvillage_name_th, h.house_code, h.house_no AS h_no, h.latitude AS h_lat, h.longitude AS h_lng, h.house_condition')
            ->join('households h', 'h.id = r.household_id')->orderBy('r.vuln_score', 'DESC')->get()->getResultArray();

        // หนึ่งหมุดต่อหนึ่งครัวเรือน: สีตามสมาชิกที่เปราะบางที่สุด
        $hh = [];
        foreach ($rows as $r) {
            $id = (int) $r['household_id'];
            if (! isset($hh[$id])) {
                $hh[$id] = [
                    'id' => $id, 'code' => $r['house_code'], 'house_no' => $r['h_no'], 'moo' => (int) $r['moo_no'], 'subvillage' => $r['subvillage_name_th'],
                    'lat' => (float) $r['h_lat'], 'lng' => (float) $r['h_lng'], 'score' => (int) $r['vuln_score'],
                    'tier' => VulnerabilityScorer::tierKey($r['alert_tier']), 'need' => $r['primary_urgent_need'], 'cond' => $r['house_condition'],
                    'name' => '', 'members' => 0, 'red' => 0, 'codes' => [],
                ];
            }
            $h = &$hh[$id];
            $h['members']++;
            $h['codes'][] = $r['sample_code'];
            $h['red'] += str_starts_with($r['alert_tier'], 'แดง') ? 1 : 0;
            if ($r['relation_to_head'] === 'หัวหน้าครัวเรือน') {
                $h['name'] = $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'];
            }
            unset($h);
        }

        // ขอบเขตแปลงกลุ่มบ้าน (GeoJSON) — ไม่มี = null แผนที่จะใช้วงกลมที่จุดกลางแทน
        $subs = array_map(static function ($s) {
            $s['boundary'] = ! empty($s['boundary_geojson']) ? json_decode($s['boundary_geojson'], true) : null;
            unset($s['boundary_geojson']);

            return $s;
        }, $a->subvillages());
        $geoms = array_column($subs, 'boundary', 'id');

        return $this->response->setJSON([
            'households' => array_values($hh),
            'landmarks'  => $db->table('gis_landmarks l')->select('l.*, v.moo_no')->join('villages v', 'v.id = l.village_id')->get()->getResultArray(),
            'hazards'    => $db->table('gis_hazard_zones h')->select('h.*, v.moo_no')->join('villages v', 'v.id = h.village_id')->get()->getResultArray(),
            'villages'   => $a->villages(),
            'subvillages' => $subs,
            'subv_stats'  => array_map(static fn ($x) => $x + ['boundary' => $geoms[$x['id']] ?? null], $this->subvStats($a)),
            'targets'     => \App\Libraries\Monitoring::targets(),
        ]);
    }

    /** ตัวชี้วัดรายกลุ่มบ้าน (ร้อยละ) สำหรับชั้นแผนที่ “วงกลมตัวชี้วัด” */
    private function subvStats(Analytics $a): array
    {
        $round = \App\Libraries\Monitoring::currentRound();
        $rows  = $a->residents()->select("s.id, s.subvillage_name_th name, v.moo_no moo, s.base_lat lat, s.base_lng lng, COUNT(*) n,
            SUM(r.alert_tier LIKE 'แดง%') red, SUM(r.electricity_source NOT LIKE '%ไม่มีไฟฟ้า%') power, SUM(r.water_source NOT LIKE '%ลำห้วย%') water,
            SUM(r.road_access NOT LIKE '%ทางเดินเท้า%') road, SUM(r.health_right NOT LIKE '%ไม่มีสิทธิ%') health,
            SUM(r.age >= 18) adults, SUM(r.age >= 18 AND r.jpt_income_pass = 1) income, SUM(r.consent_status = 'given') consent,
            COUNT(DISTINCT r.household_id) hh, COUNT(DISTINCT r.household_id) - COUNT(DISTINCT CASE WHEN r.last_surveyed_at IS NULL OR r.last_surveyed_at < " . db_connect()->escape($round['start_date'] ?? '1970-01-01') . " THEN r.household_id END) hh_done, ROUND(AVG(r.vuln_score), 1) avg_score", false)
            ->groupBy('s.id')->get()->getResultArray();
        $p = static fn ($x, $d) => $d > 0 ? round($x / $d * 100, 1) : null;

        return array_map(static fn ($r) => [
            'id' => (int) $r['id'], 'name' => $r['name'], 'moo' => (int) $r['moo'], 'lat' => (float) $r['lat'], 'lng' => (float) $r['lng'], 'n' => (int) $r['n'], 'avg' => (float) $r['avg_score'],
            'v' => ['red' => $p($r['red'], $r['n']), 'power' => $p($r['power'], $r['n']), 'water' => $p($r['water'], $r['n']), 'road' => $p($r['road'], $r['n']),
                'health' => $p($r['health'], $r['n']), 'income' => $p($r['income'], $r['adults']), 'consent' => $p($r['consent'], $r['n']), 'coverage' => $p($r['hh_done'], $r['hh'])],
        ], $rows);
    }

    private function find(string $code): ?array
    {
        return Analytics::forCurrentUser()->residents()->select('r.*, v.moo_no, s.subvillage_name_th, sc.school_name')->join('schools sc', 'sc.id = r.school_id', 'left')
            ->where('r.sample_code', $code)->get()->getRowArray();
    }
}

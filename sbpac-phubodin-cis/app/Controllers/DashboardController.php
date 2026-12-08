<?php

namespace App\Controllers;

use App\Libraries\AlertRules;
use App\Libraries\Analytics;
use App\Libraries\Assistance;
use App\Libraries\DataQuality;
use App\Libraries\Monitoring;

class DashboardController extends BaseController
{
    public function index()
    {
        $an     = Analytics::forCurrentUser()->withFilters($this->request->getGet());
        $f      = $an->filters();
        $u      = session('user');
        $scope  = isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null;
        $mf     = $f + ($scope !== null ? ['moo' => $scope] : []);
        $assist = Assistance::summary($an->residents()->select('r.id, r.alert_tier')->get()->getResultArray());

        $mon = [
            'trend'   => Monitoring::trend($mf),
            'trans'   => Monitoring::transitions(null, null, $mf),
            'impact'  => Monitoring::impact($mf),
            'week'    => Monitoring::recent(7, $mf),
            'card'    => Monitoring::scorecard($mf),
            'targets' => Monitoring::targets(),
            'alerts'  => AlertRules::evaluate($scope),
            'round'   => Monitoring::currentRound(),
            'prev'    => Monitoring::previousRound(),
        ];

        // แผงตามบทบาท
        $role = $u['role'] ?? '';
        if ($role === 'field_officer') {
            $mon['tasks'] = db_connect()->query("SELECT f.id, f.due_date, f.note, h.house_no, h.id hid, s.subvillage_name_th sub, v.moo_no moo,
                (SELECT COUNT(*) FROM sample_residents r WHERE r.household_id = h.id AND r.resident_status = 'active') members
                FROM field_assignments f JOIN households h ON h.id = f.household_id JOIN subvillages s ON s.id = h.subvillage_id JOIN villages v ON v.id = h.village_id
                WHERE f.user_id = ? AND f.status = 'assigned' ORDER BY f.due_date IS NULL, f.due_date, f.id LIMIT 50", [$u['id']])->getResultArray();
        }
        if (in_array($role, ['super_admin', 'registrar_analyst'], true)) {
            $dq          = (new DataQuality($scope))->run(false);
            $mon['dq']   = ['score' => $dq['score'], 'top' => array_slice(array_values(array_filter(
                (array) array_map(null, $dq['checks']), static fn ($c) => $c['count'] > 0 && $c['severity'] === 'high')), 0, 4)];
            $mon['queue'] = (int) $an->residents()->like('r.workflow_status', 'Pending')->countAllResults();
        }

        return view('dashboard/index', [
            's' => $an->summary(), 'assist' => $assist, 'mon' => $mon, 'f' => $f,
            'subvillages' => Analytics::forCurrentUser()->subvillages(),
            'pop' => \App\Libraries\Population::forCurrentUser()->analyze(), 'edu' => \App\Libraries\Education::forCurrentUser()->analyze(),
            'nav' => 'dashboard', 'title' => 'แดชบอร์ดสถานการณ์',
        ]);
    }

    public function briefing()
    {
        $an     = Analytics::forCurrentUser();
        $u      = session('user');
        $scope  = isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null;
        $mf     = $scope !== null ? ['moo' => $scope] : [];
        $people = $an->residents()->select('r.id, r.alert_tier, v.moo_no')->get()->getResultArray();

        return view('briefing/index', [
            's'      => $an->summary(),
            'occ'    => $this->briefingOcc($people),
            'assist' => Assistance::summary($people),
            'trans'  => Monitoring::transitions(null, null, $mf),
            'impact' => Monitoring::impact($mf),
        ]);
    }

    /** สรุปอาชีพสำหรับสไลด์: อาชีพเด่น (ไม่รวม “ไม่ได้ประกอบอาชีพ”) + ร้อยละผู้มีอาชีพรายหมู่ */
    private function briefingOcc(array $people): array
    {
        $moo = array_column($people, 'moo_no', 'id');
        $pop = array_count_values(array_map('intval', $moo));
        $top = $cats = $working = [];
        foreach (array_chunk(array_keys($moo), 1000) as $ids) {
            foreach (db_connect()->table('resident_occupations')->select('resident_id, category, occupation, is_main')->whereIn('resident_id', $ids)->get()->getResultArray() as $o) {
                if (($o['category'] ?? '') === 'ไม่ได้ประกอบอาชีพ') {
                    continue;
                }
                $id = (int) $o['resident_id'];
                $working[(int) $moo[$id]][$id] = true;
                $top[$o['occupation']] ??= ['name' => $o['occupation'], 'cat' => $o['category'], 'total' => 0, 'main' => 0];
                $top[$o['occupation']]['total']++;
                $top[$o['occupation']]['main'] += (int) $o['is_main'];
                if ((int) $o['is_main'] === 1) {
                    $cats[$o['category'] ?: 'ไม่ระบุ'] = ($cats[$o['category'] ?: 'ไม่ระบุ'] ?? 0) + 1;
                }
            }
        }
        usort($top, static fn ($a, $b) => $b['total'] <=> $a['total']);
        arsort($cats);
        ksort($pop);
        $byMoo = [];
        foreach ($pop as $m => $n) {
            $byMoo[$m] = ['pop' => $n, 'working' => count($working[$m] ?? [])];
        }

        return ['top' => array_slice($top, 0, 6), 'cats' => array_slice($cats, 0, 5, true), 'main_total' => array_sum($cats),
            'by_moo' => $byMoo, 'working' => array_sum(array_column($byMoo, 'working')), 'types' => count($top)];
    }
}

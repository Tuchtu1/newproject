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
        return view('briefing/index', ['s' => Analytics::forCurrentUser()->summary()]);
    }
}

<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\Assistance;
use App\Libraries\Pdpa;
use App\Libraries\VulnerabilityScorer;

class AssistanceController extends BaseController
{
    /** กระดานติดตามการช่วยเหลือ (สำหรับผู้บริหาร/หัวหน้างาน) */
    public function index()
    {
        $tier = in_array($this->request->getGet('tier'), ['red', 'yellow', 'all'], true) ? $this->request->getGet('tier') : 'red';
        $b    = Analytics::forCurrentUser()->residents()->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.age, r.vuln_score, r.alert_tier, r.primary_urgent_need, r.lead_agency, v.moo_no, s.subvillage_name_th');
        if ($tier !== 'all') {
            $b->like('r.alert_tier', $tier === 'red' ? 'แดง' : 'เหลือง', 'after');
        }
        $rows = $b->orderBy('r.vuln_score', 'DESC')->get()->getResultArray();
        $cs   = Assistance::caseStatus();
        $cols = ['none' => [], 'planned' => [], 'progress' => [], 'done' => []];
        foreach ($rows as $r) {
            $st         = $cs[(int) $r['id']] ?? ['status' => 'none', 'n' => 0, 'last' => null];
            $cols[$st['status']][] = $r + ['n_actions' => $st['n'], 'last' => $st['last'], 'tier_key' => VulnerabilityScorer::tierKey($r['alert_tier'])];
        }
        $byAgency = db_connect()->query("SELECT agency, COUNT(*) n, SUM(status = 'ช่วยเหลือแล้ว') done FROM assistance_actions GROUP BY agency ORDER BY n DESC LIMIT 8")->getResultArray();
        $recent   = db_connect()->table('assistance_actions a')->select('a.*, r.sample_code, u.full_name')
            ->join('sample_residents r', 'r.id = a.resident_id')->join('users u', 'u.id = a.created_by', 'left')
            ->orderBy('a.id', 'DESC')->limit(8)->get()->getResultArray();

        return view('assistance/index', ['cols' => $cols, 'tier' => $tier, 'byAgency' => $byAgency, 'recent' => $recent, 'total' => count($rows), 'nav' => 'assistance', 'title' => 'ติดตามการช่วยเหลือ']);
    }

    public function list(string $code)
    {
        $r = $this->resident($code);
        if (! $r) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูล']);
        }

        return $this->response->setJSON([
            'actions'  => Assistance::forResident((int) $r['id']),
            'types'    => Assistance::TYPES,
            'statuses' => Assistance::STATUSES,
            'agencies' => Assistance::agencies(),
            'default_agency' => $r['lead_agency'],
        ]);
    }

    public function add(string $code)
    {
        $r = $this->resident($code);
        if (! $r) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูล']);
        }
        $in   = $this->input();
        $date = (string) ($in['action_date'] ?? '');
        if (! in_array($in['action_type'] ?? '', Assistance::TYPES, true) || ! in_array($in['status'] ?? '', Assistance::STATUSES, true)
            || trim((string) ($in['agency'] ?? '')) === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'กรุณากรอกวันที่ หน่วยงาน ประเภท และสถานะให้ครบ']);
        }
        db_connect()->table('assistance_actions')->insert([
            'resident_id' => (int) $r['id'],
            'action_date' => $date,
            'agency'      => mb_substr(trim($in['agency']), 0, 150),
            'action_type' => $in['action_type'],
            'detail'      => mb_substr(trim((string) ($in['detail'] ?? '')), 0, 2000) ?: null,
            'status'      => $in['status'],
            'created_by'  => session('user')['id'],
        ]);
        Pdpa::audit('ASSIST_ADD', $r['sample_code']);

        return $this->response->setJSON(['ok' => true, 'actions' => Assistance::forResident((int) $r['id']), 'message' => 'บันทึกการช่วยเหลือ ' . $r['sample_code'] . ' แล้ว']);
    }

    private function resident(string $code): ?array
    {
        return Analytics::forCurrentUser()->residents()->select('r.id, r.sample_code, r.lead_agency')->where('r.sample_code', $code)->get()->getRowArray();
    }
}

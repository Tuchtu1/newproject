<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\FormOptions;
use App\Libraries\Pdpa;
use App\Libraries\ResidentService;
use App\Models\SampleResidentModel;

class SampleResidentController extends BaseController
{
    public function index()
    {
        $a = Analytics::forCurrentUser();
        // ตัวกรองแบบรายชื่อรหัส: จากกฎเตือนภัย (?rule=) หรือรายการคุณภาพข้อมูล (?dq=)
        $codes = null;
        $codesLabel = '';
        $u = session('user');
        $moo = isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null;
        if ($rid = (int) $this->request->getGet('rule')) {
            foreach (\App\Libraries\AlertRules::all() as $rule) {
                if ((int) $rule['id'] === $rid) {
                    $codes = array_column(\App\Libraries\AlertRules::match($rule['cond'], $moo), 'code');
                    $codesLabel = 'กฎเตือนภัย: ' . $rule['name'];
                }
            }
        } elseif (($dq = (string) $this->request->getGet('dq')) !== '' && can('super_admin', 'registrar_analyst')) {
            $x = (new \App\Libraries\DataQuality($moo))->codes($dq);
            if ($x['label'] !== '') {
                $codes = $x['codes'];
                $codesLabel = 'คุณภาพข้อมูล: ' . $x['label'];
            }
        }

        return view('residents/index', [
            'codes'       => $codes,
            'codesLabel'  => $codesLabel,
            'subvillages' => $a->subvillages(),
            'villages'    => $a->villages(),
            'needs'       => array_keys(FormOptions::all()['primary_urgent_need']),
            'nav'         => 'residents',
            'title'       => 'ข้อมูลประชากรรายบุคคล',
        ]);
    }

    public function create()
    {
        return view('residents/create', [
            'options'     => FormOptions::all(),
            'schools'     => db_connect()->table('schools')->select('id, school_name')->orderBy('min_age')->orderBy('school_name')->get()->getResultArray(),
            'subvillages' => Analytics::forCurrentUser()->subvillages(),
            'nav'         => 'residents',
            'title'       => 'บันทึกข้อมูลสำรวจใหม่',
        ]);
    }

    public function store()
    {
        $result = ResidentService::create($this->request->getPost(), ResidentService::STATUS_PENDING);
        if (! $result['ok']) {
            return redirect()->back()->withInput()->with('errors', $result['errors'])->with('dups', $result['duplicates'] ?? null)->with('error', isset($result['duplicates']) ? 'พบรายชื่อที่อาจซ้ำ — กรุณาตรวจสอบก่อนบันทึก' : 'กรุณาตรวจสอบข้อมูลที่กรอกอีกครั้ง');
        }
        Pdpa::audit('CREATE_RECORD', $result['code']);
        $this->saveOccupations((int) $result['id']);

        return redirect()->to(site_url('residents') . '?highlight=' . $result['code'])
            ->with('success', sprintf('บันทึก %s สำเร็จ — คะแนนเปราะบาง %d (%s) รอหัวหน้างานอนุมัติ', $result['code'], $result['score'], $result['tier']));
    }

    /** ระเบียนที่ผู้ใช้ปัจจุบันแก้ไขได้ (ตามหมู่ที่รับผิดชอบ / ภาคสนามแก้ได้เฉพาะที่ตนบันทึก) */
    private function editable(string $code): ?array
    {
        $row = Analytics::forCurrentUser()->residents()->select('r.*')->where('r.sample_code', $code)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        if (can('field_officer') && (int) $row['created_by'] !== (int) session('user')['id']) {
            return null;
        }

        return $row;
    }

    public function edit(string $code)
    {
        $rec = $this->editable($code);
        if (! $rec) {
            return redirect()->to(site_url('residents'))->with('error', 'ไม่มีสิทธิ์แก้ไขระเบียนนี้ (เจ้าหน้าที่ภาคสนามแก้ไขได้เฉพาะข้อมูลที่ตนบันทึก)');
        }
        // เติมค่าเดิมลงฟอร์ม ผ่านกลไก old() ของ CI (ถ้าไม่ได้ย้อนกลับมาจาก validation)
        $hadOld = session()->has('_ci_old_input');
        if (! $hadOld) {
            $_SESSION['_ci_old_input'] = ['get' => [], 'post' => array_map(static fn ($v) => $v === null ? '' : (string) $v, $rec)];
        }
        $html = view('residents/create', [
            'rec'         => $rec,
            'options'     => FormOptions::all(),
            'schools'     => db_connect()->table('schools')->select('id, school_name')->orderBy('min_age')->orderBy('school_name')->get()->getResultArray(),
            'subvillages' => Analytics::forCurrentUser()->subvillages(),
            'nav'         => 'residents',
            'title'       => 'แก้ไข ' . $rec['sample_code'],
        ]);
        if (! $hadOld) {
            unset($_SESSION['_ci_old_input']);
        }

        return $html;
    }

    public function update(string $code)
    {
        $rec = $this->editable($code);
        if (! $rec) {
            return redirect()->to(site_url('residents'))->with('error', 'ไม่มีสิทธิ์แก้ไขระเบียนนี้');
        }
        $status = can('field_officer') ? ResidentService::STATUS_PENDING : null;
        $result = ResidentService::update($rec, $this->request->getPost(), $status);
        if (! $result['ok']) {
            return redirect()->back()->withInput()->with('errors', $result['errors'])->with('conflict', $result['conflict'] ?? null)->with('error', isset($result['conflict']) ? 'มีผู้อื่นแก้ไขระเบียนนี้ระหว่างที่ท่านเปิดฟอร์ม — ตรวจสอบก่อนบันทึกทับ' : 'กรุณาตรวจสอบข้อมูลที่กรอกอีกครั้ง');
        }
        Pdpa::audit('UPDATE_RECORD', $code);
        $this->saveOccupations((int) $result['id']);

        return redirect()->to(site_url('residents') . '?q=' . $code)
            ->with('success', sprintf('แก้ไข %s แล้ว — คะแนนใหม่ %d (%s)%s', $code, $result['score'], $result['tier'], $status ? ' · รออนุมัติอีกครั้ง' : ''));
    }

    /** อาชีพแบบละเอียด (ประเภท → อาชีพ) จากฟอร์ม — occupations_sent แยกฟอร์มที่ไม่มีช่องนี้ */
    private function saveOccupations(int $id): void
    {
        if (! $id || ! $this->request->getPost('occupations_sent')) {
            return;
        }
        $rows = json_decode((string) $this->request->getPost('occ_rows'), true);
        if (is_array($rows) && $rows) {
            \App\Libraries\Occupations::sync($id, $rows, (int) $this->request->getPost('occ_main'));
        }
    }

    public function approve(int $id)
    {
        $model = new SampleResidentModel();
        $row   = (new Analytics(session('user')['assigned_moo']))->residents()->select('r.id, r.sample_code')->where('r.id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูลหรือไม่มีสิทธิ์']);
        }
        $model->update($id, ['workflow_status' => ResidentService::STATUS_APPROVED]);
        Pdpa::audit('APPROVE_RECORD', $row['sample_code']);

        return $this->response->setJSON(['ok' => true, 'code' => $row['sample_code'], 'message' => 'อนุมัติ ' . $row['sample_code'] . ' ขึ้นแดชบอร์ดแล้ว']);
    }

    public function exportCsv()
    {
        $b = ResidentService::applyFilters(Analytics::forCurrentUser()->residents(), $this->request->getGet())
            ->select('r.*, v.moo_no, s.subvillage_name_th')->orderBy('r.sample_code');
        $rows = $b->get()->getResultArray();
        Pdpa::audit('EXPORT_CSV', 'rows=' . count($rows));

        $cols = [
            'sample_code' => 'รหัส', 'moo_no' => 'หมู่ที่', 'subvillage_name_th' => 'กลุ่มบ้าน', 'house_no' => 'บ้านเลขที่', 'masked_cid' => 'เลขประจำตัว (PDPA)',
            'prefix' => 'คำนำหน้า', 'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'gender' => 'เพศ', 'age' => 'อายุ', 'nationality' => 'สัญชาติ',
            'legal_card_type' => 'เอกสารทะเบียน', 'ethnicity' => 'ชาติพันธุ์', 'education_level' => 'การศึกษา', 'occupation' => 'อาชีพ',
            'monthly_income_thb' => 'รายได้/เดือน', 'jpt_income_pass' => 'ผ่านเกณฑ์ จปฐ.', 'health_right' => 'สิทธิสุขภาพ', 'chronic_disease' => 'โรคประจำตัว',
            'vulnerability_group' => 'กลุ่มเปราะบาง', 'vuln_score' => 'คะแนนเปราะบาง', 'alert_tier' => 'ระดับแจ้งเตือน', 'electricity_source' => 'ไฟฟ้า',
            'water_source' => 'น้ำ', 'road_access' => 'การสัญจร', 'telecom_signal' => 'สัญญาณสื่อสาร', 'foundation_project' => 'โครงการมูลนิธิฯ',
            'primary_urgent_need' => 'ความต้องการเร่งด่วน', 'lead_agency' => 'หน่วยงานเจ้าภาพ', 'workflow_status' => 'สถานะ',
        ];
        // ตัดคอลัมน์ที่ผู้ดูแลซ่อน (ตั้งค่า → การแสดงผล)
        $cols = array_diff_key($cols, \App\Libraries\DisplayPrefs::hiddenFields());
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_values($cols));
        foreach ($rows as $r) {
            $r['masked_cid'] = Pdpa::displayCid($r['masked_cid']);
            fputcsv($fh, array_map(static fn ($k) => $r[$k], array_keys($cols)));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="sbpac_residents_' . date('Ymd_His') . '.csv"')
            ->setBody($csv);
    }

    public function printOfficialReport()
    {
        Pdpa::audit('PRINT_REPORT');

        return view('residents/print', ['s' => Analytics::forCurrentUser()->summary()]);
    }
}

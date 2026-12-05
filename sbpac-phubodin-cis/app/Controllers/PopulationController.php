<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\FormOptions;
use App\Libraries\Pdpa;
use App\Libraries\Population;
use App\Libraries\ResidentService;
use App\Models\SampleResidentModel;

/**
 * วิเคราะห์การเปลี่ยนแปลงประชากร + บันทึกเหตุการณ์ เกิด / ตาย / ย้ายเข้า / ย้ายออก
 */
class PopulationController extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $moo    = session('user')['assigned_moo'] ?? null;
        $recent = $db->table('population_events e')->select('e.*, v.moo_no, h.house_code, r.sample_code, r.first_name')
            ->join('villages v', 'v.id = e.village_id')->join('households h', 'h.id = e.household_id', 'left')->join('sample_residents r', 'r.id = e.resident_id', 'left')
            ->orderBy('e.event_date', 'DESC')->orderBy('e.id', 'DESC')->limit(12);
        if ($moo) {
            $recent->where('v.moo_no', (int) $moo);
        }

        return view('population/index', [
            'p'      => Population::forCurrentUser()->analyze(),
            'recent' => $recent->get()->getResultArray(),
            'nav'    => 'population',
            'title'  => 'วิเคราะห์การเปลี่ยนแปลงประชากร',
        ]);
    }

    public function record()
    {
        $in   = $this->request->getPost();
        $type = $in['event_type'] ?? '';
        $date = (string) ($in['event_date'] ?? '');
        if (! isset(Population::TYPES[$type]) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'กรุณาเลือกประเภทเหตุการณ์และวันที่ (ไม่เกินวันนี้)');
        }
        $db     = db_connect();
        $detail = mb_substr(trim((string) ($in['detail'] ?? '')), 0, 255) ?: null;

        if (in_array($type, ['death', 'move_out'], true)) {
            $r = Analytics::forCurrentUser()->residents()->select('r.*')->where('r.sample_code', trim((string) ($in['resident_code'] ?? '')))->get()->getRowArray();
            if (! $r) {
                return redirect()->back()->withInput()->with('error', 'ไม่พบรหัสบุคคลในพื้นที่รับผิดชอบ');
            }
            $db->transStart();
            $db->table('sample_residents')->where('id', $r['id'])->update(['resident_status' => $type === 'death' ? 'deceased' : 'moved_out']);
            $db->table('population_events')->insert([
                'village_id' => $r['village_id'], 'household_id' => $r['household_id'], 'resident_id' => $r['id'], 'event_type' => $type,
                'event_date' => $date, 'gender' => $r['gender'], 'age_at_event' => $r['age'], 'detail' => $detail, 'created_by' => session('user')['id'],
            ]);
            if ($r['relation_to_head'] === 'หัวหน้าครัวเรือน' && $r['household_id']) {
                $next = $db->table('sample_residents')->select('id')->where(['household_id' => $r['household_id'], 'resident_status' => 'active'])->orderBy('age >= 18', 'DESC', false)->orderBy('age', 'DESC')->limit(1)->get()->getRow('id');
                if ($next) {
                    $db->table('sample_residents')->where('id', $next)->update(['relation_to_head' => 'หัวหน้าครัวเรือน']);
                }
            }
            $db->transComplete();
            Pdpa::audit('POP_EVENT_' . strtoupper($type), $r['sample_code']);
            \App\Libraries\Notifier::queuePopEvent($type, $r + ['moo_no' => db_connect()->table('villages')->select('moo_no')->where('id', $r['village_id'])->get()->getRow('moo_no')]);

            return redirect()->to(site_url('population'))->with('success', sprintf('บันทึก “%s” ของ %s แล้ว — ระบบนำออกจากสถิติประชากรปัจจุบัน', Population::TYPES[$type], $r['sample_code']));
        }

        // birth / move_in → เพิ่มสมาชิกใหม่ในครัวเรือน
        $hh = $db->table('households h')->select('h.*, v.moo_no')->join('villages v', 'v.id = h.village_id')->where('h.house_code', strtoupper(trim((string) ($in['house_code'] ?? ''))))->get()->getRowArray();
        $mooScope = session('user')['assigned_moo'] ?? null;
        if (! $hh || ($mooScope && (int) $hh['moo_no'] !== (int) $mooScope)) {
            return redirect()->back()->withInput()->with('error', 'ไม่พบรหัสครัวเรือน (HH-xxxx) ในพื้นที่รับผิดชอบ');
        }
        $name   = trim((string) ($in['first_name'] ?? ''));
        $gender = in_array($in['gender'] ?? '', ['ชาย', 'หญิง'], true) ? $in['gender'] : null;
        $age    = $type === 'birth' ? 0 : max(0, min(110, (int) ($in['age'] ?? 0)));
        if ($name === '' || ! $gender) {
            return redirect()->back()->withInput()->with('error', 'กรุณากรอกชื่อและเพศ');
        }
        $head = $db->table('sample_residents')->where(['household_id' => $hh['id'], 'resident_status' => 'active'])->orderBy("relation_to_head = 'หัวหน้าครัวเรือน'", 'DESC', false)->get()->getRowArray();
        if (! $head) {
            return redirect()->back()->withInput()->with('error', 'ครัวเรือนนี้ไม่มีสมาชิกอ้างอิง');
        }
        $opt   = FormOptions::all();
        $thai  = $head['nationality'] === 'ไทย';
        $legal = $thai ? $opt['legal_card_type'][0] : $opt['legal_card_type'][3];
        $model = new SampleResidentModel();
        $row   = [
            'sample_code' => $model->nextSampleCode(), 'village_id' => $hh['village_id'], 'subvillage_id' => $hh['subvillage_id'], 'household_id' => $hh['id'],
            'relation_to_head' => $type === 'birth' ? ((int) $head['age'] >= 45 ? 'หลาน' : 'บุตร') : (in_array($in['relation'] ?? '', ['คู่สมรส', 'บุตร', 'บิดา/มารดา', 'หลาน', 'ญาติ', 'ผู้อาศัย'], true) ? $in['relation'] : 'ญาติ'),
            'house_no' => $hh['house_no'], 'masked_cid' => sprintf('%s-7108-XXXXX-%02d-%02d', FormOptions::cidPrefix($legal), random_int(0, 99), random_int(0, 99)),
            'prefix' => $age < 15 ? ($gender === 'ชาย' ? 'ด.ช.' : 'ด.ญ.') : ($gender === 'ชาย' ? 'นาย' : 'นาง'),
            'first_name' => mb_substr($name, 0, 100), 'last_name' => $head['last_name'], 'gender' => $gender, 'age' => $age,
            'birth_year_be' => (int) substr($date, 0, 4) + 543 - $age, 'nationality' => $thai ? 'ไทย' : 'ไม่ใช่สัญชาติไทย', 'legal_card_type' => $legal,
            'ethnicity' => $head['ethnicity'], 'education_level' => $age < 6 ? 'ไม่ได้รับการศึกษาในระบบ' : $head['education_level'],
            'thai_literacy' => $age < 6 ? 'ภาษากะเหรี่ยงเป็นหลัก' : $head['thai_literacy'], 'occupation' => $age < 18 ? 'นักเรียน / เยาวชน' : $head['occupation'],
            'monthly_income_thb' => 0, 'household_size' => (int) $head['household_size'] + 1,
            'health_right' => $thai ? 'บัตรทอง (UC)' : 'สิทธิ ท.99 (บุคคลมีปัญหาสถานะและสิทธิ)', 'chronic_disease' => 'ไม่มีโรคประจำตัว',
            'vulnerability_group' => 'กลุ่มทั่วไป', 'electricity_source' => $head['electricity_source'], 'water_source' => $head['water_source'],
            'road_access' => $head['road_access'], 'telecom_signal' => $head['telecom_signal'], 'foundation_project' => $head['foundation_project'],
            'primary_urgent_need' => $head['primary_urgent_need'], 'lead_agency' => $head['lead_agency'],
            'school_status' => $age < 3 ? 'ยังไม่ถึงวัยเรียน' : null, 'workflow_status' => ResidentService::STATUS_PENDING, 'latitude' => $hh['latitude'], 'longitude' => $hh['longitude'], 'created_by' => session('user')['id'],
        ];
        $db->transStart();
        $id = $model->insert($row);
        $db->table('population_events')->insert([
            'village_id' => $hh['village_id'], 'household_id' => $hh['id'], 'resident_id' => $id, 'event_type' => $type, 'event_date' => $date,
            'gender' => $gender, 'age_at_event' => $age, 'detail' => $detail, 'created_by' => session('user')['id'],
        ]);
        $db->table('sample_residents')->where(['household_id' => $hh['id'], 'resident_status' => 'active'])->set('household_size', 'household_size + 1', false)->where('id !=', $id)->update();
        $db->transComplete();
        Pdpa::audit('POP_EVENT_' . strtoupper($type), $row['sample_code']);

        return redirect()->to(site_url('residents/edit/' . $row['sample_code']))->with('success', sprintf('บันทึก “%s” แล้ว — เพิ่ม %s เข้าครัวเรือน %s กรุณาตรวจ/กรอกข้อมูลเพิ่มเติมแล้วกดบันทึก', Population::TYPES[$type], $row['sample_code'], $hh['house_code']));
    }
}

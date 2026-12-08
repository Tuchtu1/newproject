<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\Assistance;
use App\Libraries\ImageUpload;
use App\Libraries\Pdpa;
use App\Libraries\VulnerabilityScorer;

/**
 * ครัวเรือน / บ้าน: จำนวนสมาชิก โครงสร้างครอบครัว สภาพบ้าน และรูปถ่ายบ้าน
 */
class HouseholdController extends BaseController
{
    public const HOUSE_TYPES = ['บ้านไม้ยกพื้น', 'บ้านไม้ไผ่/หลังคาใบตองตึง', 'บ้านครึ่งไม้ครึ่งปูน', 'บ้านปูนชั้นเดียว'];
    public const CONDITIONS  = ['มั่นคงแข็งแรง', 'ชำรุดบางส่วน', 'ทรุดโทรม/ต้องซ่อมด่วน'];
    public const OWNERSHIP   = ['ของตนเอง (ไม่มีเอกสารสิทธิ์)', 'อยู่อาศัยในเขตป่าตามมติ ครม. (ได้รับอนุญาต)', 'อาศัยบ้านญาติ/ผู้อื่น', 'เช่า'];

    public function index()
    {
        $moo = session('user')['assigned_moo'] ?? null;
        $sql = "SELECT h.id, h.house_code, h.house_no, h.house_condition, h.house_type, h.building_type, h.has_toilet, v.moo_no, s.id AS sub_id, s.subvillage_name_th,
                    COUNT(r.id) members, MAX(r.vuln_score) max_score, SUM(r.alert_tier LIKE 'แดง%') red,
                    SUM(r.age < 15) kids, SUM(r.age >= 60) elders, SUM(r.nationality <> 'ไทย') non_thai,
                    SUM(r.monthly_income_thb) income, SUM(r.is_sample) sampled,
                    SUM(r.age BETWEEN 6 AND 17 AND r.school_status IN ('ออกกลางคัน','ไม่เคยเข้าเรียน')) oos, SUM(r.school_status = 'กำลังเรียน' AND r.age >= 3) students,
                    MAX(CASE WHEN r.relation_to_head = 'หัวหน้าครัวเรือน' THEN CONCAT(r.prefix, r.first_name, ' ', r.last_name) END) head,
                    (SELECT p.image_path FROM household_photos p WHERE p.household_id = h.id ORDER BY p.id DESC LIMIT 1) photo
                FROM households h
                JOIN villages v ON v.id = h.village_id
                JOIN subvillages s ON s.id = h.subvillage_id
                LEFT JOIN sample_residents r ON r.household_id = h.id AND r.resident_status = 'active'"
                . ($moo ? ' WHERE v.moo_no = ' . (int) $moo : '') . '
                GROUP BY h.id ORDER BY max_score DESC, members DESC';
        $rows = db_connect()->query($sql)->getResultArray();
        $data = array_map(static fn ($h) => [
            'id' => (int) $h['id'], 'code' => $h['house_code'], 'no' => $h['house_no'], 'cond' => $h['house_condition'], 'type' => $h['house_type'], 'btype' => $h['building_type'] ?: 'บ้าน',
            'toilet' => (int) $h['has_toilet'], 'moo' => (int) $h['moo_no'], 'sub' => (int) $h['sub_id'], 'subname' => $h['subvillage_name_th'],
            'n' => (int) $h['members'], 'score' => (int) $h['max_score'], 'red' => (int) $h['red'], 'kids' => (int) $h['kids'], 'elders' => (int) $h['elders'],
            'non_thai' => (int) $h['non_thai'], 'pc' => (int) round((float) $h['income'] / max(1, (int) $h['members'])), 'sampled' => (int) $h['sampled'],
            'oos' => (int) $h['oos'], 'students' => (int) $h['students'],
            'head' => $h['head'] ?? '', 'photo' => $h['photo'] ? base_url($h['photo']) : null,
            'tier' => VulnerabilityScorer::tierKey(VulnerabilityScorer::tierFor((int) $h['max_score'])),
        ], $rows);

        $sizes = [];
        foreach ($data as $h) {
            $k         = min(8, $h['n']);
            $sizes[$k] = ($sizes[$k] ?? 0) + 1;
        }
        ksort($sizes);

        return view('households/index', [
            'rows'        => $data,
            'sizes'       => $sizes,
            'subvillages' => Analytics::forCurrentUser()->subvillages(),
            'nav'         => 'households',
            'title'       => 'บ้านและครัวเรือน',
        ]);
    }

    public function show(int $id)
    {
        $h = $this->find($id);
        if (! $h) {
            return redirect()->to(site_url('households'))->with('error', 'ไม่พบครัวเรือน หรืออยู่นอกพื้นที่รับผิดชอบ');
        }
        $db      = db_connect();
        $members = $db->table('sample_residents r')->select('r.*, sc.school_name')->join('schools sc', 'sc.id = r.school_id', 'left')->where(['r.household_id' => $id, 'r.resident_status' => 'active'])
            ->orderBy("FIELD(relation_to_head, 'หัวหน้าครัวเรือน', 'คู่สมรส', 'บิดา/มารดา', 'บุตร', 'หลาน', 'ญาติ')", '', false)->orderBy('age', 'DESC')->get()->getResultArray();
        $ids     = array_column($members, 'id') ?: [0];
        $cs      = Assistance::caseStatus();
        foreach ($members as &$m) {
            $m['tier_key'] = VulnerabilityScorer::tierKey($m['alert_tier']);
            $m['assist']   = $cs[(int) $m['id']]['status'] ?? 'none';
            $m['cid']      = Pdpa::displayCid($m['masked_cid']);
        }
        unset($m);
        $assist = $db->table('assistance_actions a')->select('a.*, r.sample_code, r.first_name')->join('sample_residents r', 'r.id = a.resident_id')
            ->whereIn('a.resident_id', $ids)->orderBy('a.action_date', 'DESC')->get()->getResultArray();
        $events = $db->table('population_events')->where('household_id', $id)->orderBy('event_date', 'DESC')->get()->getResultArray();
        $photos = $db->table('household_photos p')->select('p.*, u.full_name')->join('users u', 'u.id = p.created_by', 'left')
            ->where('p.household_id', $id)->orderBy('p.id', 'DESC')->get()->getResultArray();
        Pdpa::audit('VIEW_HOUSEHOLD', $h['house_code']);

        return view('households/show', [
            'h' => $h, 'members' => $members, 'assist' => $assist, 'events' => $events, 'photos' => $photos,
            'energy' => \App\Libraries\Energy::household($id),
            'opts' => ['type' => self::HOUSE_TYPES, 'cond' => self::CONDITIONS, 'own' => self::OWNERSHIP],
            'nav' => 'households', 'title' => 'ครัวเรือน ' . $h['house_code'],
        ]);
    }

    public function update(int $id)
    {
        $h = $this->find($id);
        if (! $h) {
            return redirect()->to(site_url('households'))->with('error', 'ไม่มีสิทธิ์แก้ไขครัวเรือนนี้');
        }
        $in  = $this->request->getPost();
        $upd = [];
        if (in_array($in['building_type'] ?? '', \App\Libraries\FormOptions::BUILDING_TYPES, true)) {
            $upd['building_type'] = $in['building_type'];
        }
        // ฟอร์มข้อมูลบ้านเต็มชุด (มี _full) — ฟอร์มย่อยเปลี่ยนเฉพาะประเภทบ้าน
        if (! empty($in['_full'])) {
            $upd += [
                'house_type'      => in_array($in['house_type'] ?? '', self::HOUSE_TYPES, true) ? $in['house_type'] : $h['house_type'],
                'house_condition' => in_array($in['house_condition'] ?? '', self::CONDITIONS, true) ? $in['house_condition'] : $h['house_condition'],
                'ownership'       => in_array($in['ownership'] ?? '', self::OWNERSHIP, true) ? $in['ownership'] : $h['ownership'],
                'has_toilet'      => ! empty($in['has_toilet']) ? 1 : 0,
                'note'            => mb_substr(trim((string) ($in['note'] ?? '')), 0, 500) ?: null,
            ];
        }
        if ($upd) {
            db_connect()->table('households')->where('id', $id)->update($upd);
        }
        Pdpa::audit('UPDATE_HOUSEHOLD', $h['house_code']);

        return redirect()->to(site_url('households/' . $id))->with('success', 'บันทึกข้อมูลบ้านแล้ว');
    }

    public function uploadPhoto(int $id)
    {
        $h = $this->find($id);
        if (! $h) {
            return redirect()->to(site_url('households'))->with('error', 'ไม่มีสิทธิ์');
        }
        $files = array_values(array_filter($this->request->getFileMultiple('photos') ?: [], static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE));
        if (! $files || count($files) > 8) {
            return redirect()->back()->with('error', 'เลือกรูปบ้าน 1–8 รูป');
        }
        $saved = 0;
        try {
            foreach ($files as $f) {
                db_connect()->table('household_photos')->insert([
                    'household_id' => $id,
                    'image_path'   => ImageUpload::store($f, 'houses', 8),
                    'caption'      => mb_substr(trim((string) $this->request->getPost('caption')), 0, 200) ?: null,
                    'created_by'   => session('user')['id'],
                ]);
                $saved++;
            }
        } catch (\RuntimeException $e) {
            return redirect()->to(site_url('households/' . $id))->with('error', ($saved ? "บันทึกแล้ว {$saved} รูป แต่ " : '') . $e->getMessage());
        }
        Pdpa::audit('HOUSE_PHOTO_UPLOAD', $h['house_code']);

        return redirect()->to(site_url('households/' . $id))->with('success', "เพิ่มรูปบ้าน {$saved} รูปแล้ว");
    }

    public function deletePhoto(int $photoId)
    {
        $db = db_connect();
        $p  = $db->table('household_photos')->where('id', $photoId)->get()->getRowArray();
        if (! $p || ! $this->find((int) $p['household_id'])) {
            return redirect()->to(site_url('households'))->with('error', 'ไม่พบรูป');
        }
        if (! can('super_admin') && (int) $p['created_by'] !== (int) session('user')['id']) {
            return redirect()->back()->with('error', 'ลบได้เฉพาะรูปที่ตนอัปโหลด');
        }
        ImageUpload::delete($p['image_path']);
        $db->table('household_photos')->where('id', $photoId)->delete();

        return redirect()->to(site_url('households/' . $p['household_id']))->with('success', 'ลบรูปแล้ว');
    }

    /** ครัวเรือนในพื้นที่รับผิดชอบของผู้ใช้ */
    private function find(int $id): ?array
    {
        $b   = db_connect()->table('households h')->select('h.*, v.moo_no, v.village_name_th, s.subvillage_name_th')
            ->join('villages v', 'v.id = h.village_id')->join('subvillages s', 's.id = h.subvillage_id')->where('h.id', $id);
        $moo = session('user')['assigned_moo'] ?? null;
        if ($moo) {
            $b->where('v.moo_no', (int) $moo);
        }

        return $b->get()->getRowArray();
    }
}

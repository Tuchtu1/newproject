<?php

namespace App\Controllers;

use App\Libraries\FormOptions;

class FieldOfflineController extends BaseController
{
    public function index()
    {
        return view('field/offline', ['options' => FormOptions::all(), 'subvillages' => $this->subvillages(), 'nav' => 'offline', 'title' => 'โหมดสำรวจภาคสนามออฟไลน์']);
    }

    /** ชุดข้อมูลอ้างอิงสำหรับแคชลงเครื่อง (ไม่มีข้อมูลส่วนบุคคล) */
    public function bootstrap()
    {
        return $this->response->setJSON(['options' => FormOptions::all(), 'subvillages' => $this->subvillages()]);
    }

    /**
     * รายชื่อประชากรในขอบเขตของผู้ใช้ สำหรับค้นหาในโหมดภาคสนาม (แคชในเครื่องเพื่อค้นหาตอนไม่มีสัญญาณ)
     * เลขประจำตัวส่งเฉพาะแบบปิดบัง · can_edit ตามสิทธิ์เดียวกับหน้าแก้ไข (เจ้าหน้าที่ภาคสนามแก้ได้เฉพาะที่ตนบันทึก)
     */
    public function roster()
    {
        $me    = (int) (session('user')['id'] ?? 0);
        $field = can('field_officer');
        $rows  = \App\Libraries\Analytics::forCurrentUser()->residents()
            ->join('households h', 'h.id = r.household_id', 'left')
            ->select('r.id, r.sample_code, r.subvillage_id, r.prefix, r.first_name, r.last_name, r.house_no, r.gender, r.age, r.nationality, r.legal_card_type, r.masked_cid, r.relation_to_head,
                r.occupation, r.health_right, r.chronic_disease, r.vulnerability_group, r.electricity_source, r.water_source, r.road_access, r.telecom_signal,
                r.monthly_income_thb, r.primary_urgent_need, r.latitude, r.longitude, r.consent_status, r.education_level, r.school_status,
                r.vuln_score, r.alert_tier, r.workflow_status, r.last_surveyed_at, r.updated_at, r.created_by, v.moo_no, s.subvillage_name_th, h.house_code')
            ->orderBy('r.sample_code')->get()->getResultArray();
        // อาชีพละเอียดของทุกคน (ประเภท → อาชีพ, หลัก/รอง) สำหรับดึงลงแบบฟอร์ม
        $occ = [];
        if ($rows) {
            foreach (db_connect()->table('resident_occupations')->select('resident_id, category, occupation, is_main')
                ->whereIn('resident_id', array_column($rows, 'id'))->orderBy('is_main', 'DESC')->orderBy('id')->get()->getResultArray() as $o) {
                $occ[$o['resident_id']][] = ['c' => $o['category'], 'n' => $o['occupation'], 'm' => (bool) $o['is_main']];
            }
        }
        foreach ($rows as &$r) {
            $r['can_edit'] = ! $field || (int) $r['created_by'] === $me;
            $r['occ']      = $occ[$r['id']] ?? [];
            unset($r['created_by'], $r['id']);
        }
        \App\Libraries\Pdpa::audit('OFFLINE_ROSTER', count($rows) . ' records');

        return $this->response->setJSON(['at' => date('c'), 'rows' => $rows]);
    }

    private function subvillages(): array
    {
        return db_connect()->table('subvillages s')->select('s.id, s.village_id, s.subvillage_name_th, s.base_lat, s.base_lng, v.moo_no, v.village_name_th')
            ->join('villages v', 'v.id = s.village_id')->orderBy('s.id')->get()->getResultArray();
    }
}

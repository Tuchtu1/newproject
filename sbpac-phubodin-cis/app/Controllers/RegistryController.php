<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\Branding;
use App\Libraries\CivilRegistry;
use App\Libraries\Pdpa;

/**
 * หน้าการเชื่อมต่อทะเบียนราษฎร: สถานะ สถาปัตยกรรม ผลตรวจสอบ และตรวจสอบแบบกลุ่ม
 */
class RegistryController extends BaseController
{
    public function index()
    {
        $moo = session('user')['assigned_moo'] ?? null;
        $b   = db_connect()->table('registry_checks c')->select('c.*, r.sample_code, v.moo_no, u.full_name')
            ->join('sample_residents r', 'r.id = c.resident_id')->join('villages v', 'v.id = r.village_id')->join('users u', 'u.id = c.created_by', 'left')
            ->orderBy('c.id', 'DESC')->limit(15);
        if ($moo) {
            $b->where('v.moo_no', (int) $moo);
        }

        return view('registry/index', [
            'mode'   => CivilRegistry::mode(),
            'stats'  => CivilRegistry::stats($moo ? (int) $moo : null),
            'recent' => $b->get()->getResultArray(),
            'b'      => Branding::all(),
            'nav'    => 'registry',
            'title'  => 'เชื่อมต่อทะเบียนราษฎร',
        ]);
    }

    /** ตรวจสอบรายบุคคล (จากโปรไฟล์ 360°) */
    public function check(string $code)
    {
        $r = Analytics::forCurrentUser()->residents()->select('r.*')->where('r.sample_code', $code)->get()->getRowArray();
        if (! $r) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูล']);
        }
        try {
            $res = CivilRegistry::check($r);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(409)->setJSON(['error' => $e->getMessage()]);
        }
        Pdpa::audit('REGISTRY_CHECK', $code);

        return $this->response->setJSON($res);
    }

    /** ตรวจสอบแบบกลุ่ม: ระเบียนที่ยังไม่เคยตรวจ (สูงสุด 40 รายต่อครั้ง เรียงจากกลุ่มเปราะบาง) */
    public function batch()
    {
        $rows = Analytics::forCurrentUser()->residents()->select('r.*')->where('r.registry_status IS NULL')
            ->orderBy('r.vuln_score', 'DESC')->limit(CivilRegistry::mode() === 'sandbox' ? 40 : 20)->get()->getResultArray();
        $count = [];
        try {
            foreach ($rows as $r) {
                $s         = CivilRegistry::check($r)['status'];
                $count[$s] = ($count[$s] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            return redirect()->to(site_url('registry'))->with('error', $e->getMessage());
        }
        Pdpa::audit('REGISTRY_BATCH', 'n=' . count($rows));
        $msg = $count ? implode(' · ', array_map(static fn ($k, $v) => CivilRegistry::STATUS_LABEL[$k] . ' ' . $v, array_keys($count), $count)) : 'ไม่มีระเบียนที่ยังไม่ได้ตรวจสอบ';

        return redirect()->to(site_url('registry'))->with('success', 'ตรวจสอบ ' . count($rows) . ' ราย: ' . $msg);
    }
}

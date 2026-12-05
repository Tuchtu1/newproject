<?php

namespace App\Controllers;

use App\Libraries\Branding;
use App\Libraries\Energy;
use App\Libraries\Pdpa;

class EnergyController extends BaseController
{
    public function index()
    {
        $moo = session('user')['assigned_moo'] ?? null;

        return view('energy/index', [
            'e' => Energy::summary($moo ? (int) $moo : null), 'ctx' => Energy::context(), 'b' => Branding::all(),
            'nav' => 'energy', 'title' => 'พลังงานและการเข้าถึงไฟฟ้า',
        ]);
    }

    /** แก้บริบทพื้นที่ (ผู้ดูแล) */
    public function saveContext()
    {
        $p = $this->request->getPost();
        $v = [];
        foreach (['area_land', 'area_power', 'area_water', 'area_road', 'area_source'] as $k) {
            $v[$k] = mb_substr(trim((string) ($p[$k] ?? '')), 0, 300);
        }
        Branding::save($v);

        return redirect()->to('energy')->with('success', 'บันทึกบริบทพื้นที่แล้ว');
    }

    /** แก้ข้อมูลไฟฟ้ารายกลุ่มบ้าน (ผู้ดูแล/นักวิเคราะห์) */
    public function saveArea(int $sid)
    {
        $p   = $this->request->getPost();
        $num = static fn ($x, $max) => ($x === '' || $x === null || ! is_numeric($x)) ? null : max(0, min($max, round((float) $x, 1)));
        if (! db_connect()->table('subvillages')->where('id', $sid)->countAllResults()) {
            return redirect()->to('energy')->with('error', 'ไม่พบกลุ่มบ้าน');
        }
        db_connect()->table('subvillage_energy')->replace([
            'subvillage_id'    => $sid,
            'grid_status'      => isset(Energy::GRID[$p['grid_status'] ?? '']) ? $p['grid_status'] : 'none',
            'grid_distance_km' => $num($p['grid_distance_km'] ?? null, 9999),
            'microgrid_kw'     => $num($p['microgrid_kw'] ?? null, 99999),
            'microgrid_status' => isset(Energy::STATUS[$p['microgrid_status'] ?? '']) ? $p['microgrid_status'] : 'none',
            'constraint_note'  => mb_substr(trim((string) ($p['constraint_note'] ?? '')), 0, 500) ?: null,
            'is_synthetic'     => 0,
            'updated_by'       => session('user')['id'] ?? null,
        ]);

        return redirect()->to('energy#area')->with('success', 'บันทึกข้อมูลไฟฟ้าของกลุ่มบ้านแล้ว');
    }

    /** แก้ข้อมูลพลังงานของครัวเรือน (ผู้ดูแล/นักวิเคราะห์/ภาคสนาม ตามพื้นที่รับผิดชอบ) */
    public function saveHousehold(int $id)
    {
        $b   = db_connect()->table('households h')->select('h.id, h.house_code')->join('villages v', 'v.id = h.village_id')->where('h.id', $id);
        $moo = session('user')['assigned_moo'] ?? null;
        if ($moo) {
            $b->where('v.moo_no', (int) $moo);
        }
        $h = $b->get()->getRowArray();
        if (! $h) {
            return redirect()->to('households')->with('error', 'ไม่มีสิทธิ์แก้ไขครัวเรือนนี้');
        }
        $changed = Energy::saveHousehold($id, $this->request->getPost());
        Pdpa::audit('UPDATE_HOUSEHOLD_ENERGY', $h['house_code']);

        return redirect()->to('households/' . $id . '#energy')->with('success', 'บันทึกข้อมูลไฟฟ้าแล้ว' . ($changed ? ' · คำนวณคะแนนเปราะบางใหม่ ' . $changed . ' คน' : ''));
    }
}

<?php

namespace App\Controllers;

use App\Libraries\Analytics;

class VillageController extends BaseController
{
    public function index()
    {
        return view('villages/index', ['s' => Analytics::forCurrentUser()->summary(), 'nav' => 'villages', 'title' => 'ข้อมูลหมู่บ้าน']);
    }

    public function detail(int $id)
    {
        $a       = Analytics::forCurrentUser();
        $village = null;
        foreach ($a->villages() as $v) {
            if ((int) $v['id'] === $id) {
                $village = $v;
            }
        }
        if (! $village) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ไม่พบหมู่บ้านหรือไม่มีสิทธิ์เข้าถึง');
        }
        $scoped = new Analytics((int) $village['moo_no']);
        $db     = db_connect();

        return view('villages/detail', [
            'v'         => $village,
            's'         => $scoped->summary(),
            'landmarks' => $db->table('gis_landmarks')->where('village_id', $id)->get()->getResultArray(),
            'hazards'   => $db->table('gis_hazard_zones')->where('village_id', $id)->get()->getResultArray(),
            'nav'       => 'villages',
            'title'     => $village['village_name_th'],
        ]);
    }
}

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

    private function subvillages(): array
    {
        return db_connect()->table('subvillages s')->select('s.id, s.village_id, s.subvillage_name_th, s.base_lat, s.base_lng, v.moo_no, v.village_name_th')
            ->join('villages v', 'v.id = s.village_id')->orderBy('s.id')->get()->getResultArray();
    }
}

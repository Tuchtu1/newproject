<?php

namespace App\Controllers;

use App\Libraries\Analytics;

class GisMapController extends BaseController
{
    public function index()
    {
        return view('gis/index', ['s' => Analytics::forCurrentUser()->summary(), 'nav' => 'gis', 'title' => 'แผนที่ GIS หลายชั้นข้อมูล']);
    }
}

<?php

namespace App\Controllers;

use App\Libraries\Analytics;

class ProjectController extends BaseController
{
    public function budgetDashboard()
    {
        $a = Analytics::forCurrentUser();

        return view('projects/budget', [
            's'        => $a->summary(),
            'agencies' => db_connect()->table('partner_agencies')->get()->getResultArray(),
            'nav'      => 'projects',
            'title'    => 'ติดตามโครงการและงบประมาณบูรณาการ',
        ]);
    }

    public function about()
    {
        return view('projects/about', [
            's'        => Analytics::forCurrentUser()->summary(),
            'agencies' => db_connect()->table('partner_agencies')->get()->getResultArray(),
            'nav'      => 'about',
            'title'    => 'เกี่ยวกับโครงการ',
        ]);
    }
}

<?php

namespace App\Controllers;

use App\Libraries\Education;
use App\Libraries\Pdpa;

/**
 * การศึกษาในพื้นที่: วิเคราะห์ + รายชื่อเด็กนอกระบบ + จัดการข้อมูลสถานศึกษา
 */
class EducationController extends BaseController
{
    public const SCHOOL_TYPES = ['ศูนย์พัฒนาเด็กเล็ก', 'โรงเรียนประถมศึกษา', 'โรงเรียนขยายโอกาส', 'โรงเรียนมัธยมศึกษา', 'ศศช.', 'กศน.ตำบล', 'อาชีวศึกษา'];

    public function index()
    {
        Pdpa::audit('VIEW_EDUCATION', 'oos-list');

        return view('education/index', [
            'e'        => Education::forCurrentUser()->analyze(),
            'ov'       => Education::forCurrentUser()->overview(),
            'villages' => db_connect()->table('villages')->select('id, moo_no, village_name_th')->orderBy('moo_no')->get()->getResultArray(),
            'types'    => self::SCHOOL_TYPES,
            'nav'      => 'education',
            'title'    => 'การศึกษาในพื้นที่',
        ]);
    }

    /** เพิ่ม/แก้ไขสถานศึกษา (ผู้ดูแลระบบ / นักวิเคราะห์ทะเบียน) */
    public function saveSchool(?int $id = null)
    {
        $in   = $this->request->getPost();
        $name = trim((string) ($in['school_name'] ?? ''));
        $lat  = (float) ($in['latitude'] ?? 0);
        $lng  = (float) ($in['longitude'] ?? 0);
        if ($name === '' || ! in_array($in['school_type'] ?? '', self::SCHOOL_TYPES, true) || $lat < 5 || $lat > 21 || $lng < 97 || $lng > 106) {
            return redirect()->to(site_url('education') . '#schools')->with('error', 'กรุณากรอกชื่อ ประเภท และพิกัด (ละติจูด/ลองจิจูดในประเทศไทย) ให้ถูกต้อง');
        }
        $minAge = max(0, min(80, (int) ($in['min_age'] ?? 6)));
        $row    = [
            'school_name' => mb_substr($name, 0, 200), 'school_type' => $in['school_type'],
            'affiliation' => mb_substr(trim((string) ($in['affiliation'] ?? '')), 0, 100) ?: '-',
            'levels' => mb_substr(trim((string) ($in['levels'] ?? '')), 0, 100) ?: '-',
            'min_age' => $minAge, 'max_age' => max($minAge, min(99, (int) ($in['max_age'] ?? 14))),
            'village_id' => ($in['village_id'] ?? '') !== '' ? (int) $in['village_id'] : null, 'in_area' => ($in['village_id'] ?? '') !== '' ? 1 : 0,
            'latitude' => $lat, 'longitude' => $lng,
            'teachers' => max(0, (int) ($in['teachers'] ?? 0)), 'capacity' => max(0, (int) ($in['capacity'] ?? 0)),
            'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 255) ?: null,
        ];
        foreach (['has_lunch', 'has_dorm', 'has_internet', 'has_transport'] as $k) {
            $row[$k] = isset($in[$k]) ? 1 : 0;
        }
        $db = db_connect();
        if ($id) {
            $db->table('schools')->where('id', $id)->update($row);
        } else {
            $row['school_code'] = 'SCH-' . strtoupper(bin2hex(random_bytes(3)));
            $db->table('schools')->insert($row);
        }
        Pdpa::audit('SCHOOL_SAVE', $name);

        return redirect()->to(site_url('education') . '#schools')->with('success', 'บันทึกข้อมูลสถานศึกษา “' . $name . '” แล้ว');
    }
}

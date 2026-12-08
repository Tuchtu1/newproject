<?php

namespace App\Controllers;

use App\Libraries\Analytics;

class VillageController extends BaseController
{
    public function index()
    {
        $subhh = [];
        foreach ($this->subHouseholds() as $r) {
            $subhh[(int) $r['village_id']][] = $r;
        }

        return view('villages/index', ['s' => Analytics::forCurrentUser()->summary(), 'subhh' => $subhh, 'nav' => 'villages', 'title' => 'ข้อมูลหมู่บ้าน']);
    }

    /** สรุปอาชีพละเอียด (ประเภท → อาชีพ) ของหมู่บ้าน: จำนวนคนต่อประเภท (หลัก/รอง) · อาชีพยอดนิยม · ประเภทอาชีพหลักแยกกลุ่มบ้าน */
    private function occStats(int $villageId): array
    {
        $rows = db_connect()->table('resident_occupations o')
            ->select('o.category, o.occupation, o.is_main, s.subvillage_name_th sub, r.gender')
            ->join('sample_residents r', 'r.id = o.resident_id')->join('subvillages s', 's.id = r.subvillage_id')
            ->where('r.village_id', $villageId)->where('r.resident_status', 'active')
            ->get()->getResultArray();
        $order = array_keys(\App\Libraries\Occupations::tree());
        $cat   = $occ = $sub = [];
        $people = 0;
        foreach ($rows as $o) {
            $c = $o['category'];
            $cat[$c] ??= ['name' => $c, 'main' => 0, 'total' => 0, 'male' => 0, 'female' => 0];
            $cat[$c]['total']++;
            $o['gender'] === 'ชาย' ? $cat[$c]['male']++ : ($o['gender'] === 'หญิง' ? $cat[$c]['female']++ : null);
            if ($o['is_main']) {
                $cat[$c]['main']++;
                $people++;
                $sub[$o['sub']][$c] = ($sub[$o['sub']][$c] ?? 0) + 1;
            }
            $k = $c . '|' . $o['occupation'];
            $occ[$k] ??= ['cat' => $c, 'name' => $o['occupation'], 'total' => 0, 'main' => 0];
            $occ[$k]['total']++;
            $occ[$k]['main'] += (int) $o['is_main'];
        }
        $cat = array_values($cat);
        $rank = array_flip($order);
        usort($cat, static fn ($a, $b) => ($rank[$a['name']] ?? 99) <=> ($rank[$b['name']] ?? 99));
        $occ = array_values(array_filter($occ, static fn ($o) => $o['cat'] !== 'ไม่ได้ประกอบอาชีพ'));
        usort($occ, static fn ($a, $b) => $b['total'] <=> $a['total']);

        return ['people' => $people, 'cat' => $cat, 'top' => array_slice($occ, 0, 10), 'sub' => $sub, 'order' => $order];
    }

    /** หลังคาเรือนจริงของแต่ละกลุ่มบ้าน (ตาราง subvillages) */
    private function subHouseholds(?int $villageId = null): array
    {
        $b = db_connect()->table('subvillages')->select('id, village_id, subvillage_name_th, total_households')->orderBy('village_id')->orderBy('id');
        if ($villageId) {
            $b->where('village_id', $villageId);
        }

        return $b->get()->getResultArray();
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
            'subhh'     => $this->subHouseholds($id),
            'hazards'   => $db->table('gis_hazard_zones')->where('village_id', $id)->get()->getResultArray(),
            'occ'       => $this->occStats($id),
            'nav'       => 'villages',
            'title'     => $village['village_name_th'],
        ]);
    }
}

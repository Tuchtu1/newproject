<?php

namespace App\Controllers;

use App\Libraries\FormOptions;
use App\Libraries\Occupations;
use App\Libraries\Participation;
use App\Libraries\Pdpa;

/** หัวข้อ “อาชีพ” และ “การเข้าร่วมโครงการ” (ปรับแก้ครั้งที่ 1) */
class ParticipationController extends BaseController
{
    private function moo(): ?int
    {
        $m = session('user')['assigned_moo'] ?? null;

        return $m !== null ? (int) $m : null;
    }

    private function residents()
    {
        $b = db_connect()->table('sample_residents r')
            ->join('villages v', 'v.id = r.village_id')->join('subvillages s', 's.id = r.subvillage_id')
            ->where('r.resident_status', 'active');
        if ($this->moo()) {
            $b->where('v.moo_no', $this->moo());
        }

        return $b;
    }

    // ---------------------------------------------------------------- อาชีพ
    public function occupations()
    {
        $rows = $this->residents()
            ->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.gender, r.age, r.nationality, r.occupation, v.moo_no, s.subvillage_name_th')
            ->orderBy('r.sample_code')->get()->getResultArray();
        $occ = [];
        foreach (db_connect()->table('resident_occupations')->select('resident_id, category, occupation, is_main')->orderBy('is_main', 'DESC')->orderBy('id')->get()->getResultArray() as $o) {
            $occ[(int) $o['resident_id']][] = ['c' => $o['category'], 'n' => $o['occupation'], 'm' => (bool) $o['is_main']];
        }
        $people = array_map(static fn ($r) => [
            'id' => (int) $r['id'], 'code' => $r['sample_code'], 'name' => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'], 'gender' => $r['gender'],
            'age' => (int) $r['age'], 'thai' => $r['nationality'] === 'ไทย', 'moo' => (int) $r['moo_no'], 'sub' => $r['subvillage_name_th'], 'broad' => $r['occupation'],
            'occ' => $occ[(int) $r['id']] ?? [],
        ], $rows);

        return view('participation/occupations', [
            'people'  => $people,
            'tree'    => Occupations::tree(),
            'canEdit' => can(...Participation::EDIT_ROLES),
            'nav'     => 'occupations',
            'title'   => 'อาชีพ',
        ]);
    }

    public function saveOccupations(int $id)
    {
        $r = $this->residents()->select('r.id, r.sample_code')->where('r.id', $id)->get()->getRowArray();
        if (! $r) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบข้อมูลหรือไม่มีสิทธิ์']);
        }
        $in = $this->request->getJSON(true) ?: [];
        [$list, $broad] = Occupations::sync($id, (array) ($in['rows'] ?? []), (int) ($in['main'] ?? 0));
        if (! $list) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'กรุณาเลือกประเภทอาชีพและอาชีพอย่างน้อย 1 รายการ']);
        }
        Pdpa::audit('UPDATE_OCCUPATION', $r['sample_code']);

        return $this->response->setJSON(['ok' => true, 'occ' => $list, 'broad' => $broad]);
    }

    // ---------------------------------------------------------------- การเข้าร่วมโครงการ
    public function projects()
    {
        $rows = db_connect()->table('project_participants p')
            ->select('p.*, r.sample_code, r.prefix, r.first_name, r.last_name, r.gender, r.age, r.nationality, r.legal_card_type, v.moo_no, s.subvillage_name_th')
            ->join('sample_residents r', 'r.id = p.resident_id')->join('villages v', 'v.id = r.village_id')->join('subvillages s', 's.id = r.subvillage_id')
            ->where('r.resident_status', 'active')->orderBy('p.project_key')->orderBy('v.moo_no')->orderBy('r.sample_code');
        if ($this->moo()) {
            $rows->where('v.moo_no', $this->moo());
        }
        $by = array_fill_keys(array_keys(Participation::PROJECTS), []);
        foreach ($rows->get()->getResultArray() as $p) {
            $p['name']     = $p['prefix'] . $p['first_name'] . ' ' . $p['last_name'];
            $p['registry'] = FormOptions::registryStatus($p['legal_card_type']);
            $by[$p['project_key']][] = $p;
        }

        return view('participation/projects', [
            'by'      => $by,
            'canEdit' => can(...Participation::EDIT_ROLES),
            'nav'     => 'participation',
            'title'   => 'การเข้าร่วมโครงการ',
        ]);
    }

    /** ค้นหาบุคคลเพื่อเพิ่มเป็นผู้เข้าร่วม (รหัส / ชื่อ / นามสกุล) */
    public function search()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON([]);
        }
        $rows = $this->residents()->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.age, r.gender, v.moo_no, s.subvillage_name_th')
            ->groupStart()->like('r.sample_code', $q)->orLike('r.first_name', $q)->orLike('r.last_name', $q)->groupEnd()
            ->orderBy('r.sample_code')->limit(15)->get()->getResultArray();

        return $this->response->setJSON(array_map(static fn ($r) => ['id' => (int) $r['id'], 'label' => $r['sample_code'] . ' · ' . $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'] . ' · ' . $r['age'] . ' ปี · ม.' . $r['moo_no'] . ' ' . $r['subvillage_name_th']], $rows));
    }

    public function save()
    {
        $in  = $this->request->getPost();
        $key = (string) ($in['project_key'] ?? '');
        $rid = (int) ($in['resident_id'] ?? 0);
        $back = redirect()->to(site_url('participation') . '#' . $key);
        if (! isset(Participation::PROJECTS[$key]) || ! $this->residents()->select('r.id')->where('r.id', $rid)->get()->getRowArray()) {
            return $back->with('error', 'กรุณาเลือกโครงการและผู้เข้าร่วมให้ถูกต้อง');
        }
        $num = static fn ($v) => ($v === null || trim((string) $v) === '') ? null : max(0, round((float) $v, 2));
        $str = static fn ($v, $n) => ($s = mb_substr(trim(strip_tags((string) $v)), 0, $n)) === '' ? null : $s;
        $row = ['project_key' => $key, 'resident_id' => $rid, 'note' => $str($in['note'] ?? '', 500), 'updated_by' => session('user')['id'] ?? null,
            'rai_total' => null, 'rai_mou' => null, 'rai_common' => null, 'rai_other' => null, 'yield_qty' => null, 'yield_unit' => null, 'income_year' => null, 'crops' => null, 'school_name' => null];
        if (Participation::has($key, 'land')) {
            foreach (['rai_total', 'rai_mou', 'rai_common', 'rai_other', 'yield_qty', 'income_year'] as $f) {
                $row[$f] = $num($in[$f] ?? null);
            }
            $row['yield_unit'] = $str($in['yield_unit'] ?? '', 30);
            if ($row['rai_total'] === null && ($row['rai_mou'] ?? $row['rai_common'] ?? $row['rai_other']) !== null) {
                $row['rai_total'] = round((float) $row['rai_mou'] + (float) $row['rai_common'] + (float) $row['rai_other'], 2);
            }
        }
        if (Participation::has($key, 'crops')) {
            $row['crops'] = $str($in['crops'] ?? '', 255);
        }
        if (Participation::has($key, 'school')) {
            $row['school_name'] = $str($in['school_name'] ?? '', 200);
        }
        $db  = db_connect();
        $old = $db->table('project_participants')->where(['project_key' => $key, 'resident_id' => $rid])->get()->getRowArray();
        if ($old) {
            $db->table('project_participants')->where('id', $old['id'])->update($row);
        } else {
            $db->table('project_participants')->insert($row + ['created_by' => session('user')['id'] ?? null]);
        }
        Pdpa::audit('SAVE_PROJECT_' . strtoupper(substr($key, 0, 6)), 'R-' . $rid);

        return $back->with('success', 'บันทึกผู้เข้าร่วมโครงการ' . Participation::PROJECTS[$key][0] . 'แล้ว');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $p  = $db->table('project_participants')->where('id', $id)->get()->getRowArray();
        if ($p && $this->residents()->select('r.id')->where('r.id', $p['resident_id'])->get()->getRowArray()) {
            $db->table('project_participants')->where('id', $id)->delete();
            Pdpa::audit('DELETE_PROJECT_PART', 'P-' . $id);
        }

        return redirect()->to(site_url('participation') . '#' . ($p['project_key'] ?? ''))->with('success', 'นำออกจากโครงการแล้ว');
    }
}

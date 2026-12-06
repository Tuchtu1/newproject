<?php

namespace App\Controllers;

use App\Libraries\AlertRules;
use App\Libraries\Analytics;
use App\Libraries\Assistance;
use App\Libraries\DataQuality;
use App\Libraries\FormOptions;
use App\Libraries\Monitoring;
use App\Libraries\Pdpa;
use App\Libraries\ResidentService;

/**
 * คุณภาพข้อมูล · งานภาคสนาม · นำเข้า CSV · รายงานประจำเดือน · ความยินยอม PDPA · กฎเตือนภัย · ค่าเป้าหมาย
 */
class MonitoringController extends BaseController
{
    private function scopeMoo(): ?int
    {
        $u = session('user');

        return isset($u['assigned_moo']) ? (int) $u['assigned_moo'] : null;
    }

    // ================================================================ คุณภาพข้อมูล
    public function dataQuality()
    {
        return view('monitoring/data_quality', ['dq' => DataQuality::forCurrentUser()->run(true), 'nav' => 'quality', 'title' => 'คุณภาพข้อมูล']);
    }

    // ================================================================ งานภาคสนาม
    public function fieldwork()
    {
        $db    = db_connect();
        $moo   = $this->scopeMoo();
        $u     = session('user');
        $round = Monitoring::currentRound();
        $since = $round['start_date'] ?? date('Y-m-d', strtotime('-12 months'));
        $mine  = can('field_officer');

        $where = $moo !== null ? ' AND v.moo_no = ' . $moo : '';
        $hh = $db->query("SELECT h.id, h.house_no, h.latitude, h.longitude, v.moo_no moo, s.id sub_id, s.subvillage_name_th sub,
                COUNT(r.id) members, SUM(r.alert_tier LIKE 'แดง%') red, MAX(r.last_surveyed_at) last,
                SUM(r.last_surveyed_at IS NULL OR r.last_surveyed_at < ?) stale,
                MAX(CASE WHEN r.relation_to_head = 'หัวหน้าครัวเรือน' THEN CONCAT(r.prefix, r.first_name, ' ', r.last_name) END) head,
                (SELECT CONCAT(f.id, '|', f.user_id, '|', IFNULL(f.due_date, ''), '|', f.status) FROM field_assignments f WHERE f.household_id = h.id AND f.status = 'assigned' ORDER BY f.id DESC LIMIT 1) task
            FROM households h JOIN villages v ON v.id = h.village_id JOIN subvillages s ON s.id = h.subvillage_id
            JOIN sample_residents r ON r.household_id = h.id AND r.resident_status = 'active'
            WHERE 1=1{$where} GROUP BY h.id ORDER BY v.moo_no, s.id, h.house_no", [$since])->getResultArray();

        $officers = $db->table('users')->select('id, full_name, assigned_moo')->where('role', 'field_officer')->where('is_active', 1)->get()->getResultArray();
        $names    = array_column($db->table('users')->select('id, full_name')->get()->getResultArray(), 'full_name', 'id');
        $rows     = [];
        foreach ($hh as $h) {
            $t = $h['task'] ? explode('|', $h['task']) : null;
            if ($mine && (! $t || (int) $t[1] !== (int) $u['id'])) {
                continue;
            }
            $rows[] = [
                'id' => (int) $h['id'], 'no' => $h['house_no'], 'moo' => (int) $h['moo'], 'sub' => (int) $h['sub_id'], 'subname' => $h['sub'], 'head' => $h['head'],
                'n' => (int) $h['members'], 'red' => (int) $h['red'], 'stale' => (int) $h['stale'], 'done' => (int) $h['stale'] === 0, 'last' => $h['last'],
                'lat' => (float) $h['latitude'], 'lng' => (float) $h['longitude'],
                'task' => $t ? ['id' => (int) $t[0], 'user' => (int) $t[1], 'who' => $names[$t[1]] ?? '—', 'due' => $t[2] ?: null] : null,
            ];
        }
        // ความครอบคลุมรายหมู่ / รายกลุ่มบ้าน
        $cov = [];
        foreach ($hh as $h) {
            $k = $h['sub_id'];
            $cov[$k] ??= ['moo' => (int) $h['moo'], 'sub' => $h['sub'], 'total' => 0, 'done' => 0, 'assigned' => 0];
            $cov[$k]['total']++;
            $cov[$k]['done'] += (int) $h['stale'] === 0 ? 1 : 0;
            $cov[$k]['assigned'] += $h['task'] ? 1 : 0;
        }

        return view('monitoring/fieldwork', [
            'rows' => $rows, 'officers' => $officers, 'coverage' => array_values($cov), 'round' => $round, 'mine' => $mine,
            'subs' => array_values(array_filter(Analytics::forCurrentUser()->subvillages(), static fn ($s) => true)),
            'nav' => 'fieldwork', 'title' => $mine ? 'งานภาคสนามของฉัน' : 'มอบหมายงานภาคสนาม',
        ]);
    }

    public function assign()
    {
        $ids  = array_filter(array_map('intval', (array) $this->request->getPost('households')));
        $user = (int) $this->request->getPost('user_id');
        $due  = (string) $this->request->getPost('due_date');
        $note = mb_substr(trim((string) $this->request->getPost('note')), 0, 255);
        $db   = db_connect();
        $off  = $db->table('users')->where(['id' => $user, 'role' => 'field_officer', 'is_active' => 1])->get()->getRowArray();
        if (! $ids || ! $off) {
            return redirect()->back()->with('error', 'กรุณาเลือกครัวเรือนและเจ้าหน้าที่ภาคสนาม');
        }
        $round = Monitoring::currentRound();
        $n     = 0;
        foreach ($ids as $hid) {
            $db->table('field_assignments')->where(['household_id' => $hid, 'status' => 'assigned'])->update(['status' => 'skipped', 'note' => 'มอบหมายใหม่']);
            $db->table('field_assignments')->insert([
                'household_id' => $hid, 'user_id' => $user, 'round_id' => $round['id'] ?? null,
                'due_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) ? $due : null, 'note' => $note ?: null, 'assigned_by' => session('user')['id'],
            ]);
            $n++;
        }
        Pdpa::audit('ASSIGN_FIELDWORK', $n . ' ครัวเรือน → user#' . $user);

        return redirect()->to(site_url('fieldwork'))->with('success', "มอบหมาย {$n} ครัวเรือนให้ {$off['full_name']} แล้ว");
    }

    public function taskStatus(int $id)
    {
        $db   = db_connect();
        $task = $db->table('field_assignments')->where('id', $id)->get()->getRowArray();
        $u    = session('user');
        if (! $task || (can('field_officer') && (int) $task['user_id'] !== (int) $u['id'])) {
            return redirect()->back()->with('error', 'ไม่พบงานนี้');
        }
        $st = $this->request->getPost('status');
        if (! in_array($st, ['done', 'skipped', 'cancel'], true)) {
            return redirect()->back();
        }
        if ($st === 'cancel') {
            $db->table('field_assignments')->where('id', $id)->delete();
        } else {
            $db->table('field_assignments')->where('id', $id)->update(['status' => $st, 'done_at' => date('Y-m-d H:i:s'), 'note' => mb_substr((string) $this->request->getPost('note'), 0, 255) ?: $task['note']]);
        }

        return redirect()->back()->with('success', 'อัปเดตงานแล้ว');
    }

    // ================================================================ นำเข้า CSV
    /** ช่องที่นำเข้าได้: key => [ชื่อ, คำค้นหัวคอลัมน์, บังคับ] */
    public const IMPORT_FIELDS = [
        'subvillage'          => ['กลุ่มบ้าน (ชื่อหรือรหัส)', ['กลุ่มบ้าน', 'subvillage', 'หย่อมบ้าน'], true],
        'house_no'            => ['บ้านเลขที่', ['บ้านเลขที่', 'house'], false],
        'prefix'              => ['คำนำหน้า', ['คำนำหน้า', 'prefix'], true],
        'first_name'          => ['ชื่อ', ['ชื่อ', 'first'], true],
        'last_name'           => ['นามสกุล', ['นามสกุล', 'last', 'surname'], false],
        'gender'              => ['เพศ', ['เพศ', 'gender', 'sex'], true],
        'age'                 => ['อายุ (ปี)', ['อายุ', 'age'], true],
        'legal_card_type'     => ['เอกสารทะเบียนราษฎร', ['เอกสาร', 'บัตร', 'legal'], true],
        'ethnicity'           => ['ชาติพันธุ์', ['ชาติพันธุ์', 'ethnic'], false],
        'education_level'     => ['ระดับการศึกษา', ['การศึกษา', 'education'], false],
        'occupation'          => ['อาชีพหลัก', ['อาชีพ', 'occupation'], true],
        'monthly_income_thb'  => ['รายได้ต่อเดือน (บาท)', ['รายได้', 'income'], false],
        'household_size'      => ['สมาชิกครัวเรือน', ['สมาชิก', 'household_size'], false],
        'health_right'        => ['สิทธิการรักษา', ['สิทธิ', 'health'], true],
        'chronic_disease'     => ['โรคประจำตัว', ['โรค', 'chronic'], false],
        'vulnerability_group' => ['กลุ่มเปราะบาง', ['เปราะบาง', 'vulnerab'], false],
        'electricity_source'  => ['แหล่งไฟฟ้า', ['ไฟฟ้า', 'electric'], true],
        'water_source'        => ['แหล่งน้ำ', ['น้ำ', 'water'], true],
        'road_access'         => ['การสัญจร', ['สัญจร', 'ถนน', 'road'], false],
        'telecom_signal'      => ['สัญญาณสื่อสาร', ['สัญญาณ', 'signal'], false],
        'primary_urgent_need' => ['ความต้องการเร่งด่วน', ['ความต้องการ', 'need'], true],
        'consent_status'      => ['ความยินยอม PDPA (ยินยอม/ไม่ยินยอม/ว่าง)', ['ยินยอม', 'consent'], false],
    ];

    public function importForm()
    {
        $data = ['fields' => self::IMPORT_FIELDS, 'nav' => 'import', 'title' => 'นำเข้าข้อมูลจากไฟล์'];
        $tok  = (string) $this->request->getGet('t');
        if ($tok !== '' && ($file = $this->importFile($tok))) {
            $data['file']    = $file;
            $data['token']   = $tok;
            $data['mapping'] = session('import_map_' . $tok) ?? $this->guessMapping($file['cols']);
        }

        return view('monitoring/import', $data);
    }

    private function importPath(string $tok): ?string
    {
        return preg_match('/^[a-f0-9]{24}$/', $tok) ? WRITEPATH . 'uploads/import_' . $tok . '.json' : null;
    }

    private function importFile(string $tok): ?array
    {
        $p = $this->importPath($tok);
        if (! $p || ! is_file($p) || (session('import_tokens') && ! in_array($tok, session('import_tokens'), true))) {
            return null;
        }

        return json_decode((string) file_get_contents($p), true);
    }

    public function importUpload()
    {
        $f = $this->request->getFile('csv');
        if (! $f || ! $f->isValid() || $f->getSize() > 5 * 1024 * 1024 || ! in_array(strtolower($f->getClientExtension()), ['csv', 'txt'], true)) {
            return redirect()->back()->with('error', 'กรุณาเลือกไฟล์ .csv ขนาดไม่เกิน 5 MB (Excel: บันทึกเป็น → CSV UTF-8)');
        }
        $raw = (string) file_get_contents($f->getTempName());
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $enc = 'UTF-8';
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $conv = @iconv('CP874', 'UTF-8//IGNORE', $raw);
            if ($conv === false) {
                return redirect()->back()->with('error', 'อ่านรหัสอักษรของไฟล์ไม่ได้ — กรุณาบันทึกเป็น CSV UTF-8');
            }
            $raw = $conv;
            $enc = 'TIS-620/Windows-874';
        }
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $first = fgets($fh);
        $delim = substr_count((string) $first, "\t") > substr_count((string) $first, ',') ? "\t" : (substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',');
        rewind($fh);
        $cols = array_map(static fn ($c) => trim((string) $c), fgetcsv($fh, 0, $delim) ?: []);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim)) !== false && count($rows) < 2000) {
            if (count(array_filter($r, static fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_map(static fn ($v) => trim((string) $v), array_pad($r, count($cols), ''));
        }
        fclose($fh);
        if (! $cols || ! $rows) {
            return redirect()->back()->with('error', 'ไม่พบข้อมูลในไฟล์ (แถวแรกต้องเป็นหัวคอลัมน์)');
        }
        $tok = bin2hex(random_bytes(12));
        if (! is_dir(WRITEPATH . 'uploads')) {
            mkdir(WRITEPATH . 'uploads', 0775, true);
        }
        file_put_contents($this->importPath($tok), json_encode(['name' => $f->getClientName(), 'enc' => $enc, 'cols' => $cols, 'rows' => $rows], JSON_UNESCAPED_UNICODE));
        session()->set('import_tokens', array_slice(array_merge(session('import_tokens') ?? [], [$tok]), -5));
        // ลบไฟล์ชั่วคราวที่เก่ากว่า 1 วัน
        foreach (glob(WRITEPATH . 'uploads/import_*.json') ?: [] as $old) {
            if (filemtime($old) < time() - 86400) {
                @unlink($old);
            }
        }

        return redirect()->to(site_url('import') . '?t=' . $tok);
    }

    private function guessMapping(array $cols): array
    {
        $map  = [];
        $norm = static fn ($s) => mb_strtolower(preg_replace('/[\s_\-\(\)\.]+/u', '', (string) $s));
        foreach (self::IMPORT_FIELDS as $k => [$label, $keys]) {
            $map[$k] = '';
            foreach ($cols as $i => $c) {
                $nc = $norm($c);
                if ($nc === $norm($k) || $nc === $norm($label)) {
                    $map[$k] = (string) $i;
                    continue 2;
                }
            }
            foreach ($cols as $i => $c) {
                foreach ($keys as $kw) {
                    if (str_contains($norm($c), $norm($kw)) && ! in_array((string) $i, $map, true)) {
                        $map[$k] = (string) $i;
                        continue 3;
                    }
                }
            }
        }

        return $map;
    }

    /** แปลงค่าที่พิมพ์มาให้ตรงกับตัวเลือกมาตรฐาน (ตรงทุกตัว → ขึ้นต้นด้วย → มีคำนี้อยู่) */
    private static function matchOption(array $opts, string $v): ?string
    {
        if ($v === '') {
            return null;
        }
        foreach ($opts as $o) {
            if ($o === $v) {
                return $o;
            }
        }
        $short = static fn ($s) => trim(preg_replace('/\s*\(.*$/u', '', $s));
        foreach ($opts as $o) {
            if ($short($o) === $short($v) || str_starts_with($o, $v)) {
                return $o;
            }
        }
        foreach ($opts as $o) {
            if (mb_strlen($v) >= 3 && str_contains($o, $v)) {
                return $o;
            }
        }

        return null;
    }

    /** แปลงแถว CSV → ข้อมูลฟอร์ม + ข้อผิดพลาด */
    private function rowToInput(array $row, array $map, array $subs): array
    {
        $opt = FormOptions::all();
        $get = static fn (string $k) => isset($map[$k]) && $map[$k] !== '' ? (string) ($row[(int) $map[$k]] ?? '') : '';
        $in  = ['_source' => 'import'];
        $err = [];

        $sv = $get('subvillage');
        foreach ($subs as $s) {
            if ($sv !== '' && ((string) $s['id'] === $sv || $s['subvillage_name_th'] === $sv || str_contains($s['subvillage_name_th'], $sv) || str_contains($sv, $s['subvillage_name_th']))) {
                $in['subvillage_id'] = $s['id'];
                break;
            }
        }
        $in['house_no']   = $get('house_no');
        $in['first_name'] = $get('first_name');
        $in['last_name']  = $get('last_name');
        $g = $get('gender');
        $in['gender'] = in_array(mb_strtolower($g), ['ชาย', 'ช', 'm', 'male'], true) ? 'ชาย' : (in_array(mb_strtolower($g), ['หญิง', 'ญ', 'f', 'female'], true) ? 'หญิง' : '');
        $in['age'] = preg_match('/^\d{1,3}$/', $get('age')) ? (int) $get('age') : '';
        $in['monthly_income_thb'] = (int) preg_replace('/[^\d]/', '', $get('monthly_income_thb'));
        $in['household_size']     = max(1, (int) $get('household_size') ?: 1);
        foreach (['prefix', 'legal_card_type', 'ethnicity', 'education_level', 'occupation', 'health_right', 'chronic_disease', 'vulnerability_group', 'electricity_source', 'water_source', 'road_access', 'telecom_signal'] as $k) {
            $raw = $get($k);
            $m   = self::matchOption($opt[$k], $raw);
            if ($raw !== '' && $m === null) {
                $err[$k] = '“' . $raw . '” ไม่อยู่ในรายการมาตรฐาน';
            }
            $in[$k] = $m ?? '';
        }
        $need = self::matchOption(array_keys($opt['primary_urgent_need']), $get('primary_urgent_need'));
        $in['primary_urgent_need'] = $need ?? '';
        $c = $get('consent_status');
        $in['consent_status'] = $c === '' ? 'pending' : (preg_match('/ไม่|ปฏิเสธ|refus|no/ui', $c) ? 'refused' : 'given');

        [$v] = ResidentService::validate($in);
        $err += $v;
        if (isset($err['subvillage_id']) && $sv !== '') {
            $err['subvillage_id'] = 'ไม่พบกลุ่มบ้าน “' . $sv . '”';
        }
        if ($in['gender'] === '' && $g !== '') {
            $err['gender'] = 'เพศ “' . $g . '” ไม่ถูกต้อง';
        }

        return [$in, $err];
    }

    public function importPreview()
    {
        $tok  = (string) $this->request->getPost('token');
        $file = $this->importFile($tok);
        if (! $file) {
            return redirect()->to(site_url('import'))->with('error', 'ไฟล์หมดอายุ กรุณาอัปโหลดใหม่');
        }
        $map  = array_map('strval', (array) $this->request->getPost('map'));
        $subs = Analytics::forCurrentUser()->subvillages();
        $out  = [];
        $seen = [];
        foreach ($file['rows'] as $i => $row) {
            [$in, $err] = $this->rowToInput($row, $map, $subs);
            $dups = $err ? [] : ResidentService::findDuplicates($in);
            $key  = \App\Libraries\ThaiName::key($in['first_name']) . '|' . \App\Libraries\ThaiName::key($in['last_name']) . '|' . ($in['subvillage_id'] ?? '');
            $inFile = isset($seen[$key]) ? $seen[$key] + 2 : null;
            $seen[$key] ??= $i;
            $out[] = ['line' => $i + 2, 'name' => trim(($in['prefix'] ?? '') . $in['first_name'] . ' ' . $in['last_name']), 'age' => $in['age'], 'err' => $err, 'dups' => $dups, 'in_file' => $inFile];
        }
        session()->set('import_map_' . $tok, $map);

        return view('monitoring/import', [
            'fields' => self::IMPORT_FIELDS, 'file' => $file, 'token' => $tok, 'mapping' => $map, 'preview' => $out,
            'nav' => 'import', 'title' => 'ตรวจสอบก่อนนำเข้า',
        ]);
    }

    public function importConfirm()
    {
        $tok  = (string) $this->request->getPost('token');
        $file = $this->importFile($tok);
        $map  = session('import_map_' . $tok);
        if (! $file || ! $map) {
            return redirect()->to(site_url('import'))->with('error', 'ไฟล์หมดอายุ กรุณาอัปโหลดใหม่');
        }
        $withDup = $this->request->getPost('include_dups') === '1';
        $subs    = Analytics::forCurrentUser()->subvillages();
        $ok = $skip = 0;
        $codes = [];
        $seen  = [];
        foreach ($file['rows'] as $row) {
            [$in, $err] = $this->rowToInput($row, $map, $subs);
            $key = \App\Libraries\ThaiName::key($in['first_name']) . '|' . \App\Libraries\ThaiName::key($in['last_name']) . '|' . ($in['subvillage_id'] ?? '');
            if ($err || (isset($seen[$key]) && ! $withDup)) {
                $skip++;
                continue;
            }
            $seen[$key] = true;
            $in['confirm_duplicate'] = $withDup ? '1' : '';
            $r = ResidentService::create($in, ResidentService::STATUS_PENDING);
            if ($r['ok']) {
                $ok++;
                $codes[] = $r['code'];
            } else {
                $skip++;
            }
        }
        @unlink($this->importPath($tok));
        session()->remove('import_map_' . $tok);
        Pdpa::audit('IMPORT_CSV', $file['name'] . ' · นำเข้า ' . $ok . ' · ข้าม ' . $skip);

        return redirect()->to(site_url('residents') . '?status=pending')->with('success', "นำเข้า {$ok} รายการ (สถานะรอตรวจสอบ) · ข้าม {$skip} รายการ" . ($codes ? ' · รหัส ' . $codes[0] . '–' . end($codes) : ''));
    }

    public function importTemplate()
    {
        $opt  = FormOptions::all();
        $head = array_map(static fn ($f) => $f[0], self::IMPORT_FIELDS);
        $ex   = ['บ้านจะแก', '88/ม.6', 'นาง', 'ตัวอย่าง', 'ทดสอบ', 'หญิง', '42', $opt['legal_card_type'][0], $opt['ethnicity'][0], $opt['education_level'][3], $opt['occupation'][4], '2500', '5',
            $opt['health_right'][0], $opt['chronic_disease'][0], $opt['vulnerability_group'][0], $opt['electricity_source'][0], $opt['water_source'][1], $opt['road_access'][0], $opt['telecom_signal'][1], array_key_first($opt['primary_urgent_need']), 'ยินยอม'];
        $csv = "\xEF\xBB\xBF" . $this->csvLine($head) . $this->csvLine($ex);
        // แผ่นค่าที่อนุญาต
        $csv .= "\n" . $this->csvLine(['--- ค่าที่ใช้ได้ (ลบส่วนนี้ก่อนนำเข้า) ---']);
        foreach (['legal_card_type', 'occupation', 'health_right', 'electricity_source', 'water_source', 'road_access', 'telecom_signal', 'vulnerability_group', 'chronic_disease', 'ethnicity', 'education_level', 'prefix'] as $k) {
            $csv .= $this->csvLine(array_merge([self::IMPORT_FIELDS[$k][0] ?? $k], $opt[$k]));
        }
        $csv .= $this->csvLine(array_merge(['ความต้องการเร่งด่วน'], array_keys($opt['primary_urgent_need'])));
        $csv .= $this->csvLine(array_merge(['กลุ่มบ้าน'], array_column(Analytics::forCurrentUser()->subvillages(), 'subvillage_name_th')));

        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')->setHeader('Content-Disposition', 'attachment; filename="import-template.csv"')->setBody($csv);
    }

    private function csvLine(array $a): string
    {
        return implode(',', array_map(static fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $a)) . "\r\n";
    }

    // ================================================================ ความยินยอม PDPA (API จากโปรไฟล์ 360°)
    public function consent(string $code)
    {
        $row = Analytics::forCurrentUser()->residents()->select('r.id, r.consent_status')->where('r.sample_code', $code)->get()->getRowArray();
        $in  = $this->input();
        $st  = (string) ($in['status'] ?? '');
        if (! $row || ! isset(Monitoring::CONSENT[$st])) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'ข้อมูลไม่ถูกต้อง']);
        }
        $method = (string) ($in['method'] ?? '');
        $upd = [
            'consent_status' => $st, 'consent_by' => session('user')['id'],
            'consent_date'   => $st === 'pending' ? null : date('Y-m-d'),
            'consent_method' => $st === 'given' ? (in_array($method, Monitoring::CONSENT_METHODS, true) ? $method : Monitoring::CONSENT_METHODS[0]) : null,
        ];
        db_connect()->table('sample_residents')->where('id', $row['id'])->update($upd);
        Monitoring::logChanges((int) $row['id'], ['consent_status' => $row['consent_status']], ['consent_status' => $st]);
        Pdpa::audit('CONSENT_' . strtoupper($st), $code);

        return $this->response->setJSON(['ok' => true, 'consent' => $upd + ['label' => Monitoring::CONSENT[$st]]]);
    }

    // ================================================================ รายงานประจำเดือน (A4 พิมพ์ได้)
    public static function monthlyData(?string $ym = null): array
    {
        $ym    = $ym && preg_match('/^\d{4}-\d{2}$/', $ym) ? $ym : date('Y-m', strtotime('first day of last month'));
        $from  = $ym . '-01';
        $to    = date('Y-m-t', strtotime($from));
        $db    = db_connect();
        $an    = new Analytics();
        $s     = $an->summary();
        $assist = Assistance::summary($an->residents()->select('r.id, r.alert_tier')->get()->getResultArray());
        $q = static fn (string $sql, array $p = []) => $db->query($sql, $p)->getRowArray();

        return [
            'ym' => $ym, 'from' => $from, 'to' => $to, 's' => $s, 'assist' => $assist,
            'trend' => Monitoring::trend(), 'trans' => Monitoring::transitions(), 'card' => Monitoring::scorecard(), 'targets' => Monitoring::targets(),
            'alerts' => AlertRules::evaluate(), 'dq' => (new DataQuality())->run(false),
            'month' => [
                'created'  => (int) $q('SELECT COUNT(*) n FROM sample_residents WHERE created_at BETWEEN ? AND ?', [$from, $to . ' 23:59:59'])['n'],
                'edited'   => (int) $q('SELECT COUNT(DISTINCT resident_id) n FROM resident_changes WHERE changed_at BETWEEN ? AND ?', [$from, $to . ' 23:59:59'])['n'],
                'surveyed' => (int) $q('SELECT COUNT(*) n FROM sample_residents WHERE last_surveyed_at BETWEEN ? AND ?', [$from, $to . ' 23:59:59'])['n'],
                'actions'  => (int) $q('SELECT COUNT(*) n FROM assistance_actions WHERE action_date BETWEEN ? AND ?', [$from, $to])['n'],
                'closed'   => (int) $q("SELECT COUNT(DISTINCT resident_id) n FROM assistance_actions WHERE status = 'ช่วยเหลือแล้ว' AND action_date BETWEEN ? AND ?", [$from, $to])['n'],
                'new_red'  => (int) $q("SELECT COUNT(DISTINCT resident_id) n FROM resident_score_history WHERE tier = 'red' AND source <> 'seed' AND recorded_at BETWEEN ? AND ?", [$from, $to . ' 23:59:59'])['n'],
                'tasks_done' => (int) $q("SELECT COUNT(*) n FROM field_assignments WHERE status = 'done' AND done_at BETWEEN ? AND ?", [$from, $to . ' 23:59:59'])['n'],
                'events'   => array_column($db->query('SELECT event_type t, COUNT(*) n FROM population_events WHERE event_date BETWEEN ? AND ? GROUP BY event_type', [$from, $to])->getResultArray(), 'n', 't'),
            ],
        ];
    }

    public function monthly()
    {
        return view('monitoring/monthly', self::monthlyData((string) $this->request->getGet('m')));
    }

    /**
     * รายงานประจำเดือนเป็นไฟล์ PDF (สร้างฝั่งเซิร์ฟเวอร์ ใช้ทั้งดาวน์โหลดและแนบอีเมล)
     *
     * @return array{0:string, 1:string} [ไบต์ PDF, ชื่อไฟล์]
     */
    public static function monthlyPdf(?string $ym = null): array
    {
        helper(['ui', 'url', 'text']);
        $d = self::monthlyData($ym);

        $th = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        [$y, $m] = array_map('intval', explode('-', $d['ym']));
        $title = 'รายงานสถานการณ์ประจำเดือน' . $th[$m] . ' ' . ($y + 543);

        return [\App\Libraries\Pdf::render(view('monitoring/monthly_pdf', $d), $title, $title . ' · ' . brand('site_short')),
            'sbpac_monthly_' . $d['ym'] . '.pdf'];
    }

    public function monthlyPdfDownload()
    {
        [$pdf, $name] = self::monthlyPdf((string) $this->request->getGet('m'));
        Pdpa::audit('EXPORT_PDF_MONTHLY', substr($name, 14, 7)); // YYYY-MM

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($this->request->getGet('inline') === '1' ? 'inline' : 'attachment') . '; filename="' . $name . '"')
            ->setBody($pdf);
    }

    // ================================================================ ตั้งค่า: กฎเตือนภัย
    public function alerts()
    {
        $rules = AlertRules::all();
        foreach ($rules as &$r) {
            $r['count'] = count(AlertRules::match($r['cond']));
        }

        return view('settings/alerts', ['rules' => $rules, 'tab' => 'alerts', 'nav' => 'settings', 'title' => 'กฎเตือนภัย']);
    }

    public function saveAlert()
    {
        $in    = $this->request->getPost();
        $conds = AlertRules::clean(json_decode((string) ($in['conditions'] ?? '[]'), true) ?: []);
        $name  = mb_substr(trim((string) ($in['name'] ?? '')), 0, 120);
        if ($name === '' || ! $conds) {
            return redirect()->back()->with('error', 'กรุณาตั้งชื่อกฎและเลือกเงื่อนไขอย่างน้อย 1 ข้อ');
        }
        $row = [
            'name' => $name, 'conditions' => json_encode($conds, JSON_UNESCAPED_UNICODE),
            'severity' => isset(AlertRules::SEVERITY[$in['severity'] ?? '']) ? $in['severity'] : 'medium',
            'enabled' => ! empty($in['enabled']) ? 1 : 0, 'notify' => ! empty($in['notify']) ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        if ($id = (int) ($in['id'] ?? 0)) {
            $db->table('alert_rules')->where('id', $id)->update($row);
        } else {
            $db->table('alert_rules')->insert($row + ['created_by' => session('user')['id']]);
        }
        Pdpa::audit('SAVE_ALERT_RULE', $name);

        return redirect()->to(site_url('settings/alerts'))->with('success', 'บันทึกกฎ “' . $name . '” แล้ว');
    }

    public function deleteAlert(int $id)
    {
        db_connect()->table('alert_rules')->where('id', $id)->delete();
        Pdpa::audit('DELETE_ALERT_RULE', '#' . $id);

        return redirect()->to(site_url('settings/alerts'))->with('success', 'ลบกฎแล้ว');
    }

    // ================================================================ ตั้งค่า: ค่าเป้าหมาย + รอบสำรวจ
    public function targets()
    {
        return view('settings/targets', ['targets' => Monitoring::targets(), 'rounds' => Monitoring::rounds(), 'card' => Monitoring::scorecard(), 'tab' => 'targets', 'nav' => 'settings', 'title' => 'ค่าเป้าหมายและรอบสำรวจ']);
    }

    public function saveTargets()
    {
        $db = db_connect();
        foreach ((array) $this->request->getPost('t') as $k => $v) {
            if (! isset(Monitoring::targets()[$k])) {
                continue;
            }
            $num = static fn ($x) => $x === '' || $x === null ? null : max(0, min(100, (float) $x));
            $db->table('indicator_targets')->where('ind_key', $k)->update([
                'target' => $num($v['target'] ?? null), 'benchmark' => $num($v['benchmark'] ?? null),
                'bench_label' => mb_substr(trim((string) ($v['bench_label'] ?? '')), 0, 120) ?: null, 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        Pdpa::audit('SAVE_TARGETS', 'indicator_targets');

        return redirect()->to(site_url('settings/targets'))->with('success', 'บันทึกค่าเป้าหมายแล้ว');
    }

    public function startRound()
    {
        $code  = trim((string) $this->request->getPost('code'));
        $title = mb_substr(trim((string) $this->request->getPost('title')), 0, 120);
        $start = (string) $this->request->getPost('start_date');
        if (! preg_match('/^\d{4}\/\d{1,2}$/', $code) || $title === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            return redirect()->back()->with('error', 'กรุณากรอกรหัสรอบ (เช่น 2570/1) ชื่อรอบ และวันเริ่ม');
        }
        if (db_connect()->table('survey_rounds')->where('code', $code)->countAllResults()) {
            return redirect()->back()->with('error', 'มีรอบ ' . $code . ' อยู่แล้ว');
        }
        Monitoring::startRound($code, $title, $start);
        Pdpa::audit('START_ROUND', $code);

        return redirect()->to(site_url('settings/targets'))->with('success', 'เริ่มรอบสำรวจ ' . $code . ' แล้ว — คะแนนที่บันทึกต่อจากนี้จะนับเป็นรอบใหม่');
    }
}

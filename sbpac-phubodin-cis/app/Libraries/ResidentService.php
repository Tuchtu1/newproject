<?php

namespace App\Libraries;

use App\Models\SampleResidentModel;
use App\Libraries\Education;
use CodeIgniter\Database\BaseBuilder;

/**
 * ตรรกะกลางของข้อมูลประชากร: กรองข้อมูล แปลงเป็น JSON ตามสิทธิ์ PDPA และสร้างระเบียนใหม่
 */
class ResidentService
{
    public const STATUS_APPROVED = 'อนุมัติขึ้นแดชบอร์ดแล้ว (Approved)';
    public const STATUS_PENDING  = 'รอตรวจสอบโดยนายอำเภอ/ศอ.บต. (Pending Review)';
    public const STATUS_SYNCED   = 'ซิงก์จากโหมดออฟไลน์สำเร็จ (Synced Offline)';

    public static function applyFilters(BaseBuilder $b, array $f): BaseBuilder
    {
        if (! empty($f['q'])) {
            $q = trim($f['q']);
            $b->groupStart()->like('r.sample_code', $q)->orLike('r.first_name', $q)->orLike('r.last_name', $q)->orLike('r.house_no', $q)->groupEnd();
        }
        if (! empty($f['moo'])) {
            $b->where('v.moo_no', (int) $f['moo']);
        }
        if (! empty($f['subvillage'])) {
            $b->where('r.subvillage_id', (int) $f['subvillage']);
        }
        if (! empty($f['tier'])) {
            $map = ['red' => 'แดง', 'yellow' => 'เหลือง', 'green' => 'เขียว'];
            if (isset($map[$f['tier']])) {
                $b->like('r.alert_tier', $map[$f['tier']], 'after');
            }
        }
        if (! empty($f['status'])) {
            $b->like('r.workflow_status', ['approved' => 'Approved', 'pending' => 'Pending', 'synced' => 'Synced'][$f['status']] ?? '---');
        }
        if (! empty($f['nationality'])) {
            $b->where('r.nationality', $f['nationality'] === 'thai' ? 'ไทย' : 'ไม่ใช่สัญชาติไทย');
        }
        if (! empty($f['need'])) {
            $b->like('r.primary_urgent_need', $f['need'], 'after');
        }

        return $b;
    }

    /** แปลงระเบียนเป็นข้อมูลส่งออก (ไม่เคยส่ง encrypted_cid ออกไป) */
    public static function present(array $r, bool $full = false): array
    {
        $out = [
            'id'          => (int) $r['id'],
            'code'        => $r['sample_code'],
            'moo'         => (int) $r['moo_no'],
            'subvillage_id' => (int) $r['subvillage_id'],
            'subvillage'  => $r['subvillage_name_th'],
            'house_no'    => $r['house_no'],
            'cid'         => Pdpa::displayCid($r['masked_cid']),
            'name'        => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'],
            'gender'      => $r['gender'],
            'age'         => (int) $r['age'],
            'nationality' => $r['nationality'],
            'occupation'  => $r['occupation'],
            'income'      => (float) $r['monthly_income_thb'],
            'score'       => (int) $r['vuln_score'],
            'tier'        => VulnerabilityScorer::tierKey($r['alert_tier']),
            'need'        => $r['primary_urgent_need'],
            'agency'      => $r['lead_agency'],
            'status'      => str_contains($r['workflow_status'], 'Pending') ? 'pending' : (str_contains($r['workflow_status'], 'Synced') ? 'synced' : 'approved'),
            'lat'         => (float) $r['latitude'],
            'lng'         => (float) $r['longitude'],
            'hh'          => isset($r['household_id']) ? (int) $r['household_id'] : null,
            'rel'         => $r['relation_to_head'] ?? null,
            'is_sample'   => (int) ($r['is_sample'] ?? 0),
            'legal'       => $r['legal_card_type'] ?? null,
            'vgroup'      => $r['vulnerability_group'] ?? null,
            'consent'     => $r['consent_status'] ?? null,
            'lack'        => implode(',', array_filter([
                str_contains((string) ($r['electricity_source'] ?? ''), 'ไม่มีไฟฟ้า') ? 'power' : null,
                str_contains((string) ($r['water_source'] ?? ''), 'ลำห้วย') ? 'water' : null,
                str_contains((string) ($r['road_access'] ?? ''), 'ทางเดินเท้า') ? 'road' : null,
                str_contains((string) ($r['health_right'] ?? ''), 'ไม่มีสิทธิ') ? 'health' : null,
                (int) ($r['age'] ?? 0) >= 18 && (int) ($r['jpt_income_pass'] ?? 1) === 0 ? 'income' : null,
                str_contains((string) ($r['telecom_signal'] ?? ''), 'ไม่มีสัญญาณ') ? 'signal' : null,
            ])),
        ];
        if ($full) {
            $skip = ['encrypted_cid', 'masked_cid', 'offline_uuid', 'created_by', 'consent_by'];
            foreach ($r as $k => $v) {
                if (! in_array($k, $skip, true)) {
                    $out['fields'][$k] = $v;
                }
            }
            $out['can_reveal'] = Pdpa::canReveal($r);
            $role = Pdpa::role();
            $out['can_edit']   = in_array($role, ['super_admin', 'registrar_analyst'], true) || ($role === 'field_officer' && (int) ($r['created_by'] ?? 0) === (int) (session('user')['id'] ?? -1));
            $out['breakdown']  = VulnerabilityScorer::evaluate($r)['breakdown'];
        }

        return $out;
    }

    public const RELATIONS = ['หัวหน้าครัวเรือน', 'คู่สมรส', 'บุตร', 'บิดา/มารดา', 'หลาน', 'ญาติ', 'ผู้อาศัย'];

    /** หา (หรือสร้าง) ครัวเรือนจากกลุ่มบ้าน + บ้านเลขที่ — บ้านเลขที่เดียวกัน = ครอบครัวเดียวกัน */
    public static function householdFor(array $row, float $lat, float $lng): int
    {
        $db = db_connect();
        $no = $row['house_no'];
        if (! str_starts_with($no, '-/')) {
            $id = $db->table('households')->select('id')->where(['subvillage_id' => $row['subvillage_id'], 'house_no' => $no])->get()->getRow('id');
            if ($id) {
                return (int) $id;
            }
        }
        $seq  = (int) $db->query("SELECT MAX(CAST(SUBSTRING(house_code, 4) AS UNSIGNED)) m FROM households")->getRow('m') + 1;
        $code = sprintf('HH-%04d', $seq);
        $db->table('households')->insert([
            'house_code' => $code, 'village_id' => $row['village_id'], 'subvillage_id' => $row['subvillage_id'],
            'house_no' => str_starts_with($no, '-/') ? $no . ' (' . $code . ')' : $no,
            'latitude' => round($lat, 5), 'longitude' => round($lng, 5),
        ]);

        return (int) $db->insertID();
    }

    /**
     * ตรวจสอบข้อมูลแบบฟอร์ม
     *
     * @return array{0: array<string,string>, 1: ?array} [errors, subvillage]
     */
    public static function validate(array $in): array
    {
        $opt    = FormOptions::all();
        $errors = [];
        foreach (['subvillage_id', 'prefix', 'first_name', 'gender', 'age', 'legal_card_type', 'occupation', 'health_right', 'electricity_source', 'water_source', 'primary_urgent_need'] as $k) {
            if (! isset($in[$k]) || trim((string) $in[$k]) === '') {
                $errors[$k] = 'กรุณากรอกข้อมูล';
            }
        }
        foreach (['legal_card_type', 'occupation', 'health_right', 'electricity_source', 'water_source', 'chronic_disease', 'vulnerability_group', 'road_access', 'telecom_signal', 'ethnicity', 'education_level', 'thai_literacy', 'foundation_project', 'prefix'] as $k) {
            if (! empty($in[$k]) && ! in_array($in[$k], $opt[$k], true)) {
                $errors[$k] = 'ค่าที่เลือกไม่อยู่ในรายการมาตรฐาน';
            }
        }
        if (! empty($in['primary_urgent_need']) && ! isset($opt['primary_urgent_need'][$in['primary_urgent_need']])) {
            $errors['primary_urgent_need'] = 'ค่าที่เลือกไม่อยู่ในรายการมาตรฐาน';
        }
        $age = (int) ($in['age'] ?? -1);
        if (! isset($errors['age']) && ($age < 0 || $age > 120)) {
            $errors['age'] = 'อายุต้องอยู่ระหว่าง 0–120 ปี';
        }
        $sub = db_connect()->table('subvillages s')->select('s.*, v.moo_no')->join('villages v', 'v.id = s.village_id')
            ->where('s.id', (int) ($in['subvillage_id'] ?? 0))->get()->getRowArray();
        if (! $sub) {
            $errors['subvillage_id'] = 'ไม่พบกลุ่มบ้าน';
        }
        $u = session()->get('user');
        if ($sub && $u && $u['assigned_moo'] !== null && (int) $u['assigned_moo'] !== (int) $sub['moo_no']) {
            $errors['subvillage_id'] = 'ท่านได้รับสิทธิ์บันทึกเฉพาะหมู่ที่ ' . $u['assigned_moo'];
        }

        return [$errors, $sub];
    }

    /** ฟิลด์ที่มาจากแบบฟอร์ม (ใช้ร่วมกันทั้งเพิ่มและแก้ไข) */
    private static function formFields(array $in, array $sub): array
    {
        $opt  = FormOptions::all();
        $pick = static fn (string $k, string $def) => (isset($in[$k]) && trim((string) $in[$k]) !== '') ? $in[$k] : $def;
        $age  = (int) $in['age'];
        $need = $in['primary_urgent_need'];

        return [
            'village_id'          => (int) $sub['village_id'],
            'subvillage_id'       => (int) $sub['id'],
            'house_no'            => trim((string) ($in['house_no'] ?? '')) ?: ('-/ม.' . $sub['moo_no']),
            'prefix'              => $in['prefix'],
            'first_name'          => trim($in['first_name']),
            'relation_to_head'    => in_array($in['relation_to_head'] ?? '', self::RELATIONS, true) ? $in['relation_to_head'] : 'หัวหน้าครัวเรือน',
            'last_name'           => trim((string) ($in['last_name'] ?? '')) ?: '(ไม่มีนามสกุล)',
            'gender'              => $in['gender'] === 'หญิง' ? 'หญิง' : 'ชาย',
            'age'                 => $age,
            'birth_year_be'       => (int) date('Y') + 543 - $age,
            'nationality'         => FormOptions::cidPrefix($in['legal_card_type']) === '1' ? 'ไทย' : 'ไม่ใช่สัญชาติไทย',
            'legal_card_type'     => $in['legal_card_type'],
            'ethnicity'           => $pick('ethnicity', $opt['ethnicity'][0]),
            'education_level'     => $pick('education_level', $opt['education_level'][0]),
            'thai_literacy'       => $pick('thai_literacy', $opt['thai_literacy'][0]),
            'occupation'          => $in['occupation'],
            'monthly_income_thb'  => max(0, (float) ($in['monthly_income_thb'] ?? 0)),
            'household_size'      => max(1, min(30, (int) ($in['household_size'] ?? 4))),
            'health_right'        => $in['health_right'],
            'chronic_disease'     => $pick('chronic_disease', 'ไม่มีโรคประจำตัว'),
            'vulnerability_group' => $pick('vulnerability_group', 'กลุ่มทั่วไป'),
            'electricity_source'  => $in['electricity_source'],
            'water_source'        => $in['water_source'],
            'road_access'         => $pick('road_access', $opt['road_access'][0]),
            'telecom_signal'      => $pick('telecom_signal', $opt['telecom_signal'][1]),
            'foundation_project'  => $pick('foundation_project', 'สำรวจเตรียมเข้าร่วมระยะถัดไป'),
            'primary_urgent_need' => $need,
            'lead_agency'         => $opt['primary_urgent_need'][$need],
        ] + self::educationFields($in, $age) + self::consentFields($in);
    }

    /** ความยินยอม PDPA (บันทึกเฉพาะเมื่อฟอร์มส่งมา) */
    private static function consentFields(array $in): array
    {
        if (! isset($in['consent_status']) || ! isset(Monitoring::CONSENT[$in['consent_status']])) {
            return [];
        }
        $st  = $in['consent_status'];
        $out = ['consent_status' => $st, 'consent_by' => session('user')['id'] ?? null];
        if ($st === 'given') {
            $d = (string) ($in['consent_date'] ?? '');
            $out['consent_date']   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $d <= date('Y-m-d') ? $d : date('Y-m-d');
            $out['consent_method'] = in_array($in['consent_method'] ?? '', Monitoring::CONSENT_METHODS, true) ? $in['consent_method'] : Monitoring::CONSENT_METHODS[0];
        } elseif ($st === 'pending') {
            $out['consent_date'] = $out['consent_method'] = null;
        } else {
            $out['consent_date'] = date('Y-m-d');
        }

        return $out;
    }

    /**
     * หาคนที่อาจซ้ำในหมู่บ้านเดียวกัน อายุต่างกันไม่เกิน 2 ปี โดยเทียบชื่อแบบออกเสียง (ThaiName)
     * จึงจับกรณีสะกดต่างกันได้ เช่น “หน่อเส่ง/น่อเสง” “ลาดี/ราดี” · เรียงจากคล้ายมากไปน้อย สูงสุด 5 ราย
     */
    public static function findDuplicates(array $in, ?int $excludeId = null): array
    {
        $first = trim((string) ($in['first_name'] ?? ''));
        $last  = trim((string) ($in['last_name'] ?? ''));
        if ($first === '') {
            return [];
        }
        $age = (int) ($in['age'] ?? 0);
        $sub = db_connect()->table('subvillages')->select('village_id')->where('id', (int) ($in['subvillage_id'] ?? 0))->get()->getRow('village_id');
        $b   = db_connect()->table('sample_residents r')->select('r.id, r.sample_code, r.prefix, r.first_name, r.last_name, r.age, r.house_no, v.moo_no')
            ->join('villages v', 'v.id = r.village_id')->where('r.resident_status', 'active')
            ->where('r.age >=', $age - 2)->where('r.age <=', $age + 2);
        if ($sub) {
            $b->where('r.village_id', (int) $sub);
        }
        if ($excludeId) {
            $b->where('r.id <>', $excludeId);
        }

        $out = [];
        foreach ($b->get()->getResultArray() as $r) {
            $m = ThaiName::compare($first, $last, $r['first_name'], $r['last_name']);
            // ชื่อแค่คล้าย (ไม่ใช่เสียงเดียวกัน) ต้องอายุใกล้กันกว่า เพื่อลดการเตือนเกินจำเป็น
            if (! $m || ($m['level'] === 'close' && abs((int) $r['age'] - $age) > 1)) {
                continue;
            }
            $out[] = ['code' => $r['sample_code'], 'name' => $r['prefix'] . $r['first_name'] . ' ' . $r['last_name'], 'age' => (int) $r['age'],
                'moo' => (int) $r['moo_no'], 'house' => $r['house_no'], 'match' => $m['level'], 'why' => $m['label'], 'score' => $m['score']];
        }
        usort($out, static fn ($a, $b) => [$b['score'], -abs($a['age'] - $age)] <=> [$a['score'], -abs($b['age'] - $age)]);

        return array_slice($out, 0, 5);
    }

    /** ข้อมูลการศึกษา (บันทึกเฉพาะเมื่อฟอร์มส่งมา เพื่อไม่ลบค่าเดิมจากการซิงก์ออฟไลน์) */
    private static function educationFields(array $in, int $age): array
    {
        if (! array_key_exists('school_status', $in)) {
            return $age < 3 ? ['school_status' => 'ยังไม่ถึงวัยเรียน'] : [];
        }
        $status = in_array($in['school_status'], Education::STATUSES, true) ? $in['school_status'] : null;
        if ($age < 3) {
            $status = 'ยังไม่ถึงวัยเรียน';
        }
        $sid  = (int) ($in['school_id'] ?? 0);
        $sid  = $sid && db_connect()->table('schools')->where('id', $sid)->countAllResults() ? $sid : null;
        $sup  = array_values(array_intersect((array) ($in['edu_support'] ?? []), Education::SUPPORTS));
        $mins = trim((string) ($in['travel_minutes'] ?? ''));

        return [
            'school_status'  => $status,
            'school_id'      => $status === 'กำลังเรียน' ? $sid : null,
            'grade_level'    => $status === 'กำลังเรียน' ? (mb_substr(trim((string) ($in['grade_level'] ?? '')), 0, 30) ?: null) : null,
            'travel_mode'    => $status === 'กำลังเรียน' && in_array($in['travel_mode'] ?? '', Education::MODES, true) ? $in['travel_mode'] : null,
            'travel_minutes' => $status === 'กำลังเรียน' && $mins !== '' ? max(0, min(600, (int) $mins)) : null,
            'dropout_reason' => in_array($status, Education::OUT, true) && in_array($in['dropout_reason'] ?? '', Education::REASONS, true) ? $in['dropout_reason'] : null,
            'edu_support'    => $status === 'กำลังเรียน' && $sup ? implode(',', $sup) : null,
        ];
    }

    private static function cidParts(array $in): array
    {
        $digit = FormOptions::cidPrefix($in['legal_card_type']);
        $cidIn = preg_replace('/\D/', '', (string) ($in['cid'] ?? ''));
        $tail  = strlen($cidIn) >= 4 ? substr($cidIn, -4) : sprintf('%04d', random_int(0, 9999));

        return [
            'masked_cid'    => sprintf('%s-7108-XXXXX-%s-%s', $digit, substr($tail, 0, 2), substr($tail, 2, 2)),
            'encrypted_cid' => strlen($cidIn) >= 13 ? Pdpa::encryptCid($cidIn) : null,
            'given'         => strlen($cidIn) >= 4,
        ];
    }

    /**
     * สร้างระเบียนใหม่จากแบบฟอร์ม/ข้อมูลออฟไลน์
     *
     * @return array{ok:bool, errors?:array, id?:int, code?:string, score?:int, tier?:string}
     */
    public static function create(array $in, string $status, ?string $offlineUuid = null): array
    {
        [$errors, $sub] = self::validate($in);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }
        if (! $offlineUuid && empty($in['confirm_duplicate']) && ($dups = self::findDuplicates($in))) {
            return ['ok' => false, 'duplicates' => $dups, 'errors' => ['first_name' => 'พบรายชื่อที่อาจซ้ำ ' . count($dups) . ' รายการ — ตรวจสอบแล้วติ๊ก “ยืนยันว่าเป็นคนละคน” เพื่อบันทึก']];
        }
        $model = new SampleResidentModel();
        if ($offlineUuid && ($dup = $model->where('offline_uuid', $offlineUuid)->first())) {
            return ['ok' => true, 'id' => (int) $dup['id'], 'code' => $dup['sample_code'], 'score' => (int) $dup['vuln_score'], 'tier' => $dup['alert_tier'], 'duplicate' => true];
        }
        $cid = self::cidParts($in);
        $lat = is_numeric($in['latitude'] ?? null) ? (float) $in['latitude'] : (float) $sub['base_lat'] + (random_int(-80, 80) / 10000);
        $lng = is_numeric($in['longitude'] ?? null) ? (float) $in['longitude'] : (float) $sub['base_lng'] + (random_int(-80, 80) / 10000);

        $row = self::formFields($in, $sub) + [
            'sample_code'     => $model->nextSampleCode(),
            'masked_cid'      => $cid['masked_cid'],
            'encrypted_cid'   => $cid['encrypted_cid'],
            'workflow_status' => $status,
            'latitude'        => round($lat, 5),
            'longitude'       => round($lng, 5),
            'offline_uuid'    => $offlineUuid,
            'created_by'      => session('user')['id'] ?? null,
        ];
        $row['household_id'] = self::householdFor($row, $lat, $lng);
        $id    = $model->insert($row);
        $saved = $model->find($id);
        Monitoring::recordScore((int) $id, (int) $saved['vuln_score'], $saved['alert_tier'], $offlineUuid ? 'offline' : ($in['_source'] ?? 'create'));
        Monitoring::markSurveyed((int) $id, (int) $saved['household_id']);
        self::notifyIfRed((int) $id);
        $dups = $offlineUuid ? self::findDuplicates($in, (int) $id) : [];

        return ['ok' => true, 'id' => (int) $id, 'code' => $saved['sample_code'], 'score' => (int) $saved['vuln_score'], 'tier' => $saved['alert_tier'], 'possible_duplicates' => $dups];
    }

    /** แจ้งเตือนผู้บริหารเมื่อมีกรณีวิกฤต (แดง) ใหม่ */
    private static function notifyIfRed(int $id, ?string $beforeTier = null): void
    {
        $r = db_connect()->table('sample_residents r')->select('r.*, v.moo_no, s.subvillage_name_th')->join('villages v', 'v.id = r.village_id')->join('subvillages s', 's.id = r.subvillage_id')->where('r.id', $id)->get()->getRowArray();
        if ($r && str_starts_with($r['alert_tier'], 'แดง') && ($beforeTier === null || ! str_starts_with($beforeTier, 'แดง'))) {
            Notifier::queueRedCase($r);
        }
    }

    /** แก้ไขระเบียน (คะแนนเปราะบางคำนวณใหม่อัตโนมัติใน Model) */
    public static function update(array $existing, array $in, ?string $status = null): array
    {
        [$errors, $sub] = self::validate($in);
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }
        // มีคนอื่นแก้ไขระเบียนนี้หลังจากเราเปิดฟอร์ม → ไม่บันทึกทับโดยไม่รู้ตัว
        $base = (string) ($in['base_updated_at'] ?? '');
        if ($base !== '' && $existing['updated_at'] && $base !== $existing['updated_at'] && empty($in['force_overwrite'])) {
            $since = db_connect()->query('SELECT c.field, c.new_value, c.changed_at, u.full_name FROM resident_changes c LEFT JOIN users u ON u.id = c.changed_by WHERE c.resident_id = ? AND c.changed_at > ? ORDER BY c.id DESC LIMIT 12', [$existing['id'], $base])->getResultArray();

            return ['ok' => false, 'conflict' => $since, 'updated_at' => $existing['updated_at'], 'errors' => ['_conflict' => 'ระเบียนนี้ถูกแก้ไขโดยผู้อื่นหลังจากที่ท่านเปิดฟอร์ม']];
        }
        $row = self::formFields($in, $sub);
        $cid = self::cidParts($in);
        if ($cid['given']) {
            $row['masked_cid']    = $cid['masked_cid'];
            $row['encrypted_cid'] = $cid['encrypted_cid'];
        } elseif ($existing['legal_card_type'] !== $in['legal_card_type']) {
            $row['masked_cid'] = FormOptions::cidPrefix($in['legal_card_type']) . substr($existing['masked_cid'], 1);
        }
        if (is_numeric($in['latitude'] ?? null) && is_numeric($in['longitude'] ?? null)) {
            $row['latitude']  = round((float) $in['latitude'], 5);
            $row['longitude'] = round((float) $in['longitude'], 5);
        } elseif ((int) $existing['subvillage_id'] !== (int) $sub['id']) {
            $row['latitude']  = round((float) $sub['base_lat'], 5);
            $row['longitude'] = round((float) $sub['base_lng'], 5);
        }
        if ($status) {
            $row['workflow_status'] = $status;
        }
        if (! $existing['household_id'] || (int) $existing['subvillage_id'] !== (int) $row['subvillage_id'] || $existing['house_no'] !== $row['house_no']) {
            $row['household_id'] = self::householdFor($row, (float) ($row['latitude'] ?? $existing['latitude']), (float) ($row['longitude'] ?? $existing['longitude']));
        }
        $model = new SampleResidentModel();
        $model->update($existing['id'], $row);
        $saved = $model->find($existing['id']);
        Monitoring::logChanges((int) $existing['id'], $existing, $saved);
        Monitoring::recordScore((int) $existing['id'], (int) $saved['vuln_score'], $saved['alert_tier'], 'update');
        Monitoring::markSurveyed((int) $existing['id'], (int) $saved['household_id']);
        self::notifyIfRed((int) $existing['id'], $existing['alert_tier']);

        return ['ok' => true, 'id' => (int) $saved['id'], 'code' => $saved['sample_code'], 'score' => (int) $saved['vuln_score'], 'tier' => $saved['alert_tier']];
    }
}

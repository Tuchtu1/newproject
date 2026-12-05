<?php

namespace App\Libraries;

/**
 * ตัวเชื่อมต่อระบบทะเบียนราษฎร (ส่วนกลาง)
 *
 * โหมด
 *  - off     : ปิด
 *  - sandbox : โหมดจำลองสำหรับสาธิต/ฝึกอบรม — ตอบกลับจากข้อมูลในระบบเอง (ไม่ได้ติดต่อหน่วยงานภายนอก)
 *  - api     : เรียก Gateway ของหน่วยงานที่ได้รับอนุญาตเชื่อมโยงข้อมูลทะเบียนราษฎร (เช่น ผ่านศูนย์บริการเชื่อมโยงข้อมูล
 *              กรมการปกครอง / Linkage Center) ตามสัญญาข้อมูล (JSON contract) ด้านล่าง
 *
 * JSON contract (POST {endpoint}/verify)
 *   request : {"pid": "13 หลัก", "first_name": "", "last_name": "", "birth_year_be": 2530, "request_id": "uuid"}
 *   headers : Authorization: Bearer {api_key}, X-Agency-Code: {agency}
 *   response: {"found": true, "status": "alive|deceased|moved_out|unknown", "card_type": "", "nationality": "",
 *              "house_registration": "", "address": "", "name_match": true, "message": ""}
 */
class CivilRegistry
{
    public const STATUS_LABEL = [
        'verified'    => 'ตรงกับทะเบียนราษฎร',
        'mismatch'    => 'ข้อมูลไม่ตรง (ต้องตรวจสอบ)',
        'deceased'    => 'ทะเบียนระบุเสียชีวิต',
        'moved_out'   => 'ทะเบียนระบุย้ายออก',
        'not_found'   => 'ไม่พบในทะเบียน',
        'error'       => 'เชื่อมต่อไม่สำเร็จ',
    ];

    public static function mode(): string
    {
        $m = Branding::get('registry_mode');

        return in_array($m, ['off', 'sandbox', 'api'], true) ? $m : 'sandbox';
    }

    /**
     * ตรวจสอบบุคคลหนึ่งราย และบันทึกผล
     *
     * @return array{status:string,label:string,mode:string,detail:array,message:string}
     */
    public static function check(array $r): array
    {
        $mode = self::mode();
        if ($mode === 'off') {
            throw new \RuntimeException('การเชื่อมต่อทะเบียนราษฎรถูกปิดอยู่ (ตั้งค่าระบบ → ทะเบียนราษฎร)');
        }
        $pid = preg_replace('/\D/', '', (string) Pdpa::decryptCid($r['encrypted_cid'] ?? null));
        try {
            $res = $mode === 'sandbox' ? self::sandbox($r, $pid) : self::callApi($r, $pid);
        } catch (\Throwable $e) {
            $res = ['found' => false, 'status' => 'unknown', 'message' => $e->getMessage(), 'error' => true];
        }
        $status = match (true) {
            ! empty($res['error'])                  => 'error',
            ! ($res['found'] ?? false)              => 'not_found',
            ($res['status'] ?? '') === 'deceased'   => 'deceased',
            ($res['status'] ?? '') === 'moved_out'  => 'moved_out',
            ($res['name_match'] ?? true) === false  => 'mismatch',
            default                                 => 'verified',
        };
        $db = db_connect();
        $db->table('registry_checks')->insert([
            'resident_id' => $r['id'], 'mode' => $mode, 'status' => $status,
            'result_json' => json_encode(array_diff_key($res, ['pid' => 1]), JSON_UNESCAPED_UNICODE), 'created_by' => session('user')['id'] ?? null,
        ]);
        if ($status !== 'error') {
            $db->table('sample_residents')->where('id', $r['id'])->update(['registry_status' => $status, 'registry_checked_at' => date('Y-m-d H:i:s')]);
        }

        return ['status' => $status, 'label' => self::STATUS_LABEL[$status], 'mode' => $mode, 'detail' => array_diff_key($res, ['error' => 1]), 'message' => (string) ($res['message'] ?? '')];
    }

    /** โหมดจำลอง: ผลลัพธ์คงที่ต่อบุคคล อ้างอิงข้อมูลในระบบ — ใช้สาธิตขั้นตอนการทำงาน ไม่ใช่ข้อมูลจริงจากหน่วยงานภายนอก */
    private static function sandbox(array $r, string $pid): array
    {
        usleep(120000); // จำลองเวลาเครือข่าย
        $h      = crc32($r['sample_code'] . $pid);
        $digit  = FormOptions::cidPrefix($r['legal_card_type']);
        $found  = $digit === '0' ? ($h % 100) < 35 : ($h % 100) < 97;
        $status = $found ? (($h >> 8) % 100 < 2 ? 'moved_out' : 'alive') : 'unknown';
        $book   = match ($digit) {
            '1'     => 'ทะเบียนบ้าน (ท.ร.14)',
            '6'     => 'ทะเบียนประวัติบุคคลบนพื้นที่สูง/ผู้ไม่มีสัญชาติไทย (ท.ร.13)',
            '7'     => 'ทะเบียนบ้านคนซึ่งไม่มีสัญชาติไทย (ท.ร.13) — บุตรคนต่างด้าวเกิดในไทย',
            default => 'ทะเบียนประวัติบุคคลที่ไม่มีสถานะทางทะเบียน (ท.ร.38 ก)',
        };

        return [
            'sandbox'            => true,
            'found'              => $found,
            'status'             => $status,
            'name_match'         => $found ? ($h >> 4) % 100 >= 4 : null,
            'card_type'          => $found ? $r['legal_card_type'] : null,
            'nationality'        => $found ? $r['nationality'] : null,
            'house_registration' => $found ? $book : null,
            'address'            => $found ? 'บ้านเลขที่ ' . $r['house_no'] . ' ต.ไล่โว่ อ.สังขละบุรี จ.กาญจนบุรี' : null,
            'message'            => $found ? 'โหมดจำลอง: พบข้อมูลใน' . $book : 'โหมดจำลอง: ไม่พบเลขประจำตัวนี้ — ควรนำเข้าสู่กระบวนการสำรวจและจัดทำทะเบียนประวัติ',
        ];
    }

    private static function callApi(array $r, string $pid): array
    {
        $url = rtrim(Branding::get('registry_endpoint'), '/');
        if (! preg_match('#^https://#i', $url)) {
            throw new \RuntimeException('ต้องกำหนด Endpoint แบบ HTTPS');
        }
        if (strlen($pid) < 13) {
            throw new \RuntimeException('ระเบียนนี้ยังไม่มีเลขประจำตัว 13 หลักที่เข้ารหัสไว้');
        }
        $res = \Config\Services::curlrequest(['timeout' => max(3, (int) Branding::get('registry_timeout')), 'http_errors' => false], null, null, false)
            ->post($url . '/verify', [
                'headers' => ['Authorization' => 'Bearer ' . Branding::secret('registry_api_key'), 'X-Agency-Code' => Branding::get('registry_agency'), 'Content-Type' => 'application/json'],
                'body'    => json_encode(['pid' => $pid, 'first_name' => $r['first_name'], 'last_name' => $r['last_name'], 'birth_year_be' => (int) $r['birth_year_be'], 'request_id' => bin2hex(random_bytes(8))], JSON_UNESCAPED_UNICODE),
            ]);
        $json = json_decode($res->getBody(), true);
        if ($res->getStatusCode() !== 200 || ! is_array($json)) {
            throw new \RuntimeException('Gateway ตอบกลับ HTTP ' . $res->getStatusCode());
        }

        return $json;
    }

    /** ทดสอบการเชื่อมต่อ (GET {endpoint}/health) */
    public static function test(): array
    {
        $mode = self::mode();
        if ($mode !== 'api') {
            return ['ok' => $mode === 'sandbox', 'message' => $mode === 'sandbox' ? 'โหมดจำลองพร้อมใช้งาน (ไม่มีการติดต่อระบบภายนอก)' : 'ปิดการเชื่อมต่ออยู่'];
        }
        try {
            $t   = microtime(true);
            $res = \Config\Services::curlrequest(['timeout' => max(3, (int) Branding::get('registry_timeout')), 'http_errors' => false], null, null, false)
                ->get(rtrim(Branding::get('registry_endpoint'), '/') . '/health', ['headers' => ['Authorization' => 'Bearer ' . Branding::secret('registry_api_key'), 'X-Agency-Code' => Branding::get('registry_agency')]]);
            $ms = round((microtime(true) - $t) * 1000);

            return ['ok' => $res->getStatusCode() === 200, 'message' => 'HTTP ' . $res->getStatusCode() . ' · ' . $ms . ' ms'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public static function stats(?int $moo): array
    {
        $w   = $moo ? ' AND v.moo_no = ' . (int) $moo : '';
        $row = db_connect()->query("SELECT COUNT(*) total, SUM(r.registry_status IS NOT NULL) checked,
                SUM(r.registry_status = 'verified') verified, SUM(r.registry_status = 'mismatch') mismatch,
                SUM(r.registry_status = 'not_found') not_found, SUM(r.registry_status IN ('deceased','moved_out')) changed
            FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$w}")->getRowArray();

        return array_map('intval', $row);
    }
}

<?php

namespace App\Libraries;

/**
 * สรุปข้อมูลด้วย Google Gemini (generateContent REST API)
 * ส่งเฉพาะ “สถิติรวม” — ไม่มีชื่อ เลขประจำตัว หรือข้อมูลระบุตัวบุคคล (PDPA)
 * ผลลัพธ์เก็บแคชใน ai_summaries เพื่อลดค่าใช้จ่าย
 */
class Gemini
{
    public const SCOPES = [
        'overview'   => 'ภาพรวมสถานการณ์พื้นที่',
        'population' => 'การเปลี่ยนแปลงประชากร',
        'assistance' => 'ความคืบหน้าการช่วยเหลือ',
        'households' => 'สภาพครัวเรือนและที่อยู่อาศัย',
        'education'  => 'การศึกษาและการเข้าถึงการศึกษา',
    ];

    public static function ready(): bool
    {
        return Branding::get('ai_enabled') === '1' && Branding::hasSecret('gemini_api_key');
    }

    private static function baseUrl(): string
    {
        return rtrim((string) (env('gemini.baseURL') ?: 'https://generativelanguage.googleapis.com/v1beta'), '/');
    }

    private static function http(int $timeout = 60)
    {
        return \Config\Services::curlrequest(['timeout' => $timeout, 'connect_timeout' => 10, 'http_errors' => false], null, null, false);
    }

    /** เรียก generateContent */
    public static function generate(string $prompt, ?string $model = null): string
    {
        $model = $model ?: Branding::get('gemini_model');
        if (! preg_match('/^[a-z0-9.\-]+$/i', $model)) {
            throw new \RuntimeException('ชื่อโมเดลไม่ถูกต้อง');
        }
        $res = self::http()->post(self::baseUrl() . '/models/' . $model . ':generateContent', [
            'headers' => ['x-goog-api-key' => Branding::secret('gemini_api_key'), 'Content-Type' => 'application/json'],
            'body'    => json_encode([
                'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 2048],
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $json = json_decode($res->getBody(), true);
        if ($res->getStatusCode() !== 200) {
            $msg = $json['error']['message'] ?? ('HTTP ' . $res->getStatusCode());
            throw new \RuntimeException('Gemini ตอบกลับข้อผิดพลาด: ' . mb_substr($msg, 0, 300));
        }
        $text = '';
        foreach ($json['candidates'][0]['content']['parts'] ?? [] as $p) {
            if (empty($p['thought'])) {
                $text .= $p['text'] ?? '';
            }
        }
        if (trim($text) === '') {
            throw new \RuntimeException('Gemini ไม่ได้ส่งข้อความกลับมา (' . ($json['candidates'][0]['finishReason'] ?? $json['promptFeedback']['blockReason'] ?? 'unknown') . ')');
        }

        return trim($text);
    }

    /** รายชื่อโมเดลที่ใช้ generateContent ได้ ตามสิทธิ์ของ API key */
    public static function listModels(): array
    {
        $res  = self::http(20)->get(self::baseUrl() . '/models?pageSize=200', ['headers' => ['x-goog-api-key' => Branding::secret('gemini_api_key')]]);
        $json = json_decode($res->getBody(), true);
        if ($res->getStatusCode() !== 200) {
            throw new \RuntimeException($json['error']['message'] ?? ('HTTP ' . $res->getStatusCode()));
        }
        $out = [];
        foreach ($json['models'] ?? [] as $m) {
            if (in_array('generateContent', $m['supportedGenerationMethods'] ?? [], true) && str_contains($m['name'], 'gemini')) {
                $out[] = ['id' => substr($m['name'], 7), 'name' => $m['displayName'] ?? $m['name']];
            }
        }
        usort($out, static fn ($a, $b) => strnatcmp($b['id'], $a['id']));

        return $out;
    }

    /** บทสรุปล่าสุดในแคช (ไม่เรียก API) */
    public static function cached(string $scope, ?int $moo): ?array
    {
        $b = db_connect()->table('ai_summaries')->where('scope', $scope)->orderBy('id', 'DESC')->limit(1);
        $moo === null ? $b->where('scope_moo IS NULL') : $b->where('scope_moo', $moo);
        $r = $b->get()->getRowArray();

        return $r ? ['content' => $r['content'], 'html' => self::toHtml($r['content']), 'model' => $r['model'], 'created_at' => $r['created_at'], 'cached' => true] : null;
    }

    /**
     * สรุปตามขอบเขต: ใช้แคชถ้ายังไม่หมดอายุ เว้นแต่ $force
     */
    public static function summary(string $scope, ?int $moo, bool $force = false): array
    {
        if (! isset(self::SCOPES[$scope])) {
            throw new \InvalidArgumentException('scope');
        }
        $c = self::cached($scope, $moo);
        if ($c && ! $force && strtotime($c['created_at']) > time() - max(1, (int) Branding::get('ai_cache_hours')) * 3600) {
            return $c;
        }
        if ($c && $force && strtotime($c['created_at']) > time() - 60) {
            return $c; // กันกดซ้ำถี่ ๆ
        }
        if (! self::ready()) {
            throw new \RuntimeException('ยังไม่ได้เปิดใช้ AI หรือยังไม่ได้ใส่ Gemini API Key (ตั้งค่าระบบ → AI)');
        }
        $text = self::generate(self::prompt($scope, $moo));
        db_connect()->table('ai_summaries')->insert([
            'scope' => $scope, 'scope_moo' => $moo, 'model' => Branding::get('gemini_model'), 'content' => $text, 'created_by' => session('user')['id'] ?? null,
        ]);

        return ['content' => $text, 'html' => self::toHtml($text), 'model' => Branding::get('gemini_model'), 'created_at' => date('Y-m-d H:i:s'), 'cached' => false];
    }

    // ================================================================ prompt (สถิติรวมเท่านั้น)
    public static function context(string $scope, ?int $moo): array
    {
        $an  = new Analytics($moo);
        $ctx = ['พื้นที่' => $moo ? 'หมู่ที่ ' . $moo . ' อ.สังขละบุรี จ.กาญจนบุรี' : '3 หมู่บ้าน (หมู่ 4, 5, 6) 8 กลุ่มบ้าน อ.สังขละบุรี จ.กาญจนบุรี (พื้นที่ป่ามรดกโลก ชายแดนเมียนมา ชุมชนกะเหรี่ยงเป็นหลัก)', 'ข้อมูล ณ วันที่' => date('Y-m-d')];
        if ($scope === 'overview' || $scope === 'assistance') {
            $s   = $an->summary();
            $ctx['ประชากรในระบบ'] = $s['sample'];
            $ctx['ครัวเรือน'] = $s['reg_households'];
            $ctx['ระดับความเปราะบาง (คน)'] = ['วิกฤต/แดง' => $s['tier']['red'], 'เฝ้าระวัง/เหลือง' => $s['tier']['yellow'], 'ปกติ/เขียว' => $s['tier']['green']];
            $ctx['คะแนนเปราะบางเฉลี่ย'] = $s['avg_score'];
            $ctx['แดงรายหมู่บ้าน'] = array_map(static fn ($t) => $t['red'] ?? 0, $s['tier_by_village']);
            $ctx['สถานะทางทะเบียน'] = $s['legal'];
            $ctx['ความต้องการเร่งด่วน (คน → หน่วยงานเจ้าภาพ)'] = array_map(static fn ($n) => preg_replace('/\s*\(.*$/u', '', $n['need']) . ': ' . $n['total'] . ' คน → ' . $n['agency'], $s['needs']);
            $ctx['กลุ่มเปราะบาง'] = array_slice($s['vuln_groups'], 0, 6, true);
            $ctx['ครัวเรือนไม่มีสัญญาณโทรศัพท์ (คน)'] = $s['no_signal'];
            $ctx['งบประมาณ'] = ['จัดสรร (ล้านบาท)' => round($s['budget']['allocated'] / 1e6, 2), 'เบิกจ่าย %' => $s['budget']['rate']];
            $ctx['ตัวชี้วัดนโยบาย'] = array_map(static fn ($k) => $k['kpi_title'] . ': ฐาน ' . $k['baseline_value'] . ' → ปัจจุบัน ' . $k['current_sample_value'] . ' / เป้า ' . $k['target_value'] . ' ' . $k['unit_name'], array_slice($s['kpis'], 0, 8));
            $as = Assistance::summary($an->residents()->select('r.id, r.alert_tier')->get()->getResultArray());
            $ctx['การช่วยเหลือกลุ่มวิกฤต'] = ['ทั้งหมด' => $as['red']['total'], 'ช่วยเหลือแล้ว' => $as['red']['done'], 'กำลังดำเนินการ' => $as['red']['progress'], 'วางแผน' => $as['red']['planned'], 'ยังไม่ได้รับ' => $as['red']['none']];
            if ($scope === 'assistance') {
                $ctx['ผลงานหน่วยงาน (ครั้ง/ปิดเคส)'] = array_map(static fn ($a) => $a['agency'] . ': ' . $a['n'] . '/' . $a['done'], db_connect()->query("SELECT agency, COUNT(*) n, SUM(status = 'ช่วยเหลือแล้ว') done FROM assistance_actions GROUP BY agency ORDER BY n DESC LIMIT 8")->getResultArray());
            }
        }
        if ($scope === 'overview' || $scope === 'population') {
            $p = (new Population($moo))->analyze();
            $ctx['ประชากรรายปี'] = array_map(static fn ($y) => ['ปี' => $y['year'] . ($y['partial'] ? ' (ยังไม่ครบปี)' : ''), 'เกิด' => $y['birth'], 'ตาย' => $y['death'], 'ย้ายเข้า' => $y['move_in'], 'ย้ายออก' => $y['move_out'], 'ประชากรสิ้นปี' => $y['pop_end'], 'อัตราเพิ่ม%' => $y['growth']], $p['series']);
            $ctx['โครงสร้างอายุ'] = $p['dep'];
            $ctx['ประมาณการ 5 ปี'] = $p['projection'];
            if ($scope === 'population') {
                $ctx['ผู้ย้ายออกตามอายุ'] = array_column($p['out_age'], 'n', 'b');
                $ctx['เหตุผลการย้ายออก'] = array_column($p['reasons']['move_out'], 'n', 'd');
                $ctx['สาเหตุการตาย'] = array_column($p['reasons']['death'], 'n', 'd');
                $ctx['รายหมู่บ้าน'] = array_map(static fn ($v) => ['หมู่' => $v['moo_no'], 'เกิด' => $v['birth'], 'ตาย' => $v['death'], 'เข้า' => $v['move_in'], 'ออก' => $v['move_out'], 'เปลี่ยนแปลง%' => $v['growth']], $p['by_village']);
            }
        }
        if ($scope === 'households' || $scope === 'overview') {
            $w = $moo ? ' AND v.moo_no = ' . (int) $moo : '';
            $ctx['สภาพบ้าน'] = array_column(db_connect()->query("SELECT h.house_condition c, COUNT(*) n FROM households h JOIN villages v ON v.id = h.village_id WHERE 1{$w} GROUP BY c")->getResultArray(), 'n', 'c');
            if ($scope === 'households') {
                $ctx['ประเภทบ้าน'] = array_column(db_connect()->query("SELECT h.house_type c, COUNT(*) n FROM households h JOIN villages v ON v.id = h.village_id WHERE 1{$w} GROUP BY c")->getResultArray(), 'n', 'c');
                $ctx['ไม่มีห้องส้วม (หลัง)'] = (int) db_connect()->query("SELECT COUNT(*) n FROM households h JOIN villages v ON v.id = h.village_id WHERE h.has_toilet = 0{$w}")->getRow('n');
                $ctx['ขนาดครัวเรือน (คน: จำนวนหลัง)'] = array_column(db_connect()->query("SELECT LEAST(n, 8) k, COUNT(*) c FROM (SELECT COUNT(*) n FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$w} GROUP BY r.household_id) x GROUP BY k")->getResultArray(), 'c', 'k');
                $ctx['ครัวเรือนรายได้ต่อคนต่ำกว่าเกณฑ์ จปฐ. 38,000 บาท/ปี'] = (int) db_connect()->query("SELECT COUNT(*) n FROM (SELECT SUM(r.monthly_income_thb) * 12 / COUNT(*) pc FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$w} GROUP BY r.household_id) x WHERE pc < 38000")->getRow('n');
                $ctx['ผู้สูงอายุอยู่ลำพัง (หลัง)'] = (int) db_connect()->query("SELECT COUNT(*) n FROM (SELECT COUNT(*) c, SUM(r.age >= 60) o FROM sample_residents r JOIN villages v ON v.id = r.village_id WHERE r.resident_status = 'active'{$w} GROUP BY r.household_id) x WHERE c = 1 AND o = 1")->getRow('n');
            }
        }

        if ($scope === 'education' || $scope === 'overview') {
            $ed = (new Education($moo))->analyze();
            $kk = $ed['kpi'];
            $ctx['การศึกษา (สรุป)'] = [
                'เด็ก 6–14 ปี อยู่ในระบบ %' => $kk['r_6_14'], 'เยาวชน 15–17 ปี อยู่ในระบบ %' => $kk['r_15_17'], 'ปฐมวัย 3–5 ปี เข้าศูนย์เด็กเล็ก %' => $kk['r_pre'],
                'เด็ก 6–17 ปี นอกระบบ (คน)' => $kk['oos'], 'ครัวเรือนที่มีเด็กนอกระบบ' => $kk['hh_oos'], 'ผู้อายุ 15+ อ่านเขียนไทยได้ %' => $kk['adult_lit'],
                'ครัวเรือนที่ไม่มีผู้ใหญ่อ่านเขียนไทยได้' => $kk['hh_nolit'], 'เวลาเดินทางไปเรียนเฉลี่ย (นาที)' => $kk['avg_travel'], 'ต้องพักหอพัก (คน)' => $kk['dorm'],
            ];
            if ($scope === 'education') {
                $ctx['รายหมู่บ้าน'] = array_map(static fn ($v) => ['หมู่' => $v['moo'], 'ปฐมวัย%' => $v['r_pre'], '6–14 ปี%' => $v['r_6_14'], '15–17 ปี%' => $v['r_15_17'], 'นอกระบบ' => $v['oos'], 'เดินทางเฉลี่ย(นาที)' => $v['avg_t'], 'ผู้ใหญ่อ่านเขียนได้%' => $v['r_lit']], $ed['villages']);
                $ctx['สาเหตุที่ไม่ได้เรียน (คน)'] = $ed['reasons'];
                $ctx['เวลาเดินทาง (คน)'] = $ed['travel'];
                $ctx['การเข้าเรียน 6–17 ปี ตามเพศ/สัญชาติ (%)'] = array_map(static fn ($g) => array_map(static fn ($x) => $x['rate'], $g), $ed['gap']);
                $ctx['การรู้หนังสือตามช่วงวัย (คน)'] = $ed['literacy'];
                $ctx['การศึกษาสูงสุดในครัวเรือน (หลัง)'] = $ed['hh_highest'];
                $ctx['สถานศึกษา'] = array_map(static fn ($x) => $x['school_type'] . ($x['in_area'] ? '' : ' (นอกพื้นที่)') . ': นักเรียนจากพื้นที่ ' . $x['n'] . ' คน, ครู ' . $x['teachers'] . ', หอพัก ' . ($x['has_dorm'] ? 'มี' : 'ไม่มี'), $ed['schools']);
            }
        }

        return $ctx;
    }

    public static function prompt(string $scope, ?int $moo): string
    {
        $data = json_encode(self::context($scope, $moo), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return "คุณคือนักวิเคราะห์นโยบายของศูนย์อำนวยการบริหารจังหวัดชายแดนภาคใต้ (ศอ.บต.) ร่วมกับมูลนิธิภูบดินทร์ในพระบรมราชูปถัมภ์\n"
            . 'จงเขียน “บทสรุปสำหรับผู้บริหาร” ภาษาไทย หัวข้อ: ' . self::SCOPES[$scope] . "\n\n"
            . "กติกา:\n- ใช้เฉพาะตัวเลขในข้อมูลด้านล่าง ห้ามแต่งตัวเลขหรือข้อเท็จจริงเพิ่ม ถ้าข้อมูลไม่พอให้บอกว่าไม่พอ\n"
            . "- กระชับ อ่านจบใน 1 นาที ใช้ Markdown: หัวข้อ ##, รายการ -, ตัวหนา **\n"
            . "- โครงสร้าง: ## สถานการณ์สำคัญ (3 ข้อ พร้อมตัวเลข) / ## ความเสี่ยงที่ต้องจับตา (2–3 ข้อ) / ## ข้อเสนอเชิงนโยบาย (3–5 ข้อ ระบุหน่วยงานเจ้าภาพ และลำดับความเร่งด่วน) / ## ตัวชี้วัดที่ควรติดตาม (2–3 ข้อ)\n"
            . "- น้ำเสียงทางราชการ สุภาพ เป็นกลาง\n\n"
            . "ข้อมูลสถิติรวม (ไม่มีข้อมูลระบุตัวบุคคล):\n```json\n{$data}\n```";
    }

    /** Markdown อย่างง่าย → HTML ที่ปลอดภัย (escape ก่อนเสมอ) */
    public static function toHtml(string $md): string
    {
        $out  = [];
        $list = null;
        $close = static function () use (&$out, &$list) {
            if ($list) {
                $out[] = "</{$list}>";
                $list  = null;
            }
        };
        foreach (preg_split('/\R/', $md) as $line) {
            $t = trim($line);
            $e = esc($t);
            $e = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $e);
            $e = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/u', '<i>$1</i>', $e);
            if ($t === '') {
                $close();
            } elseif (preg_match('/^(#{1,4})\s*(.+)$/u', $e, $m)) {
                $close();
                $out[] = '<h4 class="ai-h">' . $m[2] . '</h4>';
            } elseif (preg_match('/^[-*•]\s+(.+)$/u', $e, $m)) {
                if ($list !== 'ul') {
                    $close();
                    $out[] = '<ul class="ai-ul">';
                    $list  = 'ul';
                }
                $out[] = '<li>' . $m[1] . '</li>';
            } elseif (preg_match('/^\d+[.)]\s+(.+)$/u', $e, $m)) {
                if ($list !== 'ol') {
                    $close();
                    $out[] = '<ol class="ai-ol">';
                    $list  = 'ol';
                }
                $out[] = '<li>' . $m[1] . '</li>';
            } else {
                $close();
                $out[] = '<p>' . $e . '</p>';
            }
        }
        $close();

        return implode("\n", $out);
    }
}

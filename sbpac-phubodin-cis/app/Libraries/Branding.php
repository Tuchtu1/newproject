<?php

namespace App\Libraries;

/**
 * ค่าตั้งระบบที่ผู้ดูแลแก้ไขได้เอง: ชื่อเว็บ โลโก้ และพระฉายาลักษณ์
 */
class Branding
{
    public const DEFAULTS = [
        'site_name'        => 'ระบบสารสนเทศพื้นที่พิเศษ สังขละบุรี',
        'site_short'       => 'ศอ.บต. × มูลนิธิภูบดินทร์ฯ',
        'site_subtitle'    => 'ระบบสารสนเทศเพื่อการบริหารและบูรณาการการพัฒนาพื้นที่พิเศษ',
        'org_line'         => 'ศอ.บต. × โครงการมูลนิธิภูบดินทร์ ในพระบรมราชูปถัมภ์ อ.สังขละบุรี จ.กาญจนบุรี',
        'motto'            => 'คนอยู่กับป่าอย่างสมดุลและยั่งยืน',
        'logo_path'        => '',
        'royal_photo_path' => '',
        'royal_caption'    => 'สมเด็จพระเจ้าลูกเธอ เจ้าฟ้าพัชรกิติยาภา นเรนทิราเทพยวดี กรมหลวงราชสาริณีสิริพัชร มหาวัชรราชธิดา',
        'royal_subcaption' => 'องค์ประธานมูลนิธิภูบดินทร์ ในพระบรมราชูปถัมภ์',
        'royal_on_login'     => '1',
        'royal_on_dashboard' => '1',
        'royal_on_about'     => '1',
        'royal_on_briefing'  => '1',

        // ---- บริบทพื้นที่ (จากการสอบถามผู้ประสานงานในพื้นที่) ----
        'area_land'   => 'พื้นที่ป่าทุ่งใหญ่นเรศวร ใช้ประโยชน์ที่ดินได้ตามที่ได้รับอนุญาตเท่านั้น',
        'area_power'  => 'ไม่มีไฟฟ้าจากการไฟฟ้าส่วนภูมิภาค (กฟภ.) เข้าถึง ประชาชนใช้โซลาร์เซลล์เป็นแหล่งไฟฟ้าหลัก',
        'area_water'  => 'ใช้น้ำจากลำธาร ต่อท่อเข้ามาใช้งาน',
        'area_road'   => 'ถนนลูกรังเลนเดียว',
        'area_source' => 'จากการสอบถามผู้ประสานงานในพื้นที่ (ธ.ค. 2569) · บริบทต่างจากพื้นที่สำนักแต้ว',

        // ---- การเข้าถึงระบบ ----
        'site_open'           => '1',
        'site_closed_title'   => 'ปิดปรับปรุงระบบชั่วคราว',
        'site_closed_message' => 'ขออภัยในความไม่สะดวก ระบบอยู่ระหว่างปรับปรุงข้อมูล จะเปิดให้ใช้งานอีกครั้งโดยเร็ว',
        'site_closed_until'   => '',
        'site_closed_at'      => '',
        'site_closed_by'      => '',
        'login_show_demo'     => '1',

        // ---- อีเมลแจ้งเตือนผู้บริหาร ----
        'mail_enabled'       => '0',
        'smtp_host'          => '',
        'smtp_port'          => '587',
        'smtp_crypto'        => 'tls',
        'smtp_user'          => '',
        'smtp_pass'          => '',   // เข้ารหัส
        'mail_from'          => '',
        'mail_from_name'     => '',
        'mail_recipients'    => '',
        'mail_to_users'      => '1',
        'notify_new_red'     => '1',
        'notify_pending'     => '1',
        'notify_pending_min' => '10',
        'notify_pop_event'   => '0',
        'notify_daily'       => '0',
        'notify_weekly'      => '1',
        'notify_hour'        => '07',
        'notify_include_ai'  => '1',
        'notify_last_daily'  => '',
        'notify_last_weekly' => '',
        'notify_last_pending' => '',
        'notify_last_check'  => '',
        'notify_alert_rules' => '1',
        'notify_monthly'     => '1',
        'notify_last_rules'  => '',
        'notify_last_monthly' => '',

        // ---- AI (Google Gemini) ----
        'ai_enabled'         => '0',
        'gemini_api_key'     => '',   // เข้ารหัส
        'gemini_model'       => 'gemini-3.8-flash',
        'ai_cache_hours'     => '12',

        // ---- เชื่อมต่อทะเบียนราษฎร ----
        'registry_mode'      => 'sandbox',   // off | sandbox | api
        'registry_endpoint'  => '',
        'registry_agency'    => '',
        'registry_api_key'   => '',   // เข้ารหัส
        'registry_timeout'   => '15',

        // ---- รูปแบบหน้าตาระดับองค์กร (UiTheme) ----
        'ui_preset'          => 'civic',
        'ui_motion'          => 'lively',
        'ui_accent'          => '',
        'ui_colors'          => '[]',   // สีที่ผู้ดูแลเพิ่มเอง [{"n":"ชื่อ","c":"#rrggbb"}]
        'ui_lock'            => '0',

        // ---- เมนูหลัก (NavMenu) — JSON ----
        'nav_config'         => '',

        // ---- ส่วน/คอลัมน์/ช่องข้อมูลที่ผู้ดูแลซ่อน (DisplayPrefs) — JSON array ของคีย์ ----
        'display_hidden'     => '[]',
        // ---- ชุดการแสดงผลเฉพาะบทบาท {role: [keys]} (บทบาทที่ไม่มี = ใช้ display_hidden) ----
        'display_roles'      => '{}',
    ];

    /** ค่าลับ: เก็บแบบเข้ารหัส AES-256 และไม่ส่งกลับไปแสดงบนหน้าเว็บ */
    public const SECRETS = ['smtp_pass', 'gemini_api_key', 'registry_api_key'];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $rows = [];
            try {
                foreach (db_connect()->table('app_settings')->get()->getResultArray() as $r) {
                    $rows[$r['setting_key']] = $r['setting_value'];
                }
            } catch (\Throwable) {
                // ตารางยังไม่ถูกสร้าง — ใช้ค่าเริ่มต้น
            }
            self::$cache = array_merge(self::DEFAULTS, array_intersect_key($rows, self::DEFAULTS));
        }

        return self::$cache;
    }

    public static function siteOpen(): bool
    {
        try {
            return self::get('site_open') !== '0';
        } catch (\Throwable) {
            return true; // ฐานข้อมูลมีปัญหา: ไม่ปิดเว็บเอง
        }
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    /** บันทึกค่า · เก็บประวัติการแก้ไขทุกค่าที่เปลี่ยน (ChangeLog) · $restoredFrom = มาจากการคืนค่ารายการประวัติ */
    public static function save(array $values, ?int $restoredFrom = null): void
    {
        $db  = db_connect();
        $uid = session('user')['id'] ?? null;
        $cur = self::all();
        foreach ($values as $k => $v) {
            if (! array_key_exists($k, self::DEFAULTS)) {
                continue;
            }
            if ((string) ($cur[$k] ?? '') !== (string) $v) {
                $secret = in_array($k, self::SECRETS, true);
                ChangeLog::record('settings', $k, $secret ? '(ค่าลับ)' : (string) ($cur[$k] ?? ''), $secret ? '(ค่าลับ · เปลี่ยนแล้ว)' : (string) $v, ChangeLog::settingLabel($k), $restoredFrom);
            }
            $db->query('INSERT INTO app_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)', [$k, (string) $v, $uid]);
        }
        self::$cache = null;
    }

    /** อ่านค่าลับ (ถอดรหัส) */
    public static function secret(string $key): string
    {
        $v = self::get($key);
        if ($v === '') {
            return '';
        }
        $raw = base64_decode($v, true);

        return $raw === false ? '' : (string) Pdpa::decryptCid($raw);
    }

    /** บันทึกค่าลับ: ค่าว่าง = คงค่าเดิม, null = ลบ */
    public static function saveSecret(string $key, ?string $plain): void
    {
        if (! in_array($key, self::SECRETS, true) || $plain === '') {
            return;
        }
        self::save([$key => $plain === null ? '' : base64_encode(Pdpa::encryptCid($plain))]);
    }

    public static function hasSecret(string $key): bool
    {
        return self::get($key) !== '';
    }

    public static function logoUrl(): string
    {
        $p = self::get('logo_path');

        return $p !== '' && is_file(FCPATH . $p) ? base_url($p) . '?v=' . filemtime(FCPATH . $p) : base_url('assets/img/emblem.svg');
    }

    public static function royalPhotoUrl(): ?string
    {
        $p = self::get('royal_photo_path');

        return $p !== '' && is_file(FCPATH . $p) ? base_url($p) . '?v=' . filemtime(FCPATH . $p) : null;
    }

    /** แสดงกรอบพระฉายาลักษณ์ในตำแหน่งนี้หรือไม่ (ถ้ายังไม่อัปโหลด แสดงกรอบว่างให้ผู้ดูแลเท่านั้น) */
    public static function showRoyal(string $where): bool
    {
        if (self::get('royal_on_' . $where) !== '1') {
            return false;
        }

        return self::royalPhotoUrl() !== null || (session('user')['role'] ?? '') === 'super_admin';
    }
}

<?php

namespace App\Libraries;

/**
 * ประวัติการแก้ไข: ใครแก้อะไร เมื่อไร (ค่าก่อน → ค่าหลัง) และคืนค่าเดิมได้
 *  - settings   : ค่าตั้งค่าระบบ (app_settings) — บันทึกจาก Branding::save อัตโนมัติ
 *  - occupation : อาชีพรายบุคคล — บันทึกจาก Occupations::sync อัตโนมัติ
 * ค่าลับ (รหัสผ่าน/คีย์ API) เก็บเป็น “(ค่าลับ)” และคืนค่าไม่ได้ · ค่าที่ระบบเขียนเอง (เวลาส่งอีเมลล่าสุด) ไม่บันทึก
 */
class ChangeLog
{
    public const AREAS = ['settings' => 'ตั้งค่าระบบ', 'occupation' => 'อาชีพรายบุคคล'];

    /** ค่าที่ระบบเขียนเองเป็นประจำ ไม่ต้องเก็บประวัติ */
    private const SKIP_PREFIX = ['notify_last_'];

    /** ชื่อภาษาไทยของค่าตั้งค่า (ที่ไม่มีในรายการแสดงเป็นชื่อคีย์) */
    public const SETTING_LABELS = [
        'site_name' => 'ชื่อระบบ', 'site_short' => 'ชื่อย่อระบบ', 'site_subtitle' => 'คำบรรยายใต้ชื่อ', 'motto' => 'คำขวัญ', 'logo_path' => 'โลโก้',
        'royal_caption' => 'คำบรรยายพระฉายาลักษณ์', 'royal_subcaption' => 'คำบรรยายรอง (พระฉายาลักษณ์)', 'login_show_demo' => 'แสดงบัญชีทดลองที่หน้าเข้าสู่ระบบ',
        'site_open' => 'เปิด-ปิดระบบ', 'site_closed_title' => 'ข้อความเมื่อปิดระบบ', 'site_closed_until' => 'วันที่คาดว่าจะเปิดระบบ',
        'ui_preset' => 'ชุดดีไซน์', 'ui_motion' => 'ระดับอนิเมชัน', 'ui_accent' => 'สีหลักของหน่วยงาน', 'ui_colors' => 'สีที่เพิ่มเอง', 'ui_lock' => 'ล็อกรูปแบบหน้าตา',
        'nav_config' => 'เมนูหลัก', 'display_hidden' => 'การแสดงผล: ส่วนที่ซ่อน (ทุกบทบาท)', 'display_roles' => 'การแสดงผลตามบทบาท',
        'smtp_pass' => 'รหัสผ่านอีเมล (SMTP)', 'gemini_api_key' => 'คีย์ AI (Gemini)', 'registry_api_key' => 'คีย์ API ทะเบียนราษฎร',
        'registry_mode' => 'โหมดเชื่อมต่อทะเบียนราษฎร', 'registry_endpoint' => 'ที่อยู่ API ทะเบียนราษฎร',
    ];

    public static function record(string $area, string $ref, ?string $old, ?string $new, ?string $label = null, ?int $restoredFrom = null): void
    {
        if ($old === $new) {
            return;
        }
        foreach (self::SKIP_PREFIX as $p) {
            if ($area === 'settings' && str_starts_with($ref, $p)) {
                return;
            }
        }
        try {
            db_connect()->table('change_log')->insert([
                'user_id' => session('user')['id'] ?? null, 'area' => $area, 'ref' => mb_substr($ref, 0, 80),
                'label' => $label !== null ? mb_substr($label, 0, 190) : null, 'old_value' => $old, 'new_value' => $new,
                'restored_from' => $restoredFrom,
            ]);
        } catch (\Throwable $e) {
            // ยังไม่ได้สร้างตาราง (ยังไม่รัน 13_change_log.sql) — ไม่ให้การบันทึกหลักล้มเหลว
            log_message('warning', 'change_log: ' . $e->getMessage());
        }
    }

    public static function settingLabel(string $key): string
    {
        return self::SETTING_LABELS[$key] ?? $key;
    }

    public static function isSecret(string $key): bool
    {
        return in_array($key, Branding::SECRETS, true);
    }

    /** รายการล่าสุด พร้อมชื่อผู้แก้ */
    public static function list(array $f = [], int $limit = 50, int $offset = 0): array
    {
        $b = self::query($f);

        return $b->select('c.*, u.full_name, u.username')->orderBy('c.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }

    public static function count(array $f = []): int
    {
        return self::query($f)->countAllResults();
    }

    private static function query(array $f)
    {
        $b = db_connect()->table('change_log c')->join('users u', 'u.id = c.user_id', 'left');
        if (! empty($f['area']) && isset(self::AREAS[$f['area']])) {
            $b->where('c.area', $f['area']);
        }
        if (! empty($f['q'])) {
            $b->groupStart()->like('c.ref', $f['q'])->orLike('c.label', $f['q'])->orLike('u.full_name', $f['q'])->orLike('u.username', $f['q'])->groupEnd();
        }

        return $b;
    }

    public static function find(int $id): ?array
    {
        return db_connect()->table('change_log')->where('id', $id)->get()->getRowArray() ?: null;
    }

    /** คืนค่าก่อนแก้ของรายการนี้ (บันทึกเป็นการแก้ไขใหม่ที่อ้างถึงรายการเดิม) — คืน [สำเร็จ?, ข้อความ] */
    public static function restore(int $id): array
    {
        $c = self::find($id);
        if (! $c) {
            return [false, 'ไม่พบรายการ'];
        }
        if ($c['area'] === 'settings') {
            if (self::isSecret($c['ref']) || ! array_key_exists($c['ref'], Branding::DEFAULTS)) {
                return [false, 'ค่านี้คืนค่าไม่ได้'];
            }
            Branding::save([$c['ref'] => (string) $c['old_value']], $id);

            return [true, 'คืนค่า “' . self::settingLabel($c['ref']) . '” แล้ว'];
        }
        if ($c['area'] === 'occupation') {
            $rows = json_decode((string) $c['old_value'], true);
            if (! is_array($rows)) {
                return [false, 'ข้อมูลเดิมไม่ถูกต้อง'];
            }
            $main = max(0, (int) array_search(true, array_column($rows, 'm'), true));
            Occupations::sync((int) $c['ref'], $rows, $main, $id);

            return [true, 'คืนค่าอาชีพของ ' . ($c['label'] ?: '#' . $c['ref']) . ' แล้ว'];
        }

        return [false, 'ประเภทนี้คืนค่าไม่ได้'];
    }
}

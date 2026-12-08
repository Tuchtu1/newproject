<?php

namespace App\Libraries;

/**
 * เมนูหลักที่ผู้ดูแลระบบจัดเองได้ (ตั้งค่าระบบ → เมนู)
 * - ตำแหน่งเมนู: ซ้าย / ขวา / แถบด้านบน
 * - ลำดับ หมวด ชื่อ ไอคอน การซ่อน และบทบาทที่มองเห็น
 * - ปุ่มลัดแถบล่างบนมือถือ 4 ปุ่ม
 * - ลิงก์เพิ่มเติม (ภายในระบบ หรือเว็บไซต์ภายนอก)
 * การซ่อนเมนู "ไม่ใช่" การให้หรือถอนสิทธิ์ — สิทธิ์เข้าถึงยังตรวจที่ Routes ตามบทบาทเสมอ
 */
class NavMenu
{
    public const ROLES = [
        'super_admin'       => 'ผู้ดูแลระบบ',
        'registrar_analyst' => 'นักวิเคราะห์',
        'field_officer'     => 'เจ้าหน้าที่ภาคสนาม',
        'executive_viewer'  => 'ผู้บริหาร',
    ];

    /** key => [ชื่อ, ชื่อสั้น (แถบล่างมือถือ), ไอคอน, url, บทบาทที่เข้าได้ (null = ทุกบทบาท)] */
    public const ITEMS = [
        'dashboard'  => ['แดชบอร์ดสถานการณ์', 'ภาพรวม', 'dashboard', '/', null],
        'gis'        => ['แผนที่ GIS', 'แผนที่', 'map', 'gis-map', null],
        'villages'   => ['ข้อมูลหมู่บ้าน', 'หมู่บ้าน', 'village', 'villages', null],
        'residents'  => ['ข้อมูลประชากร', 'ประชากร', 'users', 'residents', null],
        'households' => ['บ้านและครัวเรือน', 'ครัวเรือน', 'home', 'households', null],
        'population' => ['การเปลี่ยนแปลงประชากร', 'ประชากรศาสตร์', 'chart', 'population', null],
        'education'  => ['การศึกษา', 'การศึกษา', 'book', 'education', null],
        'energy'     => ['พลังงานและไฟฟ้า', 'ไฟฟ้า', 'bolt', 'energy', null],
        'occupations'   => ['อาชีพ', 'อาชีพ', 'briefcase', 'occupations', null],
        'participation' => ['การเข้าร่วมโครงการ', 'โครงการ', 'leaf', 'participation', null],
        'assistance' => ['ติดตามการช่วยเหลือ', 'ช่วยเหลือ', 'heart', 'assistance', null],
        'fieldwork'  => ['งานภาคสนาม', 'งาน', 'gps', 'fieldwork', ['super_admin', 'registrar_analyst', 'field_officer']],
        'quality'    => ['คุณภาพข้อมูล', 'คุณภาพ', 'check', 'data-quality', ['super_admin', 'registrar_analyst']],
        'import'     => ['นำเข้าข้อมูล (CSV)', 'นำเข้า', 'download', 'import', ['super_admin', 'registrar_analyst']],
        'monthly'    => ['รายงานประจำเดือน', 'รายงาน', 'printer', 'reports/monthly', null],
        'emails'     => ['ตัวอย่างอีเมลแจ้งเตือน', 'อีเมล', 'mail', 'reports/emails', ['super_admin', 'registrar_analyst', 'executive_viewer']],
        'registry'   => ['เชื่อมต่อทะเบียนราษฎร', 'ทะเบียนราษฎร', 'link', 'registry', null],
        'projects'   => ['โครงการและงบประมาณ', 'งบประมาณ', 'wallet', 'projects-budget', null],
        'offline'    => ['สำรวจภาคสนาม (ออฟไลน์)', 'สำรวจ', 'wifi-off', 'field-offline', ['super_admin', 'field_officer', 'registrar_analyst']],
        'gallery'    => ['ภาพกิจกรรม', 'กิจกรรม', 'sparkles', 'gallery', null],
        'briefing'   => ['โหมดนำเสนอผู้บริหาร', 'นำเสนอ', 'presentation', 'briefing', null],
        'users'      => ['ผู้ใช้งาน', 'ผู้ใช้', 'id', 'users', ['super_admin']],
        'settings'   => ['ตั้งค่าระบบ', 'ตั้งค่า', 'layers', 'settings', ['super_admin']],
        'audit'      => ['บันทึกการเข้าถึง (PDPA)', 'PDPA', 'shield', 'audit-logs', ['super_admin']],
        'about'      => ['เกี่ยวกับโครงการ', 'เกี่ยวกับ', 'info', 'about-foundation', null],
    ];

    public const DEFAULT_GROUPS = [
        ['g1', 'ภาพรวม', ['dashboard', 'gis']],
        ['g2', 'ข้อมูลพื้นที่', ['villages', 'residents', 'households', 'population', 'education', 'occupations', 'participation', 'energy']],
        ['g3', 'การดำเนินงาน', ['assistance', 'fieldwork', 'registry', 'projects', 'offline', 'gallery']],
        ['g5', 'ข้อมูลและรายงาน', ['quality', 'import', 'monthly', 'emails']],
        ['g4', 'ระบบ', ['users', 'settings', 'audit', 'about']],
    ];

    /** รายการที่เริ่มต้นแบบซ่อน (ยังเข้าถึงได้จากปุ่มอื่น) */
    public const DEFAULT_HIDDEN = ['briefing'];

    public const DEFAULT_BOTTOM = ['dashboard', 'residents', 'households', 'gis'];

    public const POSITIONS = [
        'left'  => ['เมนูด้านซ้าย', 'แบบมาตรฐาน เมนูอยู่ซ้าย ย่อเหลือไอคอนได้'],
        'right' => ['เมนูด้านขวา', 'เหมือนด้านซ้ายแต่สลับไปขวา เหมาะกับผู้ถนัดขวาบนจอสัมผัส'],
        'top'   => ['แถบเมนูด้านบน', 'เมนูแนวนอนแบบหมวดเลื่อนลง พื้นที่เนื้อหาเต็มความกว้าง'],
    ];

    public const ICONS = ['dashboard', 'map', 'village', 'users', 'home', 'chart', 'book', 'heart', 'link', 'wallet', 'wifi-off', 'sparkles', 'presentation',
        'id', 'layers', 'shield', 'info', 'flag', 'target', 'leaf', 'bolt', 'droplet', 'road', 'cap', 'bus', 'bed', 'meal', 'mail', 'database', 'bulb',
        'cog', 'scale', 'briefcase', 'pencil', 'alert', 'clock', 'printer', 'download', 'monitor', 'gps', 'search', 'filter', 'eye', 'lock', 'check'];

    /** ต้องมองเห็นเสมอสำหรับผู้ดูแลระบบ (กันผู้ดูแลซ่อนทางกลับมาแก้เมนู) */
    public const PINNED = ['settings'];

    private static ?array $cfg = null;

    public static function defaults(): array
    {
        return [
            'position'   => 'left',
            'showGroups' => true,
            'groups'     => array_map(static fn ($g) => ['id' => $g[0], 'label' => $g[1], 'items' => $g[2]], self::DEFAULT_GROUPS),
            'hidden'     => self::DEFAULT_HIDDEN,
            'labels'     => (object) [],
            'icons'      => (object) [],
            'roles'      => (object) [],
            'links'      => (object) [],
            'bottom'     => self::DEFAULT_BOTTOM,
        ];
    }

    public static function config(): array
    {
        if (self::$cfg === null) {
            $raw       = json_decode(Branding::get('nav_config'), true);
            self::$cfg = self::normalize(is_array($raw) ? $raw : []);
        }

        return self::$cfg;
    }

    public static function position(): string
    {
        return self::config()['position'];
    }

    public static function save(array $in): void
    {
        $cfg = self::normalize($in);
        Branding::save(['nav_config' => json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
        self::$cfg = null;
    }

    public static function reset(): void
    {
        Branding::save(['nav_config' => '']);
        self::$cfg = null;
    }

    /** ตรวจและจัดรูปค่าที่รับมา: ทุกเมนูมาตรฐานต้องอยู่ในหมวดใดหมวดหนึ่งครั้งเดียว */
    public static function normalize(array $in): array
    {
        $d   = self::defaults();
        $str = static fn ($v, int $max) => mb_substr(trim(strip_tags((string) $v)), 0, $max);

        // ลิงก์เพิ่มเติม
        $links = [];
        foreach ((array) ($in['links'] ?? []) as $k => $l) {
            if (! preg_match('/^x_[a-z0-9]{1,12}$/', (string) $k) || ! is_array($l) || count($links) >= 12) {
                continue;
            }
            $url   = self::cleanUrl((string) ($l['url'] ?? ''));
            $label = $str($l['label'] ?? '', 40);
            if ($url === null || $label === '') {
                continue;
            }
            $links[$k] = ['label' => $label, 'url' => $url, 'icon' => in_array($l['icon'] ?? '', self::ICONS, true) ? $l['icon'] : 'link'];
        }
        $known = array_merge(array_keys(self::ITEMS), array_keys($links));

        // หมวดและลำดับ
        $groups = [];
        $seen   = [];
        foreach ((array) ($in['groups'] ?? $d['groups']) as $i => $g) {
            if (! is_array($g) || count($groups) >= 8) {
                continue;
            }
            $id    = preg_match('/^g[a-z0-9]{1,10}$/', (string) ($g['id'] ?? '')) ? $g['id'] : 'g' . ($i + 1);
            $items = [];
            foreach ((array) ($g['items'] ?? []) as $k) {
                if (in_array($k, $known, true) && ! isset($seen[$k])) {
                    $items[]  = $k;
                    $seen[$k] = true;
                }
            }
            $groups[] = ['id' => $id, 'label' => $str($g['label'] ?? '', 30) ?: 'เมนู', 'items' => $items];
        }
        if (! $groups) {
            $groups = $d['groups'];
            foreach ($groups as $g) {
                foreach ($g['items'] as $k) {
                    $seen[$k] = true;
                }
            }
        }
        // เมนูมาตรฐานที่ขาดหาย (เช่น เมนูใหม่ในเวอร์ชันถัดไป) → ใส่กลับในหมวดเริ่มต้นของมัน
        foreach ($known as $k) {
            if (isset($seen[$k])) {
                continue;
            }
            $target = count($groups) - 1;
            foreach (self::DEFAULT_GROUPS as [$gid, , $gItems]) {
                if (in_array($k, $gItems, true)) {
                    foreach ($groups as $gi => $g) {
                        if ($g['id'] === $gid) {
                            $target = $gi;
                        }
                    }
                }
            }
            $groups[$target]['items'][] = $k;
        }

        $labels = $icons = $roles = [];
        foreach ((array) ($in['labels'] ?? []) as $k => $v) {
            $v = $str($v, 40);
            if (isset(self::ITEMS[$k]) && $v !== '' && $v !== self::ITEMS[$k][0]) {
                $labels[$k] = $v;
            }
        }
        foreach ((array) ($in['icons'] ?? []) as $k => $v) {
            if (isset(self::ITEMS[$k]) && in_array($v, self::ICONS, true) && $v !== self::ITEMS[$k][2]) {
                $icons[$k] = $v;
            }
        }
        foreach ((array) ($in['roles'] ?? []) as $k => $v) {
            if (! in_array($k, $known, true) || ! is_array($v)) {
                continue;
            }
            $v = array_values(array_intersect(array_keys(self::ROLES), $v));
            if (count($v) < count(self::ROLES)) {
                $roles[$k] = $v;
            }
        }
        $hidden = array_values(array_intersect($known, (array) ($in['hidden'] ?? $d['hidden'])));
        $bottom = array_slice(array_values(array_unique(array_intersect((array) ($in['bottom'] ?? $d['bottom']), $known))), 0, 4);

        return [
            'position'   => isset(self::POSITIONS[$in['position'] ?? '']) ? $in['position'] : 'left',
            'showGroups' => (bool) ($in['showGroups'] ?? true),
            'groups'     => $groups,
            'hidden'     => $hidden,
            'labels'     => (object) $labels,
            'icons'      => (object) $icons,
            'roles'      => (object) $roles,
            'links'      => (object) $links,
            'bottom'     => $bottom ?: self::DEFAULT_BOTTOM,
        ];
    }

    /** ลิงก์ภายใน (เส้นทางในระบบ) หรือ http(s) ภายนอกเท่านั้น */
    public static function cleanUrl(string $u): ?string
    {
        $u = trim($u);
        if (preg_match('#^https?://[^\s<>"\']+$#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) {
            return $u;
        }
        $u = ltrim($u, '/');
        if ($u === '' || preg_match('#^[a-z0-9\-_/]+(\?[a-z0-9\-_=&%.]*)?$#i', $u)) {
            return $u === '' ? '/' : $u;
        }

        return null;
    }

    /** เมนูหนึ่งรายการ (รวมค่าที่ผู้ดูแลปรับ) หรือ null ถ้าผู้ใช้บทบาทนี้ไม่ควรเห็น */
    private static function item(string $k, array $cfg, string $role, bool $ignoreHidden = false): ?array
    {
        $labels = (array) $cfg['labels'];
        $icons  = (array) $cfg['icons'];
        $roles  = (array) $cfg['roles'];
        $links  = (array) $cfg['links'];

        if (isset(self::ITEMS[$k])) {
            [$label, $short, $icon, $url, $allowed] = self::ITEMS[$k];
            if ($allowed && ! in_array($role, $allowed, true)) {
                return null;   // ไม่มีสิทธิ์เข้าหน้านี้อยู่แล้ว
            }
            $it = ['key' => $k, 'label' => $labels[$k] ?? $label, 'short' => isset($labels[$k]) ? mb_substr($labels[$k], 0, 12) : $short,
                'icon' => $icons[$k] ?? $icon, 'url' => site_url($url), 'external' => false];
        } elseif (isset($links[$k])) {
            $l   = (array) $links[$k];
            $ext = (bool) preg_match('#^https?://#i', $l['url']);
            $it  = ['key' => $k, 'label' => $l['label'], 'short' => mb_substr($l['label'], 0, 12), 'icon' => $l['icon'],
                'url' => $ext ? $l['url'] : site_url($l['url']), 'external' => $ext];
        } else {
            return null;
        }

        $pinned = in_array($k, self::PINNED, true) && $role === 'super_admin';
        if (! $pinned) {
            if (! $ignoreHidden && in_array($k, $cfg['hidden'], true)) {
                return null;
            }
            if (isset($roles[$k]) && ! in_array($role, (array) $roles[$k], true)) {
                return null;
            }
        }

        return $it;
    }

    /** @return list<array{label:string, items:list<array>}> */
    public static function groups(?array $cfg = null, ?string $role = null): array
    {
        $cfg ??= self::config();
        $role ??= (string) (session('user')['role'] ?? '');
        $out = [];
        foreach ($cfg['groups'] as $g) {
            $items = array_values(array_filter(array_map(static fn ($k) => self::item($k, $cfg, $role), $g['items'])));
            if ($items) {
                $out[] = ['label' => $g['label'], 'items' => $items];
            }
        }

        return $out;
    }

    public static function bottom(?array $cfg = null, ?string $role = null): array
    {
        $cfg ??= self::config();
        $role ??= (string) (session('user')['role'] ?? '');
        $out = [];
        foreach ($cfg['bottom'] as $k) {
            // ปุ่มลัดแสดงได้แม้ซ่อนจากเมนูหลัก แต่ยังเคารพสิทธิ์/บทบาท
            if ($it = self::item($k, ['hidden' => []] + $cfg, $role, true)) {
                $out[] = $it;
            }
        }

        return $out;
    }

    /** ข้อมูลสำหรับหน้าตั้งค่า */
    public static function catalog(): array
    {
        $out = [];
        foreach (self::ITEMS as $k => [$label, $short, $icon, $url, $allowed]) {
            $out[$k] = ['label' => $label, 'short' => $short, 'icon' => $icon, 'url' => $url, 'allowed' => $allowed ?? array_keys(self::ROLES), 'pinned' => in_array($k, self::PINNED, true)];
        }

        return $out;
    }
}

<?php

use App\Libraries\VulnerabilityScorer;

if (! function_exists('nf')) {
    function nf($n, int $dec = 0): string
    {
        return number_format((float) $n, $dec);
    }
}

if (! function_exists('mthb')) {
    /** แสดงเป็นล้านบาท */
    function mthb($n, int $dec = 2): string
    {
        return number_format((float) $n / 1_000_000, $dec);
    }
}

if (! function_exists('tier_key')) {
    function tier_key(string $tier): string
    {
        return VulnerabilityScorer::tierKey($tier);
    }
}

if (! function_exists('tier_badge')) {
    function tier_badge(string $tier, bool $short = false): string
    {
        $k     = tier_key($tier);
        $label = $short ? ['red' => 'วิกฤต', 'yellow' => 'เฝ้าระวัง', 'green' => 'ปกติ'][$k] : $tier;

        return '<span class="badge badge-' . $k . '"><span class="dot"></span>' . esc($label) . '</span>';
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return [
            'super_admin'       => 'ผู้ดูแลระบบกลาง',
            'registrar_analyst' => 'นักวิเคราะห์/ทะเบียน',
            'field_officer'     => 'เจ้าหน้าที่ภาคสนาม',
            'executive_viewer'  => 'ผู้บริหาร',
        ][$role] ?? $role;
    }
}

if (! function_exists('can')) {
    /** ตรวจสิทธิ์ตามบทบาท */
    function can(string ...$roles): bool
    {
        $u = session()->get('user');

        return $u && in_array($u['role'], $roles, true);
    }
}

if (! function_exists('workflow_badge')) {
    function workflow_badge(string $status): string
    {
        if (str_contains($status, 'Pending')) {
            return '<span class="badge badge-pending">รอตรวจสอบ</span>';
        }
        if (str_contains($status, 'Synced')) {
            return '<span class="badge badge-synced">ซิงก์ออฟไลน์</span>';
        }

        return '<span class="badge badge-approved">อนุมัติแล้ว</span>';
    }
}

if (! function_exists('icon')) {
    /** ไอคอน SVG แบบเส้น (stroke) ใช้ซ้ำทั้งระบบ */
    function icon(string $name, string $class = 'w-5 h-5'): string
    {
        $p = [
            'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
            'village'   => '<path d="M3 21h18"/><path d="M5 21V10l7-6 7 6v11"/><path d="M9 21v-6h6v6"/>',
            'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'map'       => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14"/><path d="M15 6v14"/>',
            'wifi-off'  => '<path d="M2 2l20 20"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 5.2-2.8"/><path d="M19 12.9a10 10 0 0 0-2.3-1.7"/><path d="M2 8.8a15 15 0 0 1 4.2-2.6"/><path d="M22 8.8A15 15 0 0 0 11 5"/><circle cx="12" cy="20" r="1"/>',
            'wallet'    => '<path d="M20 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
            'info'      => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
            'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'alert'     => '<path d="m10.29 3.86-8.47 14.14A2 2 0 0 0 3.53 21h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            'target'    => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'flag'      => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>',
            'id'        => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4"/><path d="M14 14h4"/>',
            'home'      => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
            'chart'     => '<path d="M3 3v18h18"/><path d="M7 16v-5"/><path d="M12 16V8"/><path d="M17 16v-9"/>',
            'palette'   => '<path d="M12 22a10 10 0 1 1 10-10c0 2.8-2.2 4-4 4h-2.2a1.8 1.8 0 0 0-1.3 3.1A1.7 1.7 0 0 1 12 22z"/><circle cx="7.5" cy="10.5" r="1.2"/><circle cx="10.5" cy="6.8" r="1.2"/><circle cx="15" cy="7.2" r="1.2"/>',
            'monitor'   => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
            'reset'     => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
            'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
            'printer'   => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
            'plus'      => '<path d="M12 5v14"/><path d="M5 12h14"/>',
            'check'     => '<path d="M20 6 9 17l-5-5"/>',
            'x'         => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'eye'       => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
            'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            'moon'      => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"/>',
            'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
            'expand'    => '<path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/>',
            'menu'      => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
            'chevrons'  => '<path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/>',
            'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'sync'      => '<path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>',
            'gps'       => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/><circle cx="12" cy="12" r="7"/>',
            'save'      => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>',
            'presentation' => '<path d="M2 3h20"/><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3"/><path d="m7 21 5-5 5 5"/>',
            'pencil'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
            'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M2 13h20"/>',
            'leaf'      => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10z"/><path d="M2 21c0-3 1.85-5.36 5.08-6"/>',
            'sparkles'  => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3z"/>',
            'heart'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7z"/>',
            'bolt'      => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
            'droplet'   => '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>',
            'road'      => '<path d="M4 19 8 5"/><path d="m16 5 4 14"/><path d="M12 6v2"/><path d="M12 11v2"/><path d="M12 16v2"/>',
            'filter'    => '<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
            'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'link'      => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
            'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'cog'       => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
            'database'  => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
            'bulb'      => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V18h6v-1.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z"/>',
            'cap'       => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
            'bus'       => '<rect x="4" y="3" width="16" height="14" rx="2"/><path d="M4 11h16"/><path d="M8 21v-4"/><path d="M16 21v-4"/><circle cx="8" cy="14" r=".5"/><circle cx="16" cy="14" r=".5"/>',
            'bed'       => '<path d="M2 20V8"/><path d="M2 16h20v4"/><path d="M22 16v-4a3 3 0 0 0-3-3h-7v7"/><circle cx="7" cy="12" r="2"/>',
            'meal'      => '<path d="M4 3v8a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V3"/><path d="M6 13v8"/><path d="M18 21V3c-2 1-3 4-3 7s1 4 3 4"/>',
            'wifi'      => '<path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><path d="M2 9a15 15 0 0 1 20 0"/><circle cx="12" cy="19.5" r=".8"/>',
            'scale'     => '<path d="M12 3v18"/><path d="M5 21h14"/><path d="M3 7h18"/><path d="m6 7-3 7a3 3 0 0 0 6 0z"/><path d="m18 7-3 7a3 3 0 0 0 6 0z"/>',
            'book'      => '<path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6.5A2.5 2.5 0 0 0 4 21.5v-2z"/><path d="M8 7h7M8 11h5"/>',
            'layers'    => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
        ][$name] ?? '<circle cx="12" cy="12" r="9"/>';

        return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
    }
}

if (! function_exists('brand')) {
    /** ค่าตั้งระบบ เช่น brand('site_name') */
    function brand(string $key): string
    {
        return \App\Libraries\Branding::get($key);
    }
}

if (! function_exists('brand_logo')) {
    function brand_logo(): string
    {
        return \App\Libraries\Branding::logoUrl();
    }
}

if (! function_exists('thdate')) {
    /** 2026-12-05 → 5 ธ.ค. 2569 */
    function thdate(?string $d, bool $time = false): string
    {
        if (! $d) {
            return '—';
        }
        $ts = strtotime($d);
        $m  = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

        return (int) date('j', $ts) . ' ' . $m[(int) date('n', $ts)] . ' ' . ((int) date('Y', $ts) + 543) . ($time ? ' ' . date('H:i', $ts) . ' น.' : '');
    }
}

if (! function_exists('chart_card')) {
    /**
     * การ์ดกราฟมาตรฐาน: กรอบชัด + คำถามที่กราฟตอบ + วิธีอ่าน + ข้อค้นพบหลัก
     *
     * @param array{
     *   q?:string, read?:string, key?:string, tone?:string, h?:string, legend?:list<array{0:string,1:string}>,
     *   note?:string, class?:string, x?:string, y?:string, body?:string
     * } $o
     */
    function chart_card(string $id, string $title, array $o = []): string
    {
        $tone   = ['good' => '#0aac23', 'warn' => '#d08a00', 'bad' => '#dc3c3d', 'info' => '#257de0'][$o['tone'] ?? ''] ?? 'var(--brand)';
        $legend = '';
        foreach ($o['legend'] ?? [] as [$color, $label]) {
            $legend .= '<span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px]" style="background:' . $color . '"></span>' . $label . '</span>';
        }
        // หัวกราฟแบบ "ภาพประกอบรายงาน": ภาพที่ N · หมวด / ชื่อ / คำอธิบาย / ปุ่มวิธีอ่าน
        $h  = '<section class="chart-card reveal ' . ($o['class'] ?? '') . '" style="--k:' . $tone . '"' . hide_attr('chart.' . $id) . '>';
        $h .= '<header class="chart-head"><div class="flex items-start gap-3 min-w-0"><span class="chart-ico">' . icon($o['icon'] ?? 'chart', 'w-5 h-5') . '</span><div class="min-w-0">';
        $h .= '<div class="chart-tag"><span class="fig-no">' . (isset($o['no']) ? 'ภาพที่ ' . $o['no'] : '') . '</span>' . (! empty($o['tag']) ? '<span>' . $o['tag'] . '</span>' : '') . '</div>';
        $h .= '<h3 class="card-title">' . $title . '</h3>';
        if (! empty($o['q'])) {
            $h .= '<p class="card-sub">' . $o['q'] . '</p>';
        }
        $h .= '</div></div>';
        if (! empty($o['read'])) {
            $h .= '<details class="chart-help"><summary title="วิธีอ่านกราฟ">' . icon('info', 'w-3.5 h-3.5') . '<span>วิธีอ่าน</span></summary><div class="chart-help-body">' . $o['read'] . '</div></details>';
        }
        $h .= $o['action'] ?? '';
        $h .= '</header><div class="chart-body">';
        if (! empty($o['key'])) {
            $h .= '<div class="chart-key"><span class="chart-key-ico">' . icon('bulb', 'w-3.5 h-3.5') . '</span><div class="min-w-0"><span class="chart-key-label">ข้อค้นพบสำคัญ</span>' . $o['key'] . '</div></div>';
        }
        $h .= '<div class="chart-plot">';
        if (! empty($o['y'])) {
            $h .= '<div class="chart-axis-y">' . $o['y'] . '</div>';
        }
        $h .= $o['body'] ?? ('<div class="relative ' . ($o['h'] ?? 'h-72') . '"><canvas id="chart-' . $id . '" role="img" aria-label="' . esc(strip_tags($title)) . '"></canvas></div>');
        if (! empty($o['x'])) {
            $h .= '<div class="chart-axis-x">' . $o['x'] . '</div>';
        }
        $h .= '</div>';
        if ($legend) {
            $h .= '<div class="chart-legend">' . $legend . '</div>';
        }
        $h .= '</div>';
        if (! empty($o['note'])) {
            $h .= '<footer class="chart-note">' . icon('info', 'w-3.5 h-3.5') . '<span>' . $o['note'] . '</span></footer>';
        }
        return $h . '</section>';
    }
}

if (! function_exists('hide_attr')) {
    /**
     * เครื่องหมาย “ส่วนที่ผู้ดูแลซ่อนได้” ใส่ในแท็กเปิดของส่วน: <section<?= hide_attr('page.key', 'ชื่อที่แสดงในหน้าตั้งค่า') ?> ...>
     * ป้ายชื่อใช้เฉพาะหน้าตั้งค่า (DisplayPrefs::catalog อ่านจากซอร์ส) จึงต้องเป็นข้อความในเครื่องหมาย ' เท่านั้น
     */
    function hide_attr(string $key, string $label = ''): string
    {
        return ' data-hide="' . esc($key, 'attr') . '"' . (\App\Libraries\DisplayPrefs::isHidden($key) ? ' data-off' : '');
    }
}

if (! function_exists('col_attr')) {
    /** เครื่องหมายคอลัมน์ที่ซ่อนได้ ใส่ที่ <th> (ตารางต้องมี data-tbl) — ช่องในแถวถูกซ่อนตามตำแหน่งด้วย app.js */
    function col_attr(string $key, string $label = ''): string
    {
        return ' data-col="' . esc($key, 'attr') . '"' . (\App\Libraries\DisplayPrefs::isHidden($key) ? ' data-off' : '');
    }
}

if (! function_exists('house_no')) {
    /** บ้านเลขที่: “80/ม.4” → “80 ม.4” (คง / ไว้เฉพาะเลขแบบ 80/1) */
    function house_no(?string $no): string
    {
        return trim((string) preg_replace('~\s*/\s*(ม\.\s*\d+)\s*$~u', ' $1', (string) $no));
    }
}

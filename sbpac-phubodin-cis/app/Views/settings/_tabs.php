<?php
$tab  = $tab ?? 'brand';
$tabs = [
    'brand'    => ['settings', 'อัตลักษณ์ / โลโก้', 'shield'],
    'access'   => ['settings/access', 'เปิด-ปิดระบบ', 'lock'],
    'appearance' => ['settings/appearance', 'รูปแบบหน้าตา', 'palette'],
    'menu'     => ['settings/menu', 'เมนู', 'menu'],
    'display'  => ['settings/display', 'การแสดงผล', 'eye'],
    'notify'   => ['settings/notify', 'อีเมลแจ้งเตือน', 'mail'],
    'alerts'   => ['settings/alerts', 'กฎเตือนภัย', 'alert'],
    'targets'  => ['settings/targets', 'ค่าเป้าหมาย / รอบสำรวจ', 'target'],
    'ai'       => ['settings/ai', 'AI (Gemini)', 'sparkles'],
    'registry' => ['settings/registry', 'ทะเบียนราษฎร', 'link'],
    'history'  => ['settings/history', 'ประวัติการแก้ไข', 'clock'],
];
?>
<nav class="mb-5 flex gap-1.5 overflow-x-auto no-scrollbar rounded-lg p-1.5 surface-2 border hairline" aria-label="หมวดการตั้งค่า">
    <?php foreach ($tabs as $k => [$url, $label, $ic]): ?>
        <a href="<?= site_url($url) ?>" class="shrink-0 flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium transition <?= $tab === $k ? 'bg-sbpac-700 text-white shadow' : 'muted hover:bg-black/5 dark:hover:bg-white/5' ?>"><?= icon($ic, 'w-4 h-4') ?><?= $label ?></a>
    <?php endforeach ?>
</nav>

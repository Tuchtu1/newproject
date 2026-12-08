<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'history']) ?>
<?php
use App\Libraries\ChangeLog;
use App\Libraries\NavMenu;
use App\Libraries\UiTheme;

$roleNames = NavMenu::ROLES;
$accentName = static function (string $v): string {
    if ($v === '') {
        return 'ตามชุดดีไซน์';
    }
    if (UiTheme::isHex($v)) {
        return '<span class="inline-block w-3 h-3 rounded-full align-middle mr-1" style="background:' . esc($v, 'attr') . '"></span>' . esc($v);
    }

    return esc(UiTheme::ACCENT_LIST[$v][0] ?? $v);
};
$list = static fn (array $items, string $color) => $items ? '<ul class="mt-1 space-y-0.5">' . implode('', array_map(static fn ($t) => '<li class="flex gap-1.5"><span style="color:' . $color . '">' . ($color === 'var(--crit)' ? '−' : '+') . '</span><span>' . $t . '</span></li>', $items)) . '</ul>' : '';
$more = static function (array $items, int $max = 6): array {
    return count($items) > $max ? array_merge(array_slice($items, 0, $max), ['… และอีก ' . (count($items) - $max) . ' รายการ']) : $items;
};

/** สรุปการเปลี่ยนแปลงเป็นภาษาคน */
$describe = static function (array $c) use ($dispLabels, $accentName, $list, $more, $roleNames): string {
    $o = (string) $c['old_value'];
    $n = (string) $c['new_value'];
    if ($c['area'] === 'occupation') {
        $fmt = static fn ($r) => esc($r['c'] . ' › ' . $r['n']) . (! empty($r['m']) ? ' <b>(หลัก)</b>' : '');
        $a   = array_map($fmt, json_decode($o, true) ?: []);
        $b   = array_map($fmt, json_decode($n, true) ?: []);

        return '<div class="grid sm:grid-cols-2 gap-2"><div><div class="text-[11px] muted">ก่อน</div>' . ($a ? implode('<br>', $a) : '<span class="muted">—</span>') . '</div><div><div class="text-[11px] muted">หลัง</div>' . ($b ? implode('<br>', $b) : '<span class="muted">—</span>') . '</div></div>';
    }
    switch ($c['ref']) {
        case 'display_hidden':
            $a = json_decode($o ?: '[]', true) ?: [];
            $b = json_decode($n ?: '[]', true) ?: [];
            $lab = static fn ($k) => esc($dispLabels[$k] ?? $k);
            $hid = $more(array_map($lab, array_values(array_diff($b, $a))));
            $shw = $more(array_map($lab, array_values(array_diff($a, $b))));

            return ($hid ? '<div><b>ซ่อน</b> ' . count(array_diff($b, $a)) . ' รายการ' . $list($hid, 'var(--crit)') . '</div>' : '')
                . ($shw ? '<div class="mt-1"><b>แสดง</b> ' . count(array_diff($a, $b)) . ' รายการ' . $list($shw, 'var(--ok, #0aac23)') . '</div>' : '');
        case 'display_roles':
            $a = json_decode($o ?: '{}', true) ?: [];
            $b = json_decode($n ?: '{}', true) ?: [];
            $out = [];
            foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $r) {
                if (($a[$r] ?? null) === ($b[$r] ?? null)) {
                    continue;
                }
                $name = esc($roleNames[$r] ?? $r);
                if (! isset($b[$r])) {
                    $out[] = $name . ': กลับไปใช้ชุดเดียวกับทุกบทบาท';
                } elseif (! isset($a[$r])) {
                    $out[] = $name . ': ตั้งชุดเฉพาะ (ซ่อน ' . count($b[$r]) . ' รายการ)';
                } else {
                    $out[] = $name . ': ซ่อนเพิ่ม ' . count(array_diff($b[$r], $a[$r])) . ' · แสดงเพิ่ม ' . count(array_diff($a[$r], $b[$r]));
                }
            }

            return implode('<br>', $out);
        case 'ui_accent':
            return $accentName($o) . ' <span class="muted">→</span> ' . $accentName($n);
        case 'ui_colors':
            $sw = static fn ($j) => implode(' ', array_map(static fn ($x) => '<span title="' . esc($x['n'] ?? '', 'attr') . '" class="inline-block w-4 h-4 rounded-full align-middle border hairline" style="background:' . esc($x['c'] ?? '', 'attr') . '"></span>', json_decode($j ?: '[]', true) ?: [])) ?: '<span class="muted">ไม่มี</span>';

            return $sw($o) . ' <span class="muted">→</span> ' . $sw($n);
        case 'ui_preset':
            return esc(UiTheme::PRESETS[$o]['name'] ?? $o) . ' <span class="muted">→</span> ' . esc(UiTheme::PRESETS[$n]['name'] ?? $n);
        case 'nav_config':
            return $n === '' ? 'คืนเมนูเป็นค่าเริ่มต้น' : 'แก้ไขลำดับ/การแสดงเมนู';
    }
    if (in_array($o . $n, ['01', '10'], true)) {
        return ($n === '1' ? 'เปิด' : 'ปิด');
    }
    $cut = static fn ($v) => $v === '' ? '<span class="muted">(ว่าง)</span>' : esc(mb_strimwidth($v, 0, 120, '…'));

    return $cut($o) . ' <span class="muted">→</span> ' . $cut($n);
};
$canRestore = static fn (array $c) => $c['area'] === 'occupation' || ($c['area'] === 'settings' && ! ChangeLog::isSecret($c['ref']) && array_key_exists($c['ref'], \App\Libraries\Branding::DEFAULTS));
$pages = max(1, (int) ceil($total / $per));
$qs = static fn (array $x) => '?' . http_build_query(array_filter($x + $f, static fn ($v) => $v !== '' && $v !== null));
?>
<div class="flex flex-col lg:flex-row lg:items-end gap-3 justify-between">
    <div>
        <h2 class="text-xl font-semibold">ประวัติการแก้ไข</h2>
        <p class="text-sm muted mt-1 max-w-3xl">ใครแก้อะไร เมื่อไร — ค่าตั้งค่าระบบ (หน้าตา สี การแสดงผล เมนู ฯลฯ) และอาชีพรายบุคคล · กด “คืนค่า” เพื่อกลับไปใช้ค่าก่อนแก้ของรายการนั้น (การคืนค่าจะถูกบันทึกเป็นประวัติด้วย) · ค่าลับ เช่น รหัสผ่าน/คีย์ API ไม่แสดงค่าและคืนค่าไม่ได้</p>
    </div>
    <form method="get" class="flex flex-wrap gap-2" data-no-loader>
        <select name="area" class="input !w-auto" onchange="this.form.submit()" aria-label="ประเภท">
            <option value="">ทุกประเภท</option>
            <?php foreach (ChangeLog::AREAS as $k => $l): ?><option value="<?= $k ?>" <?= $f['area'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
        </select>
        <label class="search-field !w-56"><?= icon('search', 'w-4 h-4') ?><input name="q" value="<?= esc($f['q']) ?>" type="search" placeholder="ค้นหา ผู้แก้ / รายการ / รหัส" aria-label="ค้นหา"></label>
    </form>
</div>

<section class="card mt-4 overflow-hidden">
    <?php if (! $rows): ?>
        <div class="p-10 text-center muted">ยังไม่มีประวัติการแก้ไข<?= $f['area'] || $f['q'] ? 'ตามเงื่อนไขที่เลือก' : ' — จะเริ่มบันทึกตั้งแต่การแก้ไขครั้งถัดไป' ?></div>
    <?php else: ?>
    <ul class="divide-y hairline">
        <?php foreach ($rows as $c): ?>
            <li class="p-4 grid gap-3 md:grid-cols-[13rem_minmax(0,1fr)_auto] items-start">
                <div class="text-sm">
                    <div class="font-medium num"><?= esc(thdate($c['created_at'], true)) ?></div>
                    <div class="muted text-xs mt-0.5"><?= icon('users', 'w-3.5 h-3.5 inline -mt-0.5') ?> <?= esc($c['full_name'] ?: ($c['username'] ?: 'ระบบ')) ?></div>
                </div>
                <div class="min-w-0 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge"><?= esc(ChangeLog::AREAS[$c['area']] ?? $c['area']) ?></span>
                        <span class="font-medium"><?= esc($c['label'] ?: ($c['area'] === 'settings' ? ChangeLog::settingLabel($c['ref']) : $c['ref'])) ?></span>
                        <?php if ($c['restored_from']): ?><span class="text-xs muted">· คืนค่าจากรายการ #<?= (int) $c['restored_from'] ?></span><?php endif ?>
                    </div>
                    <div class="mt-1.5 leading-relaxed"><?= $describe($c) ?></div>
                </div>
                <div class="md:text-right">
                    <span class="text-[11px] muted num block mb-1">#<?= (int) $c['id'] ?></span>
                    <?php if ($canRestore($c)): ?>
                        <form method="post" action="<?= site_url('settings/history/' . $c['id'] . '/restore') ?>" onsubmit="return confirm('คืนค่าก่อนแก้ของรายการ #<?= (int) $c['id'] ?> ?')">
                            <?= csrf_field() ?>
                            <button class="btn-ghost !py-1.5 !px-3 text-xs"><?= icon('reset', 'w-3.5 h-3.5') ?>คืนค่า</button>
                        </form>
                    <?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
    <?php endif ?>
</section>

<?php if ($pages > 1): ?>
<nav class="mt-4 flex items-center justify-center gap-2 text-sm" aria-label="หน้า">
    <?php if ($pg > 1): ?><a class="chip" href="<?= $qs(['page' => $pg - 1]) ?>">‹ ก่อนหน้า</a><?php endif ?>
    <span class="muted num"><?= $pg ?> / <?= $pages ?> · <?= nf($total) ?> รายการ</span>
    <?php if ($pg < $pages): ?><a class="chip" href="<?= $qs(['page' => $pg + 1]) ?>">ถัดไป ›</a><?php endif ?>
</nav>
<?php endif ?>
<?= $this->endSection() ?>

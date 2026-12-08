<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$n     = max(1, $s['sample']);
$t     = $s['tier'];
$pct   = static fn($v) => round($v / $n * 100, 2);
$toneC = ['red' => '#dc3c3d', 'amber' => '#f2a600', 'blue' => '#257de0', 'violet' => '#6a4ce2', 'green' => '#0aac23'];
$chart = static function (string $id, string $no, string $title, string $sub, string $span = '', string $h = '', string $ic = 'chart') {
    return chart_card($id, $title, [
        'no' => (int) $no,
        'q' => $sub,
        'class' => $span,
        'icon' => $ic,
        'body' => '<div class="chart-box"' . ($h ? ' style="height:' . $h . '"' : '') . '><canvas id="chart-' . $id . '" role="img" aria-label="' . esc($title) . '"></canvas></div>',
    ]);
};
?>

<?php if (\App\Libraries\Branding::showRoyal('dashboard')): ?>
<!-- ================= ROYAL BANNER ================= -->
<section class="card mb-4 overflow-hidden" style="border-top:3px solid var(--gold)">
    <div class="flex items-center gap-4 sm:gap-6 px-4 sm:px-6 py-3.5">
        <?= view('partials/royal_portrait', ['size' => 'sm', 'caption' => false]) ?>
        <div class="min-w-0 flex-1">
            <div class="text-[11px] sm:text-xs font-medium" style="color:var(--accent)">
                <?= esc(brand('royal_subcaption')) ?></div>
            <div class="mt-0.5 text-sm sm:text-[15px] font-medium leading-snug"><?= esc(brand('royal_caption')) ?></div>
        </div>
        <div class="hidden lg:block text-right shrink-0 pl-6 border-l hairline">
            <div class="text-[11px] muted">สืบสานแนวทางการพัฒนา</div>
            <div class="text-[15px] font-semibold" style="color:var(--accent)">“<?= esc(brand('motto')) ?>”</div>
        </div>
    </div>
</section>
<?php endif ?>

<!-- ================= GLOBAL FILTERS ================= -->
<?php
$fLabel = array_filter([
    isset($f['moo']) ? 'หมู่ ' . $f['moo'] : null,
    isset($f['subvillage']) ? 'กลุ่มบ้าน' . (array_column($subvillages, 'subvillage_name_th', 'id')[$f['subvillage']] ?? '') : null,
    $f['gender'] ?? null,
    isset($f['age']) ? \App\Libraries\Analytics::AGE_BANDS[$f['age']] : null,
]);
?>
<form<?= hide_attr('dashboard.filter', 'แถบตัวกรองมุมมองข้อมูล') ?> method="get" class="card px-4 py-3 mb-4 dash-filter"
    x-data @change="$el.submit()" aria-label="ตัวกรองแดชบอร์ด">
    <span
        class="text-sm font-medium flex items-center gap-1.5 mr-1"><?= icon('filter', 'w-4 h-4 text-sbpac-500') ?>มุมมองข้อมูล</span>
    <?php if (! $s['scope_moo']): ?>
    <select name="moo" class="input" aria-label="หมู่บ้าน">
        <option value="">ทุกหมู่บ้าน</option><?php foreach ([4, 5, 6] as $m): ?><option value="<?= $m ?>"
            <?= ($f['moo'] ?? null) === $m ? 'selected' : '' ?>>หมู่ <?= $m ?></option><?php endforeach ?>
    </select>
    <?php endif ?>
    <select name="subvillage" class="input" aria-label="กลุ่มบ้าน">
        <option value="">ทุกกลุ่มบ้าน</option>
        <?php foreach ($subvillages as $sv): if (isset($f['moo']) && (int) $sv['moo_no'] !== $f['moo']) continue; ?>
        <option value="<?= $sv['id'] ?>" <?= ($f['subvillage'] ?? null) === (int) $sv['id'] ? 'selected' : '' ?>>
            <?= esc($sv['subvillage_name_th']) ?> (ม.<?= $sv['moo_no'] ?>)</option><?php endforeach ?>
    </select>
    <select name="gender" class="input" aria-label="เพศ">
        <option value="">ทุกเพศ</option><?php foreach (['ชาย', 'หญิง'] as $g): ?><option
            <?= ($f['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach ?>
    </select>
    <select name="age" class="input" aria-label="ช่วงอายุ">
        <option value="">ทุกช่วงอายุ</option><?php foreach (\App\Libraries\Analytics::AGE_BANDS as $k => $l): ?><option
            value="<?= $k ?>" <?= ($f['age'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
    </select>
    <noscript><button class="btn-ghost">กรอง</button></noscript>
    <?php if ($f): ?>
    <a href="<?= site_url('/') ?>" class="chip"><?= icon('x', 'w-3.5 h-3.5') ?>ล้างตัวกรอง</a>
    <span class="text-xs muted w-full sm:w-auto sm:ml-auto">กำลังแสดง: <b
            style="color:var(--text)"><?= esc(implode(' · ', $fLabel)) ?></b> — มีผลกับสถิติรายบุคคล กราฟ และตารางคะแนน
        (ข้อมูลประชากรตามทะเบียนและงบประมาณไม่เปลี่ยน)</span>
    <?php endif ?>
    </form>

    <!-- ================= PAGE HEADER ================= -->
    <section<?= hide_attr('dashboard.hero', 'ส่วนหัว: ภาพรวมพื้นที่และดัชนีความเปราะบาง') ?> class="hero p-5 sm:p-7">
        <div class="grid xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-6 xl:gap-10 items-center">
            <div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs muted mb-2">
                    <span class="inline-flex items-center gap-1.5"><span
                            class="w-1.5 h-1.5 rounded-full bg-green-600"></span>ข้อมูลล่าสุด
                        <?= esc(date('d/m/') . (date('Y') + 543) . ' ' . date('H:i')) ?> น.</span>
                    <span>ปีงบประมาณ 2569</span>
                    <?php if ($s['scope_moo']): ?><span class="badge badge-approved">มุมมองเฉพาะหมู่ที่
                        <?= $s['scope_moo'] ?></span><?php endif ?>
                </div>
                <h2 class="text-[22px] sm:text-[28px] xl:text-[32px] font-semibold leading-tight">
                    ศูนย์ข้อมูลโครงการมูลนิธิภูบดินทร์ในพระบรมราชูปถัมภ์</h2>
                <p class="mt-2.5 text-sm sm:text-[15px] muted max-w-2xl leading-relaxed">
                    บูรณาการข้อมูล 3 หมู่บ้าน 8 กลุ่มบ้าน ประชากร <b class="num"
                        style="color:var(--text)"><?= nf($s['population']) ?></b> คน
                    ทะเบียนรายบุคคล <b class="num" style="color:var(--text)"><?= nf($s['sample']) ?></b> คน ใน <b
                        class="num" style="color:var(--text)"><?= nf($s['reg_households']) ?></b> ครัวเรือน
                    (สำรวจเชิงลึก <?= nf($s['sample_n']) ?> คน)
                    เพื่อขับเคลื่อน “<?= esc(brand('motto')) ?>”
                </p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="<?= site_url('residents') ?>?tier=red"
                        class="btn-primary"><?= icon('alert', 'w-4 h-4') ?>ดูกลุ่มวิกฤต</a>
                    <a href="<?= site_url('briefing') ?>"
                        class="btn-gold"><?= icon('presentation', 'w-4 h-4') ?>นำเสนอผู้บริหาร</a>
                    <a href="<?= site_url('residents/print-report') ?>" target="_blank"
                        class="btn-ghost"><?= icon('printer', 'w-4 h-4') ?>รายงาน A4</a>
                </div>
            </div>

            <!-- ดัชนีความเปราะบาง -->
            <div class="rounded-lg border hairline p-4 sm:p-5" style="background:var(--surface-2)">
                <div class="flex items-start justify-between mb-4 gap-3">
                    <div>
                        <div class="text-sm font-semibold">ดัชนีความเปราะบาง</div>
                        <div class="text-xs muted">แบ่ง 3 ระดับตามคะแนนรายบุคคล</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] muted">คะแนนเฉลี่ย</div>
                        <div class="text-xl font-semibold num" data-count="<?= $s['avg_score'] ?>" data-dec="1">0</div>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-5">
                    <?php
                    $r = 52;
                    $c = 2 * M_PI * $r;
                    $off = 0;
                    $segs = [['red', 'var(--crit)'], ['yellow', 'var(--warn)'], ['green', 'var(--good)']];
                    ?>
                    <svg viewBox="0 0 140 140" class="w-28 h-28 sm:w-32 sm:h-32 shrink-0 -rotate-90" role="img"
                        aria-label="สัดส่วนกลุ่มความเปราะบาง">
                        <circle cx="70" cy="70" r="<?= $r ?>" fill="none" stroke="var(--surface-3)" stroke-width="14" />
                        <?php foreach ($segs as $i => [$k, $col]): $len = $t[$k] / $n * $c; ?>
                        <circle cx="70" cy="70" r="<?= $r ?>" fill="none" stroke="<?= $col ?>" stroke-width="14"
                            stroke-dasharray="0 <?= $c ?>" data-dash="<?= max(0, $len - 2) ?> <?= $c ?>"
                            stroke-dashoffset="<?= -$off ?>"
                            style="transition: stroke-dasharray 1s ease <?= .1 + $i * .15 ?>s" />
                        <?php $off += $len;
                        endforeach ?>
                        <text x="70" y="68" text-anchor="middle" transform="rotate(90 70 70)" fill="var(--text)"
                            font-size="24" font-weight="600"><?= nf($n) ?></text>
                        <text x="70" y="86" text-anchor="middle" transform="rotate(90 70 70)" fill="var(--text-2)"
                            font-size="10">คน</text>
                    </svg>
                    <div class="w-full sm:flex-1 space-y-3">
                        <?php foreach ([['red', 'วิกฤต / เร่งด่วนพิเศษ', '≥ 55', 'var(--crit)'], ['yellow', 'เฝ้าระวัง / เร่งส่งเสริม', '30–54', 'var(--warn)'], ['green', 'ปกติ / พึ่งพาตนเองได้', '< 30', 'var(--good)']] as [$k, $lbl, $rng, $col]): ?>
                        <a href="<?= site_url('residents') ?>?tier=<?= $k ?>"
                            class="block rounded-md -mx-1.5 px-1.5 py-0.5 hover:bg-[var(--surface-3)] transition-colors">
                            <div class="flex items-center justify-between text-sm gap-2">
                                <span class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-sm"
                                        style="background:<?= $col ?>"></span><?= $lbl ?></span>
                                <span class="font-semibold num whitespace-nowrap"><span
                                        data-count="<?= $t[$k] ?>">0</span> <span
                                        class="muted font-normal text-xs">(<?= $pct($t[$k]) ?>%)</span></span>
                            </div>
                            <div class="mt-1 bar-track !h-1.5">
                                <div class="bar-fill" style="width:0;background:<?= $col ?>"
                                    data-width="<?= $pct($t[$k]) ?>%"></div>
                            </div>
                            <div class="text-[10.5px] muted mt-0.5">คะแนน <?= $rng ?></div>
                        </a>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>
        </section>

        <!-- ================= RED ALERT ================= -->
        <a<?= hide_attr('dashboard.red', 'แถบกลุ่มวิกฤต (ต้องช่วยเหลือลำดับแรก)') ?>
            href="<?= site_url('residents') ?>?tier=red"
            class="mt-4 flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 rounded-[10px] border p-4 sm:px-5 reveal group transition-colors"
            style="border-color:color-mix(in srgb, var(--crit) 35%, var(--border));background:color-mix(in srgb, var(--crit) 6%, var(--surface))">
            <span class="grid place-items-center w-10 h-10 rounded-md text-white shrink-0"
                style="background:var(--crit)"><?= icon('alert', 'w-5 h-5') ?></span>
            <div class="flex-1 min-w-0">
                <div class="text-xs font-medium" style="color:var(--crit)">ต้องเข้าช่วยเหลือเป็นลำดับแรก</div>
                <div class="text-base sm:text-lg font-semibold leading-snug">
                    กลุ่มวิกฤต <span class="num" data-count="<?= $t['red'] ?>">0</span> คน (<?= $pct($t['red']) ?>%) ·
                    คะแนนสูงสุด <?= $s['top_red'][0]['score'] ?? 0 ?> คะแนน
                </div>
            </div>
            <span
                class="btn-ghost shrink-0 self-start sm:self-center">ดูรายชื่อทั้งหมด<?= icon('arrow-right', 'w-4 h-4 transition-transform group-hover:translate-x-0.5') ?></span>
            </a>

            <!-- ================= ASSISTANCE PROGRESS (red cases) ================= -->
            <?php
            $ar   = $assist['red'];
            $segs = [['done', 'ช่วยเหลือแล้ว', '#0aac23'], ['progress', 'กำลังดำเนินการ', '#257de0'], ['planned', 'วางแผนแล้ว', '#f47230'], ['none', 'ยังไม่ได้รับการช่วยเหลือ', '#dc3c3d']];
            $arT  = max(1, $ar['total']);
            ?>
            <section<?= hide_attr('dashboard.assist', 'ความคืบหน้าการช่วยเหลือกลุ่มวิกฤต') ?>
                class="mt-4 card card-pad reveal">
                <div class="flex flex-col lg:flex-row lg:items-center gap-5">
                    <div class="lg:w-72 shrink-0">
                        <div class="flex items-center gap-2 text-sm muted">
                            <?= icon('heart', 'w-4 h-4 text-forest-600') ?>ความคืบหน้าการช่วยเหลือกลุ่มวิกฤต</div>
                        <div class="mt-1 flex items-end gap-2"><span class="text-4xl font-semibold num"
                                data-count="<?= $ar['done'] ?>">0</span><span class="muted mb-1">/
                                <?= nf($ar['total']) ?> ราย ช่วยเหลือแล้ว</span></div>
                        <div class="text-xs muted mt-1">เข้าถึงแล้ว
                            <?= nf(($ar['total'] - $ar['none']) / $arT * 100, 1) ?>% · บันทึกการดำเนินการ
                            <?= nf($assist['actions']) ?> ครั้ง</div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex h-4 rounded-full overflow-hidden gap-[2px]" role="img"
                            aria-label="สัดส่วนสถานะการช่วยเหลือกลุ่มแดง">
                            <?php foreach ($segs as [$k, $l, $c]): if (! $ar[$k]) continue; ?>
                            <div class="h-full first:rounded-l-full last:rounded-r-full"
                                title="<?= $l ?> <?= $ar[$k] ?> ราย"
                                style="width:0;transition:width 1.4s;background:<?= $c ?>"
                                data-width="<?= $ar[$k] / $arT * 100 ?>%"></div>
                            <?php endforeach ?>
                        </div>
                        <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <?php foreach ($segs as [$k, $l, $c]): ?>
                            <a href="<?= site_url('residents') ?>?tier=red&status=assist:<?= $k ?>"
                                class="rounded-xl surface-2 px-3 py-2 hover:ring-1 ring-sbpac-400 transition">
                                <div class="flex items-center gap-1.5 text-[11px] muted"><span
                                        class="w-2 h-2 rounded-full" style="background:<?= $c ?>"></span><?= $l ?></div>
                                <div class="text-lg font-semibold num"><?= nf($ar[$k]) ?></div>
                            </a>
                            <?php endforeach ?>
                        </div>
                    </div>
                    <a href="<?= site_url('assistance') ?>"
                        class="btn-ghost shrink-0 self-start lg:self-center">กระดานติดตาม
                        <?= icon('arrow-right', 'w-4 h-4') ?></a>
                </div>
                </section>

                <!-- ================= เทียบกับรอบสำรวจก่อน ================= -->
                <?php
                $tr   = array_values(array_filter($mon['trend'], static fn($x) => $x['n'] > 0));
                $cur  = null;
                $prv = null;
                foreach ($tr as $i => $x) {
                    if ($x['current']) {
                        $cur = $x;
                        $prv = $tr[$i - 1] ?? null;
                    }
                }
                $cur ??= end($tr) ?: null;
                $tot  = end($mon['card']) ?: ['v' => []];
                $delta = static function ($now, $before, bool $upIsGood = false, string $unit = '', int $dec = 0) {
                    if ($before === null || $now === null) return '<span class="delta-flat text-xs">ไม่มีข้อมูลรอบก่อน</span>';
                    $d = round($now - $before, $dec);
                    if (abs($d) < 0.05) return '<span class="delta-flat text-xs">เท่าเดิม</span>';
                    $cls = ($d > 0 ? 'delta-up' : 'delta-down') . ($upIsGood ? ' goodup' : '');
                    return '<span class="' . $cls . ' text-xs font-semibold num">' . ($d > 0 ? '▲ +' : '▼ ') . nf($d, $dec) . $unit . '</span>';
                };
                $tx = $mon['trans'];
                ?>
                <?php if ($cur): ?>
                <section<?= hide_attr('dashboard.compare', 'เทียบกับรอบสำรวจก่อน') ?> class="mt-6">
                    <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                        <div>
                            <h2 class="text-lg font-semibold">เทียบกับรอบสำรวจก่อน</h2>
                            <p class="text-xs muted">รอบ
                                <?= esc($cur['code']) ?><?= $prv ? ' เทียบกับรอบ ' . esc($prv['code']) : '' ?> ·
                                นับจากคะแนนล่าสุดของแต่ละคนในแต่ละรอบ</p>
                        </div>
                        <a href="#monitor" class="text-xs underline muted">ดูแนวโน้มทุกรอบ</a>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                        <?php foreach (
                                [
                                    ['ผู้ได้รับการสำรวจ', nf($cur['n']), 'คน', $delta($cur['n'], $prv['n'] ?? null, true, ' คน')],
                                    ['กลุ่มวิกฤต (แดง)', nf($cur['red']), 'คน', $delta($cur['red'], $prv['red'] ?? null, false, ' คน')],
                                    ['สัดส่วนกลุ่มแดง', nf($cur['red_pct'], 1), '%', $delta($cur['red_pct'], $prv['red_pct'] ?? null, false, ' จุด', 1)],
                                    ['คะแนนเปราะบางเฉลี่ย', nf($cur['avg'], 1), '/100', $delta($cur['avg'], $prv['avg'] ?? null, false, '', 1)],
                                    ['ระดับดีขึ้น / แย่ลง', nf($tx['improved'] ?? 0) . ' / ' . nf($tx['worsened'] ?? 0), 'คน', '<span class="text-xs muted">จาก ' . nf($tx['n']) . ' คนที่มีข้อมูลทั้ง 2 รอบ</span>'],
                                ] as $i => [$l, $v, $u, $d]
                            ): ?>
                        <div
                            class="card p-4 reveal delay-<?= $i + 1 ?> <?= $i === 4 ? 'col-span-2 lg:col-span-1' : '' ?>">
                            <div class="text-xs muted"><?= $l ?></div>
                            <div class="mt-1 flex items-baseline gap-1"><span
                                    class="text-2xl font-semibold num"><?= $v ?></span><span
                                    class="text-xs muted"><?= $u ?></span></div>
                            <div class="mt-1"><?= $d ?></div>
                        </div>
                        <?php endforeach ?>
                    </div>
                    </section>
                    <?php endif ?>

                    <!-- ================= ROLE PANEL + THIS WEEK + ALERTS ================= -->
                    <?php $wk = $mon['week'];
                    $role = session('user')['role'] ?? ''; ?>
                    <section class="mt-4 grid lg:grid-cols-3 gap-4 items-start">
                        <?php if ($role === 'field_officer'): ?>
                        <div<?= hide_attr('dashboard.mywork', 'งานของฉัน (เจ้าหน้าที่ภาคสนาม)') ?>
                            class="card card-pad reveal">
                            <h3 class="card-title flex items-center gap-2">
                                <?= icon('gps', 'w-4 h-4 text-sbpac-500') ?>งานของฉัน</h3>
                            <p class="card-sub mb-3">ครัวเรือนที่ได้รับมอบหมายให้สำรวจ <?= count($mon['tasks']) ?> หลัง
                                · ระบบปิดงานให้อัตโนมัติเมื่อบันทึกข้อมูลสมาชิก</p>
                            <div class="rounded-md surface-2 px-3 py-2 mb-3 text-sm flex items-center justify-between"
                                x-data="{ n: null }"
                                x-init="App.offlineCount && App.offlineCount().then(v => n = v).catch(() => {})">
                                <span>รอซิงก์จากเครื่องนี้</span><b class="num"
                                    x-text="n === null ? '—' : n + ' รายการ'"></b>
                            </div>
                            <ul class="space-y-2 max-h-72 overflow-y-auto">
                                <?php foreach (array_slice($mon["tasks"], 0, 12) as $tk): $late = $tk["due_date"] && $tk["due_date"] < date("Y-m-d");
                                        $today = $tk["due_date"] === date("Y-m-d"); ?>
                                <li><a href="<?= site_url('households/' . $tk['hid']) ?>"
                                        class="flex items-center gap-3 rounded-md border hairline px-3 py-2 hover:bg-[var(--surface-2)]">
                                        <span class="min-w-0 flex-1"><span class="block text-sm font-medium">บ้านเลขที่
                                                <?= esc($tk['house_no']) ?> · ม.<?= $tk['moo'] ?>
                                                <?= esc($tk['sub']) ?></span><span
                                                class="block text-[11px] muted truncate"><?= $tk['members'] ?>
                                                คน<?= $tk['note'] ? ' · ' . esc($tk['note']) : '' ?></span></span>
                                        <span class="text-[11px] font-medium shrink-0"
                                            style="color:<?= $late ? 'var(--crit)' : ($today ? 'var(--warn)' : 'var(--text-2)') ?>"><?= $tk['due_date'] ? ($late ? 'เลยกำหนด ' : ($today ? 'วันนี้ ' : 'ภายใน ')) . thdate($tk['due_date']) : 'ไม่กำหนด' ?></span>
                                    </a></li>
                                <?php endforeach ?>
                                <?php if (! $mon['tasks']): ?><li class="text-sm muted py-4 text-center">ไม่มีงานค้าง
                                </li><?php endif ?>
                            </ul>
                            <a href="<?= site_url('fieldwork') ?>" class="btn-ghost w-full mt-3">ดูงานทั้งหมด
                                <?= icon('arrow-right', 'w-4 h-4') ?></a>
                            </div>
                            <?php elseif (isset($mon['dq'])): ?>
                            <div<?= hide_attr('dashboard.review', 'งานตรวจสอบข้อมูล') ?> class="card card-pad reveal">
                                <h3 class="card-title flex items-center gap-2">
                                    <?= icon('check', 'w-4 h-4 text-sbpac-500') ?>งานตรวจสอบข้อมูล</h3>
                                <p class="card-sub mb-3">คิวอนุมัติและคุณภาพข้อมูล ณ ขณะนี้</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <a href="<?= site_url('residents') ?>?status=pending"
                                        class="rounded-md surface-2 p-3 hover:ring-1 ring-sbpac-400">
                                        <div class="text-[11px] muted">รออนุมัติ</div>
                                        <div class="text-2xl font-semibold num"><?= nf($mon['queue']) ?></div>
                                    </a>
                                    <a href="<?= site_url('data-quality') ?>"
                                        class="rounded-md surface-2 p-3 hover:ring-1 ring-sbpac-400">
                                        <div class="text-[11px] muted">คะแนนคุณภาพข้อมูล</div>
                                        <div class="text-2xl font-semibold num"><?= nf($mon['dq']['score'], 1) ?><span
                                                class="text-sm muted">%</span></div>
                                    </a>
                                </div>
                                <ul class="mt-3 space-y-1.5 text-sm">
                                    <?php foreach ($mon['dq']['top'] as $c): ?>
                                    <li><a class="flex justify-between gap-2 hover:underline"
                                            href="<?= site_url('residents') ?>?dq=<?= $c['key'] ?>"><span
                                                class="truncate"><?= esc($c['label']) ?></span><b class="num shrink-0"
                                                style="color:var(--crit)"><?= nf($c['count']) ?></b></a></li>
                                    <?php endforeach ?>
                                </ul>
                                <a href="<?= site_url('data-quality') ?>" class="btn-ghost w-full mt-3">ตรวจคุณภาพข้อมูล
                                    <?= icon('arrow-right', 'w-4 h-4') ?></a>
                                </div>
                                <?php else: ?>
                                <div<?= hide_attr('dashboard.coverage', 'ความครอบคลุมการสำรวจรอบนี้') ?>
                                    class="card card-pad reveal">
                                    <h3 class="card-title flex items-center gap-2">
                                        <?= icon('target', 'w-4 h-4 text-sbpac-500') ?>ความครอบคลุมการสำรวจรอบนี้</h3>
                                    <p class="card-sub mb-3">ครัวเรือนที่สำรวจแล้วในรอบ
                                        <?= esc($mon['round']['code'] ?? '—') ?> · มีบันทึกความยินยอม PDPA</p>
                                    <?php foreach ([['coverage', 'ครัวเรือนสำรวจแล้ว'], ['consent', 'มีบันทึกความยินยอม']] as [$k, $l]): $v = $tot['v'][$k] ?? null; ?>
                                    <div class="mb-3">
                                        <div class="flex justify-between text-sm"><span><?= $l ?></span><b
                                                class="num"><?= $v === null ? '—' : nf($v, 1) . '%' ?></b></div>
                                        <div class="bar-track mt-1">
                                            <div class="bar-fill bg-sbpac-500" style="width:0"
                                                data-width="<?= (float) $v ?>%"></div>
                                        </div>
                                    </div>
                                    <?php endforeach ?>
                                    <a href="<?= site_url('reports/monthly') ?>"
                                        class="btn-ghost w-full mt-1"><?= icon('printer', 'w-4 h-4') ?>รายงานประจำเดือน</a>
                                    </div>
                                    <?php endif ?>

                                    <div<?= hide_attr('dashboard.week', 'สัปดาห์นี้') ?> class="card card-pad reveal">
                                        <h3 class="card-title flex items-center gap-2">
                                            <?= icon('clock', 'w-4 h-4 text-sbpac-500') ?>สัปดาห์นี้</h3>
                                        <p class="card-sub mb-3">ความเคลื่อนไหว 7 วันที่ผ่านมา (ตั้งแต่
                                            <?= thdate(substr($wk['from'], 0, 10)) ?>)</p>
                                        <dl class="divide-y hairline text-sm">
                                            <?php foreach (
                                                [
                                                    ['เข้ากลุ่มวิกฤตใหม่', $wk['new_red'], 'var(--crit)', site_url('residents') . '?tier=red'],
                                                    ['ระดับดีขึ้น', $wk['improved'], 'var(--good)', null],
                                                    ['ระดับแย่ลง', $wk['worsened'], 'var(--warn)', null],
                                                    ['ปิดเคสช่วยเหลือ', $wk['closed'], null, site_url('assistance')],
                                                    ['บันทึกการช่วยเหลือ', $wk['actions'], null, site_url('assistance')],
                                                    ['บันทึกประชากรใหม่ / แก้ไข', $wk['created'] . ' / ' . $wk['edited'], null, null],
                                                    ['เกิด · ตาย · ย้ายเข้า · ย้ายออก', implode(' · ', $wk['events']), null, site_url('population')],
                                                ] as [$l, $v, $col, $href]
                                            ): ?>
                                            <div class="flex items-center justify-between py-2 gap-3">
                                                <dt class="muted">
                                                    <?= $href ? '<a class="hover:underline" href="' . $href . '">' . $l . '</a>' : $l ?>
                                                </dt>
                                                <dd class="font-semibold num"
                                                    <?= $col ? 'style="color:' . $col . '"' : '' ?>>
                                                    <?= is_int($v) ? nf($v) : esc($v) ?></dd>
                                            </div>
                                            <?php endforeach ?>
                                        </dl>
                                        <?php if ($wk['new_red_codes']): ?><p class="text-[11px] muted mt-2">
                                            ผู้เข้ากลุ่มวิกฤตใหม่:
                                            <?php foreach (array_slice($wk['new_red_codes'], 0, 6) as $c): ?><a
                                                class="underline mr-1"
                                                href="<?= site_url('residents') ?>?highlight=<?= esc($c) ?>"><?= esc($c) ?></a><?php endforeach ?>
                                        </p><?php endif ?>
                                        </div>

                                        <div<?= hide_attr('dashboard.alerts', 'สัญญาณเตือนตามกฎ') ?>
                                            class="card card-pad reveal">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <h3 class="card-title flex items-center gap-2">
                                                        <?= icon('alert', 'w-4 h-4 text-sbpac-500') ?>สัญญาณเตือนตามกฎ
                                                    </h3>
                                                    <p class="card-sub mb-3">เงื่อนไขที่ผู้ดูแลระบบตั้งไว้ ·
                                                        คลิกเพื่อดูรายชื่อ</p>
                                                </div>
                                                <?php if (can('super_admin')): ?><a
                                                    href="<?= site_url('settings/alerts') ?>"
                                                    class="chip shrink-0"><?= icon('cog', 'w-3.5 h-3.5') ?>ตั้งค่า</a><?php endif ?>
                                            </div>
                                            <ul class="space-y-2">
                                                <?php foreach ($mon['alerts'] as $a): [$sl, $sc] = \App\Libraries\AlertRules::SEVERITY[$a['severity']]; ?>
                                                <li><a href="<?= site_url('residents') ?>?rule=<?= $a['id'] ?>"
                                                        class="flex items-center gap-3 rounded-md border hairline px-3 py-2 hover:bg-[var(--surface-2)]"
                                                        style="border-left:3px solid <?= $sc ?>">
                                                        <span class="min-w-0 flex-1"><span
                                                                class="block text-sm font-medium leading-snug"><?= esc($a['name']) ?></span><span
                                                                class="block text-[11px] muted">ความรุนแรง<?= $sl ?></span></span>
                                                        <span class="text-xl font-semibold num"
                                                            style="color:<?= $a['count'] ? $sc : 'var(--text-3)' ?>"><?= nf($a['count']) ?></span>
                                                    </a></li>
                                                <?php endforeach ?>
                                                <?php if (! $mon['alerts']): ?><li
                                                    class="text-sm muted py-4 text-center">ยังไม่มีกฎเตือนภัยที่เปิดใช้
                                                </li><?php endif ?>
                                            </ul>
                                            </div>
                    </section>

                    <!-- ================= EXECUTIVE INSIGHTS ================= -->
                    <section<?= hide_attr('dashboard.insights', 'ข้อค้นพบสำหรับผู้บริหาร') ?> class="mt-6">
                        <div class="flex items-end justify-between mb-3">
                            <div>
                                <h2 class="text-lg font-semibold">สรุปสำหรับผู้บริหาร</h2>
                                <p class="text-xs muted">คำนวณจากข้อมูลล่าสุดทุกครั้งที่เปิดหน้า</p>
                            </div>
                        </div>
                        <div
                            class="flex gap-3 overflow-x-auto no-scrollbar snap-x pb-1 md:grid md:grid-cols-2 xl:grid-cols-5 md:overflow-visible">
                            <?php foreach ($s['insights'] as $i => $in): $col = $toneC[$in['tone']]; ?>
                            <article
                                class="card p-4 reveal delay-<?= $i + 1 ?> min-w-[78%] sm:min-w-[46%] md:min-w-0 snap-start overflow-hidden">
                                <span class="tint-ico mb-3"
                                    style="--k:<?= $col ?>"><?= icon($in['icon'], 'w-4 h-4') ?></span>
                                <h3 class="text-sm font-semibold leading-snug"><?= esc($in['title']) ?></h3>
                                <p class="text-xs muted mt-1.5 leading-relaxed font-body"><?= esc($in['text']) ?></p>
                            </article>
                            <?php endforeach ?>
                        </div>
                        </section>

                        <!-- ================= POPULATION + AI ================= -->
                        <section class="mt-6 grid xl:grid-cols-[400px_minmax(0,1fr)] gap-4 items-start">
                            <div class="space-y-4">
                                <?php $l12 = $pop['last12'];
                                $net = $l12['birth'] - $l12['death'] + $l12['move_in'] - $l12['move_out']; ?>
                                <a<?= hide_attr('dashboard.pop12', 'การ์ดการเปลี่ยนแปลงประชากร 12 เดือน') ?>
                                    href="<?= site_url('population') ?>"
                                    class="card card-pad reveal block hover:ring-1 ring-sbpac-400 transition">
                                    <div class="flex items-center justify-between">
                                        <h3 class="card-title flex items-center gap-2">
                                            <?= icon('chart', 'w-5 h-5 text-sbpac-500') ?>การเปลี่ยนแปลงประชากร 12 เดือน
                                        </h3>
                                        <span class="text-xs text-sbpac-600">ดูการวิเคราะห์ →</span>
                                    </div>
                                    <div class="mt-4 grid grid-cols-4 gap-2 text-center">
                                        <?php foreach ([['birth', 'เกิด', 'var(--s1)'], ['death', 'ตาย', 'var(--s2)'], ['move_in', 'ย้ายเข้า', 'var(--s3)'], ['move_out', 'ย้ายออก', 'var(--s4)']] as [$k, $l, $c]): ?>
                                        <div class="rounded-xl surface-2 py-2.5">
                                            <div class="flex items-center justify-center gap-1 text-[11px] muted"><span
                                                    class="w-2 h-2 rounded-full"
                                                    style="background:<?= $c ?>"></span><?= $l ?></div>
                                            <div class="text-xl font-semibold num" data-count="<?= $l12[$k] ?>">0</div>
                                        </div>
                                        <?php endforeach ?>
                                    </div>
                                    <div class="mt-3 flex items-center justify-between text-sm">
                                        <span class="muted">เปลี่ยนแปลงสุทธิ</span>
                                        <span
                                            class="font-semibold num <?= $net < 0 ? 'text-rose-600' : 'text-forest-600' ?>"><?= $net > 0 ? '+' : '' ?><?= nf($net) ?>
                                            คน</span>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-sm">
                                        <span class="muted">อัตราเพิ่มเฉลี่ย 3 ปี</span>
                                        <span
                                            class="font-semibold num <?= $pop['avg_growth'] < 0 ? 'text-rose-600' : 'text-forest-600' ?>"><?= $pop['avg_growth'] > 0 ? '+' : '' ?><?= $pop['avg_growth'] ?>%
                                            / ปี</span>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-sm">
                                        <span class="muted">ประมาณการปี <?= end($pop['projection'])['year'] ?></span>
                                        <span class="font-semibold num"><?= nf(end($pop['projection'])['pop']) ?>
                                            คน</span>
                                    </div>
                                    </a>
                                    <?php $ek = $edu['kpi']; ?>
                                    <a<?= hide_attr('dashboard.edu', 'การ์ดการศึกษาในพื้นที่') ?>
                                        href="<?= site_url('education') ?>"
                                        class="card card-pad reveal block hover:ring-1 ring-sbpac-400 transition">
                                        <div class="flex items-center justify-between">
                                            <h3 class="card-title flex items-center gap-2">
                                                <?= icon('book', 'w-5 h-5 text-sbpac-500') ?>การศึกษาในพื้นที่</h3>
                                            <span class="text-xs text-sbpac-600">ดูการวิเคราะห์ →</span>
                                        </div>
                                        <div class="mt-3 space-y-2.5">
                                            <?php foreach ([['เด็ก 6–14 ปี อยู่ในระบบ', $ek['r_6_14']], ['เยาวชน 15–17 ปี ได้เรียนต่อ', $ek['r_15_17']], ['ปฐมวัย 3–5 ปี เข้าศูนย์เด็กเล็ก', $ek['r_pre']]] as [$l, $v]): ?>
                                            <div>
                                                <div class="flex justify-between text-sm"><span
                                                        class="muted"><?= $l ?></span><b
                                                        class="num <?= $v < 80 ? 'text-amber-600' : '' ?>"><?= nf($v, 1) ?>%</b>
                                                </div>
                                                <div class="relative mt-1 h-2 rounded-full"
                                                    style="background:var(--surface-2);border:1px solid var(--border)">
                                                    <div class="h-full rounded-full"
                                                        style="width:0;transition:width 1.2s;background:var(--s3)"
                                                        data-width="<?= $v ?>%"></div>
                                                    <div class="absolute -top-0.5 -bottom-0.5 border-l-2 border-dashed"
                                                        style="left:95%;border-color:var(--text-2)"
                                                        title="เป้าหมาย 95%"></div>
                                                </div>
                                            </div>
                                            <?php endforeach ?>
                                        </div>
                                        <div
                                            class="mt-3 flex items-center justify-between text-sm rounded-md border border-red-500/25 bg-red-500/5 px-3 py-2">
                                            <span>เด็ก 6–17 ปี นอกระบบการศึกษา</span><b
                                                class="num text-red-600"><?= nf($ek['oos']) ?> คน</b>
                                        </div>
                                        </a>
                            </div>
                            <div<?= hide_attr('dashboard.ai', 'AI สรุปสถานการณ์สำหรับผู้บริหาร') ?>>
                                <?= view('partials/ai_panel', ['scope' => 'overview', 'ai_title' => 'AI สรุปสถานการณ์สำหรับผู้บริหาร']) ?>
                                </div>
                        </section>

                        <!-- ================= KPI 6 TILES ================= -->
                        <section<?= hide_attr('dashboard.kpi', 'ตัวเลขสรุป 6 ช่อง') ?>
                            class="mt-6 grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-6 gap-3 sm:gap-4">
                            <?php
                            $tiles = [
                                ['ประชากรทั้งหมด (N)', $s['population'], 'คน', 'users', '#257de0', 'ไทย ' . nf($s['pop_thai']) . ' · ไม่ใช่ไทย ' . nf($s['pop_non_thai']), 0],
                                ['ครัวเรือนในระบบ', $s['reg_households'], 'ครัวเรือน', 'home', '#00b894', 'เฉลี่ย ' . nf($s['sample'] / max(1, $s['reg_households']), 1) . ' คน/ครัวเรือน · ทะเบียน ' . nf($s['households']) . ' หลัง', 0],
                                ['ทะเบียนรายบุคคล', $s['sample'], 'คน', 'target', '#6a4ce2', 'ชาย ' . $s['sample_male'] . ' · หญิง ' . ($s['sample'] - $s['sample_male']), 0],
                                ['กลุ่มวิกฤต (สีแดง)', $t['red'], 'คน', 'alert', '#dc3c3d', 'เฝ้าระวัง ' . $t['yellow'] . ' · ปกติ ' . $t['green'], 0],
                                ['อัตราเบิกจ่ายงบบูรณาการ', $s['budget']['rate'], '%', 'wallet', '#d4af37', mthb($s['budget']['disbursed']) . ' / ' . mthb($s['budget']['allocated']) . ' ลบ.', 1],
                                ['อยู่ในจุดไม่มีสัญญาณ', $s['no_signal'] / $n * 100, '%', 'wifi-off', '#f47230', nf($s['no_signal']) . ' คน · ใช้โหมดออฟไลน์', 1],
                            ];
                            foreach ($tiles as $i => [$label, $val, $unit, $ic, $col, $sub, $dec]): ?>
                            <div class="kpi reveal delay-<?= $i % 5 + 1 ?>">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="kpi-label pt-1"><?= $label ?></div>
                                    <span class="kpi-icon shrink-0"
                                        style="background:color-mix(in srgb,<?= $col ?> 12%,var(--surface));color:<?= $col ?>"><?= icon($ic, 'w-[18px] h-[18px]') ?></span>
                                </div>
                                <div class="flex items-baseline gap-1 mt-1">
                                    <span class="kpi-value" data-count="<?= $val ?>"
                                        data-dec="<?= $dec ?>">0</span><span class="text-sm muted"><?= $unit ?></span>
                                </div>
                                <div class="text-[11px] muted mt-1 truncate"><?= esc($sub) ?></div>
                            </div>
                            <?php endforeach ?>
                            </section>

                            <!-- ================= POLICY KPIs + MINI MAP ================= -->
                            <section class="mt-6 grid xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-4">
                                <div<?= hide_attr('dashboard.policy', 'ตัวชี้วัดยุทธศาสตร์ ศอ.บต. (Policy KPIs)') ?>
                                    class="card card-pad reveal">
                                    <div class="flex items-start justify-between gap-3 mb-4">
                                        <div>
                                            <h3 class="card-title">ตัวชี้วัดยุทธศาสตร์ ศอ.บต. (Policy KPIs)</h3>
                                            <p class="card-sub">ค่าฐาน → ค่าปัจจุบันจากกลุ่มตัวอย่าง → เป้าหมายปี 2569
                                            </p>
                                        </div>
                                        <div class="hidden sm:flex items-center gap-3 text-[11px] muted">
                                            <span class="flex items-center gap-1"><span
                                                    class="w-3 h-0.5 bg-slate-400"></span>ค่าฐาน</span>
                                            <span class="flex items-center gap-1"><span
                                                    class="w-0.5 h-3 bg-royal-500"></span>เป้าหมาย</span>
                                        </div>
                                    </div>
                                    <div class="space-y-5">
                                        <?php foreach ($s['kpis'] as $k):
                                            $cur = (float) $k['current_sample_value'];
                                            $tg = (float) $k['target_value'];
                                            $bs = (float) $k['baseline_value'];
                                            $ach = ($tg - $bs) > 0 ? max(0, min(100, ($cur - $bs) / ($tg - $bs) * 100)) : 100;
                                            $col = $ach >= 75 ? '#0aac23' : ($ach >= 50 ? '#257de0' : '#f47230'); ?>
                                        <div>
                                            <div class="flex items-start justify-between gap-3 text-sm">
                                                <div class="min-w-0">
                                                    <span
                                                        class="text-[11px] font-semibold text-royal-700 dark:text-royal-300"><?= esc($k['kpi_code']) ?>
                                                        · <?= esc($k['kpi_dimension']) ?></span>
                                                    <div class="leading-snug font-body"><?= esc($k['kpi_title']) ?>
                                                    </div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <div class="font-semibold num"><span data-count="<?= $cur ?>"
                                                            data-dec="2">0</span>%</div>
                                                    <div class="text-[11px] muted num">เป้า <?= nf($tg, 0) ?>%</div>
                                                </div>
                                            </div>
                                            <div class="relative mt-2">
                                                <div class="bar-track h-2.5">
                                                    <div class="bar-fill" style="width:0;background:<?= $col ?>"
                                                        data-width="<?= $cur ?>%"></div>
                                                </div>
                                                <span class="absolute top-[-3px] h-4 w-0.5 bg-slate-400/80"
                                                    style="left:<?= $bs ?>%" title="ค่าฐาน <?= $bs ?>%"></span>
                                                <span class="absolute top-[-4px] h-[18px] w-1 rounded bg-royal-500"
                                                    style="left:<?= $tg ?>%" title="เป้าหมาย <?= $tg ?>%"></span>
                                            </div>
                                            <div class="text-[11px] muted mt-1">บรรลุความก้าวหน้าแล้ว
                                                <?= nf($ach, 1) ?>% ของระยะทางสู่เป้าหมาย</div>
                                        </div>
                                        <?php endforeach ?>
                                    </div>
                                    </div>

                                    <div<?= hide_attr('dashboard.map', 'แผนที่สถานการณ์ (GIS Snapshot)') ?>
                                        class="card overflow-hidden reveal flex flex-col">
                                        <div class="card-pad pb-3 flex items-start justify-between gap-3">
                                            <div>
                                                <h3 class="card-title">แผนที่สถานการณ์ (GIS Snapshot)</h3>
                                                <p class="card-sub">หมุดกลุ่มวิกฤต <?= $t['red'] ?> ราย · จุดเสี่ยงภัย
                                                    <?= count($s['hazards']) ?> โซน · สถานที่สำคัญ
                                                    <?= $s['landmarks'] ?> จุด</p>
                                            </div>
                                            <a href="<?= site_url('gis-map') ?>"
                                                class="btn-ghost !py-1.5 !px-3 text-xs shrink-0"><?= icon('layers', 'w-4 h-4') ?>เปิดแผนที่เต็ม</a>
                                        </div>
                                        <div id="mini-map" class="flex-1 min-h-[320px]"></div>
                                        </div>
                            </section>

                            <!-- ================= ติดตามผลตามรอบสำรวจ ================= -->
                            <div<?= hide_attr('dashboard.monitor_h', 'หัวข้อ “ติดตามผลตามรอบสำรวจ”') ?> data-auto-head id="monitor"
                                class="mt-8 mb-3 scroll-mt-24">
                                <h2 class="text-lg font-semibold flex items-center gap-2">
                                    <?= icon('chart', 'w-5 h-5 text-sbpac-500') ?>ติดตามผลตามรอบสำรวจ</h2>
                                <p class="text-xs muted">ประวัติคะแนนถูกเก็บทุกครั้งที่บันทึก/แก้ไข (ไม่เขียนทับ) ·
                                    ข้อมูลรอบ 2567–2568 เป็นข้อมูลสังเคราะห์เพื่อสาธิต · ค่าเป้าหมายเป็นค่าตัวอย่าง
                                    แก้ได้ที่ตั้งค่า</p>
                                </div>
                                <section class="grid xl:grid-cols-3 gap-4">
                                    <?= chart_card('trend', 'สัดส่วนระดับความเปราะบางในแต่ละรอบสำรวจ', ['no' => 11, 'icon' => 'chart', 'q' => 'เส้นประ = ค่าเป้าหมายสัดส่วนกลุ่มแดง', 'body' => '<div class="chart-box"><canvas id="chart-trend" role="img" aria-label="แนวโน้มระดับความเปราะบางตามรอบสำรวจ"></canvas></div>']) ?>

                                    <section<?= hide_attr('dashboard.trans', 'การย้ายระดับระหว่างรอบ') ?>
                                        class="chart-card reveal">
                                        <header class="chart-head">
                                            <div class="flex items-start gap-3 min-w-0"><span
                                                    class="chart-ico"><?= icon('layers', 'w-5 h-5') ?></span>
                                                <div class="min-w-0">
                                                    <div class="chart-tag"><span class="fig-no">ภาพที่ 12</span></div>
                                                    <h3 class="card-title">การย้ายระดับระหว่างรอบ
                                                        <?= esc(($tx['from'] ?? '—') . ' → ' . ($tx['to'] ?? '—')) ?>
                                                    </h3>
                                                    <p class="card-sub">แถว = ระดับในรอบก่อน · คอลัมน์ =
                                                        ระดับในรอบปัจจุบัน</p>
                                                </div>
                                            </div>
                                        </header>
                                        <div class="chart-body">
                                            <?php $tl = ['red' => ['แดง', 'var(--crit)'], 'yellow' => ['เหลือง', 'var(--warn)'], 'green' => ['เขียว', 'var(--good)']];
                                            $rank = ['green' => 0, 'yellow' => 1, 'red' => 2]; ?>
                                            <table class="tmx" aria-label="ตารางการย้ายระดับ">
                                                <tr>
                                                    <th></th><?php foreach ($tl as [$l, $c]): ?><th><span
                                                            class="inline-block w-2 h-2 rounded-sm mr-1"
                                                            style="background:<?= $c ?>"></span>→ <?= $l ?></th>
                                                    <?php endforeach ?>
                                                </tr>
                                                <?php foreach ($tl as $from => [$lf, $cf]): $rowN = max(1, array_sum($tx['matrix'][$from])); ?>
                                                <tr>
                                                    <th class="text-left"><span
                                                            class="inline-block w-2 h-2 rounded-sm mr-1"
                                                            style="background:<?= $cf ?>"></span><?= $lf ?></th>
                                                    <?php foreach ($tl as $to => $_): $v = $tx['matrix'][$from][$to];
                                                            $better = $rank[$to] < $rank[$from];
                                                            $worse = $rank[$to] > $rank[$from];
                                                            $bg = $better ? 'color-mix(in srgb,var(--good) ' . (8 + round($v / $rowN * 40)) . '%,var(--surface))' : ($worse ? 'color-mix(in srgb,var(--crit) ' . (8 + round($v / $rowN * 40)) . '%,var(--surface))' : 'var(--surface-2)'); ?>
                                                    <td style="background:<?= $bg ?>">
                                                        <?= nf($v) ?><small><?= nf($v / $rowN * 100, 0) ?>%</small></td>
                                                    <?php endforeach ?>
                                                </tr>
                                                <?php endforeach ?>
                                            </table>
                                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs muted">
                                                <span><span
                                                        class="inline-block w-2.5 h-2.5 rounded-sm align-middle mr-1"
                                                        style="background:color-mix(in srgb,var(--good) 35%,var(--surface))"></span>ดีขึ้น
                                                    <b class="num"
                                                        style="color:var(--text)"><?= nf($tx['improved'] ?? 0) ?></b>
                                                    คน</span>
                                                <span><span
                                                        class="inline-block w-2.5 h-2.5 rounded-sm align-middle mr-1"
                                                        style="background:color-mix(in srgb,var(--crit) 35%,var(--surface))"></span>แย่ลง
                                                    <b class="num"
                                                        style="color:var(--text)"><?= nf($tx['worsened'] ?? 0) ?></b>
                                                    คน</span>
                                                <span>n = <?= nf($tx['n']) ?> คน (มีข้อมูลทั้ง 2 รอบ)</span>
                                            </div>
                                        </div>
                                </section>

                                <?= chart_card('impact', 'ผลของการช่วยเหลือต่อกลุ่มวิกฤต', ['no' => 13, 'icon' => 'heart', 'q' => 'ร้อยละของผู้ที่อยู่กลุ่มแดงในรอบก่อน แล้วออกจากกลุ่มแดงในรอบนี้', 'read' => 'เปรียบเทียบผู้ที่ได้รับการช่วยเหลือจนเสร็จสิ้น กับผู้ที่ยังไม่ได้รับ — เป็นการเปรียบเทียบเชิงสังเกต ไม่ใช่การพิสูจน์เชิงสาเหตุ เพราะสองกลุ่มอาจต่างกันในปัจจัยอื่น', 'body' => '<div class="chart-box" style="height:220px"><canvas id="chart-impact" role="img" aria-label="ผลของการช่วยเหลือ"></canvas></div>']) ?>
                                </section>

                                <!-- ตารางคะแนนรายหมู่บ้าน -->
                                <?php $tg = $mon['targets'];
                                $cols = ['red', 'power', 'water', 'road', 'health', 'income', 'school', 'consent', 'coverage']; ?>
                                <section<?= hide_attr('dashboard.score', 'ตารางคะแนนรายหมู่บ้านเทียบค่าเป้าหมาย') ?>
                                    class="mt-4 card card-pad reveal">
                                    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                                        <div>
                                            <h3 class="card-title">ตารางคะแนนรายหมู่บ้านเทียบค่าเป้าหมาย</h3>
                                            <p class="card-sub">สีเขียว = ถึงเป้า · เหลือง = ใกล้เป้า · แดง = ห่างเป้า ·
                                                ค่าเป้าหมายเป็นค่าตัวอย่าง<?= can('super_admin') ? ' (<a class="underline" href="' . site_url('settings/targets') . '">แก้ไข</a>)' : '' ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="overflow-x-auto -mx-2 px-2">
                                        <table class="heat min-w-[760px]">
                                            <tr>
                                                <th>หมู่บ้าน</th><?php foreach ($cols as $k): ?><th>
                                                    <?= esc($tg[$k]['label'] ?? $k) ?><span class="tg">เป้า
                                                        <?= ($tg[$k]['direction'] ?? 'up') === 'down' ? '≤' : '≥' ?>
                                                        <?= isset($tg[$k]['target']) ? nf((float) $tg[$k]['target']) . '%' : '—' ?></span>
                                                </th><?php endforeach ?>
                                            </tr>
                                            <?php foreach ($mon['card'] as $row): ?>
                                            <tr class="<?= $row['moo'] === null ? 'total' : '' ?>">
                                                <td class="!font-medium">
                                                    <?= $row['moo'] !== null ? '<a class="hover:underline" href="' . site_url('residents') . '?moo=' . $row['moo'] . '">' . esc($row['name']) . '</a>' : esc($row['name']) ?><span
                                                        class="tg">n = <?= nf($row['n']) ?> คน</span></td>
                                                <?php foreach ($cols as $k): $v = $row['v'][$k];
                                                        $g = \App\Libraries\Monitoring::grade($v, $tg[$k] ?? null); ?>
                                                <td class="g-<?= $g ?? 'none' ?>"
                                                    title="<?= esc(($tg[$k]['label'] ?? $k) . ': ' . ($v === null ? 'ไม่มีข้อมูล' : $v . '%')) ?>">
                                                    <?= $v === null ? '—' : nf($v, 1) ?></td>
                                                <?php endforeach ?>
                                            </tr>
                                            <?php endforeach ?>
                                        </table>
                                    </div>
                                    </section>

                                    <!-- ================= 10 CHARTS ================= -->
                                    <div<?= hide_attr('dashboard.charts_h', 'หัวข้อ “กราฟวิเคราะห์เชิงลึก”') ?> data-auto-head
                                        class="mt-8 mb-3 flex items-end justify-between gap-3">
                                        <div>
                                            <h2 class="text-lg font-semibold flex items-center gap-2">
                                                <?= icon('chart', 'w-5 h-5 text-sbpac-500') ?>กราฟวิเคราะห์เชิงลึก 10
                                                ชุด</h2>
                                            <p class="text-xs muted">วางเมาส์/แตะที่กราฟเพื่อดูรายละเอียด · กราฟที่ 4
                                                คลิกเพื่อกรองรายชื่อด้านล่าง</p>
                                        </div>
                                        </div>
                                        <section class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">
                                            <?= $chart('pop', '01', 'ประชากร หลังคาเรือน และกลุ่มตัวอย่าง รายหมู่บ้าน', 'N = ' . nf($s['population']) . ' · ' . nf($s['households']) . ' หลังคาเรือน · n = ' . $s['sample'], '', '', 'users') ?>
                                            <?= $chart('nat', '02', 'สัดส่วนสัญชาติ และเพศ รายหมู่บ้าน', 'แท่งซ้าย: สัญชาติ · แท่งขวา: เพศ (ประชากรจริง)', '', '', 'id') ?>
                                            <?= $chart('legal', '03', 'เอกสารทะเบียนราษฎร 4 ประเภท', 'บัตรไทย 13 หลัก / เลข 6 / เลข 0 / เลข 7 รอพิสูจน์', '', '', 'shield') ?>
                                            <?= $chart('tier', '05', 'ระดับความเปราะบาง แดง/เหลือง/เขียว รายหมู่บ้าน', 'สัดส่วนร้อยละภายในหมู่บ้าน (ชี้เพื่อดูจำนวนคน)', '', '', 'alert') ?>
                                            <?= $chart('radar', '07', 'ความพร้อมโครงสร้างพื้นฐาน 5 มิติ', 'ร้อยละของครัวเรือนที่เข้าถึง แยกรายหมู่บ้าน', '', '', 'layers') ?>
                                            <?= $chart('age', '08', 'พีระมิดประชากรตามช่วงวัย', 'กลุ่มตัวอย่าง ชาย (ซ้าย) · หญิง (ขวา)', '', '', 'users') ?>
                                        </section>

                                        <section class="mt-4 grid xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] gap-4">
                                            <?= $chart('subv', '04', 'กลุ่มตัวอย่าง 8 กลุ่มบ้าน × ระดับแจ้งเตือน', 'คลิกที่แท่งกราฟเพื่อกรองรายชื่อกลุ่มวิกฤตด้านขวาทันที', '', '340px', 'filter') ?>

                                            <section<?= hide_attr('dashboard.urgent', 'รายชื่อเร่งด่วนสูงสุด') ?>
                                                class="card card-pad reveal flex flex-col" x-data="urgentList()"
                                                @pick-subv.window="pick($event.detail)">
                                                <div class="flex items-start justify-between gap-3 mb-3">
                                                    <div>
                                                        <h3 class="card-title">รายชื่อเร่งด่วนสูงสุด <span x-show="sub"
                                                                x-cloak class="text-red-600 dark:text-red-400">· <span
                                                                    x-text="sub && sub.name"></span></span></h3>
                                                        <p class="card-sub"
                                                            x-text="sub ? ('กลุ่มบ้าน' + sub.name + ' — วิกฤต ' + sub.red + ' จาก ' + sub.n + ' คน') : 'เรียงตามคะแนนเปราะบางจากมากไปน้อย'">
                                                        </p>
                                                    </div>
                                                    <button x-show="sub" x-cloak @click="sub=null"
                                                        class="chip"><?= icon('x', 'w-3.5 h-3.5') ?>ล้างตัวกรอง</button>
                                                </div>
                                                <div class="flex-1 overflow-y-auto max-h-[340px] -mx-2 px-2 space-y-2">
                                                    <template x-for="r in rows" :key="r.code">
                                                        <a :href="'<?= site_url('residents') ?>?q=' + r.code"
                                                            class="flex items-center gap-3 rounded-xl p-2.5 stripe-red surface-2 hover:translate-x-1 transition">
                                                            <span
                                                                class="grid place-items-center w-10 h-10 rounded-md text-white font-semibold num shrink-0"
                                                                style="background:var(--crit)" x-text="r.score"></span>
                                                            <span class="min-w-0 flex-1">
                                                                <span class="block text-sm font-medium truncate"
                                                                    x-text="r.name"></span>
                                                                <span class="block text-[11px] muted truncate"
                                                                    x-text="r.code + ' · ม.' + r.moo + ' ' + r.subvillage + ' · อายุ ' + r.age"></span>
                                                            </span>
                                                            <span
                                                                class="hidden sm:block text-[11px] muted text-right max-w-[40%] truncate"
                                                                x-text="r.need.replace(/\s*\(.*$/, '')"></span>
                                                        </a>
                                                    </template>
                                                    <p x-show="!rows.length" class="text-sm muted text-center py-8">
                                                        ไม่มีกลุ่มวิกฤตในกลุ่มบ้านนี้</p>
                                                </div>
                                        </section>
                                        </section>

                                        <section class="mt-4 grid md:grid-cols-2 gap-4">
                                            <?= $chart('budget', '06', 'งบประมาณจัดสรร vs เบิกจ่ายจริง รายโครงการ', 'หน่วย: ล้านบาท · ชี้ที่แท่งเพื่อดูเจ้าภาพและร้อยละความก้าวหน้า', '', '', 'wallet') ?>
                                            <?= $chart('income', '09', 'รายได้เฉลี่ยรายอาชีพเทียบเกณฑ์ จปฐ.', 'แถบ = ช่วงต่ำสุด–สูงสุด · จุด = ค่าเฉลี่ย (บาท/เดือน)', '', '', 'scale') ?>
                                        </section>

                                        <section class="mt-4 grid xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-4">
                                            <?= $chart('needs', '10', 'เมทริกซ์ความต้องการเร่งด่วน 5 มิติ × หมู่บ้าน', 'ขนาดวงกลม = จำนวนคน · ชี้เพื่อดูหน่วยงานเจ้าภาพหลัก', '', '330px', 'target') ?>

                                            <section<?= hide_attr('dashboard.needs_agency', 'ความต้องการ × หน่วยงานเจ้าภาพ') ?>
                                                class="card card-pad reveal">
                                                <h3 class="card-title">ความต้องการ × หน่วยงานเจ้าภาพ</h3>
                                                <p class="card-sub mb-4">
                                                    จับคู่ปัญหากับหน่วยงานรับผิดชอบเพื่อสั่งการได้ทันที</p>
                                                <ol class="space-y-3">
                                                    <?php foreach ($s['needs'] as $i => $nd): $w = $nd['total'] / $n * 100; ?>
                                                    <li>
                                                        <div class="flex items-start justify-between gap-3 text-sm">
                                                            <span class="flex gap-2 min-w-0"><span
                                                                    class="text-royal-600 font-semibold num"><?= $i + 1 ?>.</span><span
                                                                    class="font-medium leading-snug"><?= esc($nd['need']) ?></span></span>
                                                            <span
                                                                class="font-semibold num shrink-0"><?= $nd['total'] ?></span>
                                                        </div>
                                                        <div class="bar-track mt-1.5">
                                                            <div class="bar-fill bg-sbpac-500" style="width:0"
                                                                data-width="<?= $w ?>%"></div>
                                                        </div>
                                                        <div class="text-[11px] muted mt-1 flex items-center gap-1">
                                                            <?= icon('flag', 'w-3 h-3') ?><?= esc($nd['agency']) ?>
                                                        </div>
                                                    </li>
                                                    <?php endforeach ?>
                                                </ol>
                                        </section>
                                        </section>

                                        <!-- ================= WORKFLOW + VULNERABLE GROUPS ================= -->
                                        <section class="mt-4 grid md:grid-cols-2 gap-4">
                                            <div<?= hide_attr('dashboard.workflow', 'สถานะการตรวจสอบข้อมูล (Approval Workflow)') ?>
                                                class="card card-pad reveal">
                                                <h3 class="card-title">สถานะการตรวจสอบข้อมูล (Approval Workflow)</h3>
                                                <p class="card-sub mb-4">
                                                    ข้อมูลภาคสนามต้องผ่านการอนุมัติก่อนใช้อ้างอิงทางราชการ</p>
                                                <div class="grid grid-cols-3 gap-3">
                                                    <?php foreach ([['approved', 'อนุมัติแล้ว', '#257de0'], ['pending', 'รอตรวจสอบ', '#f47230'], ['synced', 'ซิงก์ออฟไลน์', '#6a4ce2']] as [$k, $l, $col]): ?>
                                                    <a href="<?= site_url('residents') ?>?status=<?= $k ?>"
                                                        class="rounded-lg p-3 sm:p-4 text-center transition"
                                                        style="background:<?= $col ?>14">
                                                        <div class="text-2xl sm:text-3xl font-semibold num"
                                                            style="color:<?= $col ?>"
                                                            data-count="<?= $s['workflow'][$k] ?>">0</div>
                                                        <div class="text-xs muted mt-1"><?= $l ?></div>
                                                    </a>
                                                    <?php endforeach ?>
                                                </div>
                                                </div>
                                                <div<?= hide_attr('dashboard.vgroups', 'กลุ่มเปราะบางเฉพาะ') ?>
                                                    class="card card-pad reveal">
                                                    <h3 class="card-title">กลุ่มเปราะบางเฉพาะ (ประกอบกราฟที่ 8)</h3>
                                                    <p class="card-sub mb-4">จำนวนผู้เปราะบางจำแนกตามประเภท</p>
                                                    <div class="flex flex-wrap gap-2">
                                                        <?php foreach ($s['vuln_groups'] as $g => $cnt): ?>
                                                        <span
                                                            class="inline-flex items-center gap-2 rounded-xl border hairline surface-2 px-3 py-2 text-sm">
                                                            <?= esc($g) ?><span
                                                                class="rounded-lg bg-sbpac-600 text-white text-xs font-semibold px-2 py-0.5 num"><?= $cnt ?></span>
                                                        </span>
                                                        <?php endforeach ?>
                                                    </div>
                                                    </div>
                                        </section>
                                        <?= $this->endSection() ?>

                                        <?= $this->section('ticker') ?>
                                        <?php for ($rep = 0; $rep < 2; $rep++): ?>
                                        <span class="px-6">กลุ่มวิกฤต <?= $t['red'] ?> คน
                                            (<?= $pct($t['red']) ?>%)</span>
                                        <?php foreach (array_slice($s['top_red'], 0, 6) as $r): ?><span
                                            class="px-6"><?= esc($r['code']) ?> · ม.<?= $r['moo'] ?>
                                            <?= esc($r['subvillage']) ?> · คะแนน
                                            <?= $r['score'] ?></span><?php endforeach ?>
                                        <?php foreach ($s['hazards'] as $h): ?><span
                                            class="px-6"><?= esc($h['zone_name']) ?> —
                                            <?= esc($h['severity_level']) ?></span><?php endforeach ?>
                                        <span class="px-6">เบิกจ่ายงบบูรณาการ <?= $s['budget']['rate'] ?>%</span>
                                        <?php endfor ?>
                                        <?= $this->endSection() ?>

                                        <?= $this->section('scripts') ?>
                                        <script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
                                        <script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
                                        <script
                                            src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>">
                                        </script>
                                        <script
                                            src="<?= base_url('assets/js/map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/map.js') ?>">
                                        </script>
                                        <script>
                                        const DASH = Object.assign(<?= json_encode($s, JSON_UNESCAPED_UNICODE) ?>, {
                                            trend: <?= json_encode($mon['trend'], JSON_UNESCAPED_UNICODE) ?>,
                                            impact: <?= json_encode($mon['impact'], JSON_UNESCAPED_UNICODE) ?>,
                                            targets: <?= json_encode($mon['targets'], JSON_UNESCAPED_UNICODE) ?>
                                        });
                                        window.DASH = DASH;

                                        function urgentList() {
                                            return {
                                                sub: null,
                                                get rows() {
                                                    const all = DASH.top_red;
                                                    return (this.sub ? all.filter((r) => r.subvillage_id === this
                                                        .sub.id) : all).slice(0, 25);
                                                },
                                                pick(s) {
                                                    this.sub = s;
                                                },
                                            };
                                        }

                                        document.addEventListener('DOMContentLoaded', () => {
                                            Charts.lazy(DASH, {
                                                drillBase: <?= json_encode(http_build_query($f), JSON_UNESCAPED_UNICODE) ?>,
                                                subv: {
                                                    onPick: (s) => window.dispatchEvent(new CustomEvent(
                                                        'pick-subv', {
                                                            detail: s
                                                        }))
                                                }
                                            });
                                            // animate traffic-light ring
                                            setTimeout(() => document.querySelectorAll('[data-dash]').forEach((
                                                c) => (c.style.strokeDasharray = c.dataset.dash)), 150);
                                            SbMap.mini('mini-map');
                                        });
                                        </script>
                                        <?= $this->endSection() ?>
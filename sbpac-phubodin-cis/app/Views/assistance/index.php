<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$meta = [
    'none'     => ['ยังไม่ได้รับการช่วยเหลือ', '#dc3c3d', 'alert'],
    'planned'  => ['วางแผนแล้ว', '#f47230', 'clock'],
    'progress' => ['กำลังดำเนินการ', '#257de0', 'sync'],
    'done'     => ['ช่วยเหลือแล้ว', '#0aac23', 'check'],
];
$total   = max(1, $total);
$doneRate = count($cols['done']) / $total * 100;
$touched  = ($total - count($cols['none'])) / $total * 100;
?>
<section class="hero p-6 sm:p-8">
    <div class="blob w-96 h-96 -top-32 -right-24 bg-forest-500/35"></div>
    <div class="relative z-10 grid lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">ติดตามรายบุคคลจนปิดเคส</div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1">ติดตามการช่วยเหลือ<span class="gold-text"><?= $tier === 'red' ? 'กลุ่มวิกฤต' : ($tier === 'yellow' ? 'กลุ่มเฝ้าระวัง' : 'ทุกกลุ่ม') ?></span></h2>
            <p class="text-slate-300 mt-2 font-body">บันทึกการลงพื้นที่ ส่งต่อ และผลการช่วยเหลือจากทุกหน่วยงานภาคี เพื่อให้ผู้บริหารเห็นว่า “ใครได้รับความช่วยเหลือแล้ว ใครยังรออยู่”</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <?php foreach (['red' => 'กลุ่มแดง', 'yellow' => 'กลุ่มเหลือง', 'all' => 'ทั้งหมด'] as $k => $l): ?>
                    <a href="?tier=<?= $k ?>" class="btn !py-2 <?= $tier === $k ? 'btn-gold' : 'glass text-white hover:bg-white/15' ?>"><?= $l ?></a>
                <?php endforeach ?>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="glass rounded-lg p-4">
                <div class="text-[11px] text-slate-300">ได้รับการช่วยเหลือครบแล้ว</div>
                <div class="text-3xl font-semibold num"><span data-count="<?= count($cols['done']) ?>">0</span><span class="text-base text-slate-400"> / <?= $total ?></span></div>
                <div class="mt-2 h-1.5 rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-forest-400" style="width:0;transition:width 1.4s" data-width="<?= $doneRate ?>%"></div></div>
            </div>
            <div class="glass rounded-lg p-4">
                <div class="text-[11px] text-slate-300">เข้าถึงแล้ว (มีการดำเนินการ)</div>
                <div class="text-3xl font-semibold num"><span data-count="<?= $touched ?>" data-dec="1">0</span>%</div>
                <div class="mt-2 h-1.5 rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-royal-400" style="width:0;transition:width 1.4s" data-width="<?= $touched ?>%"></div></div>
            </div>
        </div>
    </div>
</section>

<!-- kanban -->
<div class="mt-5 grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <?php foreach ($meta as $k => [$label, $col, $ic]): ?>
        <section class="card flex flex-col reveal max-h-[70vh]">
            <div class="flex items-center gap-2 p-4 border-b hairline">
                <span class="grid place-items-center w-8 h-8 rounded-xl" style="background:<?= $col ?>1c;color:<?= $col ?>"><?= icon($ic, 'w-4 h-4') ?></span>
                <span class="font-semibold text-sm flex-1"><?= $label ?></span>
                <span class="badge num" style="background:<?= $col ?>1c;color:<?= $col ?>"><?= count($cols[$k]) ?></span>
            </div>
            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <?php foreach (array_slice($cols[$k], 0, 60) as $r): ?>
                    <a href="<?= site_url('residents') ?>?q=<?= esc($r['sample_code']) ?>" class="block rounded-xl surface-2 p-3 stripe-<?= $r['tier_key'] ?> hover:translate-x-0.5 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium truncate"><?= esc($r['prefix'] . $r['first_name']) ?></span>
                            <span class="text-xs font-semibold num shrink-0" style="color:<?= $r['tier_key'] === 'red' ? '#dc3c3d' : '#b07800' ?>"><?= $r['vuln_score'] ?></span>
                        </div>
                        <div class="text-[11px] muted truncate"><?= esc($r['sample_code']) ?> · ม.<?= $r['moo_no'] ?> <?= esc($r['subvillage_name_th']) ?></div>
                        <div class="text-[11px] mt-1 truncate"><?= esc(preg_replace('/\s*\(.*$/u', '', $r['primary_urgent_need'])) ?></div>
                        <?php if ($r['n_actions']): ?><div class="text-[10px] muted mt-1"><?= $r['n_actions'] ?> การดำเนินการ · ล่าสุด <?= esc($r['last']) ?></div><?php endif ?>
                    </a>
                <?php endforeach ?>
                <?php if (count($cols[$k]) > 60): ?><p class="text-xs muted text-center py-2">และอีก <?= count($cols[$k]) - 60 ?> ราย</p><?php endif ?>
                <?php if (! $cols[$k]): ?><p class="text-xs muted text-center py-8">— ไม่มีรายการ —</p><?php endif ?>
            </div>
        </section>
    <?php endforeach ?>
</div>

<div class="mt-5 grid lg:grid-cols-2 gap-4">
    <section class="card card-pad reveal">
        <h3 class="card-title">ผลงานรายหน่วยงาน</h3>
        <p class="card-sub mb-4">จำนวนการดำเนินการที่บันทึก และที่ปิดเคสแล้ว</p>
        <?php $maxA = max(1, ...array_map('intval', array_column($byAgency, 'n') ?: [1])); foreach ($byAgency as $a): ?>
            <div class="mb-3">
                <div class="flex justify-between gap-3 text-sm"><span class="truncate"><?= esc($a['agency']) ?></span><span class="num shrink-0"><?= (int) $a['done'] ?> / <?= $a['n'] ?></span></div>
                <div class="bar-track mt-1 flex"><div class="bar-fill bg-forest-500 !rounded-r-none" style="width:0" data-width="<?= $a['done'] / $maxA * 100 ?>%"></div><div class="bar-fill bg-sbpac-400/60 !rounded-l-none" style="width:0" data-width="<?= ($a['n'] - $a['done']) / $maxA * 100 ?>%"></div></div>
            </div>
        <?php endforeach ?>
        <?php if (! $byAgency): ?><p class="text-sm muted py-6 text-center">ยังไม่มีการบันทึกการช่วยเหลือ — เปิดโปรไฟล์ 360° ของผู้ที่ต้องการช่วยเหลือ แล้วกด “บันทึกการช่วยเหลือ”</p><?php endif ?>
    </section>
    <section class="card card-pad reveal">
        <h3 class="card-title mb-4">ความเคลื่อนไหวล่าสุด</h3>
        <ol class="relative border-l-2 hairline ml-2 space-y-4">
            <?php foreach ($recent as $a): $c = ['วางแผน' => '#f47230', 'กำลังดำเนินการ' => '#257de0', 'ช่วยเหลือแล้ว' => '#0aac23'][$a['status']]; ?>
                <li class="pl-5 relative">
                    <span class="absolute -left-[7px] top-1.5 w-3 h-3 rounded-full ring-4" style="background:<?= $c ?>;--tw-ring-color:var(--surface)"></span>
                    <div class="text-sm"><b><?= esc($a['sample_code']) ?></b> · <?= esc($a['action_type']) ?> <span class="badge ml-1" style="background:<?= $c ?>1c;color:<?= $c ?>"><?= esc($a['status']) ?></span></div>
                    <div class="text-[11px] muted"><?= esc($a['action_date']) ?> · <?= esc($a['agency']) ?> · บันทึกโดย <?= esc($a['full_name'] ?? '-') ?></div>
                </li>
            <?php endforeach ?>
            <?php if (! $recent): ?><li class="pl-5 text-sm muted">ยังไม่มีความเคลื่อนไหว</li><?php endif ?>
        </ol>
    </section>
</div>
<div class="mt-5"><?= view('partials/ai_panel', ['scope' => 'assistance', 'ai_title' => 'AI สรุปความคืบหน้าการช่วยเหลือ']) ?></div>
<?= $this->endSection() ?>

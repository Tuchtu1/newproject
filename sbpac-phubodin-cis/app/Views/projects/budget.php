<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$b = $s['budget'];
$p = $s['projects'];
$benT = array_sum(array_column($p, 'target_beneficiaries'));
$benA = array_sum(array_column($p, 'actual_beneficiaries'));
$avgProg = count($p) ? array_sum(array_column($p, 'progress_percent')) / count($p) : 0;
$agencyMap = array_column($agencies, null, 'agency_code');
?>
<section class="hero p-6 sm:p-8">
    <div class="blob w-96 h-96 -top-32 -right-24 bg-royal-500/35"></div>
    <div class="relative z-10 grid lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">โครงการบูรณาการหลายหน่วยงาน · ปีงบประมาณ 2569</div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1">ผลสัมฤทธิ์การเบิกจ่าย <span class="gold-text">งบประมาณบูรณาการ</span></h2>
            <p class="text-slate-300 mt-2 font-body"><?= count($p) ?> โครงการ · <?= count($agencies) ?> หน่วยงานภาคี · ครอบคลุมหมู่ที่ 4, 5, 6</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="glass rounded-lg p-4"><div class="text-[11px] text-slate-300">งบจัดสรร (ล้านบาท)</div><div class="text-2xl font-semibold num" data-count="<?= $b['allocated'] / 1e6 ?>" data-dec="2">0</div></div>
            <div class="glass rounded-lg p-4"><div class="text-[11px] text-slate-300">เบิกจ่ายจริง (ล้านบาท)</div><div class="text-2xl font-semibold num text-royal-300" data-count="<?= $b['disbursed'] / 1e6 ?>" data-dec="2">0</div></div>
            <div class="glass rounded-lg p-4"><div class="text-[11px] text-slate-300">อัตราเบิกจ่าย</div><div class="text-2xl font-semibold num"><span data-count="<?= $b['rate'] ?>" data-dec="1">0</span>%</div></div>
            <div class="glass rounded-lg p-4"><div class="text-[11px] text-slate-300">ผู้รับประโยชน์จริง / เป้า</div><div class="text-2xl font-semibold num"><span data-count="<?= $benA ?>">0</span><span class="text-sm text-slate-400"> / <?= nf($benT) ?></span></div></div>
        </div>
    </div>
</section>

<div class="mt-5 grid xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-4">
    <?= chart_card('budget', 'งบจัดสรรเทียบกับเบิกจ่ายจริง รายโครงการ', [
        'icon' => 'wallet', 'tag' => 'งบประมาณ', 'q' => 'หน่วย: ล้านบาท · ชี้ที่แท่งเพื่อดูเจ้าภาพและความก้าวหน้า',
        'body' => '<div class="chart-box" style="height:340px"><canvas id="chart-budget" role="img" aria-label="งบจัดสรรเทียบกับเบิกจ่ายจริง"></canvas></div>',
    ]) ?>
    <section class="card card-pad reveal">
        <h3 class="card-title">ความก้าวหน้าเฉลี่ยทุกโครงการ</h3>
        <p class="card-sub mb-4">เทียบความก้าวหน้างาน กับ อัตราเบิกจ่ายรายโครงการ</p>
        <div class="flex items-center justify-center">
            <?php $r = 70; $c = 2 * M_PI * $r; ?>
            <svg viewBox="0 0 180 180" class="w-44 h-44 -rotate-90">
                <circle cx="90" cy="90" r="<?= $r ?>" fill="none" stroke="var(--surface-2)" stroke-width="16"/>
                <circle cx="90" cy="90" r="<?= $r ?>" fill="none" stroke="url(#gp)" stroke-width="16" stroke-linecap="round" stroke-dasharray="0 <?= $c ?>" data-dash="<?= $c * $avgProg / 100 ?> <?= $c ?>" style="transition:stroke-dasharray 1.6s cubic-bezier(.2,.7,.2,1) .3s"/>
                <defs><linearGradient id="gp"><stop offset="0" stop-color="#12a32b"/><stop offset="1" stop-color="#12a32b"/></linearGradient></defs>
                <text x="90" y="92" text-anchor="middle" transform="rotate(90 90 90)" font-size="32" font-weight="600" fill="var(--text)"><?= nf($avgProg, 1) ?>%</text>
                <text x="90" y="114" text-anchor="middle" transform="rotate(90 90 90)" font-size="11" fill="var(--text-2)">ความก้าวหน้าเฉลี่ย</text>
            </svg>
        </div>
        <div class="mt-4 space-y-2.5">
            <?php foreach ($p as $x): $rate = $x['budget_disbursed_thb'] / max(1, $x['budget_allocated_thb']) * 100; ?>
                <div class="grid grid-cols-[90px_minmax(0,1fr)_44px] items-center gap-3 text-xs">
                    <span class="font-medium num"><?= esc($x['project_code']) ?></span>
                    <div class="space-y-1">
                        <div class="bar-track h-1.5"><div class="bar-fill bg-forest-500" style="width:0" data-width="<?= $x['progress_percent'] ?>%"></div></div>
                        <div class="bar-track h-1.5"><div class="bar-fill bg-royal-500" style="width:0" data-width="<?= $rate ?>%"></div></div>
                    </div>
                    <span class="text-right num"><?= $x['progress_percent'] ?>%</span>
                </div>
            <?php endforeach ?>
            <div class="flex gap-4 text-[11px] muted pt-1"><span class="flex items-center gap-1"><span class="w-3 h-1.5 rounded bg-forest-500"></span>ความก้าวหน้างาน</span><span class="flex items-center gap-1"><span class="w-3 h-1.5 rounded bg-royal-500"></span>อัตราเบิกจ่าย</span></div>
        </div>
    </section>
</div>

<h3 class="mt-8 mb-3 text-lg font-semibold">รายละเอียดโครงการบูรณาการ</h3>
<div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-4">
    <?php foreach ($p as $i => $x):
        $rate = $x['budget_disbursed_thb'] / max(1, $x['budget_allocated_thb']) * 100;
        $gap = $x['progress_percent'] - $rate;
        $flag = $x['progress_percent'] < 70 ? ['เร่งรัด', 'badge-red'] : ($x['progress_percent'] < 85 ? ['ติดตาม', 'badge-yellow'] : ['ตามแผน', 'badge-green']); ?>
        <article class="card card-pad reveal delay-<?= $i % 5 + 1 ?> flex flex-col">
            <div class="flex items-start justify-between gap-3">
                <span class="text-xs font-semibold text-royal-700 dark:text-royal-300 num"><?= esc($x['project_code']) ?></span>
                <span class="badge <?= $flag[1] ?>"><span class="dot"></span><?= $flag[0] ?></span>
            </div>
            <h4 class="mt-2 font-semibold leading-snug"><?= esc($x['project_name']) ?></h4>
            <div class="mt-2 text-xs muted flex items-center gap-1.5"><?= icon('flag', 'w-3.5 h-3.5') ?><?= esc($x['agency_name_th'] ?? $x['lead_agency_code']) ?></div>
            <div class="mt-1 text-xs muted">พื้นที่: <?= esc($x['target_moo']) ?> · <?= esc($x['project_status']) ?></div>
            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl surface-2 p-3"><div class="text-[11px] muted">จัดสรร</div><div class="font-semibold num"><?= mthb($x['budget_allocated_thb']) ?> ลบ.</div></div>
                <div class="rounded-xl surface-2 p-3"><div class="text-[11px] muted">เบิกจ่าย</div><div class="font-semibold num"><?= mthb($x['budget_disbursed_thb']) ?> ลบ. <span class="text-xs muted">(<?= nf($rate, 0) ?>%)</span></div></div>
            </div>
            <div class="mt-4">
                <div class="flex justify-between text-xs"><span class="muted">ความก้าวหน้า</span><span class="font-semibold num"><?= $x['progress_percent'] ?>%</span></div>
                <div class="bar-track mt-1"><div class="bar-fill" style="width:0;background:var(--s3)" data-width="<?= $x['progress_percent'] ?>%"></div></div>
            </div>
            <div class="mt-3">
                <div class="flex justify-between text-xs"><span class="muted">ผู้รับประโยชน์</span><span class="num"><?= nf($x['actual_beneficiaries']) ?> / <?= nf($x['target_beneficiaries']) ?> คน</span></div>
                <div class="bar-track mt-1"><div class="bar-fill bg-sbpac-500" style="width:0" data-width="<?= $x['actual_beneficiaries'] / max(1, $x['target_beneficiaries']) * 100 ?>%"></div></div>
            </div>
            <?php if (abs($gap) >= 10): ?>
                <p class="mt-3 text-[11px] rounded-lg px-2.5 py-1.5 <?= $gap > 0 ? 'bg-sbpac-500/10 text-sbpac-700 dark:text-sbpac-400' : 'bg-red-500/10 text-red-700 dark:text-red-400' ?>">
                    <?= $gap > 0 ? 'งานนำหน้าการเบิกจ่าย ' . nf($gap, 0) . ' จุด — ควรเร่งเบิกจ่ายให้สอดคล้อง' : 'เบิกจ่ายนำหน้างาน ' . nf(-$gap, 0) . ' จุด — ควรตรวจสอบผลผลิต' ?>
                </p>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</div>

<h3 class="mt-8 mb-3 text-lg font-semibold">หน่วยงานภาคีบูรณาการ</h3>
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3">
    <?php foreach ($agencies as $i => $a): ?>
        <div class="card p-4 reveal delay-<?= $i % 5 + 1 ?>">
            <div class="text-[11px] font-semibold text-royal-700 dark:text-royal-300"><?= esc($a['agency_code']) ?></div>
            <div class="text-sm font-semibold mt-0.5 leading-snug"><?= esc($a['agency_name_th']) ?></div>
            <div class="text-[11px] muted mt-0.5"><?= esc($a['ministry_group']) ?></div>
            <p class="text-xs muted mt-2 font-body leading-relaxed"><?= esc($a['core_mission']) ?></p>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    Charts.lazy(<?= json_encode(['projects' => $p], JSON_UNESCAPED_UNICODE) ?>);
    setTimeout(() => document.querySelectorAll('[data-dash]').forEach((c) => (c.style.strokeDasharray = c.dataset.dash)), 200);
});
</script>
<?= $this->endSection() ?>

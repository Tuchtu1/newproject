<?php
$thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
$thaiDate = (int) date('j') . ' ' . $thMonths[(int) date('n')] . ' ' . (date('Y') + 543);
$pct = static fn ($a, $b) => $b ? number_format($a / $b * 100, 1) : '0.0';
$NW = 'ไม่ได้ประกอบอาชีพ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>รายงานอาชีพรายหมู่บ้าน · <?= $thaiDate ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?>">
    <style>
        body { font-family: Sarabun, sans-serif; background: #e5e7eb; color: #111; }
        .a4 { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 10px 40px rgba(0,0,0,.18); }
        .rpt { width: 100%; border-collapse: collapse; }
        .rpt th, .rpt td { border: 1px solid #9ca3af; padding: 3px 6px; font-size: 12px; }
        .rpt th { background: #eef2f7; font-weight: 600; }
        .rpt td.n { text-align: right; font-variant-numeric: tabular-nums; }
        .rpt tr.cat td { background: #f6f7f9; font-weight: 600; }
        .rpt tr.occ td:first-child { padding-left: 18px; }
        h2.sec { font-size: 16px; font-weight: 700; margin: 14px 0 6px; color: #172554; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 10px; }
        @media (max-width: 820px) { .a4 { width: auto; min-height: 0; margin: 0; padding: 16px; } .rpt th, .rpt td { font-size: 11px; } }
        @media print { body { background: #fff; } .a4 { margin: 0; box-shadow: none; width: auto; min-height: 0; padding: 0; } .a4 + .a4 { break-before: page; } @page { size: A4; margin: 14mm 12mm; } }
    </style>
</head>
<body>
<div class="no-print sticky top-0 z-10 flex flex-wrap items-center justify-center gap-2 p-3 bg-slate-900 text-white text-sm">
    <span class="mr-2">รายงานอาชีพรายหมู่บ้าน (A4)</span>
    <button onclick="window.print()" class="btn-gold !py-1.5">พิมพ์ / บันทึกเป็น PDF</button>
    <a href="<?= site_url('occupations/report') ?>?format=csv<?= $moo ? '&moo=' . $moo : '' ?>" class="btn bg-white/10 !py-1.5">ดาวน์โหลด Excel (CSV)</a>
    <a href="<?= site_url('occupations') ?>" class="btn bg-white/10 !py-1.5">กลับหน้าอาชีพ</a>
</div>

<?php if (! $data): ?>
    <div class="a4"><p>ไม่มีข้อมูลอาชีพ</p></div>
<?php endif ?>
<?php foreach ($data as $m => $v):
    $top = [];
    foreach ($v['cats'] as $cn => $c) {
        if ($cn === $NW) {
            continue;
        }
        foreach ($c['occ'] as $on => $o) {
            $top[] = ['cat' => $cn, 'name' => $on] + $o;
        }
    }
    usort($top, static fn ($a, $b) => $b['total'] <=> $a['total']);
    $top = array_slice($top, 0, 5);
    ?>
<div class="a4 print-page">
    <div class="text-center">
        <img src="<?= brand_logo() ?>" alt="ตราสัญลักษณ์" style="width:56px;height:56px;margin:0 auto;object-fit:contain">
        <div class="mt-2 text-[18px] font-bold">รายงานอาชีพรายหมู่บ้าน</div>
        <div class="text-[15px] font-semibold"><?= esc(str_contains($v['name'], 'หมู่ที่') ? $v['name'] : 'หมู่ที่ ' . $m . ' ' . $v['name']) ?></div>
        <div class="text-[13px]"><?= esc(brand('site_subtitle')) ?></div>
        <div class="text-[12.5px] mt-1">ข้อมูล ณ วันที่ <?= $thaiDate ?> เวลา <?= date('H:i') ?> น.</div>
    </div>
    <hr class="my-3 border-slate-400">

    <div class="grid grid-cols-3 gap-2 text-[13px]">
        <div class="kpi">ประชากรในทะเบียน<br><b class="text-[17px]"><?= nf($v['pop']) ?></b> คน</div>
        <div class="kpi">ผู้มีอาชีพ (ไม่รวมนักเรียน/ไม่ได้ทำงาน)<br><b class="text-[17px]"><?= nf($v['working']) ?></b> คน (<?= $pct($v['working'], $v['pop']) ?>%)</div>
        <div class="kpi">ประเภทอาชีพที่พบ<br><b class="text-[17px]"><?= count(array_diff(array_keys($v['cats']), [$NW])) ?></b> ประเภท · <?= array_sum(array_map(static fn ($c) => count($c['occ']), array_diff_key($v['cats'], [$NW => 1]))) ?> อาชีพ</div>
    </div>

    <?php if ($top): ?>
    <h2 class="sec">อาชีพเด่น 5 อันดับ (ข้อมูลประกอบการวางแผนส่งเสริมอาชีพ)</h2>
    <ol class="text-[13px] list-decimal pl-6 space-y-0.5">
        <?php foreach ($top as $t): ?>
            <li><b><?= esc($t['name']) ?></b> <span class="text-slate-500">(<?= esc($t['cat']) ?>)</span> — <?= nf($t['total']) ?> คน · เป็นอาชีพหลัก <?= nf($t['main']) ?> คน · ชาย <?= nf($t['male']) ?> / หญิง <?= nf($t['female']) ?></li>
        <?php endforeach ?>
    </ol>
    <?php endif ?>

    <h2 class="sec">จำนวนคนแยกตามประเภทอาชีพและอาชีพ</h2>
    <table class="rpt">
        <thead><tr><th class="text-left">ประเภทอาชีพ / อาชีพ</th><th>หลัก</th><th>รอง</th><th>รวม (คน)</th><th>ชาย</th><th>หญิง</th><th>% ประชากร</th></tr></thead>
        <tbody>
            <?php foreach ($v['cats'] as $cn => $c): ?>
                <tr class="cat"><td><?= esc($cn) ?></td><td class="n"><?= nf($c['main']) ?></td><td class="n"><?= nf($c['total'] - $c['main']) ?></td><td class="n"><?= nf($c['total']) ?></td><td class="n"><?= nf($c['male']) ?></td><td class="n"><?= nf($c['female']) ?></td><td class="n"><?= $pct($c['total'], $v['pop']) ?></td></tr>
                <?php foreach ($c['occ'] as $on => $o): ?>
                    <tr class="occ"><td><?= esc($on) ?></td><td class="n"><?= nf($o['main']) ?></td><td class="n"><?= nf($o['total'] - $o['main']) ?></td><td class="n"><?= nf($o['total']) ?></td><td class="n"><?= nf($o['male']) ?></td><td class="n"><?= nf($o['female']) ?></td><td class="n"><?= $pct($o['total'], $v['pop']) ?></td></tr>
                <?php endforeach ?>
            <?php endforeach ?>
        </tbody>
    </table>
    <p class="mt-2 text-[11.5px] text-slate-500">หมายเหตุ: คนหนึ่งทำได้หลายอาชีพ (อาชีพหลัก 1 + อาชีพรอง) จึงนับในทุกอาชีพที่ทำ ผลรวมของแต่ละอาชีพจึงอาจมากกว่าจำนวนประชากร · ร้อยละคิดจากประชากรในทะเบียนของหมู่บ้าน</p>
</div>
<?php endforeach ?>
</body>
</html>

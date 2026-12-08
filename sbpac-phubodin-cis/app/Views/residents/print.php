<?php
$thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
$thaiDate = (int) date('j') . ' ' . $thMonths[(int) date('n')] . ' ' . (date('Y') + 543);
$n = max(1, $s['sample']);
$t = $s['tier'];
$u = session('user');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>รายงานสรุปสำหรับผู้บริหาร · <?= $thaiDate ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        body { font-family: Sarabun, sans-serif; background: #e5e7eb; color: #111; }
        .a4 { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 18mm 16mm; box-shadow: 0 10px 40px rgba(0,0,0,.18); }
        .rpt th, .rpt td { border: 1px solid #9ca3af; padding: 4px 6px; font-size: 12.5px; }
        .rpt th { background: #eef2f7; font-weight: 600; }
        h2.sec { font-size: 16px; font-weight: 700; margin: 18px 0 6px; color: #172554; }
        @media (max-width: 820px) { .a4 { width: auto; min-height: 0; margin: 0; padding: 18px; } }
    </style>
</head>
<body>
<div class="no-print sticky top-0 z-10 flex flex-wrap items-center justify-center gap-2 p-3 bg-slate-900 text-white text-sm">
    <span class="mr-2">ตัวอย่างก่อนพิมพ์ (A4)</span>
    <button onclick="window.print()" class="btn-gold !py-1.5">พิมพ์ / บันทึกเป็น PDF</button>
    <a href="<?= site_url('/') ?>" class="btn bg-white/10 !py-1.5">กลับแดชบอร์ด</a>
</div>

<div class="a4 print-page">
    <div class="text-center">
        <img src="<?= brand_logo() ?>" alt="ตราสัญลักษณ์" style="width:64px;height:64px;margin:0 auto;object-fit:contain">
        <div class="mt-2 text-[18px] font-bold">รายงานสรุปสำหรับผู้บริหาร</div>
        <div class="text-[15px] font-semibold"><?= esc(brand('site_subtitle')) ?></div>
        <div class="text-[14px]"><?= esc(brand('org_line')) ?></div>
        <div class="text-[13px] mt-1">ข้อมูล ณ วันที่ <?= $thaiDate ?> เวลา <?= date('H:i') ?> น.<?= $s['scope_moo'] ? ' (เฉพาะหมู่ที่ ' . $s['scope_moo'] . ')' : '' ?></div>
    </div>
    <hr class="my-4 border-slate-400">

    <h2 class="sec">1. สาระสำคัญ</h2>
    <ol class="list-decimal pl-6 text-[14px] leading-relaxed space-y-1">
        <?php foreach ($s['insights'] as $in): ?><li><b><?= esc($in['title']) ?></b> — <?= esc($in['text']) ?></li><?php endforeach ?>
    </ol>

    <h2 class="sec">2. ภาพรวมประชากรและกลุ่มตัวอย่าง</h2>
    <table class="rpt w-full border-collapse">
        <thead><tr><th>หมู่บ้าน</th><th>ประชากร (N)</th><th>หลังคาเรือน</th><th>ตัวอย่าง (n)</th><th>แดง</th><th>เหลือง</th><th>เขียว</th><th>ร้อยละแดง</th></tr></thead>
        <tbody>
        <?php foreach ($s['villages'] as $v): $tb = $s['tier_by_village'][$v['moo_no']]; $tot = max(1, array_sum($tb)); ?>
            <tr><td><?= esc($v['village_name_th']) ?></td><td class="text-right"><?= nf($v['total_population']) ?></td><td class="text-right"><?= nf($v['total_households']) ?></td><td class="text-right"><?= array_sum($tb) ?></td>
                <td class="text-right"><?= $tb['red'] ?></td><td class="text-right"><?= $tb['yellow'] ?></td><td class="text-right"><?= $tb['green'] ?></td><td class="text-right"><?= nf($tb['red'] / $tot * 100, 2) ?></td></tr>
        <?php endforeach ?>
        <tr class="font-semibold"><td>รวม</td><td class="text-right"><?= nf($s['population']) ?></td><td class="text-right"><?= nf($s['households']) ?></td><td class="text-right"><?= $s['sample'] ?></td>
            <td class="text-right"><?= $t['red'] ?></td><td class="text-right"><?= $t['yellow'] ?></td><td class="text-right"><?= $t['green'] ?></td><td class="text-right"><?= nf($t['red'] / $n * 100, 2) ?></td></tr>
        </tbody>
    </table>
    <p class="text-[12px] mt-1">เกณฑ์: แดง (วิกฤต) คะแนน ≥ 55 · เหลือง (เฝ้าระวัง) 30–54 · เขียว (ปกติ) &lt; 30 · คะแนนเฉลี่ย <?= $s['avg_score'] ?></p>

    <h2 class="sec">3. ตัวชี้วัดยุทธศาสตร์ ศอ.บต.</h2>
    <table class="rpt w-full border-collapse">
        <thead><tr><th>รหัส</th><th>ตัวชี้วัด</th><th>ค่าฐาน</th><th>ปัจจุบัน</th><th>เป้าหมาย</th><th>ผล</th></tr></thead>
        <tbody>
        <?php foreach ($s['kpis'] as $k): $ok = $k['current_sample_value'] >= $k['target_value']; ?>
            <tr><td><?= esc($k['kpi_code']) ?></td><td><?= esc($k['kpi_title']) ?></td><td class="text-right"><?= nf($k['baseline_value'], 2) ?></td><td class="text-right"><?= nf($k['current_sample_value'], 2) ?></td><td class="text-right"><?= nf($k['target_value'], 2) ?></td><td><?= $ok ? 'บรรลุ' : 'ต่ำกว่าเป้า ' . nf($k['target_value'] - $k['current_sample_value'], 2) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <h2 class="sec">4. งบประมาณบูรณาการ ปีงบประมาณ 2569</h2>
    <table class="rpt w-full border-collapse">
        <thead><tr><th>รหัส</th><th>โครงการ</th><th>เจ้าภาพ</th><th>จัดสรร (ลบ.)</th><th>เบิกจ่าย (ลบ.)</th><th>ก้าวหน้า</th></tr></thead>
        <tbody>
        <?php foreach ($s['projects'] as $p): ?>
            <tr><td><?= esc($p['project_code']) ?></td><td><?= esc($p['project_name']) ?></td><td><?= esc($p['lead_agency_code']) ?></td><td class="text-right"><?= mthb($p['budget_allocated_thb']) ?></td><td class="text-right"><?= mthb($p['budget_disbursed_thb']) ?></td><td class="text-right"><?= $p['progress_percent'] ?>%</td></tr>
        <?php endforeach ?>
        <tr class="font-semibold"><td colspan="3">รวม (อัตราเบิกจ่าย <?= $s['budget']['rate'] ?>%)</td><td class="text-right"><?= mthb($s['budget']['allocated']) ?></td><td class="text-right"><?= mthb($s['budget']['disbursed']) ?></td><td></td></tr>
        </tbody>
    </table>

    <h2 class="sec">5. ความต้องการเร่งด่วนและหน่วยงานเจ้าภาพ</h2>
    <table class="rpt w-full border-collapse">
        <thead><tr><th>ลำดับ</th><th>ความต้องการ</th><th>จำนวน (คน)</th><th>หน่วยงานเจ้าภาพหลัก</th></tr></thead>
        <tbody><?php foreach ($s['needs'] as $i => $nd): ?><tr><td class="text-center"><?= $i + 1 ?></td><td><?= esc($nd['need']) ?></td><td class="text-right"><?= $nd['total'] ?></td><td><?= esc($nd['agency']) ?></td></tr><?php endforeach ?></tbody>
    </table>

    <h2 class="sec page-break">6. บัญชีรายชื่อกลุ่มวิกฤต (สีแดง) <?= $t['red'] ?> ราย เรียงตามคะแนน</h2>
    <table class="rpt w-full border-collapse">
        <thead><tr><th>#</th><th>รหัส</th><th>ชื่อ-สกุล</th><?php $hf = \App\Libraries\DisplayPrefs::hiddenFields(); $showAge = empty($hf['age']); $showArea = empty($hf['moo_no']); $showScore = empty($hf['vuln_score']); ?><?= $showAge ? '<th>อายุ</th>' : '' ?><?= $showArea ? '<th>พื้นที่</th>' : '' ?><?= $showScore ? '<th>คะแนน</th>' : '' ?><th>ความต้องการ</th></tr></thead>
        <tbody>
        <?php foreach ($s['top_red'] as $i => $r): ?>
            <tr><td class="text-center"><?= $i + 1 ?></td><td><?= esc($r['code']) ?></td><td><?= esc($r['name']) ?></td><?php if ($showAge): ?><td class="text-right"><?= $r['age'] ?></td><?php endif ?><?php if ($showArea): ?><td>ม.<?= $r['moo'] ?> <?= esc($r['subvillage']) ?></td><?php endif ?><?php if ($showScore): ?><td class="text-right"><?= $r['score'] ?></td><?php endif ?><td><?= esc(preg_replace('/\s*\(.*$/u', '', $r['need'])) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <div class="mt-12 grid grid-cols-2 gap-10 text-center text-[14px]">
        <div>ลงชื่อ ......................................................<br>(......................................................)<br>ผู้จัดทำรายงาน</div>
        <div>ลงชื่อ ......................................................<br>(......................................................)<br>ผู้บริหาร / ผู้อนุมัติ</div>
    </div>
    <p class="mt-8 text-[11px] text-slate-500">ชั้นความลับ: ใช้ภายในราชการ · เอกสารนี้ไม่แสดงเลขประจำตัวประชาชนตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 · พิมพ์โดย <?= esc($u['full_name'] ?? '') ?> (บันทึก Audit Log แล้ว)</p>
</div>
</body>
</html>

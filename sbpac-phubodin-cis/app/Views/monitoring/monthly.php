<?php
$thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
[$yy, $mm] = array_map('intval', explode('-', $ym));
$monthName = $thMonths[$mm] . ' ' . ($yy + 543);
$t   = $s['tier'];
$n   = max(1, $s['sample']);
$mo  = $month;
$ev  = $mo['events'];
$tr  = array_values(array_filter($trend, static fn ($x) => $x['n'] > 0));
$tot = end($card) ?: ['v' => []];
$prevM = date('Y-m', strtotime($ym . '-01 -1 month'));
$nextM = date('Y-m', strtotime($ym . '-01 +1 month'));
$cols  = ['red', 'power', 'water', 'road', 'health', 'income', 'school', 'consent', 'coverage'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>รายงานประจำเดือน <?= $monthName ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        body { font-family: Sarabun, sans-serif; background: #e5e7eb; color: #111; }
        .a4 { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 16mm 15mm; box-shadow: 0 10px 40px rgba(0,0,0,.18); }
        .rpt { width: 100%; border-collapse: collapse; }
        .rpt th, .rpt td { border: 1px solid #9ca3af; padding: 4px 6px; font-size: 12.5px; }
        .rpt th { background: #eef2f7; font-weight: 600; }
        .rpt td.n { text-align: right; font-variant-numeric: tabular-nums; }
        .rpt td.good { background: #e7f6ea; } .rpt td.near { background: #fdf3d8; } .rpt td.bad { background: #fbe4e4; }
        h2.sec { font-size: 16px; font-weight: 700; margin: 16px 0 6px; color: #172554; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; }
        .kpi b { font-size: 20px; display: block; font-variant-numeric: tabular-nums; }
        .kpi span { font-size: 11.5px; color: #475569; }
        @media (max-width: 820px) { .a4 { width: auto; min-height: 0; margin: 0; padding: 18px; } }
        @media print { .page-break { break-before: page; } }
    </style>
</head>
<body>
<div class="no-print sticky top-0 z-10 flex flex-wrap items-center justify-center gap-2 p-3 bg-slate-900 text-white text-sm">
    <a href="?m=<?= $prevM ?>" class="btn bg-white/10 !py-1.5">‹ เดือนก่อน</a>
    <span class="mx-2">รายงานประจำเดือน <?= $monthName ?> (A4)</span>
    <?php if ($nextM <= date('Y-m')): ?><a href="?m=<?= $nextM ?>" class="btn bg-white/10 !py-1.5">เดือนถัดไป ›</a><?php endif ?>
    <a href="<?= site_url('reports/monthly/pdf') ?>?m=<?= $ym ?>" class="btn-gold !py-1.5">ดาวน์โหลด PDF</a>
    <button onclick="window.print()" class="btn bg-white/10 !py-1.5">พิมพ์</button>
    <a href="<?= site_url('/') ?>" class="btn bg-white/10 !py-1.5">กลับแดชบอร์ด</a>
</div>

<div class="a4 print-page">
    <div class="text-center">
        <img src="<?= brand_logo() ?>" alt="ตราสัญลักษณ์" style="width:60px;height:60px;margin:0 auto;object-fit:contain">
        <div class="mt-2 text-[18px] font-bold">รายงานสถานการณ์ประจำเดือน<?= $monthName ?></div>
        <div class="text-[15px] font-semibold"><?= esc(brand('site_subtitle')) ?></div>
        <div class="text-[13px]"><?= esc(brand('org_line')) ?></div>
        <div class="text-[12.5px] mt-1">ช่วงข้อมูล <?= thdate($from) ?> – <?= thdate($to) ?> · จัดทำเมื่อ <?= thdate(date('Y-m-d')) ?> เวลา <?= date('H:i') ?> น.</div>
    </div>
    <hr class="my-4 border-slate-400">

    <h2 class="sec">1. ตัวเลขสำคัญ ณ สิ้นเดือน</h2>
    <div class="grid grid-cols-4 gap-2">
        <div class="kpi"><span>ทะเบียนรายบุคคล</span><b><?= nf($s['sample']) ?></b><span>คน</span></div>
        <div class="kpi"><span>กลุ่มวิกฤต (แดง)</span><b style="color:#b91c1c"><?= nf($t['red']) ?></b><span><?= nf($t['red'] / $n * 100, 1) ?>% ของทะเบียน</span></div>
        <div class="kpi"><span>กลุ่มวิกฤตที่ช่วยเหลือแล้ว</span><b><?= nf($assist['red']['done']) ?></b><span>จาก <?= nf($assist['red']['total']) ?> ราย</span></div>
        <div class="kpi"><span>คะแนนคุณภาพข้อมูล</span><b><?= nf($dq['score'], 1) ?>%</b><span>ระเบียนไม่มีปัญหาสำคัญ</span></div>
    </div>

    <h2 class="sec">2. ความเคลื่อนไหวในเดือน</h2>
    <table class="rpt">
        <tbody>
            <tr><th style="width:55%">สำรวจ/ยืนยันข้อมูลรายบุคคล</th><td class="n"><?= nf($mo['surveyed']) ?> คน</td></tr>
            <tr><th>บันทึกประชากรใหม่ / แก้ไขข้อมูล</th><td class="n"><?= nf($mo['created']) ?> / <?= nf($mo['edited']) ?> คน</td></tr>
            <tr><th>เข้ากลุ่มวิกฤตจากการบันทึกในเดือน</th><td class="n"><?= nf($mo['new_red']) ?> คน</td></tr>
            <tr><th>บันทึกการช่วยเหลือ / ปิดเคส (ช่วยเหลือแล้ว)</th><td class="n"><?= nf($mo['actions']) ?> ครั้ง / <?= nf($mo['closed']) ?> คน</td></tr>
            <tr><th>งานภาคสนามที่เสร็จ</th><td class="n"><?= nf($mo['tasks_done']) ?> ครัวเรือน</td></tr>
            <tr><th>เกิด · ตาย · ย้ายเข้า · ย้ายออก</th><td class="n"><?= nf($ev['birth'] ?? 0) ?> · <?= nf($ev['death'] ?? 0) ?> · <?= nf($ev['move_in'] ?? 0) ?> · <?= nf($ev['move_out'] ?? 0) ?></td></tr>
        </tbody>
    </table>

    <h2 class="sec">3. แนวโน้มตามรอบสำรวจ</h2>
    <table class="rpt">
        <thead><tr><th>รอบ</th><th>ผู้ได้รับการสำรวจ</th><th>แดง</th><th>เหลือง</th><th>เขียว</th><th>ร้อยละแดง</th><th>คะแนนเฉลี่ย</th></tr></thead>
        <tbody>
        <?php foreach ($tr as $x): ?>
            <tr><td><?= esc($x['code']) ?><?= $x['current'] ? ' (ปัจจุบัน)' : '' ?></td><td class="n"><?= nf($x['n']) ?></td><td class="n"><?= nf($x['red']) ?></td><td class="n"><?= nf($x['yellow']) ?></td><td class="n"><?= nf($x['green']) ?></td><td class="n"><?= nf($x['red_pct'], 1) ?></td><td class="n"><?= nf($x['avg'], 1) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <p class="text-[12px] mt-1">การย้ายระดับ <?= esc(($trans['from'] ?? '—') . ' → ' . ($trans['to'] ?? '—')) ?>: ดีขึ้น <?= nf($trans['improved'] ?? 0) ?> คน · แย่ลง <?= nf($trans['worsened'] ?? 0) ?> คน (จาก <?= nf($trans['n']) ?> คนที่มีข้อมูลทั้ง 2 รอบ) · ข้อมูลรอบ 2567–2568 ในระบบสาธิตเป็นข้อมูลสังเคราะห์</p>

    <h2 class="sec">4. ตารางคะแนนรายหมู่บ้านเทียบค่าเป้าหมาย (ร้อยละ)</h2>
    <table class="rpt">
        <thead><tr><th>หมู่บ้าน</th><?php foreach ($cols as $k): ?><th style="font-size:11px"><?= esc($targets[$k]['label'] ?? $k) ?><br><span style="font-weight:400">เป้า <?= ($targets[$k]['direction'] ?? 'up') === 'down' ? '≤' : '≥' ?> <?= isset($targets[$k]['target']) ? nf((float) $targets[$k]['target']) : '—' ?></span></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($card as $row): ?>
            <tr><td style="font-size:12px"><?= esc($row['name']) ?></td>
            <?php foreach ($cols as $k): $v = $row['v'][$k]; $g = \App\Libraries\Monitoring::grade($v, $targets[$k] ?? null); ?><td class="n <?= $g ?>"><?= $v === null ? '—' : nf($v, 1) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <p class="text-[12px] mt-1">สีพื้น: เขียว = ถึงเป้า · เหลือง = ใกล้เป้า · แดง = ห่างเป้า · ค่าเป้าหมายเป็นค่าตัวอย่างที่ผู้ดูแลระบบกำหนด</p>

    <h2 class="sec">5. สัญญาณเตือนตามกฎ</h2>
    <table class="rpt">
        <thead><tr><th>กฎ</th><th>เงื่อนไข</th><th>ความรุนแรง</th><th>จำนวน (คน)</th></tr></thead>
        <tbody>
        <?php foreach ($alerts as $a): ?>
            <tr><td><?= esc($a['name']) ?></td><td style="font-size:11.5px"><?= esc($a['text']) ?></td><td><?= \App\Libraries\AlertRules::SEVERITY[$a['severity']][0] ?></td><td class="n"><?= nf($a['count']) ?></td></tr>
        <?php endforeach ?>
        <?php if (! $alerts): ?><tr><td colspan="4">ไม่มีกฎที่เปิดใช้</td></tr><?php endif ?>
        </tbody>
    </table>

    <h2 class="sec">6. ข้อเสนอเพื่อพิจารณา</h2>
    <ol class="list-decimal pl-6 text-[13.5px] leading-relaxed space-y-1">
        <?php foreach (array_slice($s['insights'], 0, 4) as $in): ?><li><b><?= esc($in['title']) ?></b> — <?= esc($in['text']) ?></li><?php endforeach ?>
        <?php if (($tot['v']['coverage'] ?? 100) < 100): ?><li><b>เร่งสำรวจให้ครบรอบ</b> — ครัวเรือนสำรวจแล้ว <?= nf($tot['v']['coverage'], 1) ?>% ของทั้งหมด ควรมอบหมายงานภาคสนามส่วนที่เหลือ</li><?php endif ?>
        <?php if (($tot['v']['consent'] ?? 100) < 100): ?><li><b>บันทึกความยินยอม PDPA</b> — มีบันทึกแล้ว <?= nf($tot['v']['consent'], 1) ?>% ควรขอความยินยอมในการลงพื้นที่ครั้งถัดไป</li><?php endif ?>
    </ol>

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-[13px]">
        <div>ลงชื่อ ........................................ ผู้จัดทำ<br>(........................................)<br>ตำแหน่ง ........................................</div>
        <div>ลงชื่อ ........................................ ผู้รับรอง<br>(........................................)<br>ตำแหน่ง ........................................</div>
    </div>
    <p class="text-[11px] text-slate-500 mt-8">รายงานนี้แสดงเฉพาะข้อมูลสรุป ไม่มีชื่อ–สกุลหรือเลขประจำตัวบุคคล ตามแนวทางคุ้มครองข้อมูลส่วนบุคคล (PDPA)</p>
</div>
</body>
</html>

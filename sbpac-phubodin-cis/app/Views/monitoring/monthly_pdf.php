<?php
/**
 * รายงานประจำเดือน — แม่แบบสำหรับ PDF ฝั่งเซิร์ฟเวอร์ (mPDF)
 * เนื้อหาเดียวกับ monitoring/monthly.php แต่ใช้ตาราง/CSS แบบเรียบที่ mPDF รองรับ
 */
$thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
[$yy, $mm] = array_map('intval', explode('-', $ym));
$monthName = $thMonths[$mm] . ' ' . ($yy + 543);
$t   = $s['tier'];
$n   = max(1, $s['sample']);
$mo  = $month;
$ev  = $mo['events'];
$tr  = array_values(array_filter($trend, static fn ($x) => $x['n'] > 0));
$tot = end($card) ?: ['v' => []];
$cols = ['red', 'power', 'water', 'road', 'health', 'income', 'school', 'consent', 'coverage'];
$logo = \App\Libraries\Pdf::logoPath();
?>
<style>
    body { font-family: sarabun; font-size: 13pt; color: #111; }
    h1 { font-size: 17pt; margin: 4px 0 0; text-align: center; }
    .sub { text-align: center; font-size: 13pt; }
    .meta { text-align: center; font-size: 11.5pt; color: #333; }
    h2 { font-size: 14.5pt; color: #172554; margin: 12px 0 4px; }
    table.rpt { width: 100%; border-collapse: collapse; }
    table.rpt th, table.rpt td { border: 0.6px solid #9ca3af; padding: 3px 5px; font-size: 11.5pt; }
    table.rpt th { background: #eef2f7; font-weight: bold; }
    td.n { text-align: right; }
    td.good { background: #e7f6ea; } td.near { background: #fdf3d8; } td.bad { background: #fbe4e4; }
    table.kpi { width: 100%; border-collapse: separate; border-spacing: 5px 0; }
    table.kpi td { border: 0.6px solid #cbd5e1; padding: 5px 7px; width: 25%; vertical-align: top; }
    .kv { font-size: 17pt; font-weight: bold; }
    .ks { font-size: 10.5pt; color: #475569; }
    .note { font-size: 10.5pt; color: #333; margin-top: 3px; }
    .sign td { border: 0; text-align: center; font-size: 12pt; padding-top: 28px; }
</style>

<?php if ($logo): ?><div style="text-align:center"><img src="var:logo" style="width:16mm;height:16mm"></div><?php endif ?>
<h1>รายงานสถานการณ์ประจำเดือน<?= $monthName ?></h1>
<div class="sub"><b><?= esc(brand('site_subtitle')) ?></b></div>
<div class="sub" style="font-size:12pt"><?= esc(brand('org_line')) ?></div>
<div class="meta">ช่วงข้อมูล <?= thdate($from) ?> – <?= thdate($to) ?> · จัดทำเมื่อ <?= thdate(date('Y-m-d')) ?> เวลา <?= date('H:i') ?> น.</div>
<hr style="color:#94a3b8;margin:8px 0">

<h2>1. ตัวเลขสำคัญ ณ สิ้นเดือน</h2>
<table class="kpi"><tr>
    <td><div class="ks">ทะเบียนรายบุคคล</div><div class="kv"><?= nf($s['sample']) ?></div><div class="ks">คน</div></td>
    <td><div class="ks">กลุ่มวิกฤต (แดง)</div><div class="kv" style="color:#b91c1c"><?= nf($t['red']) ?></div><div class="ks"><?= nf($t['red'] / $n * 100, 1) ?>% ของทะเบียน</div></td>
    <td><div class="ks">กลุ่มวิกฤตที่ช่วยเหลือแล้ว</div><div class="kv"><?= nf($assist['red']['done']) ?></div><div class="ks">จาก <?= nf($assist['red']['total']) ?> ราย</div></td>
    <td><div class="ks">คะแนนคุณภาพข้อมูล</div><div class="kv"><?= nf($dq['score'], 1) ?>%</div><div class="ks">ระเบียนไม่มีปัญหาสำคัญ</div></td>
</tr></table>

<h2>2. ความเคลื่อนไหวในเดือน</h2>
<table class="rpt">
    <tr><th style="width:60%;text-align:left">สำรวจ/ยืนยันข้อมูลรายบุคคล</th><td class="n"><?= nf($mo['surveyed']) ?> คน</td></tr>
    <tr><th style="text-align:left">บันทึกประชากรใหม่ / แก้ไขข้อมูล</th><td class="n"><?= nf($mo['created']) ?> / <?= nf($mo['edited']) ?> คน</td></tr>
    <tr><th style="text-align:left">เข้ากลุ่มวิกฤตจากการบันทึกในเดือน</th><td class="n"><?= nf($mo['new_red']) ?> คน</td></tr>
    <tr><th style="text-align:left">บันทึกการช่วยเหลือ / ปิดเคส (ช่วยเหลือแล้ว)</th><td class="n"><?= nf($mo['actions']) ?> ครั้ง / <?= nf($mo['closed']) ?> คน</td></tr>
    <tr><th style="text-align:left">งานภาคสนามที่เสร็จ</th><td class="n"><?= nf($mo['tasks_done']) ?> ครัวเรือน</td></tr>
    <tr><th style="text-align:left">เกิด · ตาย · ย้ายเข้า · ย้ายออก</th><td class="n"><?= nf($ev['birth'] ?? 0) ?> · <?= nf($ev['death'] ?? 0) ?> · <?= nf($ev['move_in'] ?? 0) ?> · <?= nf($ev['move_out'] ?? 0) ?></td></tr>
</table>

<h2>3. แนวโน้มตามรอบสำรวจ</h2>
<table class="rpt">
    <thead><tr><th>รอบ</th><th>ผู้ได้รับการสำรวจ</th><th>แดง</th><th>เหลือง</th><th>เขียว</th><th>ร้อยละแดง</th><th>คะแนนเฉลี่ย</th></tr></thead>
    <tbody>
    <?php foreach ($tr as $x): ?>
        <tr><td><?= esc($x['code']) ?><?= $x['current'] ? ' (ปัจจุบัน)' : '' ?></td><td class="n"><?= nf($x['n']) ?></td><td class="n"><?= nf($x['red']) ?></td><td class="n"><?= nf($x['yellow']) ?></td><td class="n"><?= nf($x['green']) ?></td><td class="n"><?= nf($x['red_pct'], 1) ?></td><td class="n"><?= nf($x['avg'], 1) ?></td></tr>
    <?php endforeach ?>
    </tbody>
</table>
<div class="note">การย้ายระดับ <?= esc(($trans['from'] ?? '—') . ' → ' . ($trans['to'] ?? '—')) ?>: ดีขึ้น <?= nf($trans['improved'] ?? 0) ?> คน · แย่ลง <?= nf($trans['worsened'] ?? 0) ?> คน (จาก <?= nf($trans['n']) ?> คนที่มีข้อมูลทั้ง 2 รอบ) · ข้อมูลรอบ 2567–2568 ในระบบสาธิตเป็นข้อมูลสังเคราะห์</div>

<h2>4. ตารางคะแนนรายหมู่บ้านเทียบค่าเป้าหมาย (ร้อยละ)</h2>
<table class="rpt">
    <thead><tr><th>หมู่บ้าน</th><?php foreach ($cols as $k): ?><th style="font-size:9.5pt"><?= esc($targets[$k]['label'] ?? $k) ?><br><span style="font-weight:normal">เป้า <?= ($targets[$k]['direction'] ?? 'up') === 'down' ? '≤' : '≥' ?> <?= isset($targets[$k]['target']) ? nf((float) $targets[$k]['target']) : '—' ?></span></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($card as $row): ?>
        <tr><td style="font-size:10.5pt"><?= esc($row['name']) ?></td>
        <?php foreach ($cols as $k): $v = $row['v'][$k]; $g = \App\Libraries\Monitoring::grade($v, $targets[$k] ?? null); ?><td class="n <?= $g ?>"><?= $v === null ? '—' : nf($v, 1) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    </tbody>
</table>
<div class="note">สีพื้น: เขียว = ถึงเป้า · เหลือง = ใกล้เป้า · แดง = ห่างเป้า · ค่าเป้าหมายเป็นค่าตัวอย่างที่ผู้ดูแลระบบกำหนด</div>

<h2>5. สัญญาณเตือนตามกฎ</h2>
<table class="rpt">
    <thead><tr><th>กฎ</th><th>เงื่อนไข</th><th>ความรุนแรง</th><th>จำนวน (คน)</th></tr></thead>
    <tbody>
    <?php foreach ($alerts as $a): ?>
        <tr><td><?= esc($a['name']) ?></td><td style="font-size:10.5pt"><?= esc($a['text']) ?></td><td><?= \App\Libraries\AlertRules::SEVERITY[$a['severity']][0] ?></td><td class="n"><?= nf($a['count']) ?></td></tr>
    <?php endforeach ?>
    <?php if (! $alerts): ?><tr><td colspan="4">ไม่มีกฎที่เปิดใช้</td></tr><?php endif ?>
    </tbody>
</table>

<h2>6. ข้อเสนอเพื่อพิจารณา</h2>
<ol style="margin-top:0">
    <?php foreach (array_slice($s['insights'], 0, 4) as $in): ?><li><b><?= esc($in['title']) ?></b> — <?= esc($in['text']) ?></li><?php endforeach ?>
    <?php if (($tot['v']['coverage'] ?? 100) < 100): ?><li><b>เร่งสำรวจให้ครบรอบ</b> — ครัวเรือนสำรวจแล้ว <?= nf($tot['v']['coverage'], 1) ?>% ของทั้งหมด ควรมอบหมายงานภาคสนามส่วนที่เหลือ</li><?php endif ?>
    <?php if (($tot['v']['consent'] ?? 100) < 100): ?><li><b>บันทึกความยินยอม PDPA</b> — มีบันทึกแล้ว <?= nf($tot['v']['consent'], 1) ?>% ควรขอความยินยอมในการลงพื้นที่ครั้งถัดไป</li><?php endif ?>
</ol>

<table class="sign" width="100%"><tr>
    <td>ลงชื่อ ........................................ ผู้จัดทำ<br>(........................................)<br>ตำแหน่ง ........................................</td>
    <td>ลงชื่อ ........................................ ผู้รับรอง<br>(........................................)<br>ตำแหน่ง ........................................</td>
</tr></table>
<div class="note" style="margin-top:14px;color:#64748b">รายงานนี้แสดงเฉพาะข้อมูลสรุป ไม่มีชื่อ–สกุลหรือเลขประจำตัวบุคคล ตามแนวทางคุ้มครองข้อมูลส่วนบุคคล (PDPA)</div>

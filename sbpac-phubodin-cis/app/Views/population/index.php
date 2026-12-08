<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$l12     = $p['last12'];
$canRec  = can('super_admin', 'registrar_analyst', 'field_officer');
$evMeta  = ['birth' => ['เกิด', 'var(--s1)', 'heart'], 'death' => ['ตาย', 'var(--s2)', 'x'], 'move_in' => ['ย้ายเข้า', 'var(--s3)', 'arrow-right'], 'move_out' => ['ย้ายออก', 'var(--s4)', 'logout']];
$last    = end($p['series']);
$toneCol = ['good' => '#0aac23', 'warn' => '#e0a100', 'bad' => '#dc3c3d'];
?>
<div x-data="{ rec: <?= session('error') && old('event_type') ? 'true' : 'false' ?>, t: '<?= esc(old('event_type', 'birth'), 'js') ?>' }">
<section class="hero p-6 sm:p-8">
    <div class="blob w-96 h-96 -top-32 -right-24 bg-sbpac-500/35"></div>
    <div class="blob w-72 h-72 -bottom-32 left-10 bg-forest-500/25" style="animation-delay:-3s"></div>
    <div class="relative z-10 grid xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">วิเคราะห์การเปลี่ยนแปลงประชากร พ.ศ. <?= $p['first_year'] ?>–<?= $p['now_year'] ?></div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1 leading-snug">การเปลี่ยนแปลง<span class="gold-text">ประชากร</span></h2>
            <p class="text-slate-300 mt-2 font-body">เกิด · ตาย · ย้ายเข้า · ย้ายออก — ติดตามว่าประชากรเพิ่มหรือลดเพราะอะไร และคาดการณ์อนาคต 5 ปี</p>
            <div class="mt-5 flex items-end gap-4">
                <div><div class="text-5xl font-semibold num gold-text" data-count="<?= $p['current'] ?>">0</div><div class="text-xs text-slate-300 mt-1">ประชากรปัจจุบัน (คน)</div></div>
                <div class="mb-1 glass rounded-xl px-3 py-2">
                    <div class="text-[11px] text-slate-300">อัตราเพิ่มเฉลี่ย 3 ปีล่าสุด</div>
                    <div class="font-semibold num <?= $p['avg_growth'] >= 0 ? 'text-emerald-300' : 'text-red-300' ?>"><?= $p['avg_growth'] >= 0 ? '▲ +' : '▼ ' ?><?= nf($p['avg_growth'], 2) ?>% / ปี</div>
                </div>
            </div>
            <?php if ($canRec): ?>
                <button @click="rec = true" class="btn-gold mt-5"><?= icon('plus', 'w-4 h-4') ?>บันทึก เกิด / ตาย / ย้าย</button>
            <?php endif ?>
        </div>
        <div>
            <div class="text-xs text-slate-300 mb-2">12 เดือนล่าสุด</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <?php foreach ($evMeta as $k => [$l, $c, $ic]): ?>
                    <div class="glass rounded-lg p-4">
                        <div class="flex items-center gap-1.5 text-xs text-slate-300"><span class="w-2.5 h-2.5 rounded-full" style="background:<?= $c ?>"></span><?= $l ?></div>
                        <div class="text-3xl font-semibold num mt-1" data-count="<?= $l12[$k] ?>">0</div>
                        <div class="text-[11px] text-slate-400">คน</div>
                    </div>
                <?php endforeach ?>
            </div>
            <div class="mt-2.5 grid grid-cols-2 gap-2.5 text-sm">
                <div class="glass rounded-xl px-3 py-2.5"><span class="text-slate-300 text-xs">เพิ่มตามธรรมชาติ (เกิด−ตาย)</span><div class="font-semibold num"><?= ($l12['birth'] - $l12['death']) >= 0 ? '+' : '' ?><?= $l12['birth'] - $l12['death'] ?> คน</div></div>
                <div class="glass rounded-xl px-3 py-2.5"><span class="text-slate-300 text-xs">ย้ายถิ่นสุทธิ (เข้า−ออก)</span><div class="font-semibold num <?= $l12['move_in'] - $l12['move_out'] < 0 ? 'text-red-300' : '' ?>"><?= ($l12['move_in'] - $l12['move_out']) >= 0 ? '+' : '' ?><?= $l12['move_in'] - $l12['move_out'] ?> คน</div></div>
            </div>
        </div>
    </div>
</section>

<!-- insights -->
<section<?= hide_attr('population.insights', 'การ์ดข้อค้นพบสำคัญ') ?> class="mt-5 grid md:grid-cols-2 xl:grid-cols-4 gap-3">
    <?php foreach ($p['insights'] as $i => $in): ?>
        <div class="tint-card reveal" style="--k:<?= $toneCol[$in['tone']] ?>">
            <div class="flex items-center gap-2 text-sm font-semibold"><?= icon($in['icon'], 'w-4 h-4') ?><?= esc($in['title']) ?></div>
            <p class="text-sm mt-1.5 leading-relaxed muted"><?= esc($in['text']) ?></p>
        </div>
    <?php endforeach ?>
</section>

<?= view('partials/ai_panel', ['scope' => 'population', 'ai_title' => 'AI สรุปสถานการณ์ประชากร']) ?>

<?php
// ---------- ข้อค้นพบหลักของแต่ละกราฟ (คำนวณจากข้อมูลจริง) ----------
$full   = array_values(array_filter($p['series'], static fn ($s) => ! $s['partial']));
$fy     = $full[0] ?? $p['series'][0];
$ly     = end($full) ?: $last;
$projE  = end($p['projection']);
$kLine  = sprintf('ประชากรเพิ่มจาก %s คน (ต้นปี %d) เป็น %s คน · อัตราเพิ่ม<b>%s</b> จาก %s%% เป็น %s%% ต่อปี · ถ้าแนวโน้มคงที่ ปี %d จะมีประมาณ %s คน',
    nf($p['series'][0]['pop_start']), $p['series'][0]['year'], nf($p['current']), $ly['growth'] < $fy['growth'] ? 'ชะลอลง' : 'เร่งขึ้น', nf($fy['growth'], 2), nf($ly['growth'], 2), $projE['year'], nf($projE['pop']));
$kEv    = sprintf('การเกิด' . ($ly['birth'] <= $fy['birth'] ? 'ลดลง' : 'เพิ่มขึ้น') . 'จาก <b>%d</b> คน (ปี %d) เหลือ <b>%d</b> คน (ปี %d) ขณะที่การย้ายออก%s จาก %d เป็น %d คน',
    $fy['birth'], $fy['year'], $ly['birth'], $ly['year'], $ly['move_out'] >= $fy['move_out'] ? 'เพิ่มขึ้น' : 'ลดลง', $fy['move_out'], $ly['move_out']);
$pyr    = array_column($p['pyramid'], null, 'label');
$band   = static fn ($l) => isset($pyr[$l]) ? $pyr[$l]['m'] + $pyr[$l]['f'] : 0;
$kids   = [$band('0–4'), $band('5–9'), $band('10–14')];
$teen   = ($band('10–14') + $band('15–19')) / 2;
$work   = ($band('20–24') + $band('25–29') + $band('30–34')) / 3;
$kPyr   = ($kids[0] < max($kids[1], $kids[2])
        ? sprintf('เด็ก 0–4 ปี (%s คน) น้อยกว่าเด็ก %s ปี (%s คน) = <b>เด็กเกิดใหม่ลดลง</b>', nf($kids[0]), $kids[1] >= $kids[2] ? '5–9' : '10–14', nf(max($kids[1], $kids[2])))
        : sprintf('เด็ก 0–4 ปี (%s คน) ยังมากกว่ากลุ่มอายุอื่น = ฐานพีระมิดยังกว้าง', nf($kids[0])))
    . ($work < $teen * 0.9
        ? sprintf(' · วัย 20–34 ปี เฉลี่ย %s คนต่อช่วงอายุ น้อยกว่าวัยรุ่น 10–19 ปี (%s คน) %s%% = <b>วัยแรงงานหายไปจากพื้นที่</b>', nf($work), nf($teen), nf((1 - $work / max(1, $teen)) * 100, 0))
        : ' · วัยแรงงานยังไม่ลดลงอย่างมีนัยสำคัญ');
$mSum   = [];
foreach ($p['monthly'] as $ym => $m) {
    $mm         = (int) substr($ym, 5);
    $mSum[$mm]  = ($mSum[$mm] ?? 0) + (int) $m['move_out'];
}
arsort($mSum);
$thM    = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
$topM   = array_slice(array_keys($mSum), 0, 2);
$kMon   = 'การย้ายออกสูงสุดในเดือน <b>' . implode(' และ ', array_map(static fn ($m) => $thM[$m], $topM)) . '</b> (หลังฤดูเก็บเกี่ยว) — ควรจัดกิจกรรมจ้างงาน/ฝึกอาชีพก่อนช่วงนี้';
$oaT    = max(1, array_sum(array_column($p['out_age'], 'n')));
$oaY    = array_sum(array_map(static fn ($b) => in_array($b['b'], ['15–24', '25–34'], true) ? (int) $b['n'] : 0, $p['out_age']));
$topR   = $p['reasons']['move_out'][0] ?? null;
$kOut   = sprintf('ผู้ย้ายออก <b>%s%%</b> อายุ 15–34 ปี%s', nf($oaY / $oaT * 100, 0), $topR ? ' · เหตุผลอันดับ 1 คือ “' . esc($topR['d']) . '” (' . $topR['n'] . ' คน)' : '');
$evLegend = [['var(--s1)', 'เกิด'], ['var(--s2)', 'ตาย'], ['var(--s3)', 'ย้ายเข้า'], ['var(--s4)', 'ย้ายออก']];
?>
<div class="mt-4 grid xl:grid-cols-2 gap-4">
    <?= chart_card('popLine', 'ประชากรเพิ่มหรือลด? (รายปี + ประมาณการ 5 ปี)', [
        'q' => 'จำนวนประชากร ณ สิ้นปี พ.ศ. ' . ($p['first_year'] - 1) . '–' . $p['now_year'] . ' และคาดการณ์ถึงปี ' . $projE['year'],
        'key' => $kLine, 'tone' => $ly['growth'] < $fy['growth'] ? 'warn' : 'good', 'y' => 'จำนวนประชากร (คน)', 'x' => 'ปี พ.ศ.',
        'read' => '<ul><li><b>เส้นทึบ + พื้นที่สีฟ้า</b> = จำนวนประชากรจริงตอนสิ้นแต่ละปี</li><li><b>เส้นประ</b> = ประมาณการ โดยสมมติว่าอัตราเพิ่มเท่าค่าเฉลี่ย 3 ปีล่าสุด (' . nf($p['avg_growth'], 2) . '% ต่อปี)</li><li>เส้นชันน้อยลง = ประชากรเพิ่มช้าลง</li><li>ปีที่มี * ยังไม่ครบปี</li></ul>',
    ]) ?>
    <?= chart_card('popEvents', 'อะไรทำให้ประชากรเปลี่ยน? (เกิด · ตาย · ย้าย รายปี)', [
        'q' => 'จำนวนคนเกิด ตาย ย้ายเข้า และย้ายออกในแต่ละปี', 'key' => $kEv, 'tone' => 'warn', 'y' => 'จำนวน (คน)', 'x' => 'ปี พ.ศ. (* = ยังไม่ครบปี)',
        'read' => '<ul><li>แต่ละปีมี 4 แท่ง: <b style="color:var(--s1)">เกิด</b> · <b style="color:var(--s2)">ตาย</b> · <b style="color:var(--s3)">ย้ายเข้า</b> · <b style="color:var(--s4)">ย้ายออก</b></li><li>แท่งเกิดสูงกว่าตาย = ประชากรเพิ่มตามธรรมชาติ</li><li>แท่งย้ายออกสูงกว่าย้ายเข้า = คนออกจากพื้นที่มากกว่าเข้ามา</li><li>ชี้เมาส์ที่ปีใดเพื่อดูยอดสุทธิของปีนั้น</li></ul>',
    ]) ?>
</div>

<div class="mt-4 grid xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] gap-4">
    <?= chart_card('pyramid', 'พีระมิดประชากร: โครงสร้างอายุและเพศ', [
        'q' => 'จำนวนคนในแต่ละช่วงอายุ 5 ปี แยกชาย (ซ้าย) และหญิง (ขวา)', 'key' => $kPyr, 'tone' => 'warn', 'h' => 'h-[26rem]', 'y' => 'ช่วงอายุ (ปี)', 'x' => '← ชาย (คน) · หญิง (คน) →',
        'read' => '<ul><li>แต่ละแถว = ช่วงอายุ 5 ปี (ล่างสุด = เด็ก 0–4 ปี, บนสุด = 80 ปีขึ้นไป)</li><li><b style="color:var(--s1)">ฝั่งซ้าย</b> = ชาย · <b style="color:var(--s5)">ฝั่งขวา</b> = หญิง · ยิ่งยาวยิ่งมีคนมาก</li><li>ฐานกว้าง = เด็กมาก · ฐานแคบลง = เกิดน้อยลง</li><li>ส่วนกลางคอด = วัยแรงงานหายไป (ย้ายออก)</li></ul>',
    ]) ?>
    <section class="chart-card reveal"<?= hide_attr('population.dependency', 'โครงสร้างอายุและภาระพึ่งพิง') ?>>
        <header class="chart-head"><div class="flex items-start gap-3 min-w-0"><span class="chart-ico"><?= icon('scale', 'w-5 h-5') ?></span><div class="min-w-0">
        <div class="chart-tag"><span class="fig-no"></span><span>ภาระพึ่งพิง</span></div><h3 class="card-title">โครงสร้างอายุและภาระพึ่งพิง</h3>
        <p class="card-sub">วัยแรงงาน 100 คน ต้องดูแลเด็กและผู้สูงอายุกี่คน · ใช้วางแผนสวัสดิการ</p></div></div></header>
        <div class="chart-body !block">
        <?php $d = $p['dep']; $tot = max(1, $d['young'] + $d['work'] + $d['old']); ?>
        <div class="flex h-4 rounded-full overflow-hidden gap-[2px]" role="img" aria-label="สัดส่วนช่วงวัย">
            <div style="width:<?= $d['young'] / $tot * 100 ?>%;background:var(--s1)"></div><div style="width:<?= $d['work'] / $tot * 100 ?>%;background:var(--s3)"></div><div style="width:<?= $d['old'] / $tot * 100 ?>%;background:var(--s5)"></div>
        </div>
        <div class="mt-2 grid grid-cols-3 text-xs gap-2">
            <?php foreach ([['เด็ก 0–14', $d['young'], 'var(--s1)'], ['วัยแรงงาน 15–59', $d['work'], 'var(--s3)'], ['ผู้สูงอายุ 60+', $d['old'], 'var(--s5)']] as [$l, $v, $c]): ?>
                <div><div class="flex items-center gap-1.5 muted"><span class="w-2 h-2 rounded-full" style="background:<?= $c ?>"></span><?= $l ?></div><div class="font-semibold num text-base"><?= nf($v) ?> <span class="text-xs muted">(<?= nf($v / $tot * 100, 1) ?>%)</span></div></div>
            <?php endforeach ?>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-3">
            <?php foreach ([['อัตราพึ่งพิงรวม', $d['total_ratio'], 'ต่อวัยแรงงาน 100 คน'], ['ดัชนีผู้สูงอายุ', $d['aging_index'], 'ผู้สูงอายุต่อเด็ก 100 คน'], ['อัตราพึ่งพิงวัยเด็ก', $d['young_ratio'], 'ต่อวัยแรงงาน 100 คน'], ['อัตราพึ่งพิงวัยสูงอายุ', $d['old_ratio'], 'ต่อวัยแรงงาน 100 คน']] as [$l, $v, $u]): ?>
                <div class="rounded-lg surface-2 p-3"><div class="text-[11px] muted"><?= $l ?></div><div class="text-2xl font-semibold num"><?= nf($v, 1) ?></div><div class="text-[10px] muted"><?= $u ?></div></div>
            <?php endforeach ?>
        </div>
        <div class="mt-4 rounded-lg p-3 text-sm border hairline">
            ผู้สูงอายุ 60+ = <b class="num"><?= nf($d['old_share'], 1) ?>%</b> ·
            <?= $d['old_share'] >= 20 ? 'สังคมสูงวัยโดยสมบูรณ์ (≥20%)' : ($d['old_share'] >= 10 ? 'เข้าสู่สังคมสูงวัย (≥10%)' : 'ยังไม่เข้าสู่สังคมสูงวัย (<10%)') ?>
        </div>
        </div>
    </section>
</div>

<div class="mt-4 grid xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-4">
    <?= chart_card('popMonthly', 'ช่วงไหนของปีที่คนย้ายออก/เสียชีวิตมาก? (รายเดือน 24 เดือน)', [
        'q' => 'จำนวนคนเกิด ตาย และย้ายออกในแต่ละเดือน', 'key' => $kMon, 'tone' => 'info', 'h' => 'h-[21rem]', 'y' => 'จำนวน (คน/เดือน)', 'x' => 'เดือน (ปี พ.ศ. 2 หลัก)',
        'read' => '<ul><li>แต่ละจุด = จำนวนคนในเดือนนั้น</li><li>เส้น <b style="color:var(--s1)">เกิด</b> · <b style="color:var(--s2)">ตาย</b> · <b style="color:var(--s4)">ย้ายออก</b></li><li>ยอดที่สูงซ้ำในเดือนเดิมทุกปี = รูปแบบตามฤดูกาล ใช้วางแผนล่วงหน้า</li><li>คลิกชื่อในคำอธิบายด้านล่างกราฟเพื่อซ่อน/แสดงเส้น</li></ul>',
    ]) ?>
    <?php
    $mx    = max(1, ...array_map('intval', array_column($p['reasons']['move_out'], 'n') ?: [1]));
    $rList = '<ul class="mt-3 space-y-2 text-sm">';
    foreach ($p['reasons']['move_out'] as $r) {
        $rList .= '<li><div class="flex justify-between gap-2"><span class="truncate">' . esc($r['d']) . '</span><span class="num shrink-0 font-semibold">' . $r['n'] . ' คน</span></div><div class="bar-track mt-1"><div class="bar-fill" style="width:0;background:var(--s4)" data-width="' . ($r['n'] / $mx * 100) . '%"></div></div></li>';
    }
    $rList .= '</ul>';
    ?>
    <?= chart_card('outAge', 'ใครย้ายออก และเพราะอะไร?', [
        'q' => 'อายุ ณ วันที่ย้ายออก และเหตุผลที่แจ้ง (ตลอดช่วง พ.ศ. ' . $p['first_year'] . '–' . $p['now_year'] . ')', 'key' => $kOut, 'tone' => 'warn',
        'y' => 'ผู้ย้ายออก (คน)', 'x' => 'ช่วงอายุ (ปี)',
        'body' => '<div class="relative h-44"><canvas id="chart-outAge" role="img" aria-label="ผู้ย้ายออกตามช่วงอายุ"></canvas></div>',
        'note' => '<span class="font-semibold" style="color:var(--text)">เหตุผลการย้ายออก</span>' . $rList,
        'read' => '<ul><li>กราฟแท่ง = จำนวนผู้ย้ายออกในแต่ละช่วงอายุ</li><li>แท่งสูงที่ช่วง 15–34 ปี = คนหนุ่มสาววัยทำงานออกจากพื้นที่ (สมองไหล/แรงงานไหล)</li><li>รายการด้านล่าง = เหตุผลที่แจ้งไว้ เรียงจากมากไปน้อย</li></ul>',
    ]) ?>
</div>

<!-- tables -->
<div class="mt-4 grid xl:grid-cols-2 gap-4">
    <section class="card overflow-hidden reveal"<?= hide_attr('population.rates', 'ตารางอัตราชีพรายปี') ?>>
        <div class="card-pad pb-3"><h3 class="card-title">อัตราชีพรายปี</h3><p class="card-sub">ต่อประชากรกลางปี 1,000 คน · * ปีปัจจุบันยังไม่ครบปี (ในวงเล็บ = ปรับเป็นอัตราทั้งปี)</p></div>
        <div class="overflow-x-auto"><table class="table" data-tbl="pop-rates">
            <thead><tr><th>ปี</th><th class="text-right"<?= col_attr('population.r_start', 'อัตราชีพ › ประชากรต้นปี') ?>>ประชากรต้นปี</th><th class="text-right"<?= col_attr('population.r_birth', 'อัตราชีพ › อัตราเกิด') ?>>อัตราเกิด</th><th class="text-right"<?= col_attr('population.r_death', 'อัตราชีพ › อัตราตาย') ?>>อัตราตาย</th><th class="text-right"<?= col_attr('population.r_mig', 'อัตราชีพ › ย้ายถิ่นสุทธิ') ?>>ย้ายถิ่นสุทธิ</th><th class="text-right"<?= col_attr('population.r_growth', 'อัตราชีพ › อัตราเพิ่ม %') ?>>อัตราเพิ่ม %</th></tr></thead>
            <tbody>
            <?php foreach ($p['series'] as $s): ?>
                <tr>
                    <td class="num"><?= $s['year'] ?><?= $s['partial'] ? '*' : '' ?></td>
                    <td class="text-right num"><?= nf($s['pop_start']) ?></td>
                    <td class="text-right num"><?= nf($s['cbr'], 1) ?><?= isset($s['cbr_annual']) ? ' <span class="muted">(' . nf($s['cbr_annual'], 1) . ')</span>' : '' ?></td>
                    <td class="text-right num"><?= nf($s['cdr'], 1) ?><?= isset($s['cdr_annual']) ? ' <span class="muted">(' . nf($s['cdr_annual'], 1) . ')</span>' : '' ?></td>
                    <td class="text-right num <?= $s['nmr'] < 0 ? 'text-red-600 dark:text-red-400' : '' ?>"><?= nf($s['nmr'], 1) ?></td>
                    <td class="text-right num font-semibold"><?= $s['growth'] >= 0 ? '+' : '' ?><?= nf($s['growth'], 2) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    </section>
    <section class="card overflow-hidden reveal"<?= hide_attr('population.villages', 'ตารางเปรียบเทียบรายหมู่บ้าน') ?>>
        <div class="card-pad pb-3"><h3 class="card-title">เปรียบเทียบรายหมู่บ้าน (<?= $p['first_year'] ?>–<?= $p['now_year'] ?>)</h3><p class="card-sub">ประชากรต้นช่วงคำนวณย้อนจากเหตุการณ์ที่บันทึก</p></div>
        <div class="overflow-x-auto"><table class="table" data-tbl="pop-villages">
            <thead><tr><th>หมู่บ้าน</th><th class="text-right"<?= col_attr('population.v_birth', 'รายหมู่บ้าน › เกิด') ?>>เกิด</th><th class="text-right"<?= col_attr('population.v_death', 'รายหมู่บ้าน › ตาย') ?>>ตาย</th><th class="text-right"<?= col_attr('population.v_in', 'รายหมู่บ้าน › ย้ายเข้า') ?>>เข้า</th><th class="text-right"<?= col_attr('population.v_out', 'รายหมู่บ้าน › ย้ายออก') ?>>ออก</th><th class="text-right"<?= col_attr('population.v_span', 'รายหมู่บ้าน › ต้นช่วง → ปัจจุบัน') ?>>ต้นช่วง → ปัจจุบัน</th><th class="text-right"<?= col_attr('population.v_change', 'รายหมู่บ้าน › เปลี่ยนแปลง') ?>>เปลี่ยนแปลง</th></tr></thead>
            <tbody>
            <?php foreach ($p['by_village'] as $v): ?>
                <tr>
                    <td class="whitespace-nowrap">หมู่ <?= $v['moo_no'] ?></td>
                    <td class="text-right num"><?= $v['birth'] ?></td><td class="text-right num"><?= $v['death'] ?></td>
                    <td class="text-right num"><?= $v['move_in'] ?></td><td class="text-right num"><?= $v['move_out'] ?></td>
                    <td class="text-right num whitespace-nowrap"><?= nf($v['start']) ?> → <?= nf($v['pop']) ?></td>
                    <td class="text-right num font-semibold"><?= $v['change'] >= 0 ? '+' : '' ?><?= $v['change'] ?> (<?= nf($v['growth'], 1) ?>%)</td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    </section>
</div>

<!-- recent -->
<section class="card card-pad mt-4 reveal"<?= hide_attr('population.recent', 'เหตุการณ์ล่าสุด') ?>>
    <h3 class="card-title mb-3">เหตุการณ์ล่าสุด</h3>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2">
        <?php foreach ($recent as $e): [$l, $c] = $evMeta[$e['event_type']]; ?>
            <div class="flex items-center gap-3 rounded-xl surface-2 px-3 py-2.5">
                <span class="badge shrink-0 text-white" style="background:<?= $c ?>"><?= $l ?></span>
                <div class="min-w-0 text-sm">
                    <div class="truncate"><?= esc($e['first_name'] ? $e['first_name'] . ' (' . $e['sample_code'] . ')' : $e['gender'] . ' อายุ ' . $e['age_at_event'] . ' ปี') ?> · ม.<?= $e['moo_no'] ?></div>
                    <div class="text-[11px] muted truncate"><?= thdate($e['event_date']) ?><?= $e['house_code'] ? ' · ' . esc($e['house_code']) : '' ?> · <?= esc($e['detail'] ?? '') ?></div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>

<?php if ($canRec): ?>
<div x-show="rec" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center sm:p-4">
    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="rec = false"></div>
    <form method="post" action="<?= site_url('population/record') ?>" x-show="rec" x-transition class="relative w-full sm:max-w-lg rounded-t-3xl sm:rounded-xl p-5 sm:p-6 space-y-4 max-h-[92vh] overflow-y-auto" style="background:var(--surface)">
        <?= csrf_field() ?>
        <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">บันทึกเหตุการณ์ประชากร</h3><button type="button" @click="rec = false" class="btn-icon"><?= icon('x', 'w-4 h-4') ?></button></div>
        <div class="grid grid-cols-4 gap-2">
            <?php foreach ($evMeta as $k => [$l, $c]): ?>
                <label class="cursor-pointer"><input type="radio" name="event_type" value="<?= $k ?>" x-model="t" class="sr-only peer">
                    <span class="block text-center rounded-xl border-2 hairline py-2.5 text-sm font-medium peer-checked:text-white transition" :style="t === '<?= $k ?>' ? 'background:<?= $c ?>;border-color:<?= $c ?>' : ''"><?= $l ?></span></label>
            <?php endforeach ?>
        </div>
        <div><label class="label">วันที่</label><input type="date" name="event_date" value="<?= esc(old('event_date', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required class="input"></div>
        <template x-if="t === 'death' || t === 'move_out'">
            <div><label class="label">รหัสบุคคล (SP-xxx)</label><input name="resident_code" value="<?= esc(old('resident_code')) ?>" required class="input num" placeholder="เช่น SP-1024"><p class="text-[11px] muted mt-1">ระบบจะนำออกจากสถิติประชากรปัจจุบัน (ข้อมูลเดิมยังเก็บไว้ตรวจสอบย้อนหลัง)</p></div>
        </template>
        <template x-if="t === 'birth' || t === 'move_in'">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="label">รหัสครัวเรือน (HH-xxxx)</label><input name="house_code" value="<?= esc(old('house_code')) ?>" required class="input num" placeholder="เช่น HH-0002"></div>
                <div><label class="label">ชื่อ</label><input name="first_name" value="<?= esc(old('first_name')) ?>" required class="input"></div>
                <div><label class="label">เพศ</label><select name="gender" class="input"><option>ชาย</option><option>หญิง</option></select></div>
                <template x-if="t === 'move_in'"><div><label class="label">อายุ (ปี)</label><input type="number" name="age" min="0" max="110" value="<?= esc(old('age', 25)) ?>" class="input"></div></template>
                <template x-if="t === 'move_in'"><div><label class="label">ความสัมพันธ์</label><select name="relation" class="input"><?php foreach (['คู่สมรส', 'บุตร', 'บิดา/มารดา', 'หลาน', 'ญาติ', 'ผู้อาศัย'] as $r): ?><option><?= $r ?></option><?php endforeach ?></select></div></template>
            </div>
        </template>
        <div><label class="label">รายละเอียด / สาเหตุ</label><input name="detail" maxlength="255" value="<?= esc(old('detail')) ?>" class="input" :placeholder="{ birth: 'เช่น คลอดที่ รพ.สังขละบุรี', death: 'เช่น โรคเรื้อรัง/ชราภาพ', move_in: 'เช่น สมรสย้ายเข้า', move_out: 'เช่น ไปทำงานในเมือง' }[t]"></div>
        <button class="btn-primary w-full !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
    </form>
</div>
<?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script src="<?= base_url('assets/js/population-charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/population-charts.js') ?>"></script>
<script>
const POP = <?= json_encode($p, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
document.addEventListener('DOMContentLoaded', () => Charts.lazy(POP));
</script>
<?= $this->endSection() ?>

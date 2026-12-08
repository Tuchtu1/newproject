<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\Education;

$k       = $e['kpi'];
$canEdit = can('super_admin', 'registrar_analyst');
$toneCol = ['good' => '#0aac23', 'warn' => '#e0a100', 'bad' => '#dc3c3d'];
$tierCol = ['red' => 'var(--crit)', 'yellow' => 'var(--warn)', 'green' => 'var(--good)'];

// ---------- ข้อค้นพบของแต่ละกราฟ (คำนวณจากข้อมูลจริง) ----------
$ageRate = [];
foreach ($e['by_age'] as $a) {
    $n = $a['กำลังเรียน'] + $a['ออกกลางคัน'] + $a['ไม่เคยเข้าเรียน'] + $a['จบการศึกษา/ไม่ได้เรียนต่อ'];
    $ageRate[$a['age']] = $n ? $a['กำลังเรียน'] / $n * 100 : 0;
}
$r14   = $ageRate[14] ?? 0;
$r16   = $ageRate[16] ?? 0;
$kAge  = sprintf('อายุ 7–13 ปี เข้าเรียนเกือบครบ แต่<b>หลังอายุ 14 ปีลดลงชัดเจน</b> (อายุ 14 ปี %s%% → อายุ 16 ปี %s%%) ช่วงต่อ ม.ปลาย คือจุดที่เด็กหลุดจากระบบมากที่สุด', nf($r14, 0), nf($r16, 0));
$vs    = $e['villages'];
usort($vs, static fn ($a, $b) => $a['r_15_17'] <=> $b['r_15_17']);
$lowV  = $vs[0] ?? null;
$kVil  = $lowV ? sprintf('หมู่ %d มีอัตราเข้าเรียนช่วง 15–17 ปีต่ำสุด (%s%%) และมีเด็กนอกระบบ %d คน · ระดับปฐมวัยทุกหมู่ยังเข้าเรียนเพียงราว %s%%', $lowV['moo'], nf($lowV['r_15_17'], 1), $lowV['oos'], nf($k['r_pre'], 0)) : '';
$rs    = $e['reasons'];
$rTot  = max(1, array_sum($rs));
$rKeys = array_keys($rs);
$kRea  = $rs ? sprintf('2 สาเหตุแรกคือ “%s” และ “%s” รวม %s%% — แก้ได้ด้วยหอพัก/รถรับส่ง และทุนช่วยครอบครัว', $rKeys[0], $rKeys[1] ?? '-', nf(($rs[$rKeys[0]] + ($rs[$rKeys[1]] ?? 0)) / $rTot * 100, 0)) : 'ยังไม่มีข้อมูลสาเหตุ';
$tr    = $e['travel'];
$trTot = max(1, array_sum($tr));
$far   = $tr['1–2 ชั่วโมง'] + $tr['> 2 ชั่วโมง'];
$kTra  = sprintf('นักเรียนส่วนใหญ่ใช้เวลาไม่เกิน 30 นาที แต่ <b>%s คนต้องเดินทางเกิน 1 ชั่วโมง</b> และ <b>%s คนต้องพักหอพัก</b> (%s%%) เพราะไม่มีระดับชั้นต่อใกล้บ้าน', nf($far), nf($tr['พักหอพัก']), nf($tr['พักหอพัก'] / $trTot * 100, 0));
$lit   = array_column($e['literacy'], null, 'band');
$litR  = static fn ($b) => isset($lit[$b]) ? $lit[$b]['อ่านเขียนได้'] / max(1, array_sum(array_slice($lit[$b], 1))) * 100 : 0;
$kLit  = sprintf('อ่านเขียนไทยได้: วัย 15–24 ปี <b>%s%%</b> · 25–39 ปี %s%% · 40–59 ปี %s%% · 60 ปีขึ้นไปเพียง <b>%s%%</b> — ยิ่งอายุมากยิ่งอ่านไม่ได้ เสี่ยงเข้าไม่ถึงข้อมูลสิทธิและบริการรัฐ', nf($litR('15–24 ปี'), 0), nf($litR('25–39 ปี'), 0), nf($litR('40–59 ปี'), 0), nf($litR('60 ปีขึ้นไป'), 0));
$hh    = $e['hh_highest'];
$hhLow = array_sum(array_slice($hh, 0, 3));
$kHH   = sprintf('%s ครัวเรือน (%s%%) ไม่มีสมาชิกคนใดเรียนเกินชั้นประถม — ควรให้ความสำคัญด้านทุนการศึกษาต่อของลูกหลานในบ้านกลุ่มนี้', nf($hhLow), nf($hhLow / max(1, array_sum($hh)) * 100, 0));
$stCol = ['กำลังเรียน' => 'var(--s3)', 'ออกกลางคัน' => 'var(--s2)', 'ไม่เคยเข้าเรียน' => 'var(--s8)', 'จบการศึกษา/ไม่ได้เรียนต่อ' => '#94a3b8'];
?>
<section class="hero p-6 sm:p-8">
    <div class="blob w-96 h-96 -top-32 -right-24 bg-royal-500/30"></div>
    <div class="blob w-72 h-72 -bottom-32 left-10 bg-forest-500/25" style="animation-delay:-3s"></div>
    <div class="relative z-10 grid xl:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">การเข้าถึงการศึกษาของเด็ก เยาวชน และผู้ใหญ่</div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1 leading-snug">การศึกษาในพื้นที่</h2>
            <p class="text-slate-300 mt-2 font-body">เด็กทุกคนได้เรียนหรือไม่ เรียนที่ไหน เดินทางไกลแค่ไหน ใครหลุดจากระบบและเพราะอะไร — ดูได้ทั้งรายหมู่บ้าน รายครอบครัว และรายบุคคล</p>
            <div<?= hide_attr('education.hero_rate', 'ส่วนหัว › อัตราเด็ก 6–14 ปี อยู่ในระบบ (ตัวเลขใหญ่)') ?> class="mt-5 flex items-end gap-4">
                <div><div class="text-5xl font-semibold num" style="color:var(--brand)"><span data-count="<?= $k['r_6_14'] ?>" data-dec="1">0</span>%</div><div class="text-xs text-slate-300 mt-1">เด็ก 6–14 ปี อยู่ในระบบการศึกษา (<?= nf($k['n_6_14']) ?> คน)</div></div>
            </div>
        </div>
        <div<?= hide_attr('education.hero_kpis', 'ส่วนหัว › ตัวเลขสรุป 6 ช่อง') ?> class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php foreach ([
                [$k['r_15_17'], '%', 'เยาวชน 15–17 ปี ได้เรียนต่อ', $k['r_15_17'] < 80 ? 'var(--crit)' : 'var(--good)', 1],
                [$k['oos'], 'คน', 'เด็ก 6–17 ปี อยู่นอกระบบ · ' . nf($k['hh_oos']) . ' ครัวเรือน', 'var(--crit)', 0],
                [$k['r_pre'], '%', 'เด็กปฐมวัย 3–5 ปี เข้าศูนย์เด็กเล็ก', 'var(--accent)', 1],
                [$k['avg_travel'], 'นาที', 'เวลาเดินทางไปเรียนเฉลี่ย (เที่ยวเดียว)', 'var(--s1)', 0],
                [$k['dorm'], 'คน', 'ต้องพักหอพักเพราะโรงเรียนไกล', 'var(--s7)', 0],
                [$k['adult_lit'], '%', 'ผู้มีอายุ 15+ อ่านเขียนไทยได้', $k['adult_lit'] < 60 ? 'var(--accent)' : 'var(--good)', 1],
            ] as [$v, $u, $l, $c, $dec]): ?>
                <div class="glass rounded-lg p-3">
                    <div class="text-2xl font-semibold num" style="color:<?= $c === 'var(--crit)' ? $c : 'var(--text)' ?>"><span data-count="<?= $v ?>" data-dec="<?= $dec ?>">0</span><span class="text-sm"> <?= $u ?></span></div>
                    <div class="text-[11px] text-slate-300 leading-snug mt-0.5"><?= $l ?></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?= view('education/_overview', ['ov' => $ov]) ?>

<!-- insights -->
<section<?= hide_attr('education.insights', 'การ์ดข้อค้นพบสำคัญ') ?> class="mt-5 grid sm:grid-cols-2 xl:grid-cols-5 gap-3">
    <?php foreach ($e['insights'] as $i => $in): ?>
        <article class="tint-card reveal delay-<?= $i + 1 ?>" style="--k:<?= $toneCol[$in['tone']] ?>">
            <div class="flex items-center gap-2.5"><span class="tint-ico"><?= icon($in['icon'], 'w-4 h-4') ?></span><span class="text-sm font-semibold leading-snug"><?= esc($in['title']) ?></span></div>
            <p class="text-xs muted mt-2.5 leading-relaxed font-body"><?= esc($in['text']) ?></p>
        </article>
    <?php endforeach ?>
</section>

<div class="mt-4"<?= hide_attr('education.ai', 'แผง AI สรุปสถานการณ์การศึกษา') ?>><?= view('partials/ai_panel', ['scope' => 'education', 'ai_title' => 'AI สรุปสถานการณ์การศึกษา']) ?></div>

<?php $sec = static fn ($n, $t, $s, $attr = '') => '<div class="sec-head reveal"' . $attr . '><span class="sec-num">' . $n . '</span><div><h2 class="sec-title">' . $t . '</h2><p class="sec-sub">' . $s . '</p></div><span class="sec-line"></span></div>'; ?>

<?= $sec(1, 'ใครได้เรียน ใครหลุดจากระบบ', 'สถานะการเรียนรายอายุ และสาเหตุที่เด็กไม่ได้เรียน', hide_attr('education.sec1', 'หัวข้อ 1 ใครได้เรียน ใครหลุดจากระบบ')) ?>
<div class="grid xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] gap-4">
    <?= chart_card('eduAge', 'เด็กแต่ละอายุ ได้เรียนอยู่หรือหลุดจากระบบ?', [
        'icon' => 'users', 'tag' => 'สถานะการเรียนรายอายุ',
        'q' => 'สัดส่วนสถานะการศึกษาของประชากรอายุ 3–24 ปี แยกรายอายุ (ปี)', 'key' => $kAge, 'tone' => 'warn', 'h' => 'h-[28rem]', 'y' => 'สัดส่วนของคนในอายุนั้น (%)', 'x' => 'อายุ (ปี)',
        'read' => '<ul><li>แต่ละแท่ง = คนอายุเดียวกันทั้งหมด (100%)</li><li><b style="color:var(--s3)">เขียว</b> = กำลังเรียน · <b style="color:var(--s2)">ส้ม</b> = ออกกลางคัน · <b style="color:var(--s8)">แดง</b> = ไม่เคยเข้าเรียน · <b>เทา</b> = จบ/ไม่เรียนต่อ</li><li>ส่วนสีเขียวที่หดลงเมื่ออายุมากขึ้น = เด็กหลุดจากระบบ</li><li>ชี้เมาส์ที่แท่งเพื่อดูจำนวนคน</li></ul>',
    ]) ?>
    <?= chart_card('eduReasons', 'ทำไมเด็กและเยาวชนจึงไม่ได้เรียน?', [
        'icon' => 'alert', 'tag' => 'สาเหตุการหลุดจากระบบ',
        'q' => 'สาเหตุที่ออกกลางคันหรือไม่เคยเข้าเรียน (อายุ 6–24 ปี)', 'key' => $kRea, 'tone' => 'bad', 'h' => 'h-[27rem]', 'legend' => [['var(--s2)', '2 สาเหตุหลัก'], ['color-mix(in srgb, var(--s2) 55%, transparent)', 'สาเหตุอื่น']], 'x' => 'จำนวน (คน)',
        'read' => '<ul><li>แท่งยาว = สาเหตุที่พบบ่อย เรียงจากมากไปน้อย</li><li>ใช้กำหนดมาตรการ: ระยะทาง → หอพัก/รถรับส่ง · ค่าใช้จ่าย → ทุน · สถานะ → พิสูจน์สัญชาติ</li></ul>',
    ]) ?>
</div>

<?= $sec(2, 'การเข้าถึงโรงเรียน', 'ความแตกต่างระหว่างหมู่บ้าน และระยะทางที่เด็กต้องเดินทาง', hide_attr('education.sec2', 'หัวข้อ 2 การเข้าถึงโรงเรียน')) ?>
<div class="grid xl:grid-cols-2 gap-4">
    <?= chart_card('eduVillage', 'แต่ละหมู่บ้านเข้าถึงการศึกษาต่างกันอย่างไร?', [
        'icon' => 'village', 'tag' => 'เปรียบเทียบรายหมู่บ้าน',
        'q' => 'อัตราการเข้าเรียน (%) แยก 3 ช่วงวัย เปรียบเทียบรายหมู่บ้าน', 'key' => $kVil, 'tone' => 'warn', 'y' => 'อัตราการเข้าเรียน (%)', 'x' => 'หมู่บ้าน', 'note' => '<span style="letter-spacing:2px">- - -</span> เส้นประ = เป้าหมาย 95%',
        'read' => '<ul><li>แต่ละหมู่บ้านมี 3 แท่ง: <b style="color:var(--s4)">ปฐมวัย 3–5 ปี</b> · <b style="color:var(--s1)">ภาคบังคับ 6–14 ปี</b> · <b style="color:var(--s7)">ม.ปลาย/อาชีวะ 15–17 ปี</b></li><li>ยิ่งสูงยิ่งดี (เต็ม 100%)</li><li>เส้นประ = เป้าหมาย 95%</li></ul>',
    ]) ?>
    <?= chart_card('eduTravel', 'เด็กใช้เวลาเดินทางไปโรงเรียนนานแค่ไหน?', [
        'icon' => 'road', 'tag' => 'ระยะทางสู่โรงเรียน',
        'q' => 'จำนวนนักเรียนตามเวลาเดินทางเที่ยวเดียว (รวมผู้ที่ต้องพักหอพัก)', 'key' => $kTra, 'tone' => 'info', 'legend' => [['color-mix(in srgb, var(--s1) 40%, transparent)', 'ใกล้'], ['var(--s1)', 'ไกล (สีเข้มขึ้นตามเวลา)'], ['var(--s7)', 'ต้องพักหอพัก']], 'y' => 'จำนวนนักเรียน (คน)', 'x' => 'เวลาเดินทางเที่ยวเดียว',
        'read' => '<ul><li>แท่งซ้าย = ใกล้บ้าน · แท่งขวา = ไกล</li><li>“พักหอพัก” = บ้านไกลเกินกว่าจะไป-กลับทุกวัน (ส่วนใหญ่เรียนมัธยมในตัวอำเภอ)</li><li>เกิน 1 ชั่วโมง = เสี่ยงขาดเรียนช่วงฤดูฝน</li></ul>',
    ]) ?>
</div>

<?= $sec(3, 'ครอบครัวและผู้ใหญ่', 'การอ่านเขียนภาษาไทย และระดับการศึกษาสูงสุดของแต่ละบ้าน', hide_attr('education.sec3', 'หัวข้อ 3 ครอบครัวและผู้ใหญ่')) ?>
<div class="grid xl:grid-cols-2 gap-4">
    <?= chart_card('eduLiteracy', 'ผู้ใหญ่ในพื้นที่อ่านเขียนภาษาไทยได้หรือไม่?', [
        'icon' => 'book', 'tag' => 'การรู้หนังสือ',
        'q' => 'ระดับการอ่านเขียนภาษาไทยของผู้มีอายุ 15 ปีขึ้นไป แยกตามช่วงวัย', 'key' => $kLit, 'tone' => 'warn', 'h' => 'h-60', 'x' => 'สัดส่วนของคนในช่วงวัยนั้น (%)',
        'read' => '<ul><li>แต่ละแถว = คนในช่วงวัยนั้นทั้งหมด (100%)</li><li><b style="color:var(--s3)">เขียว</b> = อ่านเขียนได้ · <b style="color:var(--s4)">เหลือง</b> = ได้บ้าง/ติดขัด · <b style="color:var(--s2)">ส้ม</b> = อ่านเขียนไม่ได้ (ใช้ภาษากะเหรี่ยงเป็นหลัก)</li><li>ใช้วางแผนชั้นเรียนผู้ใหญ่ กศน. และการสื่อสารสองภาษา</li></ul>',
    ]) ?>
    <?= chart_card('eduHighest', 'ในแต่ละครอบครัว มีคนเรียนสูงสุดถึงระดับใด?', [
        'icon' => 'cap', 'tag' => 'ทุนการศึกษาของครอบครัว',
        'q' => 'จำนวนครัวเรือน แยกตามระดับการศึกษาสูงสุดของสมาชิกในบ้าน', 'key' => $kHH, 'tone' => 'info', 'h' => 'h-80 sm:h-60', 'legend' => [['var(--s2)', 'ไม่มีใครเรียนเกินประถม'], ['var(--s1)', 'มีคนเรียน ม.ต้น ขึ้นไป']], 'y' => '<span class="sm:hidden">การศึกษาสูงสุดของสมาชิกในบ้าน</span><span class="hidden sm:inline">จำนวนครัวเรือน (หลัง)</span>', 'x' => '<span class="sm:hidden">จำนวนครัวเรือน (หลัง)</span><span class="hidden sm:inline">การศึกษาสูงสุดของสมาชิกในบ้าน</span>',
        'read' => '<ul><li>แต่ละแท่ง = จำนวนบ้านที่ “คนที่เรียนสูงที่สุดในบ้าน” จบระดับนั้น</li><li><b style="color:var(--s2)">แท่งสีส้ม</b> = บ้านที่ไม่มีใครเรียนเกินชั้นประถม — ทุนการศึกษาจะช่วยเปลี่ยนรุ่นได้มากที่สุด</li><li>ดูรายบ้านได้ที่หน้า “ครัวเรือนและบ้าน”</li></ul>',
    ]) ?>
</div>

<?= $sec(4, 'ความเหลื่อมล้ำ', 'อัตราการอยู่ในระบบของเด็ก 6–17 ปี เทียบตามเพศและสถานะสัญชาติ') ?>
<section<?= hide_attr('education.gap', 'ช่องว่างการเข้าเรียน ตามเพศ/สัญชาติ') ?> class="grid md:grid-cols-2 gap-4">
    <?php foreach (['gender' => ['ตามเพศ', 'users', '#257de0'], 'nat' => ['ตามสถานะสัญชาติ', 'id', '#6a4ce2']] as $dim => [$lab, $ic, $col]):
        $rates = array_column($e['gap'][$dim] ?? [], 'rate');
        $diff  = $rates ? max($rates) - min($rates) : 0; ?>
        <div class="chart-card reveal" style="--k:<?= $col ?>">
            <header class="chart-head">
                <div class="flex items-start gap-3 min-w-0"><span class="chart-ico"><?= icon($ic, 'w-5 h-5') ?></span><div class="min-w-0"><div class="chart-tag"><span class="fig-no"></span><span>ความเหลื่อมล้ำ</span></div><h3 class="card-title">อัตราการเข้าเรียน<?= $lab ?></h3><p class="card-sub">เด็กอายุ 6–14 ปีที่อยู่ในระบบการศึกษา (%) เทียบเป้าหมาย 95%</p></div></div>
                <span class="pill shrink-0 !text-xs !px-2 !py-1" style="--k:<?= $diff > 3 ? '#dc3c3d' : '#0aac23' ?>">ห่างกัน <b class="num"><?= nf($diff, 1) ?></b> จุด</span>
            </header>
            <div class="chart-body space-y-4 !gap-0">
                <?php foreach ($e['gap'][$dim] ?? [] as $name => $g): ?>
                    <div>
                        <div class="flex justify-between items-baseline text-sm"><span class="font-medium"><?= esc($name) ?> <span class="muted text-xs font-normal">(<?= nf($g['n']) ?> คน)</span></span><b class="num text-base"><?= nf($g['rate'], 1) ?>%</b></div>
                        <div class="meter mt-1.5" style="--k:var(--s3)"><i style="width:0" data-width="<?= $g['rate'] ?>%"></i><span class="absolute -top-0.5 -bottom-0.5 border-l-2 border-dashed" style="left:95%;border-color:var(--text-2)" title="เป้าหมาย 95%"></span></div>
                    </div>
                <?php endforeach ?>
            </div>
            <p class="chart-note"><span class="shrink-0" style="letter-spacing:2px">- - -</span> เส้นประ = เป้าหมาย 95%<?= $dim === 'nat' ? ' · ช่องว่างตามสถานะสัญชาติสะท้อนอุปสรรคด้านเอกสาร ทุน และการเรียนต่อ — การพิสูจน์สถานะช่วยลดช่องว่างนี้' : '' ?></p>
        </div>
    <?php endforeach ?>
</section>

<?= $sec(5, 'ติดตามรายบุคคล', 'เด็กและเยาวชนที่ต้องพากลับเข้าสู่ระบบการศึกษา') ?>
<section class="card overflow-hidden reveal" style="--k:#dc3c3d" x-data="{ q: '', moo: '', show: 20 }"<?= hide_attr('education.oos', 'ตารางเด็กและเยาวชนนอกระบบ') ?>>
    <div class="band-head card-pad pb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="tint-ico !w-11 !h-11"><?= icon('alert', 'w-5 h-5') ?></span>
            <div>
                <h3 class="card-title">รายชื่อเด็กและเยาวชนนอกระบบการศึกษา (6–17 ปี)</h3>
                <p class="card-sub">เรียงตามความเร่งด่วน: กลุ่มวิกฤตก่อน แล้วเด็กที่ยังอยู่ในวัยเรียนภาคบังคับ · พร้อมแนวทางช่วยเหลือที่แนะนำตามสาเหตุ</p>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    <span class="pill" style="--k:#dc3c3d"><b class="num"><?= nf(count($e['priority'])) ?></b> คน</span>
                    <span class="pill" style="--k:#dc3c3d">ไม่เคยเข้าเรียน <b class="num"><?= count(array_filter($e['priority'], static fn ($c) => $c['status'] === 'ไม่เคยเข้าเรียน')) ?></b></span>
                    <span class="pill" style="--k:#f47230">ออกกลางคัน <b class="num"><?= count(array_filter($e['priority'], static fn ($c) => $c['status'] === 'ออกกลางคัน')) ?></b></span>
                    <span class="pill" style="--k:#dc3c3d">กลุ่มวิกฤต <b class="num"><?= count(array_filter($e['priority'], static fn ($c) => $c['tier'] === 'red')) ?></b></span>
                </div>
            </div>
        </div>
        <div class="flex gap-2">
            <label class="search-field !w-56 max-w-full"><?= icon('search', 'w-4 h-4') ?><input x-model="q" type="search" placeholder="ค้นหาชื่อ / รหัส / บ้าน" aria-label="ค้นหาเด็กนอกระบบ"><button type="button" class="search-clear" x-show="q" x-cloak @click="q = ''" aria-label="ล้างคำค้น"><?= icon('x', 'w-3.5 h-3.5') ?></button></label>
            <select x-model="moo" class="input !py-2 w-28"><option value="">ทุกหมู่</option><?php foreach ($e['villages'] as $v): ?><option value="<?= $v['moo'] ?>">หมู่ <?= $v['moo'] ?></option><?php endforeach ?></select>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table" data-tbl="edu-oos">
            <thead><tr><th>บุคคล</th><th<?= col_attr('education.o_age', 'นอกระบบ › อายุ') ?>>อายุ</th><th<?= col_attr('education.o_status', 'นอกระบบ › สถานะ') ?>>สถานะ</th><th<?= col_attr('education.o_reason', 'นอกระบบ › สาเหตุ') ?>>สาเหตุ</th><th<?= col_attr('education.o_action', 'นอกระบบ › แนวทางที่แนะนำ → หน่วยงาน') ?>>แนวทางที่แนะนำ → หน่วยงาน</th><th<?= col_attr('education.o_house', 'นอกระบบ › บ้าน') ?>>บ้าน</th></tr></thead>
            <tbody>
            <?php foreach ($e['priority'] as $i => $c): [$act, $ag] = Education::ACTIONS[$c['reason']] ?? ['สำรวจสาเหตุเพิ่มเติม และประสานโรงเรียนใกล้บ้าน', 'โรงเรียน']; ?>
                <tr class="stripe-<?= $c['tier'] ?>" x-show="(moo === '' || moo == '<?= $c['moo'] ?>') && (q === '' || <?= esc(json_encode(mb_strtolower($c['code'] . ' ' . $c['name'] . ' ' . $c['house']), JSON_UNESCAPED_UNICODE), 'attr') ?>.includes(q.toLowerCase())) && (q !== '' || moo !== '' || <?= $i ?> < show)">
                    <td>
                        <div class="flex items-center gap-3"><span class="avatar" style="--k:<?= $c['gender'] === 'หญิง' ? '#ee7fac' : '#257de0' ?>;--ring:<?= $tierCol[$c['tier']] ?>" title="วงรอบ = ระดับความเปราะบาง"><?= esc(mb_substr($c['first'] ?? $c['name'], 0, 1)) ?></span>
                            <div><a href="<?= site_url('residents?q=' . $c['code']) ?>" class="font-medium hover:underline"><?= esc($c['name']) ?></a><div class="text-[11px] muted num"><?= esc($c['code']) ?> · <?= esc($c['nat']) ?></div></div></div>
                    </td>
                    <td class="num whitespace-nowrap"><b><?= $c['age'] ?></b> ปี<div class="text-[11px] muted"><?= esc($c['gender']) ?></div></td>
                    <td><span class="badge <?= $c['status'] === 'ไม่เคยเข้าเรียน' ? 'badge-red' : 'badge-pending' ?>"><span class="dot" style="background:currentColor"></span><?= esc($c['status']) ?></span></td>
                    <td class="text-xs max-w-[13rem]"><span class="pill" style="--k:#f47230"><?= esc($c['reason'] ?? 'ไม่ระบุ') ?></span></td>
                    <td class="text-xs max-w-[22rem]"><div class="flex gap-2"><span class="text-forest-600 mt-px"><?= icon('check', 'w-3.5 h-3.5') ?></span><div><?= esc($act) ?><div class="muted mt-0.5">→ <b class="font-medium"><?= esc($ag) ?></b></div></div></div></td>
                    <td class="text-xs whitespace-nowrap"><a href="<?= site_url('households/' . $c['hh']) ?>" class="inline-flex items-center gap-1 text-sbpac-600 dark:text-sbpac-400 hover:underline num font-medium"><?= icon('home', 'w-3.5 h-3.5') ?><?= esc($c['house'] ?? '-') ?></a><div class="muted">ม.<?= $c['moo'] ?> <?= esc($c['sub']) ?></div></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $e['priority']): ?><tr><td colspan="6" class="text-center muted py-8">ไม่มีเด็กนอกระบบในพื้นที่รับผิดชอบ 🎉</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?php if (count($e['priority']) > 20): ?>
        <div class="p-3 text-center border-t hairline" x-show="q === '' && moo === '' && show < <?= count($e['priority']) ?>"><button @click="show += 40" class="btn-ghost !py-1.5 text-sm">แสดงเพิ่ม</button></div>
    <?php endif ?>
</section>

<?= $sec(6, 'สถานศึกษา', 'สถานศึกษาที่เด็กในพื้นที่ใช้บริการ · จำนวนนักเรียนนับจากผู้ที่บันทึกในระบบ') ?>
<?php $typeStyle = [
    'ศูนย์พัฒนาเด็กเล็ก' => ['#f2a600', 'heart'], 'ศศช.' => ['#00b894', 'leaf'], 'โรงเรียนประถมศึกษา' => ['#257de0', 'book'],
    'โรงเรียนขยายโอกาส' => ['#6a4ce2', 'book'], 'โรงเรียนมัธยมศึกษา' => ['#1e3a8a', 'cap'], 'กศน.ตำบล' => ['#ee7fac', 'users'], 'อาชีวศึกษา' => ['#f47230', 'bolt'],
]; ?>
<section id="schools" class="reveal" x-data="schoolForm()"<?= hide_attr('education.schools', 'สถานศึกษาในพื้นที่') ?>>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <p class="text-xs muted flex items-center gap-1.5"><?= icon('info', 'w-4 h-4') ?>ภาระ = นักเรียนเทียบความจุ · ข้อมูลสถานศึกษาตั้งต้นเป็นตัวอย่าง แก้ไขให้ตรงข้อมูลจริงได้</p>
        <?php if ($canEdit): ?><button @click="edit(null)" class="btn-primary !py-2"><?= icon('plus', 'w-4 h-4') ?>เพิ่มสถานศึกษา</button><?php endif ?>
    </div>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($e['schools'] as $s): [$col, $ic] = $typeStyle[$s['school_type']] ?? ['#64748b', 'book'];
            $load = $s['load']; ?>
            <article class="card p-4 flex flex-col gap-3 min-w-0" style="--k:<?= $col ?>">
                <div class="flex items-start gap-3">
                    <span class="tint-ico !w-11 !h-11"><?= icon($ic, 'w-5 h-5') ?></span>
                    <div class="min-w-0 flex-1">
                        <div class="chart-tag"><?= esc($s['school_type']) ?></div>
                        <h4 class="font-semibold leading-snug"><?= esc($s['school_name']) ?></h4>
                        <div class="text-[11px] muted mt-0.5"><?= esc($s['affiliation']) ?> · <?= $s['in_area'] ? 'หมู่ ' . (int) $s['moo_no'] : '<span class="text-amber-600 font-medium">นอกพื้นที่ (ตัวอำเภอ)</span>' ?> · <?= esc($s['levels']) ?></div>
                    </div>
                    <?php if ($canEdit): ?><button @click='edit(<?= esc(json_encode(array_intersect_key($s, array_flip(['id', 'school_name', 'school_type', 'affiliation', 'levels', 'min_age', 'max_age', 'village_id', 'latitude', 'longitude', 'teachers', 'capacity', 'has_lunch', 'has_dorm', 'has_internet', 'has_transport', 'note'])), JSON_UNESCAPED_UNICODE), 'attr') ?>)' class="btn-icon !w-8 !h-8 shrink-0" title="แก้ไข"><?= icon('cog', 'w-4 h-4') ?></button><?php endif ?>
                </div>
                <div class="grid grid-cols-4 gap-2 text-center">
                    <?php foreach ([['นักเรียน', nf($s['n']), ''], ['ครู', (int) $s['teachers'], ''], ['นร./ครู', $s['ratio'] ?? '—', ($s['ratio'] ?? 0) > 25 ? 'text-red-600' : ''], ['เดินทาง', $s['avg_t'] !== null ? $s['avg_t'] . '′' : '—', ($s['avg_t'] ?? 0) > 60 ? 'text-amber-600' : '']] as [$l, $v, $c]): ?>
                        <div class="rounded-xl surface-2 border hairline py-2"><div class="text-base font-semibold num <?= $c ?>"><?= $v ?></div><div class="text-[10px] muted"><?= $l ?></div></div>
                    <?php endforeach ?>
                </div>
                <?php if ($load !== null && $s['in_area']): ?>
                    <div>
                        <div class="flex justify-between text-[11px]"><span class="muted">ภาระต่อความจุ</span><b class="num <?= $load > 90 ? 'text-red-600' : '' ?>"><?= $load ?>%</b></div>
                        <div class="meter mt-1" style="--k:<?= $load > 90 ? '#dc3c3d' : ($load > 75 ? '#f2a600' : '#00b894') ?>"><i style="width:0" data-width="<?= min(100, $load) ?>%"></i></div>
                    </div>
                <?php endif ?>
                <div class="flex flex-wrap gap-1.5 pt-1 border-t hairline">
                    <?php foreach (['has_lunch' => ['อาหารกลางวัน', 'meal'], 'has_dorm' => ['หอพัก', 'bed'], 'has_transport' => ['รถรับส่ง', 'bus'], 'has_internet' => ['อินเทอร์เน็ต', 'wifi']] as $f => [$l, $fi]): ?>
                        <span class="fac <?= $s[$f] ? '' : 'off' ?>"><?= icon($fi, 'w-3.5 h-3.5') ?><?= $l ?></span>
                    <?php endforeach ?>
                </div>
            </article>
        <?php endforeach ?>
    </div>

    <?php if ($canEdit): ?>
    <div x-show="open" x-cloak class="fixed inset-0 z-[70] grid place-items-center p-4" @keydown.escape.window="open = false">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="open = false"></div>
        <form method="post" :action="f.id ? '<?= site_url('education/schools') ?>/' + f.id : '<?= site_url('education/schools') ?>'" class="relative card card-pad w-full max-w-2xl max-h-[90vh] overflow-y-auto" x-transition>
            <?= csrf_field() ?>
            <h3 class="card-title mb-4" x-text="f.id ? 'แก้ไขสถานศึกษา' : 'เพิ่มสถานศึกษา'"></h3>
            <div class="grid sm:grid-cols-6 gap-3">
                <div class="sm:col-span-6"><label class="label">ชื่อสถานศึกษา *</label><input name="school_name" x-model="f.school_name" required class="input"></div>
                <div class="sm:col-span-3"><label class="label">ประเภท *</label><select name="school_type" x-model="f.school_type" class="input"><?php foreach ($types as $t): ?><option><?= $t ?></option><?php endforeach ?></select></div>
                <div class="sm:col-span-3"><label class="label">สังกัด</label><input name="affiliation" x-model="f.affiliation" class="input"></div>
                <div class="sm:col-span-2"><label class="label">ระดับที่เปิดสอน</label><input name="levels" x-model="f.levels" class="input" placeholder="อนุบาล – ป.6"></div>
                <div><label class="label">อายุต่ำสุด</label><input type="number" name="min_age" x-model="f.min_age" class="input num"></div>
                <div><label class="label">อายุสูงสุด</label><input type="number" name="max_age" x-model="f.max_age" class="input num"></div>
                <div class="sm:col-span-2"><label class="label">ที่ตั้ง</label><select name="village_id" x-model="f.village_id" class="input"><option value="">นอกพื้นที่</option><?php foreach ($villages as $v): ?><option value="<?= $v['id'] ?>">หมู่ <?= $v['moo_no'] ?> <?= esc($v['village_name_th']) ?></option><?php endforeach ?></select></div>
                <div class="sm:col-span-3"><label class="label">ละติจูด *</label><input name="latitude" x-model="f.latitude" required class="input num"></div>
                <div class="sm:col-span-3"><label class="label">ลองจิจูด *</label><input name="longitude" x-model="f.longitude" required class="input num"></div>
                <div class="sm:col-span-3"><label class="label">จำนวนครู</label><input type="number" name="teachers" x-model="f.teachers" class="input num"></div>
                <div class="sm:col-span-3"><label class="label">รับนักเรียนได้ (คน)</label><input type="number" name="capacity" x-model="f.capacity" class="input num"></div>
                <div class="sm:col-span-6 flex flex-wrap gap-4 text-sm">
                    <?php foreach (['has_lunch' => 'อาหารกลางวัน', 'has_dorm' => 'หอพัก', 'has_transport' => 'รถรับส่ง', 'has_internet' => 'อินเทอร์เน็ต'] as $f => $l): ?>
                        <label class="flex items-center gap-2"><input type="checkbox" name="<?= $f ?>" value="1" :checked="f.<?= $f ?> == 1" class="rounded"><?= $l ?></label>
                    <?php endforeach ?>
                </div>
                <div class="sm:col-span-6"><label class="label">หมายเหตุ</label><input name="note" x-model="f.note" class="input"></div>
            </div>
            <div class="mt-5 flex justify-end gap-2"><button type="button" @click="open = false" class="btn-ghost">ยกเลิก</button><button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึก</button></div>
        </form>
    </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script src="<?= base_url('assets/js/education-charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/education-charts.js') ?>"></script>
<script>
const EDU = <?= json_encode(array_diff_key($e, ['priority' => 1, 'schools' => 1]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
document.addEventListener('DOMContentLoaded', () => Charts.lazy(EDU));
function schoolForm() {
    const blank = { id: null, school_name: '', school_type: 'โรงเรียนประถมศึกษา', affiliation: '', levels: '', min_age: 6, max_age: 12, village_id: '', latitude: '15.3', longitude: '98.53', teachers: 0, capacity: 0, has_lunch: 1, has_dorm: 0, has_internet: 0, has_transport: 0, note: '' };
    return { open: false, f: { ...blank }, edit(s) { this.f = s ? { ...blank, ...s, village_id: s.village_id ?? '' } : { ...blank }; this.open = true; } };
}
</script>
<?= $this->endSection() ?>

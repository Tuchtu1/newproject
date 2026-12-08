<?php
$thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
$thaiDate = (int) date('j') . ' ' . $thMonths[(int) date('n')] . ' ' . (date('Y') + 543);
$n = max(1, $s['sample']);
$t = $s['tier'];
$pct = static fn ($v, $d = 1) => nf($v / $n * 100, $d);
$worstSub = null;
foreach ($s['subvillages'] as $sv) {
    if (! $worstSub || $sv['red'] / max(1, $sv['n']) > $worstSub['red'] / max(1, $worstSub['n'])) {
        $worstSub = $sv;
    }
}
$recs = [
    ['คมนาคม', 'เร่งปรับปรุงจุดเสี่ยงทางขาดฤดูฝน และจัดจุดส่งต่อผู้ป่วยฉุกเฉินก่อน พ.ค.', 'ศอ.บต. / ทหารช่าง / กรมอุทยานฯ'],
    ['สถานะบุคคล', 'ลงพื้นที่พิสูจน์สถานะเชิงรุกกลุ่มบัตรเลข 0/6/7 เพื่อเปิดสิทธิรักษาพยาบาล', 'กรมการปกครอง / สธ.'],
    ['สาธารณูปโภค', 'ขยาย Solar Home และซ่อมท่อประปาภูเขาปางสนุก-พุจือ', 'มูลนิธิภูบดินทร์ฯ / พพ. / ทน.'],
    ['เศรษฐกิจ', 'ขยายวนเกษตรกาแฟ-บุก แทนไร่หมุนเวียน ซึ่งรายได้ต่ำกว่าเกณฑ์ จปฐ.', 'กษ. / พช. / มูลนิธิฯ'],
];
?>
<!DOCTYPE html>
<html lang="th" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#111214">
    <title>รายงานผู้บริหาร · <?= esc(brand('site_short')) ?></title>
    <link rel="icon" href="<?= brand_logo() ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?>">
    <style>
        body { background: #111214; overflow: hidden; } .gold-text { color: #d8b65a; }
        .slide { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 72px 28px 96px;
            opacity: 0; transition: opacity .5s ease; pointer-events: none; overflow-y: auto; }
        .slide.on { opacity: 1; transform: none; pointer-events: auto; }
        .slide .st { opacity: 0; transition: opacity .6s; }
        .slide.on .st { opacity: 1; transform: none; }
        .slide.on .st:nth-child(2) { transition-delay: .12s } .slide.on .st:nth-child(3) { transition-delay: .24s }
        .slide.on .st:nth-child(4) { transition-delay: .36s } .slide.on .st:nth-child(5) { transition-delay: .48s } .slide.on .st:nth-child(6) { transition-delay: .6s }
        .eyebrow { font-size: 14px; font-weight: 500; color: #d8b65a; }
        .big { font-size: clamp(56px, 11vw, 168px); line-height: .95; font-weight: 600; }
        /* ตัวเลขในกรอบ: ขนาดตามความกว้างกรอบ (ไม่ใช่ความกว้างจอ) — 5 อักขระ เช่น “2,287” กว้าง ≈ 3 เท่าของขนาดฟอนต์ */
        .big-box { container-type: inline-size; }
        .big-box .big { font-size: clamp(44px, 30cqi, 168px); white-space: nowrap; }
        /* ตัวชี้วัด: ทุกตัวอยู่แถวเดียวบนจอกว้าง (จำนวนจาก --n) ไม่ให้ตัวที่เกินตกไปแถวใหม่จนสไลด์ล้นจอ */
        @media (min-width: 1024px) { .kpi-grid { grid-template-columns: repeat(var(--n), minmax(0, 1fr)); } }
        .grow { transition: width 1.6s cubic-bezier(.2,.7,.2,1) .4s; }
    </style>
</head>
<body class="text-white">
<div class="fixed inset-0 pointer-events-none">
</div>

<!-- top bar -->
<header class="fixed top-0 inset-x-0 z-20 flex items-center gap-3 px-5 sm:px-8 h-16">
    <img src="<?= brand_logo() ?>" class="w-9 h-9 object-contain" alt="">
    <div class="text-xs sm:text-sm leading-snug"><div class="font-semibold">รายงานผู้บริหาร</div><div class="text-slate-400 hidden sm:block"><?= esc(brand('site_short')) ?> · <?= $thaiDate ?></div></div>
    <div class="ml-auto flex items-center gap-2">
        <button id="auto" class="glass rounded-lg px-3 py-2 text-xs">▶ เล่นอัตโนมัติ</button>
        <button onclick="document.documentElement.requestFullscreen?.()" class="glass rounded-lg px-3 py-2 text-xs hidden sm:block">เต็มจอ</button>
        <a href="<?= site_url('/') ?>" class="glass rounded-lg px-3 py-2 text-xs">ออก</a>
    </div>
</header>

<main id="deck" class="fixed inset-0">
    <!-- 1 cover -->
    <section class="slide">
        <?php $royal = \App\Libraries\Branding::showRoyal('briefing'); ?>
        <div class="<?= $royal ? 'w-full max-w-6xl grid lg:grid-cols-[auto_minmax(0,1fr)] gap-10 xl:gap-16 items-center' : 'max-w-5xl' ?>">
        <?php if ($royal): ?><div class="st flex justify-center"><?= view('partials/royal_portrait', ['size' => 'lg']) ?></div><?php endif ?>
        <div class="text-center <?= $royal ? 'lg:text-left' : '' ?>">
            <img src="<?= brand_logo() ?>" class="st w-24 h-24 mx-auto <?= $royal ? 'lg:mx-0' : '' ?>" alt="">
            <div class="st eyebrow mt-6">ปีงบประมาณ 2569 · ข้อมูล ณ <?= $thaiDate ?></div>
            <h1 class="st mt-4 text-4xl sm:text-6xl xl:text-7xl font-semibold leading-[1.25]">รายงานสถานการณ์<br><span class="gold-text">พื้นที่ชายแดนสังขละบุรี</span></h1>
            <p class="st mt-6 text-lg sm:text-xl text-slate-300 font-body">“<?= esc(brand('motto')) ?>”</p>
            <p class="st mt-10 text-sm text-slate-400">กด → หรือปัดหน้าจอเพื่อเริ่ม</p>
        </div>
        </div>
    </section>

    <!-- 2 area -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">01 · พื้นที่และประชากร</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3"><?= count($s['villages']) ?> หมู่บ้าน · <?= count($s['subvillages']) ?> กลุ่มบ้าน · ติดชายแดนเมียนมา</h2>
            <p class="st text-slate-300 mt-3 text-lg">ทะเบียนรายบุคคลครบ <?= nf($s['sample']) ?> คน ใน <?= nf($s['reg_households']) ?> ครัวเรือน<?= $s['sample_n'] ? ' · สำรวจเชิงลึก ' . nf($s['sample_n']) . ' คน' : '' ?> · ปรับปรุงต่อเนื่องจากการสำรวจภาคสนาม</p>
            <div class="st grid grid-cols-2 lg:grid-cols-4 gap-4 mt-10">
                <?php foreach ([[$s['population'], 'ประชากรทั้งหมด (คน)'], [$s['households'], 'หลังคาเรือน'], [$s['reg_households'], 'ครัวเรือนในทะเบียนระบบ'], [$s['pop_non_thai'], 'ไม่ใช่สัญชาติไทย']] as [$v, $l]): ?>
                    <div class="glass rounded-xl p-6"><div class="text-4xl sm:text-6xl font-semibold num" data-count="<?= $v ?>">0</div><div class="text-slate-300 mt-2"><?= $l ?></div></div>
                <?php endforeach ?>
            </div>
            <div class="st mt-8 space-y-4">
                <?php $maxP = max(array_column($s['villages'], 'total_population')); foreach ($s['villages'] as $v): ?>
                    <div class="grid grid-cols-[minmax(120px,240px)_minmax(0,1fr)_80px] items-center gap-4">
                        <span class="text-sm sm:text-base"><?= esc($v['village_name_th']) ?></span>
                        <div class="h-4 rounded-full bg-white/10 overflow-hidden"><div class="grow h-full rounded-full bg-sbpac-400" style="width:0" data-w="<?= $v['total_population'] / $maxP * 100 ?>%"></div></div>
                        <span class="text-right num font-semibold"><?= nf($v['total_population']) ?></span>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 3 traffic light -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">02 · ดัชนีความเปราะบาง</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">ทุก 100 คน มี <span class="text-red-400"><?= round($t['red'] / $n * 100) ?></span> คนอยู่ในภาวะวิกฤต</h2>
            <div class="st grid md:grid-cols-3 gap-4 mt-10">
                <?php foreach ([['red', 'วิกฤต / เร่งด่วนพิเศษ', '#dc3c3d'], ['yellow', 'เฝ้าระวัง / เร่งส่งเสริม', '#fbb315'], ['green', 'ปกติ / พึ่งพาตนเองได้', '#0aac23']] as [$k, $l, $c]): ?>
                    <div class="big-box rounded-xl p-6 border min-w-0" style="background:<?= $c ?>14;border-color:<?= $c ?>55">
                        <div class="flex items-center gap-2 text-slate-200"><span class="w-3 h-3 rounded-full <?= $k === 'red' ? '' : '' ?>" style="background:<?= $c ?>"></span><?= $l ?></div>
                        <div class="big num mt-3" style="color:<?= $c ?>" data-count="<?= $t[$k] ?>">0</div>
                        <div class="text-slate-300 mt-1"><?= $pct($t[$k], 2) ?>% ของประชากรในทะเบียน</div>
                    </div>
                <?php endforeach ?>
            </div>
            <div class="st mt-8 grid sm:grid-cols-3 gap-4">
                <?php foreach ($s['tier_by_village'] as $moo => $tb): $tot = max(1, array_sum($tb)); ?>
                    <div>
                        <div class="text-sm text-slate-300 mb-2">หมู่ที่ <?= $moo ?> · วิกฤต <?= $tb['red'] ?> คน</div>
                        <div class="flex h-3 rounded-full overflow-hidden gap-0.5">
                            <span class="grow" style="width:0;background:#dc3c3d" data-w="<?= $tb['red'] / $tot * 100 ?>%"></span>
                            <span class="grow" style="width:0;background:#fbb315" data-w="<?= $tb['yellow'] / $tot * 100 ?>%"></span>
                            <span class="grow" style="width:0;background:#0aac23" data-w="<?= $tb['green'] / $tot * 100 ?>%"></span>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 4 who first -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">03 · ใครต้องได้รับความช่วยเหลือก่อน</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">พื้นที่วิกฤตที่สุด: <span class="gold-text"><?= esc($worstSub['name'] ?? '-') ?></span></h2>
            <p class="st text-slate-300 mt-3 text-lg">วิกฤต <?= $worstSub['red'] ?? 0 ?> จาก <?= $worstSub['n'] ?? 0 ?> คน (<?= $worstSub ? nf($worstSub['red'] / max(1, $worstSub['n']) * 100, 1) : 0 ?>%) · หมู่ที่ <?= $worstSub['moo'] ?? '' ?></p>
            <div class="st grid sm:grid-cols-2 lg:grid-cols-3 gap-3 mt-8">
                <?php foreach (array_slice($s['top_red'], 0, 6) as $r): ?>
                    <div class="glass rounded-lg p-4 flex items-center gap-4">
                        <span class="grid place-items-center w-14 h-14 rounded-lg text-xl font-semibold num shrink-0" style="background:linear-gradient(135deg,#7f1d1d,#dc3c3d)"><?= $r['score'] ?></span>
                        <div class="min-w-0">
                            <div class="font-medium truncate"><?= esc($r['code']) ?> · อายุ <?= $r['age'] ?> ปี</div>
                            <div class="text-xs text-slate-300 truncate">ม.<?= $r['moo'] ?> <?= esc($r['subvillage']) ?></div>
                            <div class="text-xs text-royal-300 truncate mt-0.5"><?= esc(preg_replace('/\s*\(.*$/u', '', $r['need'])) ?></div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
            <p class="st text-xs text-slate-500 mt-4">แสดงเฉพาะรหัสตามหลัก PDPA · รายชื่อเต็มอยู่ในระบบทะเบียน</p>
        </div>
    </section>

    <!-- 5 needs -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">04 · ความต้องการเร่งด่วน × หน่วยงานเจ้าภาพ</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">5 ปัญหาหลัก จับคู่กับผู้รับผิดชอบชัดเจน</h2>
            <div class="st mt-10 space-y-5">
                <?php $maxN = max(array_column($s['needs'], 'total')); foreach ($s['needs'] as $i => $nd): ?>
                    <div>
                        <div class="flex justify-between gap-4 text-base sm:text-lg"><span><span class="text-royal-400 num mr-2"><?= $i + 1 ?></span><?= esc($nd['need']) ?></span><span class="num font-semibold"><?= $nd['total'] ?> คน</span></div>
                        <div class="h-3 rounded-full bg-white/10 overflow-hidden mt-2"><div class="grow h-full rounded-full bg-royal-400" style="width:0" data-w="<?= $nd['total'] / $maxN * 100 ?>%"></div></div>
                        <div class="text-xs text-slate-400 mt-1">เจ้าภาพ: <?= esc($nd['agency']) ?></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 6 occupations -->
    <?php if ($occ['top']): $maxO = max(1, $occ['top'][0]['total']); ?>
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">05 · อาชีพและฐานเศรษฐกิจ</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">ผู้มีอาชีพ <span class="gold-text num" data-count="<?= $occ['working'] ?>">0</span> คน · <?= nf($occ['types']) ?> อาชีพ</h2>
            <p class="st text-slate-300 mt-3 text-lg">คิดเป็น <?= $pct($occ['working'], 1) ?>% ของประชากร (ไม่รวมนักเรียน ผู้สูงอายุ และผู้ไม่ได้ทำงาน) · หนึ่งคนทำได้หลายอาชีพ</p>
            <div class="st grid lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] gap-8 mt-8">
                <div class="space-y-3">
                    <div class="text-sm text-slate-400">อาชีพเด่น 6 อันดับ (คน · รวมอาชีพหลักและรอง)</div>
                    <?php foreach ($occ['top'] as $i => $o): ?>
                        <div>
                            <div class="flex justify-between gap-4 text-base"><span class="truncate"><span class="text-royal-400 num mr-2"><?= $i + 1 ?></span><?= esc($o['name']) ?> <span class="text-xs text-slate-500"><?= esc($o['cat']) ?></span></span><span class="num font-semibold shrink-0"><?= nf($o['total']) ?></span></div>
                            <div class="h-2.5 rounded-full bg-white/10 overflow-hidden mt-1.5"><div class="grow h-full rounded-full" style="width:0;background:#d8b65a" data-w="<?= $o['total'] / $maxO * 100 ?>%"></div></div>
                        </div>
                    <?php endforeach ?>
                </div>
                <div class="space-y-3">
                    <div class="text-sm text-slate-400">ร้อยละผู้มีอาชีพ รายหมู่บ้าน</div>
                    <?php foreach ($occ['by_moo'] as $m => $b): $r = $b['working'] / max(1, $b['pop']) * 100; ?>
                        <div class="glass rounded-xl px-4 py-3">
                            <div class="flex justify-between text-sm"><span>หมู่ที่ <?= $m ?></span><span class="num"><?= nf($b['working']) ?> / <?= nf($b['pop']) ?> คน</span></div>
                            <div class="flex items-center gap-3 mt-2"><div class="flex-1 h-2.5 rounded-full bg-white/10 overflow-hidden"><div class="grow h-full rounded-full bg-sbpac-400" style="width:0" data-w="<?= $r ?>%"></div></div><span class="num font-semibold w-14 text-right"><?= nf($r, 1) ?>%</span></div>
                        </div>
                    <?php endforeach ?>
                    <?php if ($occ['cats']): ?>
                        <div class="text-xs text-slate-400 leading-relaxed">ประเภทอาชีพหลัก: <?= implode(' · ', array_map(static fn ($k, $v) => esc($k) . ' <b class="text-slate-200 num">' . nf($v) . '</b>', array_keys($occ['cats']), $occ['cats'])) ?></div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif ?>

    <!-- 7 follow-up / assistance -->
    <?php $ar = $assist['red']; $arT = max(1, $ar['total']); ?>
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">06 · การช่วยเหลือและติดตามผล</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">กลุ่มวิกฤตได้รับการดูแลแล้ว <span class="gold-text"><span data-count="<?= round(($ar['planned'] + $ar['progress'] + $ar['done']) / $arT * 100, 1) ?>" data-dec="1">0</span>%</span></h2>
            <p class="st text-slate-300 mt-3 text-lg">จากกลุ่มวิกฤต <?= nf($ar['total']) ?> คน · บันทึกการช่วยเหลือรวม <?= nf($assist['actions']) ?> ครั้ง ครอบคลุม <?= nf($assist['touched']) ?> คน</p>
            <div class="st grid grid-cols-2 lg:grid-cols-4 gap-4 mt-8">
                <?php foreach ([['done', 'ช่วยเหลือแล้ว', '#0aac23'], ['progress', 'กำลังดำเนินการ', '#38bdf8'], ['planned', 'วางแผนแล้ว', '#fbb315'], ['none', 'ยังไม่ได้รับการช่วยเหลือ', '#dc3c3d']] as [$k, $l, $c]): ?>
                    <div class="rounded-xl p-5 border" style="background:<?= $c ?>14;border-color:<?= $c ?>55">
                        <div class="flex items-center gap-2 text-slate-200 text-sm"><span class="w-2.5 h-2.5 rounded-full" style="background:<?= $c ?>"></span><?= $l ?></div>
                        <div class="text-4xl sm:text-5xl font-semibold num mt-2" style="color:<?= $c ?>" data-count="<?= $ar[$k] ?>">0</div>
                        <div class="text-slate-400 text-sm mt-1"><?= nf($ar[$k] / $arT * 100, 1) ?>%</div>
                    </div>
                <?php endforeach ?>
            </div>
            <div class="st flex h-3 rounded-full overflow-hidden gap-0.5 mt-6">
                <?php foreach ([['done', '#0aac23'], ['progress', '#38bdf8'], ['planned', '#fbb315'], ['none', '#dc3c3d']] as [$k, $c]): ?><span class="grow" style="width:0;background:<?= $c ?>" data-w="<?= $ar[$k] / $arT * 100 ?>%"></span><?php endforeach ?>
            </div>
            <?php if (! empty($trans['n'])): ?>
            <div class="st grid md:grid-cols-3 gap-4 mt-8">
                <div class="glass rounded-xl p-5"><div class="text-sm text-slate-400">เทียบรอบสำรวจ <?= esc($trans['from']) ?> → <?= esc($trans['to']) ?></div><div class="text-lg mt-1"><?= nf($trans['n']) ?> คนที่มีข้อมูลทั้ง 2 รอบ</div></div>
                <div class="glass rounded-xl p-5"><div class="text-sm text-slate-400">ระดับดีขึ้น</div><div class="text-3xl font-semibold num mt-1" style="color:#0aac23">▲ <?= nf($trans['improved']) ?> <span class="text-base text-slate-400">คน</span></div></div>
                <div class="glass rounded-xl p-5"><div class="text-sm text-slate-400">ระดับแย่ลง</div><div class="text-3xl font-semibold num mt-1" style="color:#dc3c3d">▼ <?= nf($trans['worsened']) ?> <span class="text-base text-slate-400">คน</span></div></div>
            </div>
            <?php if ($impact['assisted']['n'] && $impact['not']['n']): ?>
                <p class="st text-slate-300 mt-5">ผลของการช่วยเหลือ: กลุ่มวิกฤตที่ได้รับความช่วยเหลือพ้นภาวะวิกฤต <b class="gold-text num"><?= nf($impact['assisted']['rate'], 1) ?>%</b> เทียบกับ <b class="num"><?= nf($impact['not']['rate'], 1) ?>%</b> ในกลุ่มที่ยังไม่ได้รับ</p>
            <?php endif ?>
            <?php else: ?>
                <p class="st text-sm text-slate-500 mt-6">การเปรียบเทียบระหว่างรอบสำรวจจะแสดงเมื่อมีข้อมูลการสำรวจซ้ำอย่างน้อย 2 รอบ</p>
            <?php endif ?>
        </div>
    </section>

    <!-- 8 budget -->
    <section class="slide">
        <div class="w-full max-w-6xl grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] gap-10 items-center">
            <div>
                <div class="st eyebrow">07 · งบประมาณบูรณาการ</div>
                <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">เบิกจ่ายแล้ว</h2>
                <div class="st big num gold-text mt-2"><span data-count="<?= $s['budget']['rate'] ?>" data-dec="1">0</span>%</div>
                <p class="st text-lg text-slate-300 mt-3"><?= mthb($s['budget']['disbursed']) ?> จาก <?= mthb($s['budget']['allocated']) ?> ล้านบาท · <?= count($s['projects']) ?> โครงการ</p>
            </div>
            <div class="st space-y-4">
                <?php foreach ($s['projects'] as $p): $rate = $p['budget_disbursed_thb'] / max(1, $p['budget_allocated_thb']) * 100; ?>
                    <div>
                        <div class="flex justify-between gap-3 text-sm"><span class="truncate"><b class="text-royal-300"><?= esc($p['project_code']) ?></b> <?= esc($p['project_name']) ?></span><span class="num shrink-0"><?= $p['progress_percent'] ?>%</span></div>
                        <div class="h-2.5 rounded-full bg-white/10 overflow-hidden mt-1.5"><div class="grow h-full rounded-full" style="width:0;background:<?= $p['progress_percent'] < 70 ? '#dc3c3d' : ($p['progress_percent'] < 85 ? '#fbb315' : '#10b981') ?>" data-w="<?= $p['progress_percent'] ?>%"></div></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 7 KPI -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">08 · ตัวชี้วัดยุทธศาสตร์</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">ความก้าวหน้าสู่เป้าหมาย ศอ.บต.</h2>
            <div class="st mt-10 grid sm:grid-cols-3 kpi-grid gap-4" style="--n:<?= max(1, count($s['kpis'])) ?>">
                <?php foreach ($s['kpis'] as $k): $r = 44; $c = 2 * M_PI * $r; $v = (float) $k['current_sample_value']; ?>
                    <div class="glass rounded-xl p-5 text-center">
                        <svg viewBox="0 0 110 110" class="w-28 h-28 mx-auto -rotate-90">
                            <circle cx="55" cy="55" r="<?= $r ?>" fill="none" stroke="rgba(255,255,255,.1)" stroke-width="10"/>
                            <circle cx="55" cy="55" r="<?= $r ?>" fill="none" stroke="#d4af37" stroke-width="10" stroke-linecap="round" stroke-dasharray="0 <?= $c ?>" data-dash="<?= $c * $v / 100 ?> <?= $c ?>" style="transition:stroke-dasharray 1.6s cubic-bezier(.2,.7,.2,1) .4s"/>
                            <circle cx="55" cy="55" r="<?= $r ?>" fill="none" stroke="#fff" stroke-width="10" stroke-dasharray="2 <?= $c ?>" stroke-dashoffset="<?= -$c * $k['target_value'] / 100 ?>"/>
                        </svg>
                        <div class="text-2xl font-semibold num -mt-1"><?= nf($v, 1) ?>%</div>
                        <div class="text-xs text-slate-400">เป้า <?= nf($k['target_value'], 0) ?>%</div>
                        <div class="text-xs text-royal-300 mt-2"><?= esc($k['kpi_code']) ?></div>
                        <div class="text-sm mt-1 leading-snug"><?= esc($k['kpi_dimension']) ?></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 8 recommendations -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">09 · ข้อเสนอเพื่อการตัดสินใจ</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">4 การสั่งการเร่งด่วน</h2>
            <div class="st grid md:grid-cols-2 gap-4 mt-10">
                <?php foreach ($recs as $i => [$h, $d, $who]): ?>
                    <div class="glass rounded-xl p-6 flex gap-5">
                        <span class="text-5xl font-semibold gold-text num leading-none"><?= $i + 1 ?></span>
                        <div><div class="text-xl font-semibold"><?= $h ?></div><p class="text-slate-300 mt-1 font-body"><?= $d ?></p><div class="text-xs text-royal-300 mt-2">เจ้าภาพ: <?= $who ?></div></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>

    <!-- 11 system -->
    <section class="slide">
        <div class="w-full max-w-6xl">
            <div class="st eyebrow">10 · ระบบพร้อมใช้งาน</div>
            <h2 class="st text-3xl sm:text-5xl font-semibold mt-3">ข้อมูลเดียวกัน ใช้ได้ทุกระดับ</h2>
            <div class="st grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
                <?php foreach ([
                    ['สำรวจภาคสนามแบบออฟไลน์', 'กรอกได้แม้ไม่มีสัญญาณ ระบบตรวจความถูกต้องก่อนบันทึก แล้วซิงก์เมื่อกลับมาออนไลน์ พร้อมรายงานผลรายรายการ'],
                    ['ติดตั้งเป็นแอปบนมือถือ', 'เปิดจากไอคอนบนหน้าจอ ใช้ได้ทั้ง Android, iPhone และคอมพิวเตอร์'],
                    ['ข้อมูลรายบุคคล–ครัวเรือน–หมู่บ้าน', 'ทะเบียน ' . nf($s['sample']) . ' คน เชื่อมโยงอาชีพ การศึกษา พลังงาน และการเข้าร่วมโครงการ'],
                    ['รายงานพร้อมใช้', 'รายงานอาชีพรายหมู่บ้าน A4 / PDF และ Excel · รายงานผู้บริหารชุดนี้อัปเดตอัตโนมัติ'],
                    ['ปรับการแสดงผลตามบทบาท', 'ผู้บริหาร นักวิเคราะห์ เจ้าหน้าที่ภาคสนาม เห็นข้อมูลที่ต้องใช้ ดูตัวอย่างก่อนบันทึกได้'],
                    ['ตรวจสอบย้อนหลังได้', 'บันทึกประวัติการแก้ไข ใครแก้อะไร เมื่อไร คืนค่าเดิมได้ และคุ้มครองข้อมูลตาม PDPA'],
                ] as $i => [$h, $d]): ?>
                    <div class="glass rounded-xl p-5"><div class="text-royal-300 text-xs num">0<?= $i + 1 ?></div><div class="text-lg font-semibold mt-1"><?= $h ?></div><p class="text-slate-300 text-sm mt-1.5 font-body leading-relaxed"><?= esc($d) ?></p></div>
                <?php endforeach ?>
            </div>
            <div class="st mt-10 text-center"><a href="<?= site_url('/') ?>" class="btn-gold !px-8 !py-3 text-base">เปิดแดชบอร์ดสถานการณ์</a></div>
        </div>
    </section>
</main>

<!-- nav -->
<footer class="fixed bottom-0 inset-x-0 z-20 px-5 sm:px-8 pb-5 pb-safe">
    <div class="h-1 rounded-full bg-white/10 overflow-hidden"><div id="bar" class="h-full bg-royal-400 transition-all duration-700" style="width:0"></div></div>
    <div class="mt-3 flex items-center gap-3">
        <button id="prev" class="glass rounded-xl w-11 h-11 grid place-items-center" aria-label="ก่อนหน้า">‹</button>
        <div id="dots" class="flex-1 flex justify-center gap-2"></div>
        <button id="next" class="glass rounded-xl w-11 h-11 grid place-items-center" aria-label="ถัดไป">›</button>
    </div>
</footer>

<script>window.APP = { base: <?= json_encode(rtrim(base_url(), "/") . "/") ?> };</script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<script>
(() => {
    const slides = [...document.querySelectorAll('.slide')];
    const dots = document.getElementById('dots');
    let i = 0, timer = null;
    slides.forEach((_, k) => {
        const d = document.createElement('button');
        d.className = 'h-2 rounded-full transition-all bg-white/25';
        d.setAttribute('aria-label', 'สไลด์ ' + (k + 1));
        d.onclick = () => go(k);
        dots.appendChild(d);
    });
    function animate(sl) {
        sl.querySelectorAll('[data-count]').forEach((el) => App.countUp(el));
        sl.querySelectorAll('[data-w]').forEach((el) => { el.style.width = '0'; requestAnimationFrame(() => setTimeout(() => (el.style.width = el.dataset.w), 30)); });
        sl.querySelectorAll('[data-dash]').forEach((el) => { el.style.strokeDasharray = '0 999'; setTimeout(() => (el.style.strokeDasharray = el.dataset.dash), 60); });
    }
    function go(k) {
        i = (k + slides.length) % slides.length;
        slides.forEach((s, j) => s.classList.toggle('on', j === i));
        [...dots.children].forEach((d, j) => { d.style.width = j === i ? '28px' : '8px'; d.style.background = j === i ? '#d4af37' : ''; });
        document.getElementById('bar').style.width = ((i + 1) / slides.length * 100) + '%';
        animate(slides[i]);
    }
    document.getElementById('next').onclick = () => go(i + 1);
    document.getElementById('prev').onclick = () => go(i - 1);
    document.addEventListener('keydown', (e) => {
        if (['ArrowRight', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); go(i + 1); }
        if (['ArrowLeft', 'PageUp'].includes(e.key)) go(i - 1);
        if (e.key === 'Home') go(0);
    });
    let x0 = null;
    document.addEventListener('touchstart', (e) => (x0 = e.touches[0].clientX), { passive: true });
    document.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1));
        x0 = null;
    });
    const auto = document.getElementById('auto');
    auto.onclick = () => {
        if (timer) { clearInterval(timer); timer = null; auto.textContent = '▶ เล่นอัตโนมัติ'; }
        else { timer = setInterval(() => go(i + 1), 9000); auto.textContent = '❚❚ หยุด'; }
    };
    go(0);
})();
</script>
</body>
</html>

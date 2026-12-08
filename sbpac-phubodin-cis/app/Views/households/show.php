<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$n       = count($members);
$income  = array_sum(array_column($members, 'monthly_income_thb'));
$pcYear  = $income * 12 / max(1, $n);
$maxS    = $members ? max(array_column($members, 'vuln_score')) : 0;
$kids    = count(array_filter($members, static fn ($m) => $m['age'] < 15));
$work    = count(array_filter($members, static fn ($m) => $m['age'] >= 15 && $m['age'] < 60));
$elders  = count(array_filter($members, static fn ($m) => $m['age'] >= 60));
$canEdit = can('super_admin', 'registrar_analyst', 'field_officer');
$tierCol = ['red' => '#dc3c3d', 'yellow' => '#e0a100', 'green' => '#0aac23'];
$evLabel = ['birth' => ['เกิด', '#0aac23'], 'death' => ['เสียชีวิต', '#64748b'], 'move_in' => ['ย้ายเข้า', '#257de0'], 'move_out' => ['ย้ายออก', '#f47230']];
$photoJs = array_map(static fn ($p) => ['id' => (int) $p['id'], 'src' => base_url($p['image_path']), 'cap' => $p['caption'] ?? '', 'by' => $p['full_name'] ?? '', 'at' => substr($p['created_at'], 0, 10)], $photos);
?>
<div x-data="{ i: 0, photos: <?= esc(json_encode($photoJs, JSON_UNESCAPED_UNICODE), 'attr') ?>, up: false, edit: false, previews: [] }">
    <a href="<?= site_url('households') ?>" class="text-sm muted hover:text-sbpac-600 inline-flex items-center gap-1 mb-3">‹ ครัวเรือนทั้งหมด</a>

    <section class="grid lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] gap-4">
        <!-- photo -->
        <div class="card overflow-hidden">
            <div class="relative aspect-[16/10] bg-slate-900">
                <template x-if="photos.length">
                    <img :src="photos[i].src" alt="รูปบ้าน" class="w-full h-full object-cover">
                </template>
                <template x-if="!photos.length">
                    <div class="w-full h-full grid place-items-center text-center" style="background:var(--surface-2)">
                        <div><?= view('partials/house_art') ?><div class="text-sm text-slate-600 mt-1">ยังไม่มีรูปบ้าน<?= $canEdit ? ' — กด “เพิ่มรูปบ้าน”' : '' ?></div></div>
                    </div>
                </template>
                <div class="absolute top-3 left-3 flex gap-2">
                    <span class="badge bg-slate-950/70 text-white backdrop-blur"><?= esc($h['house_code']) ?></span>
                    <span class="badge text-white" style="background:<?= $h['house_condition'] === 'มั่นคงแข็งแรง' ? '#0aac23' : ($h['house_condition'] === 'ชำรุดบางส่วน' ? '#e0a100' : '#dc3c3d') ?>"><?= esc($h['house_condition']) ?></span>
                </div>
                <template x-if="photos.length > 1">
                    <div>
                        <button @click="i = (i - 1 + photos.length) % photos.length" class="absolute left-3 top-1/2 -translate-y-1/2 grid place-items-center w-10 h-10 rounded-full bg-slate-950/60 text-white text-xl">‹</button>
                        <button @click="i = (i + 1) % photos.length" class="absolute right-3 top-1/2 -translate-y-1/2 grid place-items-center w-10 h-10 rounded-full bg-slate-950/60 text-white text-xl">›</button>
                    </div>
                </template>
                <template x-if="photos.length">
                    <div class="absolute bottom-0 inset-x-0 p-3 bg-gradient-to-t from-slate-950/85 to-transparent text-white text-xs flex items-end justify-between gap-3">
                        <span x-text="(photos[i].cap || 'รูปบ้าน') + ' · ' + photos[i].at + (photos[i].by ? ' · ' + photos[i].by : '')"></span>
                        <span class="num shrink-0" x-text="(i + 1) + '/' + photos.length"></span>
                    </div>
                </template>
            </div>
            <div class="p-3 flex gap-2 overflow-x-auto no-scrollbar">
                <template x-for="(p, k) in photos" :key="p.id">
                    <button @click="i = k" class="shrink-0 w-16 h-12 rounded-lg overflow-hidden ring-2 transition" :class="i === k ? 'ring-royal-500' : 'ring-transparent opacity-70'"><img :src="p.src" class="w-full h-full object-cover" alt=""></button>
                </template>
                <?php if ($canEdit): ?>
                    <button @click="up = true" class="shrink-0 h-12 px-4 rounded-lg border-2 border-dashed hairline text-sm flex items-center gap-1.5 hover:border-royal-500"><?= icon('plus', 'w-4 h-4') ?>เพิ่มรูปบ้าน</button>
                <?php endif ?>
                <?php if ($canEdit && $photos): ?>
                    <form method="post" :action="'<?= site_url('households/photo-delete') ?>/' + (photos[i] ? photos[i].id : 0)" onsubmit="return confirm('ลบรูปนี้?')" class="ml-auto shrink-0">
                        <?= csrf_field() ?><button class="h-12 px-3 rounded-lg text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10">ลบรูปนี้</button>
                    </form>
                <?php endif ?>
            </div>
        </div>

        <!-- summary -->
        <div class="hero p-6 delay-1">
            <div class="blob w-72 h-72 -top-24 -right-20 bg-royal-500/30"></div>
            <div class="relative z-10">
                <div class="text-sm text-royal-300"><?= ($h['building_type'] ?? 'บ้าน') === 'บ้านที่ไม่มีบ้านเลขที่' || trim((string) $h['house_no']) === '' ? 'ไม่มีบ้านเลขที่' : 'บ้านเลขที่ ' . esc(house_no($h['house_no'])) ?><?= ! in_array($h['building_type'] ?? 'บ้าน', ['บ้าน', 'บ้านที่ไม่มีบ้านเลขที่'], true) ? ' · ' . esc($h['building_type']) : '' ?> · <?= esc($h['subvillage_name_th']) ?> · <?= esc($h['village_name_th']) ?></div>
                <?php if ($canEdit): ?>
                    <form method="post" action="<?= site_url('households/' . $h['id'] . '/update') ?>" class="mt-2 inline-flex items-center gap-2 text-xs"<?= hide_attr('households.d_btype', 'หน้ารายบ้าน › เปลี่ยนประเภทบ้าน') ?>>
                        <?= csrf_field() ?>
                        <span class="text-slate-300">ประเภทบ้าน</span>
                        <select name="building_type" onchange="this.form.submit()" class="rounded-md bg-white/10 border border-white/25 px-2 py-1 text-white [&>option]:text-slate-900">
                            <?php foreach (\App\Libraries\FormOptions::BUILDING_TYPES as $bt): ?><option <?= ($h['building_type'] ?? 'บ้าน') === $bt ? 'selected' : '' ?>><?= esc($bt) ?></option><?php endforeach ?>
                        </select>
                    </form>
                <?php endif ?>
                <h2 class="text-2xl font-semibold mt-1 leading-snug">ครอบครัว<?= esc(($members[0]['prefix'] ?? '') . ($members[0]['first_name'] ?? '') . ' ' . ($members[0]['last_name'] ?? '')) ?></h2>
                <div class="mt-5 flex items-end gap-6">
                    <div><div class="text-6xl font-semibold num leading-none gold-text"><?= $n ?></div><div class="text-sm text-slate-300 mt-1">สมาชิกในครอบครัว (คน)</div></div>
                    <div class="flex-1 grid grid-cols-3 gap-2 text-center"<?= hide_attr('households.d_ages', 'หน้ารายบ้าน › จำนวนเด็ก/วัยแรงงาน/ผู้สูงอายุ') ?>>
                        <?php foreach ([[$kids, 'เด็ก <15'], [$work, 'วัยแรงงาน'], [$elders, 'ผู้สูงอายุ']] as [$v, $l]): ?>
                            <div class="glass rounded-xl py-2"><div class="text-xl font-semibold num"><?= $v ?></div><div class="text-[11px] text-slate-300"><?= $l ?></div></div>
                        <?php endforeach ?>
                    </div>
                </div>
                <!-- composition bar -->
                <div<?= hide_attr('households.d_agebar', 'หน้ารายบ้าน › แถบโครงสร้างอายุ') ?> class="mt-4 flex h-2.5 rounded-full overflow-hidden gap-[2px]" role="img" aria-label="โครงสร้างอายุสมาชิก">
                    <?php foreach ([[$kids, '#60a5fa'], [$work, '#34d399'], [$elders, '#c4b5fd']] as [$v, $c]): if ($v): ?><div style="width:<?= $v / max(1, $n) * 100 ?>%;background:<?= $c ?>"></div><?php endif; endforeach ?>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3 text-sm"<?= hide_attr('households.d_money', 'หน้ารายบ้าน › กล่องรายได้ คะแนน และพิกัด (ทั้งชุด)') ?>>
                    <div class="glass rounded-xl p-3"<?= hide_attr('households.d_hhincome', 'หน้ารายบ้าน › รายได้รวมครัวเรือน') ?>><div class="text-[11px] text-slate-300">รายได้รวมครัวเรือน</div><div class="font-semibold num"><?= nf($income) ?> ฿/เดือน</div></div>
                    <div class="glass rounded-xl p-3"<?= hide_attr('households.d_pcincome', 'หน้ารายบ้าน › รายได้เฉลี่ยต่อคนต่อปี') ?>><div class="text-[11px] text-slate-300">รายได้เฉลี่ยต่อคนต่อปี (เกณฑ์ จปฐ. 38,000)</div><div class="font-semibold num <?= $pcYear < 38000 ? 'text-red-300' : 'text-emerald-300' ?>"><?= nf($pcYear) ?> ฿ <?= $pcYear < 38000 ? '· ต่ำกว่าเกณฑ์' : '· ผ่าน' ?></div></div>
                    <div class="glass rounded-xl p-3"<?= hide_attr('households.d_score', 'หน้ารายบ้าน › คะแนนเปราะบางสูงสุดในบ้าน') ?>><div class="text-[11px] text-slate-300">คะแนนเปราะบางสูงสุดในบ้าน</div><div class="font-semibold num"><?= $maxS ?> / 100</div></div>
                    <div class="glass rounded-xl p-3"<?= hide_attr('households.d_coords', 'หน้ารายบ้าน › พิกัดบ้าน') ?>><div class="text-[11px] text-slate-300">พิกัดบ้าน</div><a href="<?= site_url('gis-map') ?>?focus=<?= $h['id'] ?>" class="font-semibold text-royal-300 hover:underline">ดูบนแผนที่ →</a></div>
                </div>
            </div>
        </div>
    </section>

    <!-- members -->
    <section class="card mt-4 overflow-hidden reveal"<?= hide_attr('households.d_members', 'หน้ารายบ้าน › ตารางสมาชิกในครอบครัว') ?>>
        <div class="card-pad pb-3 flex items-center justify-between gap-3">
            <div><h3 class="card-title">สมาชิกในครอบครัว <?= $n ?> คน</h3><p class="card-sub">เรียงตามความสัมพันธ์กับหัวหน้าครัวเรือน · คลิกเพื่อเปิดโปรไฟล์ 360°</p></div>
        </div>
        <div class="overflow-x-auto">
            <table class="table" data-tbl="hh-members">
                <thead><tr><th>รหัส</th><th>ชื่อ-สกุล</th><th<?= col_attr('households.m_rel', 'ตารางสมาชิก › ความสัมพันธ์') ?>>ความสัมพันธ์</th><th class="text-right"<?= col_attr('households.m_age', 'ตารางสมาชิก › อายุ') ?>>อายุ</th><th<?= col_attr('households.m_legal', 'ตารางสมาชิก › สถานะทางทะเบียน') ?>>สถานะทางทะเบียน</th><th<?= col_attr('households.m_occ', 'ตารางสมาชิก › อาชีพ') ?>>อาชีพ</th><th class="text-right"<?= col_attr('households.m_income', 'ตารางสมาชิก › รายได้/เดือน') ?>>รายได้/เดือน</th><th class="text-right"<?= col_attr('households.m_score', 'ตารางสมาชิก › คะแนน') ?>>คะแนน</th><th<?= col_attr('households.m_assist', 'ตารางสมาชิก › การช่วยเหลือ') ?>>การช่วยเหลือ</th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr onclick="location.href='<?= site_url('residents') ?>?q=<?= esc($m['sample_code']) ?>'" class="stripe-<?= $m['tier_key'] ?>">
                        <td class="num whitespace-nowrap"><?= esc($m['sample_code']) ?><?= $m['is_sample'] ? ' <span class="badge bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300" title="กลุ่มตัวอย่างสำรวจเชิงลึก">n</span>' : '' ?></td>
                        <td class="font-medium whitespace-nowrap"><?= esc($m['prefix'] . $m['first_name'] . ' ' . $m['last_name']) ?></td>
                        <td class="whitespace-nowrap"><?= esc($m['relation_to_head']) ?></td>
                        <td class="text-right num"><?= $m['age'] ?></td>
                        <td class="whitespace-nowrap text-xs"><?= esc(\App\Libraries\FormOptions::registryStatus($m['legal_card_type'] ?? '') ?: $m['nationality']) ?> · <span class="num"><?= esc($m['cid']) ?></span></td>
                        <?php $mo = \App\Libraries\Occupations::of((int) $m['id']); ?>
                        <td class="text-xs"><?php if ($mo): ?><div class="font-medium"><?= esc($mo[0]['n']) ?></div><div class="muted text-[11px]"><?= esc(count($mo) > 1 ? '+ ' . implode(', ', array_map(static fn ($o) => $o['n'], array_slice($mo, 1))) : $mo[0]['c']) ?></div><?php else: ?><?= esc($m['occupation']) ?><?php endif ?></td>
                        <td class="text-right num"><?= nf($m['monthly_income_thb']) ?></td>
                        <td class="text-right"><span class="font-semibold num" style="color:<?= $tierCol[$m['tier_key']] ?>"><?= $m['vuln_score'] ?></span></td>
                        <td class="text-xs whitespace-nowrap"><?= ['none' => '—', 'planned' => 'วางแผนแล้ว', 'progress' => 'กำลังดำเนินการ', 'done' => '✓ ช่วยเหลือแล้ว'][$m['assist']] ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- education -->
    <?php
    $ed      = \App\Libraries\Education::family($members);
    $stBadge = ['กำลังเรียน' => ['badge-green', 'var(--s3)'], 'ออกกลางคัน' => ['badge-pending', 'var(--s2)'], 'ไม่เคยเข้าเรียน' => ['badge-red', 'var(--s8)'], 'ยังไม่ถึงวัยเรียน' => ['badge-approved', 'var(--s1)'], 'จบการศึกษา/ไม่ได้เรียนต่อ' => ['', '#94a3b8']];
    $oosList = array_filter($members, static fn ($m) => $m['age'] >= 6 && $m['age'] <= 17 && in_array($m['school_status'], \App\Libraries\Education::OUT, true));
    $litCol  = ['อ่านเขียนได้' => '#0aac23', 'อ่านเขียนได้บ้าง' => '#e0a100', 'อ่านเขียนไม่ได้' => '#f47230'];
    ?>
    <section class="card mt-4 overflow-hidden reveal" style="--k:#257de0"<?= hide_attr('households.d_edu', 'หน้ารายบ้าน › การศึกษาของครอบครัว') ?>>
        <div class="band-head card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="tint-ico !w-11 !h-11"><?= icon('cap', 'w-5 h-5') ?></span>
                    <div><div class="chart-tag">ข้อมูลรายครอบครัว</div><h3 class="card-title">การศึกษาของครอบครัว</h3><p class="card-sub">สถานะการเรียน สถานศึกษา การเดินทาง และการอ่านเขียนภาษาไทยของสมาชิกแต่ละคน</p></div>
                </div>
                <a<?= hide_attr('households.e_link', 'การศึกษาของครอบครัว › ปุ่มภาพรวมการศึกษาในพื้นที่') ?> href="<?= site_url('education') ?>" class="btn-ghost !py-1.5 !px-3 text-xs">ภาพรวมการศึกษาในพื้นที่ <?= icon('arrow-right', 'w-3.5 h-3.5') ?></a>
            </div>
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-5 gap-3">
                <?php foreach ([
                    ['การศึกษาสูงสุดในบ้าน', $ed['highest'], '#6a4ce2', 'cap'],
                    ['เด็กวัยเรียน (6–17 ปี)', $ed['kids'] . ' คน', '#257de0', 'users'],
                    ['กำลังเรียน', $ed['in'] . ' คน', '#00b894', 'book'],
                    ['อยู่นอกระบบ', $ed['out'] . ' คน', $ed['out'] ? '#dc3c3d' : '#94a3b8', 'alert'],
                    ['ผู้ใหญ่อ่านเขียนไทยได้', $ed['lit'] . ' / ' . $ed['adults'] . ' คน', $ed['adults'] && ! $ed['lit'] ? '#f2a600' : '#0aac23', 'id'],
                ] as [$l, $v, $c, $ic]): ?>
                    <div class="tint-card !p-3" style="--k:<?= $c ?>">
                        <div class="flex items-center gap-2.5"><span class="tint-ico !w-8 !h-8"><?= icon($ic, 'w-4 h-4') ?></span><div class="min-w-0"><div class="text-[11px] muted leading-tight"><?= $l ?></div><div class="font-semibold text-[15px] leading-snug truncate" title="<?= esc($v, 'attr') ?>"><?= esc($v) ?></div></div></div>
                    </div>
                <?php endforeach ?>
            </div>
            <?php foreach ($oosList as $m): [$act, $ag] = \App\Libraries\Education::ACTIONS[$m['dropout_reason']] ?? ['สำรวจสาเหตุเพิ่มเติม และประสานโรงเรียนใกล้บ้าน', 'โรงเรียน']; ?>
                <div class="mt-3 flex items-start gap-3 rounded-lg border border-red-500/25 bg-red-500/5 px-3 py-2.5 text-sm">
                    <span class="grid place-items-center w-7 h-7 rounded-md bg-red-600 text-white shrink-0"><?= icon('alert', 'w-4 h-4') ?></span>
                    <div><b><?= esc($m['first_name']) ?></b> (<?= $m['age'] ?> ปี) <?= esc($m['school_status']) ?><?= $m['dropout_reason'] ? ' เพราะ' . esc($m['dropout_reason']) : '' ?>
                        <div class="text-xs muted mt-0.5">แนวทางที่แนะนำ: <?= esc($act) ?> → <b class="font-medium"><?= esc($ag) ?></b></div></div>
                </div>
            <?php endforeach ?>
            <?php if ($ed['adults'] && ! $ed['lit']): ?>
                <div class="mt-3 flex items-start gap-3 rounded-lg border border-amber-500/30 bg-amber-500/5 px-3 py-2.5 text-xs">
                    <span class="grid place-items-center w-7 h-7 rounded-lg bg-amber-500 text-white shrink-0"><?= icon('info', 'w-4 h-4') ?></span>
                    <div>ไม่มีผู้ใหญ่ในบ้านที่อ่านเขียนภาษาไทยได้คล่อง — ควรสื่อสารสองภาษา/ใช้ล่าม และชวนเข้าชั้นเรียนผู้ใหญ่ กศน.</div>
                </div>
            <?php endif ?>
        </div>
        <div class="overflow-x-auto">
            <table class="table" data-tbl="hh-edu">
                <thead><tr><th>สมาชิก</th><th<?= col_attr('households.e_status', 'ตารางการศึกษา › สถานะการเรียน') ?>>สถานะการเรียน</th><th<?= col_attr('households.e_school', 'ตารางการศึกษา › ชั้น / สถานศึกษา') ?>>ชั้น / สถานศึกษา</th><th<?= col_attr('households.e_travel', 'ตารางการศึกษา › การเดินทาง') ?>>การเดินทาง</th><th<?= col_attr('households.e_support', 'ตารางการศึกษา › การสนับสนุน') ?>>การสนับสนุน</th><th<?= col_attr('households.e_level', 'ตารางการศึกษา › ระดับการศึกษา') ?>>ระดับการศึกษา</th><th<?= col_attr('households.e_lit', 'ตารางการศึกษา › อ่านเขียนไทย') ?>>อ่านเขียนไทย</th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): [$bc, $sc] = $stBadge[$m['school_status']] ?? ['', '#94a3b8']; $lg = \App\Libraries\Education::litGroup($m['thai_literacy']); ?>
                    <tr style="box-shadow: inset 4px 0 0 <?= $sc ?>">
                        <td><div class="flex items-center gap-3"><span class="avatar !w-8 !h-8 !text-xs" style="--k:<?= $m['gender'] === 'หญิง' ? '#ee7fac' : '#257de0' ?>"><?= esc(mb_substr($m['first_name'], 0, 1)) ?></span><div><div class="font-medium whitespace-nowrap"><?= esc($m['prefix'] . $m['first_name']) ?></div><div class="text-[11px] muted num"><?= $m['age'] ?> ปี · <?= esc($m['relation_to_head']) ?></div></div></div></td>
                        <td><span class="badge <?= $bc ?>"><span class="dot" style="background:currentColor"></span><?= esc($m['school_status'] ?? '—') ?></span></td>
                        <td class="text-xs"><?= $m['grade_level'] ? '<span class="pill" style="--k:#6a4ce2"><b>' . esc($m['grade_level']) . '</b></span>' : '' ?><?= $m['school_name'] ? '<div class="muted mt-1">' . esc($m['school_name']) . '</div>' : '' ?><?= ! $m['grade_level'] && ! $m['school_name'] ? '<span class="muted">—</span>' : '' ?></td>
                        <td class="text-xs"><?php if ($m['travel_mode']): ?><div class="flex items-start gap-1.5"><span class="muted mt-px"><?= icon($m['travel_mode'] === 'พักหอพัก/โรงเรียนประจำ' ? 'bed' : 'bus', 'w-3.5 h-3.5') ?></span><div><?= esc($m['travel_mode']) ?><?= $m['travel_minutes'] && $m['travel_mode'] !== 'พักหอพัก/โรงเรียนประจำ' ? '<div class="num ' . ($m['travel_minutes'] > 60 ? 'text-amber-600 font-medium' : 'muted') . '">' . (int) $m['travel_minutes'] . ' นาที</div>' : '' ?></div></div><?php else: ?><span class="muted">—</span><?php endif ?></td>
                        <td class="text-xs"><?php if ($m['edu_support']): foreach (explode(',', $m['edu_support']) as $sp): ?><span class="fac mr-1 mb-1"><?= icon('check', 'w-3 h-3') ?><?= esc($sp) ?></span><?php endforeach; else: ?><span class="muted">—</span><?php endif ?></td>
                        <td class="text-xs"><?= esc($m['education_level']) ?></td>
                        <td class="text-xs whitespace-nowrap"><span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background:<?= $litCol[$lg] ?? '#94a3b8' ?>"></span><?= esc($lg) ?></span></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <?= view('energy/_household_card', ['h' => $h, 'en' => $energy, 'canEdit' => $canEdit, 'members' => $members]) ?>

    <div class="mt-4 grid lg:grid-cols-3 gap-4">
        <!-- house info -->
        <section class="card card-pad reveal"<?= hide_attr('households.d_house', 'หน้ารายบ้าน › ข้อมูลบ้าน') ?>>
            <div class="flex items-center justify-between"><h3 class="card-title">ข้อมูลบ้าน</h3><?php if ($canEdit): ?><button @click="edit = !edit" class="text-sm text-sbpac-600 dark:text-sbpac-400" x-text="edit ? 'ยกเลิก' : 'แก้ไข'"></button><?php endif ?></div>
            <dl x-show="!edit" class="mt-3 space-y-2 text-sm">
                <?php foreach ([['ประเภทบ้าน', $h['house_type']], ['สภาพบ้าน', $h['house_condition']], ['กรรมสิทธิ์', $h['ownership']], ['ห้องส้วม', $h['has_toilet'] ? 'มี' : 'ไม่มี'], ['หมายเหตุ', $h['note'] ?: '—']] as [$k, $v]): ?>
                    <div class="flex justify-between gap-3"><dt class="muted shrink-0"><?= $k ?></dt><dd class="text-right font-medium"><?= esc($v) ?></dd></div>
                <?php endforeach ?>
            </dl>
            <?php if ($canEdit): ?>
            <form x-show="edit" x-cloak method="post" action="<?= site_url('households/' . $h['id'] . '/update') ?>" class="mt-3 space-y-3">
                <?= csrf_field() ?><input type="hidden" name="_full" value="1">
                <?php foreach ([['house_type', 'ประเภทบ้าน', 'type'], ['house_condition', 'สภาพบ้าน', 'cond'], ['ownership', 'กรรมสิทธิ์', 'own']] as [$k, $l, $o]): ?>
                    <div><label class="label"><?= $l ?></label><select name="<?= $k ?>" class="input"><?php foreach ($opts[$o] as $op): ?><option <?= $h[$k] === $op ? 'selected' : '' ?>><?= esc($op) ?></option><?php endforeach ?></select></div>
                <?php endforeach ?>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="has_toilet" value="1" class="rounded" <?= $h['has_toilet'] ? 'checked' : '' ?>> มีห้องส้วมถูกสุขลักษณะ</label>
                <div><label class="label">หมายเหตุ</label><textarea name="note" rows="2" maxlength="500" class="input"><?= esc($h['note'] ?? '') ?></textarea></div>
                <button class="btn-primary w-full"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
            </form>
            <?php endif ?>
        </section>

        <!-- assistance -->
        <section class="card card-pad reveal"<?= hide_attr('households.d_assist', 'หน้ารายบ้าน › การช่วยเหลือในครอบครัว') ?>>
            <h3 class="card-title mb-3">การช่วยเหลือในครอบครัวนี้</h3>
            <ol class="space-y-3">
                <?php foreach (array_slice($assist, 0, 8) as $a): $c = ['วางแผน' => '#f47230', 'กำลังดำเนินการ' => '#257de0', 'ช่วยเหลือแล้ว' => '#0aac23'][$a['status']]; ?>
                    <li class="flex gap-3"><span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0" style="background:<?= $c ?>"></span>
                        <div class="min-w-0"><div class="text-sm"><b><?= esc($a['first_name']) ?></b> · <?= esc($a['action_type']) ?></div><div class="text-[11px] muted"><?= esc($a['action_date']) ?> · <?= esc($a['agency']) ?> · <span style="color:<?= $c ?>"><?= esc($a['status']) ?></span></div></div></li>
                <?php endforeach ?>
                <?php if (! $assist): ?><li class="text-sm muted">ยังไม่มีการบันทึก</li><?php endif ?>
            </ol>
        </section>

        <!-- events -->
        <section class="card card-pad reveal"<?= hide_attr('households.d_events', 'หน้ารายบ้าน › ความเปลี่ยนแปลงของครอบครัว') ?>>
            <h3 class="card-title mb-3">ความเปลี่ยนแปลงของครอบครัว</h3>
            <ol class="space-y-3">
                <?php foreach (array_slice($events, 0, 8) as $e): [$l, $c] = $evLabel[$e['event_type']]; ?>
                    <li class="flex gap-3"><span class="badge shrink-0" style="background:<?= $c ?>1c;color:<?= $c ?>"><?= $l ?></span>
                        <div class="text-sm min-w-0"><?= esc($e['gender']) ?> อายุ <?= $e['age_at_event'] ?> ปี<div class="text-[11px] muted"><?= thdate($e['event_date']) ?> · <?= esc($e['detail'] ?? '') ?></div></div></li>
                <?php endforeach ?>
                <?php if (! $events): ?><li class="text-sm muted">ไม่มีเหตุการณ์เกิด/ตาย/ย้าย ในช่วง 2564–2569</li><?php endif ?>
            </ol>
        </section>
    </div>

    <?php if ($canEdit): ?>
    <div x-show="up" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="up = false"></div>
        <form method="post" action="<?= site_url('households/' . $h['id'] . '/photos') ?>" enctype="multipart/form-data" x-show="up" x-transition class="relative w-full sm:max-w-lg rounded-t-3xl sm:rounded-xl p-5 sm:p-6 space-y-4" style="background:var(--surface)">
            <?= csrf_field() ?>
            <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">เพิ่มรูปบ้าน <?= esc($h['house_code']) ?></h3><button type="button" @click="up = false" class="btn-icon"><?= icon('x', 'w-4 h-4') ?></button></div>
            <label class="block rounded-lg border-2 border-dashed hairline p-6 text-center cursor-pointer hover:border-royal-500">
                <input type="file" name="photos[]" multiple accept="image/png,image/jpeg,image/webp" capture="environment" class="sr-only" required @change="previews = [...$event.target.files].slice(0, 8).map(f => URL.createObjectURL(f))">
                <span class="flex flex-col items-center gap-1 text-sm"><?= icon('download', 'w-7 h-7 rotate-180 muted') ?><b>ถ่ายรูป / เลือกรูปบ้าน (สูงสุด 8 รูป)</b><span class="text-xs muted">ภาพด้านหน้าบ้าน หลังคา ห้องส้วม แหล่งน้ำ · JPG/PNG/WEBP ไม่เกิน 8 MB</span></span>
            </label>
            <div x-show="previews.length" class="grid grid-cols-4 gap-2"><template x-for="p in previews"><img :src="p" class="aspect-square w-full object-cover rounded-xl"></template></div>
            <div><label class="label">คำอธิบายภาพ</label><input name="caption" maxlength="200" class="input" placeholder="เช่น ด้านหน้าบ้าน / หลังคารั่วช่วงฤดูฝน"></div>
            <p class="text-[11px] muted">หลีกเลี่ยงการถ่ายใบหน้าบุคคลหรือเอกสารส่วนตัว ตามหลัก PDPA</p>
            <button class="btn-gold w-full !py-3"><?= icon('save', 'w-4 h-4') ?>อัปโหลด</button>
        </form>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

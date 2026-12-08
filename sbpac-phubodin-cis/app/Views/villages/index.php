<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$imgs = ['#047857', '#1e3a8a', '#8f6f17'];
$subsBy = [];
foreach ($s['subvillages'] as $sv) {
    $subsBy[$sv['moo']][] = $sv;
}
?>
<div class="">
    <h2 class="text-xl sm:text-2xl font-semibold">3 หมู่บ้านหลัก · 8 กลุ่มบ้านย่อย</h2>
    <p class="text-sm muted mt-1">ประชากรจริง N = <?= nf($s['population']) ?> คน / <?= nf($s['households']) ?> หลังคาเรือน · กลุ่มตัวอย่างแบบแบ่งชั้นภูมิ n = <?= nf($s['sample_n']) ?> คน · ทะเบียนรายบุคคลในระบบ <?= nf($s['sample']) ?> คน / <?= nf($s['reg_households']) ?> ครัวเรือน</p>
</div>

<div class="mt-5 grid lg:grid-cols-3 gap-4"<?= hide_attr('villages.cards', 'การ์ดหมู่บ้าน (ทั้งชุด)') ?>>
    <?php foreach ($s['villages'] as $i => $v):
        $tb = $s['tier_by_village'][$v['moo_no']]; $tot = max(1, array_sum($tb)); ?>
        <a href="<?= site_url('villages/' . $v['id']) ?>" class="card overflow-hidden reveal group transition-colors hover:border-[var(--border-strong)]">
            <div class="relative h-32 p-5 overflow-hidden border-b hairline" style="background:var(--surface-2)">
                <svg class="absolute bottom-0 inset-x-0 w-full h-20" viewBox="0 0 400 80" preserveAspectRatio="none"><path d="M0 60 60 20l50 30 70-45 60 40 50-25 60 35 50-20v65H0z" fill="<?= $imgs[$i % 3] ?>14"/><path d="M0 75 80 40l60 25 70-35 70 40 60-20 60 30v20H0z" fill="<?= $imgs[$i % 3] ?>1f"/></svg>
                <div class="relative text-xs font-medium" style="color:var(--accent)">หมู่ที่ <?= $v['moo_no'] ?></div>
                <div class="relative text-xl font-semibold"><?= esc(preg_replace('/^หมู่ที่ \d+ /u', '', $v['village_name_th'])) ?></div>
                <div class="relative text-xs muted"><?= esc($v['village_name_en']) ?></div>
                <div class="absolute right-5 top-4 text-4xl font-semibold num" style="color:var(--border-strong)"><?= sprintf('%02d', $v['moo_no']) ?></div>
            </div>
            <div class="p-5">
                <div class="grid grid-flow-col auto-cols-fr gap-3 text-center"<?= hide_attr('villages.card_stats', 'การ์ดหมู่บ้าน › ตัวเลขประชากร/หลังคาเรือน/กลุ่มตัวอย่าง') ?>>
                    <div><div class="text-lg font-semibold num" data-count="<?= $v['total_population'] ?>">0</div><div class="text-[11px] muted">ประชากร</div></div>
                    <div><div class="text-lg font-semibold num" data-count="<?= $v['total_households'] ?>">0</div><div class="text-[11px] muted">หลังคาเรือน</div></div>
                    <div<?= hide_attr('villages.card_sample', 'การ์ดหมู่บ้าน › จำนวนกลุ่มตัวอย่าง') ?>><div class="text-lg font-semibold num" data-count="<?= $v['sample_target'] ?>">0</div><div class="text-[11px] muted">กลุ่มตัวอย่าง</div></div>
                </div>
                <div class="mt-4"<?= hide_attr('villages.card_tier', 'การ์ดหมู่บ้าน › แถบระดับความเปราะบาง') ?>>
                    <div class="flex h-2.5 rounded-full overflow-hidden gap-0.5">
                        <span style="width:<?= $tb['red'] / $tot * 100 ?>%;background:#dc3c3d"></span>
                        <span style="width:<?= $tb['yellow'] / $tot * 100 ?>%;background:#fbb315"></span>
                        <span style="width:<?= $tb['green'] / $tot * 100 ?>%;background:#0aac23"></span>
                    </div>
                    <div class="flex justify-between text-[11px] muted mt-1.5">
                        <span>วิกฤต <b class="text-red-600 dark:text-red-400"><?= $tb['red'] ?></b></span><span>เฝ้าระวัง <?= $tb['yellow'] ?></span><span>ปกติ <?= $tb['green'] ?></span>
                    </div>
                </div>
                <p class="mt-4 text-sm muted font-body leading-relaxed line-clamp-3"<?= hide_attr('villages.card_note', 'การ์ดหมู่บ้าน › คำอธิบายหมู่บ้าน') ?>><?= esc($v['highlight_note']) ?></p>
                <div class="mt-4 flex flex-wrap gap-1.5"<?= hide_attr('villages.card_subs', 'การ์ดหมู่บ้าน › รายชื่อกลุ่มบ้านย่อย') ?>>
                    <?php foreach ($subsBy[$v['moo_no']] ?? [] as $sv): ?>
                        <span class="chip !cursor-default"><?= esc($sv['name']) ?> <b class="num"><?= $sv['n'] ?></b></span>
                    <?php endforeach ?>
                </div>
                <div class="mt-4 text-sm font-medium text-sbpac-600 dark:text-sbpac-400 flex items-center gap-1 group-hover:gap-2 transition-all">ดูรายละเอียดหมู่บ้าน <?= icon('arrow-right', 'w-4 h-4') ?></div>
            </div>
        </a>
    <?php endforeach ?>
</div>

<!-- จำนวนกลุ่มบ้าน / บ้านแต่ละกลุ่มบ้าน / สัดส่วน -->
<section class="card mt-5 overflow-hidden reveal"<?= hide_attr('villages.subhh', 'จำนวนกลุ่มบ้านและบ้านแต่ละกลุ่มบ้าน (สัดส่วน)') ?>>
    <div class="card-pad pb-3">
        <h3 class="card-title">ประชากร หลังคาเรือน และกลุ่มบ้านของแต่ละหมู่บ้าน</h3>
        <p class="card-sub">สัดส่วนประชากรเทียบทั้ง 3 หมู่บ้าน · สัดส่วนหลังคาเรือนของกลุ่มบ้านเทียบทั้งหมู่บ้าน (ข้อมูลประชากรจริง N)</p>
    </div>
    <div class="grid lg:grid-cols-3 gap-px border-t hairline" style="background:var(--border)">
        <?php foreach ($s['villages'] as $v):
            $subs = $subhh[(int) $v['id']] ?? [];
            $hhTot = max(1, array_sum(array_column($subs, 'total_households')) ?: (int) $v['total_households']); ?>
            <div class="p-5" style="background:var(--surface)">
                <div class="text-xs font-medium" style="color:var(--accent)">หมู่ที่ <?= $v['moo_no'] ?> · <?= count($subs) ?> กลุ่มบ้าน</div>
                <div class="font-semibold"><?= esc(preg_replace('/^หมู่ที่ \d+ /u', '', $v['village_name_th'])) ?></div>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-lg p-2.5 surface-2"><dt class="text-[11px] muted">ประชากร</dt><dd class="font-semibold num"><?= nf($v['total_population']) ?> คน <span class="muted font-normal text-xs">(<?= nf($v['total_population'] / max(1, $s['population']) * 100, 2) ?>%)</span></dd></div>
                    <div class="rounded-lg p-2.5 surface-2"><dt class="text-[11px] muted">ชาย / หญิง</dt><dd class="font-semibold num"><?= nf($v['pop_male']) ?> / <?= nf($v['pop_female']) ?></dd></div>
                    <div class="rounded-lg p-2.5 surface-2 col-span-2"><dt class="text-[11px] muted">หลังคาเรือน</dt><dd class="font-semibold num"><?= nf($v['total_households']) ?> หลัง</dd></div>
                </dl>
                <ul class="mt-3 space-y-2.5">
                    <?php foreach ($subs as $sv): $pct = $sv['total_households'] / $hhTot * 100; ?>
                        <li>
                            <div class="flex justify-between text-sm"><span><?= esc($sv['subvillage_name_th']) ?></span><span class="num"><b><?= nf($sv['total_households']) ?></b> หลัง · <?= nf($pct, 1) ?>%</span></div>
                            <div class="bar-track mt-1"><div class="bar-fill" style="width:0;background:var(--accent)" data-width="<?= round($pct, 1) ?>%"></div></div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endforeach ?>
    </div>
</section>

<!-- stratified sampling table -->
<section class="card mt-5 overflow-hidden reveal"<?= hide_attr('villages.sampling', 'ตารางการจัดสรรกลุ่มตัวอย่าง') ?>>
    <div class="card-pad pb-3">
        <h3 class="card-title">ตารางการจัดสรรกลุ่มตัวอย่างแบบแบ่งชั้นภูมิ (Stratified Random Sampling)</h3>
        <p class="card-sub">Taro Yamane: n = 4,200 / (1 + 4,200 × 0.05²) = 365.22 → กำหนดจริง 400 คน (ความคลาดเคลื่อน ±4.66%)</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table" data-tbl="villages-sampling">
            <thead><tr><th>หมู่บ้าน</th><th class="text-right"<?= col_attr('villages.col_pop', 'ตารางกลุ่มตัวอย่าง › ประชากร (N)') ?>>ประชากร (N)</th><th class="text-right"<?= col_attr('villages.col_share', 'ตารางกลุ่มตัวอย่าง › สัดส่วน') ?>>สัดส่วน</th><th class="text-right"<?= col_attr('villages.col_hh', 'ตารางกลุ่มตัวอย่าง › หลังคาเรือน') ?>>หลังคาเรือน</th><th class="text-right"<?= col_attr('villages.col_sample', 'ตารางกลุ่มตัวอย่าง › ตัวอย่าง (n)') ?>>ตัวอย่าง (n)</th><th class="text-right"<?= col_attr('villages.col_nat', 'ตารางกลุ่มตัวอย่าง › ไทย / ไม่ใช่ไทย') ?>>ไทย / ไม่ใช่ไทย (N)</th><th class="text-right"<?= col_attr('villages.col_sex', 'ตารางกลุ่มตัวอย่าง › ชาย / หญิง') ?>>ชาย / หญิง (N)</th><th class="text-right"<?= col_attr('villages.col_red', 'ตารางกลุ่มตัวอย่าง › กลุ่มสีแดง') ?>>กลุ่มสีแดง</th></tr></thead>
            <tbody>
            <?php foreach ($s['villages'] as $v): ?>
                <tr onclick="location.href='<?= site_url('villages/' . $v['id']) ?>'">
                    <td class="font-medium"><?= esc($v['village_name_th']) ?></td>
                    <td class="text-right num"><?= nf($v['total_population']) ?></td>
                    <td class="text-right num"><?= nf($v['total_population'] / max(1, $s['population']) * 100, 2) ?>%</td>
                    <td class="text-right num"><?= nf($v['total_households']) ?></td>
                    <td class="text-right num font-semibold"><?= $v['sample_target'] ?></td>
                    <td class="text-right num"><?= nf($v['pop_thai']) ?> / <?= nf($v['pop_non_thai']) ?></td>
                    <td class="text-right num"><?= nf($v['pop_male']) ?> / <?= nf($v['pop_female']) ?></td>
                    <td class="text-right"><span class="badge badge-red"><span class="dot"></span><?= $s['tier_by_village'][$v['moo_no']]['red'] ?></span></td>
                </tr>
            <?php endforeach ?>
            <tr class="font-semibold" style="background:var(--surface-2)">
                <td>รวมทั้งสิ้น</td><td class="text-right num"><?= nf($s['population']) ?></td><td class="text-right">100%</td><td class="text-right num"><?= nf($s['households']) ?></td>
                <td class="text-right num"><?= $s['sample_n'] ?></td><td class="text-right num"><?= nf($s['pop_thai']) ?> / <?= nf($s['pop_non_thai']) ?></td>
                <td class="text-right num"><?= nf($s['pop_male']) ?> / <?= nf($s['pop_female']) ?></td><td class="text-right num"><?= $s['tier']['red'] ?></td>
            </tr>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

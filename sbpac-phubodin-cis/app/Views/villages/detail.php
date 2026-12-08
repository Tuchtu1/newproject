<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $t = $s['tier']; $n = max(1, $s['sample']); ?>
<a href="<?= site_url('villages') ?>" class="text-sm muted hover:underline">← กลับไปหน้าหมู่บ้านทั้งหมด</a>

<section class="hero mt-3 p-6 sm:p-8">
    <div class="blob w-80 h-80 -top-24 -right-16 bg-forest-500/35"></div>
    <div class="relative z-10 grid lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">หมู่ที่ <?= $v['moo_no'] ?> · อ.<?= esc($v['district']) ?> จ.<?= esc($v['province']) ?></div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1"><?= esc($v['village_name_th']) ?></h2>
            <p class="mt-3 text-slate-300 font-body max-w-2xl"<?= hide_attr('villages.d_note', 'หน้ารายหมู่บ้าน › คำอธิบายหมู่บ้าน') ?>><?= esc($v['highlight_note']) ?></p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3"<?= hide_attr('villages.d_stats', 'หน้ารายหมู่บ้าน › ตัวเลขสรุป (ทั้งชุด)') ?>>
            <?php $box = static fn ($l, $val) => '<div class="text-xl sm:text-2xl font-semibold num" data-count="' . (int) $val . '">0</div><div class="text-[11px] text-slate-300">' . $l . '</div>'; ?>
            <div class="glass rounded-lg p-3 text-center"><?= $box('ประชากร', $v['total_population']) ?></div>
            <div class="glass rounded-lg p-3 text-center"><?= $box('หลังคาเรือน', $v['total_households']) ?></div>
            <?php foreach ($subhh as $sv): ?>
                <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_subhh', 'หน้ารายหมู่บ้าน › จำนวนหลังคาเรือนแต่ละกลุ่มบ้าน') ?>><?= $box(esc($sv['subvillage_name_th']) . ' (หลังคา)', $sv['total_households']) ?></div>
            <?php endforeach ?>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_sex', 'หน้ารายหมู่บ้าน › จำนวนชาย / หญิง') ?>><?= $box('ชาย (คน)', $v['pop_male']) ?></div>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_sex', 'หน้ารายหมู่บ้าน › จำนวนชาย / หญิง') ?>><?= $box('หญิง (คน)', $v['pop_female']) ?></div>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_tierstats', 'หน้ารายหมู่บ้าน › ในระบบ / วิกฤต / เฝ้าระวัง / ปกติ') ?>><?= $box('ในระบบ', $s['sample']) ?></div>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_tierstats', 'หน้ารายหมู่บ้าน › ในระบบ / วิกฤต / เฝ้าระวัง / ปกติ') ?>><?= $box('วิกฤต', $t['red']) ?></div>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_tierstats', 'หน้ารายหมู่บ้าน › ในระบบ / วิกฤต / เฝ้าระวัง / ปกติ') ?>><?= $box('เฝ้าระวัง', $t['yellow']) ?></div>
            <div class="glass rounded-lg p-3 text-center"<?= hide_attr('villages.d_tierstats', 'หน้ารายหมู่บ้าน › ในระบบ / วิกฤต / เฝ้าระวัง / ปกติ') ?>><?= $box('ปกติ', $t['green']) ?></div>
        </div>
    </div>
</section>

<?php $sideOff = \App\Libraries\DisplayPrefs::isHidden('villages.d_subs') && \App\Libraries\DisplayPrefs::isHidden('villages.d_infra'); ?>
<div class="mt-5 grid <?= $sideOff ? '' : 'xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]' ?> gap-4">
    <div class="card overflow-hidden reveal"<?= hide_attr('villages.d_map', 'หน้ารายหมู่บ้าน › แผนที่') ?>><div id="v-map" class="h-[420px]"></div></div>
    <div class="space-y-4">
        <section class="card card-pad reveal"<?= hide_attr('villages.d_subs', 'หน้ารายหมู่บ้าน › กลุ่มบ้านย่อย') ?>>
            <h3 class="card-title mb-3">กลุ่มบ้านย่อยในหมู่บ้าน</h3>
            <div class="space-y-3">
                <?php foreach ($s['subvillages'] as $sv): $tot = max(1, $sv['n']); ?>
                    <a href="<?= site_url('residents') ?>?subvillage=<?= $sv['id'] ?>" class="block rounded-xl p-3 surface-2 hover:translate-x-1 transition">
                        <div class="flex justify-between text-sm"><span class="font-medium"><?= esc($sv['name']) ?></span><span class="muted num"><?= $sv['n'] ?> คน</span></div>
                        <div class="flex h-2 rounded-full overflow-hidden gap-0.5 mt-2">
                            <span style="width:<?= $sv['red'] / $tot * 100 ?>%;background:#dc3c3d"></span><span style="width:<?= $sv['yellow'] / $tot * 100 ?>%;background:#fbb315"></span><span style="width:<?= $sv['green'] / $tot * 100 ?>%;background:#0aac23"></span>
                        </div>
                        <div class="text-[11px] muted mt-1">วิกฤต <?= $sv['red'] ?> · เฝ้าระวัง <?= $sv['yellow'] ?> · ปกติ <?= $sv['green'] ?></div>
                    </a>
                <?php endforeach ?>
            </div>
        </section>
        <section class="card card-pad reveal"<?= hide_attr('villages.d_infra', 'หน้ารายหมู่บ้าน › ความพร้อมโครงสร้างพื้นฐาน') ?>>
            <h3 class="card-title mb-3">ความพร้อมโครงสร้างพื้นฐาน</h3>
            <?php foreach ($s['radar_labels'] as $i => $lb): $val = $s['radar'][$v['moo_no']][$i] ?? 0; ?>
                <div class="mb-3">
                    <div class="flex justify-between text-sm"><span><?= $lb ?></span><span class="font-semibold num"><?= nf($val, 1) ?>%</span></div>
                    <div class="bar-track mt-1"><div class="bar-fill" style="width:0;background:<?= $val >= 80 ? '#0aac23' : ($val >= 60 ? '#257de0' : '#f47230') ?>" data-width="<?= $val ?>%"></div></div>
                </div>
            <?php endforeach ?>
        </section>
    </div>
</div>

<?php $occ = $occ ?? ['people' => 0, 'cat' => [], 'top' => [], 'sub' => []]; ?>
<?php if ($occ['people']): ?>
<div class="mt-4"<?= hide_attr('villages.d_occ', 'หน้ารายหมู่บ้าน › กราฟอาชีพ') ?>>
    <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
        <div><h3 class="text-lg font-semibold">อาชีพของคนในหมู่บ้าน</h3><p class="text-sm muted">ประเภทอาชีพ → อาชีพ · คนหนึ่งทำได้หลายอาชีพ (อาชีพหลัก 1 + อาชีพรอง) · ประชากร <?= nf($occ['people']) ?> คน</p></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= site_url('occupations/report') ?>?moo=<?= (int) $v['moo_no'] ?>" target="_blank" class="btn-ghost !py-1.5 !px-3 text-xs"><?= icon('printer', 'w-4 h-4') ?>รายงาน PDF</a>
            <a href="<?= site_url('occupations/report') ?>?format=csv&moo=<?= (int) $v['moo_no'] ?>" class="btn-ghost !py-1.5 !px-3 text-xs"><?= icon('download', 'w-4 h-4') ?>Excel</a>
            <a href="<?= site_url('occupations') ?>" class="text-sm underline">ดูหน้าอาชีพทั้งหมด →</a>
        </div>
    </div>
    <div class="grid xl:grid-cols-2 gap-4">
        <?= chart_card('vOccCat', 'คนในหมู่บ้านทำอาชีพประเภทใดบ้าง?', [
            'tag' => 'อาชีพ', 'icon' => 'briefcase', 'h' => 'h-80',
            'q' => 'จำนวนคน (คน) ต่อประเภทอาชีพ แยกอาชีพหลัก / อาชีพรอง',
            'read' => 'คนหนึ่งทำได้หลายอาชีพ จึงนับในทุกประเภทที่ทำ · แท่งเข้ม = อาชีพหลัก แท่งอ่อน = อาชีพรอง · คลิกแท่งเพื่อดูรายชื่อ',
            'x' => 'จำนวนคน',
        ]) ?>
        <?= chart_card('vOccTop', 'อาชีพที่ทำกันมากที่สุด 10 อันดับ', [
            'tag' => 'อาชีพ', 'icon' => 'chart', 'h' => 'h-80',
            'q' => 'ไม่รวมนักเรียน เด็กเล็ก และผู้ไม่ได้ทำงาน · นับทั้งอาชีพหลักและรอง · สีตามประเภทอาชีพ',
            'x' => 'จำนวนคน',
        ]) ?>
        <?php if (count($occ['sub']) > 1): ?>
        <?= chart_card('vOccSub', 'แต่ละกลุ่มบ้านทำอาชีพหลักประเภทใด?', [
            'tag' => 'อาชีพ', 'icon' => 'village', 'h' => 'h-64', 'class' => 'xl:col-span-2',
            'q' => 'สัดส่วนอาชีพหลักของผู้ที่ทำงาน (100% ต่อกลุ่มบ้าน)',
            'x' => 'ร้อยละของผู้ที่ทำงาน',
        ]) ?>
        <?php endif ?>
    </div>
</div>
<?php endif ?>

<div class="mt-4 grid md:grid-cols-2 gap-4">
    <section class="card card-pad reveal"<?= hide_attr('villages.d_landmarks', 'หน้ารายหมู่บ้าน › สถานที่สำคัญ') ?>>
        <h3 class="card-title mb-3">สถานที่สำคัญ (<?= count($landmarks) ?>)</h3>
        <div class="space-y-2">
            <?php foreach ($landmarks as $l): ?>
                <div class="rounded-xl p-3 surface-2">
                    <div class="text-[11px] text-sbpac-600 dark:text-sbpac-400 font-medium"><?= esc($l['landmark_type']) ?></div>
                    <div class="text-sm font-medium"><?= esc($l['landmark_name']) ?></div>
                    <div class="text-xs muted mt-0.5"><?= esc($l['operational_status']) ?></div>
                </div>
            <?php endforeach ?>
        </div>
    </section>
    <section class="card card-pad reveal"<?= hide_attr('villages.d_hazards', 'หน้ารายหมู่บ้าน › จุดเสี่ยงภัยและแผนบรรเทา') ?>>
        <h3 class="card-title mb-3">จุดเสี่ยงภัยและแผนบรรเทา (<?= count($hazards) ?>)</h3>
        <div class="space-y-2">
            <?php foreach ($hazards as $h): ?>
                <div class="rounded-xl p-3 surface-2 stripe-<?= str_contains($h['severity_level'], 'สูงมาก') ? 'red' : 'yellow' ?>">
                    <div class="text-[11px] font-medium text-red-600 dark:text-red-400"><?= esc($h['hazard_type']) ?> · <?= esc($h['severity_level']) ?></div>
                    <div class="text-sm font-medium"><?= esc($h['zone_name']) ?></div>
                    <div class="text-xs muted mt-1 font-body"><?= esc($h['mitigation_plan']) ?></div>
                </div>
            <?php endforeach ?>
            <?php if (! $hazards): ?><p class="text-sm muted">ไม่มีจุดเสี่ยงที่ขึ้นทะเบียน</p><?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/map.js') ?>"></script>
<?php if ($occ['people']): ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script>
(function () {
    const O = <?= json_encode($occ, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const MOO = <?= (int) $v['moo_no'] ?>, NOT_WORK = 'ไม่ได้ประกอบอาชีพ';
    const { axis, noGrid, nf, alpha } = Charts.util;
    const pal = (c) => [c.s1, c.s2, c.s3, c.s4, c.s5, c.s6, c.s7, c.s8, c.text2, c.line];
    const colorOf = (c, cat) => pal(c)[Math.max(0, O.order.indexOf(cat)) % 10];
    const go = (q) => { location.href = <?= json_encode(site_url('residents')) ?> + '?moo=' + MOO + '&' + q; };
    const hbar = (c, labels, datasets, opts = {}) => ({
        type: 'bar',
        data: { labels, datasets: datasets.map((d) => Object.assign({ borderColor: c.surface, borderWidth: { right: 2 }, borderRadius: 0, barPercentage: 0.8, categoryPercentage: 0.9 }, d)) },
        options: Object.assign({
            indexAxis: 'y', interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: (i) => i.dataset.label + ': ' + nf(i.raw) + ' คน' } } },
            scales: { x: axis(c, { stacked: true, beginAtZero: true, ticks: { color: c.text2, precision: 0 } }), y: noGrid(c, { stacked: true, ticks: { color: c.text, font: { size: 11 } } }) },
        }, opts),
    });
    Charts.extend({
        vOccCat(d, c) {
            const cfg = hbar(c, O.cat.map((x) => x.name), [
                { label: 'อาชีพหลัก', data: O.cat.map((x) => x.main), backgroundColor: c.s1 },
                { label: 'อาชีพรอง', data: O.cat.map((x) => x.total - x.main), backgroundColor: alpha(c.s1, 0.45) },
            ], { onClick: (e, el) => el.length && go('occ_cat=' + encodeURIComponent(O.cat[el[0].index].name)) });
            cfg.$meta = 'ประชากร n = ' + nf(O.people) + ' คน';
            return cfg;
        },
        vOccTop(d, c) {
            const t = O.top;
            return hbar(c, t.map((o) => o.name), [{ label: 'จำนวนคน', data: t.map((o) => o.total), backgroundColor: t.map((o) => colorOf(c, o.cat)) }], {
                onClick: (e, el) => el.length && go('occ_cat=' + encodeURIComponent(t[el[0].index].cat) + '&occ_name=' + encodeURIComponent(t[el[0].index].name)),
                plugins: { legend: { display: false }, tooltip: { callbacks: { title: (it) => t[it[0].dataIndex].cat + ' › ' + it[0].label, label: (i) => nf(i.raw) + ' คน (เป็นอาชีพหลัก ' + nf(t[i.dataIndex].main) + ')' } } },
            });
        },
        vOccSub(d, c) {
            const subs = Object.keys(O.sub);
            const cats = O.order.filter((k) => k !== NOT_WORK && subs.some((s) => O.sub[s][k]));
            const tot = subs.map((s) => cats.reduce((a, k) => a + (O.sub[s][k] || 0), 0) || 1);
            const cfg = hbar(c, subs, cats.map((k) => ({ label: k, data: subs.map((s, j) => +((O.sub[s][k] || 0) / tot[j] * 100).toFixed(1)), raw: subs.map((s) => O.sub[s][k] || 0), backgroundColor: colorOf(c, k) })));
            cfg.options.scales.x.max = 100;
            cfg.options.scales.x.ticks.callback = (v) => v + '%';
            cfg.options.plugins.tooltip.callbacks = { label: (i) => i.dataset.label + ': ' + nf(i.dataset.raw[i.dataIndex]) + ' คน (' + i.raw + '%)' };
            return cfg;
        },
    });
    document.addEventListener('DOMContentLoaded', () => Charts.lazy({}));
})();
</script>
<?php endif ?>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const api = await SbMap.full('v-map');
    const moo = <?= (int) $v['moo_no'] ?>;
    const pts = api.data.households.filter((h) => h.moo === moo).map((h) => [h.lat, h.lng]);
    if (pts.length) api.map.fitBounds(L.latLngBounds(pts).pad(0.2));
});
</script>
<?= $this->endSection() ?>

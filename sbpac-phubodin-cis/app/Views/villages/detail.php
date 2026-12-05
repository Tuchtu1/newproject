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
            <p class="mt-3 text-slate-300 font-body max-w-2xl"><?= esc($v['highlight_note']) ?></p>
        </div>
        <div class="grid grid-cols-3 gap-3">
            <?php foreach ([['ประชากร', $v['total_population']], ['หลังคาเรือน', $v['total_households']], ['ในระบบ', $s['sample']], ['วิกฤต', $t['red']], ['เฝ้าระวัง', $t['yellow']], ['ปกติ', $t['green']]] as $i => [$l, $val]): ?>
                <div class="glass rounded-lg p-3 text-center">
                    <div class="text-xl sm:text-2xl font-semibold num" data-count="<?= $val ?>">0</div>
                    <div class="text-[11px] text-slate-300"><?= $l ?></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<div class="mt-5 grid xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-4">
    <div class="card overflow-hidden reveal"><div id="v-map" class="h-[420px]"></div></div>
    <div class="space-y-4">
        <section class="card card-pad reveal">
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
        <section class="card card-pad reveal">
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

<div class="mt-4 grid md:grid-cols-2 gap-4">
    <section class="card card-pad reveal">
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
    <section class="card card-pad reveal">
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
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const api = await SbMap.full('v-map');
    const moo = <?= (int) $v['moo_no'] ?>;
    const pts = api.data.households.filter((h) => h.moo === moo).map((h) => [h.lat, h.lng]);
    if (pts.length) api.map.fitBounds(L.latLngBounds(pts).pad(0.2));
});
</script>
<?= $this->endSection() ?>

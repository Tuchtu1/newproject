<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\Participation;

$P   = Participation::PROJECTS;
$n2  = static fn ($v) => $v === null ? '—' : nf((float) $v, fmod((float) $v, 1) ? 2 : 0);
$sum = static fn (array $rows, string $f) => array_sum(array_map(static fn ($r) => (float) ($r[$f] ?? 0), $rows));

// ข้อมูลกราฟ: แยกตามหมู่บ้าน / กลุ่มบ้าน / ประเภทที่ดิน / รายได้
$moos = $subs = [];
foreach ($by as $rows) {
    foreach ($rows as $r) {
        $moos[(int) $r['moo_no']] = true;
        $subs['ม.' . (int) $r['moo_no'] . ' ' . preg_replace('/^บ้าน/u', '', $r['subvillage_name_th'])] = (int) $r['moo_no'];
    }
}
ksort($moos);
asort($subs);
$moos = array_keys($moos);
$pj   = ['keys' => array_keys($P), 'labels' => array_column($P, 0), 'moos' => $moos, 'subs' => array_keys($subs), 'byMoo' => [], 'bySub' => [], 'land' => [], 'income' => [], 'male' => [], 'female' => []];
foreach ($P as $k => $def) {
    $rows = $by[$k];
    $pj['byMoo'][$k]  = array_map(static fn ($m) => count(array_filter($rows, static fn ($r) => (int) $r['moo_no'] === $m)), $moos);
    $pj['bySub'][$k]  = array_map(static fn ($s) => count(array_filter($rows, static fn ($r) => 'ม.' . (int) $r['moo_no'] . ' ' . preg_replace('/^บ้าน/u', '', $r['subvillage_name_th']) === $s)), array_keys($subs));
    $pj['male'][$k]   = count(array_filter($rows, static fn ($r) => $r['gender'] === 'ชาย'));
    $pj['female'][$k] = count(array_filter($rows, static fn ($r) => $r['gender'] === 'หญิง'));
    if (Participation::has($k, 'land')) {
        $pj['land'][$k]   = [round($sum($rows, 'rai_mou'), 2), round($sum($rows, 'rai_common'), 2), round($sum($rows, 'rai_other'), 2)];
        $pj['income'][$k] = array_map(static fn ($m) => array_sum(array_map(static fn ($r) => (float) $r['income_year'], array_filter($rows, static fn ($r) => (int) $r['moo_no'] === $m))), $moos);
    }
}
$hasData = array_sum(array_map('count', $by)) > 0;
?>
<div x-data="participation()" x-init="tab = (location.hash.slice(1) in projects) ? location.hash.slice(1) : 'nawruam'">
    <div class="flex flex-col lg:flex-row lg:items-end gap-3 justify-between">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold">การเข้าร่วมโครงการ</h2>
            <p class="text-sm muted mt-1">ข้อมูลผู้เข้าร่วมรายบุคคล · พื้นที่ (ไร่) แยก MOU / ที่ดินส่วนกลาง / ไม่ใช่ทั้งสอง · ผลผลิตและรายได้ต่อปี</p>
        </div>
    </div>

    <!-- สรุปทุกโครงการ -->
    <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-2"<?= hide_attr('participation.tabs', 'การ์ดสรุปจำนวนผู้เข้าร่วมแต่ละโครงการ') ?>>
        <?php foreach ($P as $k => [$label, $ic]): ?>
            <button type="button" @click="go('<?= $k ?>')" class="card p-3 text-left transition" :class="tab === '<?= $k ?>' ? 'ring-2 ring-[var(--accent)]' : ''">
                <div class="flex items-center gap-1.5 text-xs muted"><?= icon($ic, 'w-3.5 h-3.5') ?><?= esc($label) ?></div>
                <div class="text-2xl font-semibold num mt-0.5"><?= count($by[$k]) ?> <span class="text-xs font-normal muted">คน</span></div>
            </button>
        <?php endforeach ?>
    </div>

    <?php if ($hasData): ?>
    <!-- กราฟ -->
    <div class="mt-4 grid xl:grid-cols-2 gap-4">
        <?= chart_card('pjMoo', 'แต่ละโครงการมีผู้เข้าร่วมจากหมู่บ้านใดบ้าง?', [
            'tag' => 'การเข้าร่วมโครงการ', 'icon' => 'users', 'h' => 'h-80',
            'q' => 'จำนวนผู้เข้าร่วม (คน) แยกตามหมู่บ้าน',
            'read' => 'แต่ละแถวคือหนึ่งโครงการ ความยาวแต่ละสีคือจำนวนคนจากหมู่บ้านนั้น · คลิกชื่อหมู่บ้านใต้กราฟเพื่อซ่อน/แสดง',
            'x' => 'จำนวนผู้เข้าร่วม (คน)',
        ]) ?>
        <?= chart_card('pjSub', 'แต่ละกลุ่มบ้านเข้าร่วมโครงการอะไรบ้าง?', [
            'tag' => 'การเข้าร่วมโครงการ', 'icon' => 'village', 'h' => 'h-80',
            'q' => 'จำนวนผู้เข้าร่วม (คน) ของแต่ละกลุ่มบ้าน แยกตามโครงการ',
            'read' => 'แต่ละแถวคือหนึ่งกลุ่มบ้าน คนหนึ่งเข้าร่วมได้หลายโครงการ จึงนับในทุกโครงการที่เข้าร่วม',
            'x' => 'จำนวนการเข้าร่วม (คน-โครงการ)',
        ]) ?>
        <?= chart_card('pjLand', 'พื้นที่ทำโครงการเป็นที่ดินประเภทใด?', [
            'tag' => 'ที่ดิน', 'icon' => 'map', 'h' => 'h-72', 'tone' => 'good',
            'q' => 'พื้นที่รวม (ไร่) ของโครงการที่ใช้ที่ดิน แยก MOU / ที่ดินส่วนกลาง / ไม่ใช่ทั้งสอง',
            'x' => 'พื้นที่ (ไร่)',
        ]) ?>
        <?= chart_card('pjIncome', 'โครงการสร้างรายได้ให้แต่ละหมู่บ้านเท่าไร?', [
            'tag' => 'รายได้', 'icon' => 'wallet', 'h' => 'h-72', 'tone' => 'info',
            'q' => 'รายได้รวมต่อปี (บาท) จากผลผลิตของโครงการ แยกตามหมู่บ้าน',
            'y' => 'บาท/ปี',
        ]) ?>
        <?= chart_card('pjSex', 'ผู้เข้าร่วมแต่ละโครงการเป็นชายหรือหญิง?', [
            'tag' => 'การเข้าร่วมโครงการ', 'icon' => 'users', 'h' => 'h-72', 'class' => 'xl:col-span-2',
            'q' => 'สัดส่วนผู้เข้าร่วมชาย / หญิง (100% ต่อโครงการ)',
            'x' => 'ร้อยละของผู้เข้าร่วม',
        ]) ?>
    </div>
    <?php endif ?>

    <?php foreach ($P as $k => [$label, $ic, $fields]):
        $rows = $by[$k];
        $land = Participation::has($k, 'land'); ?>
        <section x-show="tab === '<?= $k ?>'" x-cloak class="card mt-4 overflow-hidden" id="p-<?= $k ?>" x-data="{ all: false }">
            <div class="card-pad pb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="card-title flex items-center gap-2"><?= icon($ic, 'w-5 h-5') ?>โครงการ<?= esc($label) ?></h3>
                    <p class="card-sub">ผู้เข้าร่วม <?= count($rows) ?> คน<?php if ($land && $rows): ?> · พื้นที่รวม <?= $n2($sum($rows, 'rai_total')) ?> ไร่ (MOU <?= $n2($sum($rows, 'rai_mou')) ?> · ส่วนกลาง <?= $n2($sum($rows, 'rai_common')) ?> · อื่น <?= $n2($sum($rows, 'rai_other')) ?>) · รายได้รวม <?= nf($sum($rows, 'income_year')) ?> บาท/ปี<?php endif ?></p>
                </div>
                <?php if ($canEdit): ?><button class="btn-primary !py-2" @click="openForm('<?= $k ?>', null)"><?= icon('plus', 'w-4 h-4') ?>เพิ่มผู้เข้าร่วม</button><?php endif ?>
            </div>
            <div class="overflow-x-auto"><table class="table">
                <thead><tr>
                    <th>รหัส</th><th>ชื่อ-นามสกุล</th><th>หมู่ / กลุ่มบ้าน</th><th class="text-right">อายุ</th><th>เพศ</th>
                    <?php if (Participation::has($k, 'registry')): ?><th>สถานะทางทะเบียน</th><?php endif ?>
                    <?php if (Participation::has($k, 'crops')): ?><th>สิ่งที่เพาะปลูก</th><?php endif ?>
                    <?php if ($land): ?><th class="text-right">รวม (ไร่)</th><th class="text-right">MOU</th><th class="text-right">ส่วนกลาง</th><th class="text-right">ไม่ใช่ทั้งสอง</th><th class="text-right">ผลผลิต/ปี</th><th class="text-right">รายได้/ปี (บาท)</th><?php endif ?>
                    <?php if (Participation::has($k, 'school')): ?><th>โรงเรียน</th><?php endif ?>
                    <th>หมายเหตุ</th><?php if ($canEdit): ?><th></th><?php endif ?>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr<?= $i >= 50 ? ' x-show="all" x-cloak' : '' ?>>
                        <td class="num"><?= esc($r['sample_code']) ?></td><td class="font-medium"><?= esc($r['name']) ?></td><td class="text-xs">ม.<?= (int) $r['moo_no'] ?> <?= esc($r['subvillage_name_th']) ?></td>
                        <td class="text-right num"><?= (int) $r['age'] ?></td><td><?= esc($r['gender']) ?></td>
                        <?php if (Participation::has($k, 'registry')): ?><td class="text-xs"><?= esc($r['registry']) ?></td><?php endif ?>
                        <?php if (Participation::has($k, 'crops')): ?><td><?= esc($r['crops'] ?? '—') ?></td><?php endif ?>
                        <?php if ($land): ?>
                            <td class="text-right num font-semibold"><?= $n2($r['rai_total']) ?></td><td class="text-right num"><?= $n2($r['rai_mou']) ?></td><td class="text-right num"><?= $n2($r['rai_common']) ?></td><td class="text-right num"><?= $n2($r['rai_other']) ?></td>
                            <td class="text-right num"><?= $r['yield_qty'] === null ? '—' : $n2($r['yield_qty']) . ' ' . esc($r['yield_unit'] ?? '') ?></td><td class="text-right num"><?= $r['income_year'] === null ? '—' : nf($r['income_year']) ?></td>
                        <?php endif ?>
                        <?php if (Participation::has($k, 'school')): ?><td><?= esc($r['school_name'] ?? '—') ?></td><?php endif ?>
                        <td class="text-xs muted max-w-[16rem]"><?= esc($r['note'] ?? '') ?></td>
                        <?php if ($canEdit): ?><td class="whitespace-nowrap text-right">
                            <button class="text-sm underline" @click='openForm(<?= json_encode($k) ?>, <?= json_encode(['resident_id' => (int) $r['resident_id'], 'label' => $r['sample_code'] . ' · ' . $r['name'], 'rai_total' => $r['rai_total'], 'rai_mou' => $r['rai_mou'], 'rai_common' => $r['rai_common'], 'rai_other' => $r['rai_other'], 'yield_qty' => $r['yield_qty'], 'yield_unit' => $r['yield_unit'], 'income_year' => $r['income_year'], 'crops' => $r['crops'], 'school_name' => $r['school_name'], 'note' => $r['note']], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_TAG) ?>)'>แก้ไข</button>
                            <form method="post" action="<?= site_url('participation/' . $r['id'] . '/delete') ?>" class="inline" onsubmit="return confirm('นำออกจากโครงการ?')"><?= csrf_field() ?><button class="text-sm underline ml-2" style="color:var(--crit)">นำออก</button></form>
                        </td><?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if (! $rows): ?><tr><td colspan="16" class="text-center muted py-8">ยังไม่มีผู้เข้าร่วมโครงการ<?= esc($label) ?><?= $canEdit ? ' — กด “เพิ่มผู้เข้าร่วม”' : '' ?></td></tr><?php endif ?>
                </tbody>
            </table></div>
            <?php if (count($rows) > 50): ?><div class="p-3 text-center" x-show="!all"><button type="button" class="btn-ghost !py-1.5" @click="all = true">แสดงทั้งหมด <?= count($rows) ?> คน</button></div><?php endif ?>
        </section>
    <?php endforeach ?>

    <?php if ($canEdit): ?>
    <!-- ฟอร์มเพิ่ม/แก้ไขผู้เข้าร่วม -->
    <div x-show="form" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4" @keydown.escape.window="form = null" @click.self="form = null">
        <form method="post" action="<?= site_url('participation/save') ?>" class="card card-pad w-full max-w-xl max-h-[92vh] overflow-y-auto" x-show="form">
            <?= csrf_field() ?>
            <input type="hidden" name="project_key" :value="form?.key">
            <input type="hidden" name="resident_id" :value="form?.resident_id">
            <h3 class="card-title" x-text="'โครงการ' + (form ? projects[form.key].label : '')"></h3>

            <div class="mt-4">
                <label class="label">ผู้เข้าร่วม (ค้นหารหัส / ชื่อ / นามสกุล)</label>
                <template x-if="form && form.resident_id"><div class="flex items-center justify-between gap-2 rounded-lg p-2.5 surface-2 text-sm"><span x-text="form.label"></span><button type="button" class="underline text-xs" x-show="!form.edit" @click="form.resident_id = null">เปลี่ยน</button></div></template>
                <template x-if="form && !form.resident_id">
                    <div>
                        <input type="search" class="input" x-model.debounce.300ms="q" @input.debounce.300ms="search()" placeholder="พิมพ์อย่างน้อย 2 ตัวอักษร" autocomplete="off">
                        <ul class="mt-1 rounded-lg border hairline divide-y max-h-56 overflow-y-auto" x-show="hits.length">
                            <template x-for="h in hits" :key="h.id"><li><button type="button" class="w-full text-left px-3 py-2 text-sm hover:bg-[var(--surface-2)]" @click="form.resident_id = h.id; form.label = h.label; hits = []" x-text="h.label"></button></li></template>
                        </ul>
                    </div>
                </template>
            </div>

            <template x-if="form && projects[form.key].f.includes('crops')">
                <div class="mt-3"><label class="label">สิ่งที่เพาะปลูก</label><input name="crops" class="input" maxlength="255" :value="form.crops" placeholder="เช่น ข้าว, ข้าวโพด, พริก"></div>
            </template>
            <template x-if="form && projects[form.key].f.includes('land')">
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="col-span-2 text-xs muted">พื้นที่ (ไร่) — ถ้าไม่กรอกช่อง “รวม” ระบบจะรวมจาก 3 ช่องย่อยให้</div>
                    <div><label class="label">จำนวนทั้งหมด (ไร่)</label><input name="rai_total" type="number" step="0.01" min="0" class="input num" :value="form.rai_total"></div>
                    <div><label class="label">พื้นที่ MOU (ไร่)</label><input name="rai_mou" type="number" step="0.01" min="0" class="input num" :value="form.rai_mou"></div>
                    <div><label class="label">ที่ดินส่วนกลาง (ไร่)</label><input name="rai_common" type="number" step="0.01" min="0" class="input num" :value="form.rai_common"></div>
                    <div><label class="label">ไม่ใช่ส่วนกลางและ MOU (ไร่)</label><input name="rai_other" type="number" step="0.01" min="0" class="input num" :value="form.rai_other"></div>
                    <div><label class="label">ปริมาณผลผลิตต่อปี</label><input name="yield_qty" type="number" step="0.01" min="0" class="input num" :value="form.yield_qty"></div>
                    <div><label class="label">หน่วย</label><input name="yield_unit" class="input" maxlength="30" :value="form.yield_unit || 'กก.'"></div>
                    <div class="col-span-2"><label class="label">รายได้ต่อปี (บาท)</label><input name="income_year" type="number" step="1" min="0" class="input num" :value="form.income_year"></div>
                </div>
            </template>
            <template x-if="form && projects[form.key].f.includes('school')">
                <div class="mt-3"><label class="label">ชื่อโรงเรียน</label><input name="school_name" class="input" maxlength="200" :value="form.school_name"></div>
            </template>
            <template x-if="form && projects[form.key].f.includes('registry')">
                <p class="mt-3 text-xs muted">สถานะทางทะเบียนดึงจากข้อมูลประชากรรายบุคคลอัตโนมัติ</p>
            </template>
            <div class="mt-3"><label class="label">หมายเหตุ</label><textarea name="note" rows="2" maxlength="500" class="input" x-text="form?.note || ''"></textarea></div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="btn-ghost" @click="form = null">ยกเลิก</button>
                <button class="btn-primary" :disabled="!form?.resident_id"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
            </div>
        </form>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($hasData): ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script>
const PJ = <?= json_encode($pj, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
(function () {
  const { axis, noGrid, nf } = Charts.util;
  const pal = (c) => [c.s1, c.s2, c.s3, c.s4, c.s5, c.s6, c.s7, c.s8];
  const hbar = (c, labels, datasets, unit, opts = {}) => ({
    type: 'bar',
    data: { labels, datasets: datasets.map((d) => Object.assign({ borderColor: c.surface, borderWidth: { right: 2 }, borderRadius: 0, barPercentage: 0.8, categoryPercentage: 0.9 }, d)) },
    options: Object.assign({
      indexAxis: 'y', interaction: { mode: 'index', intersect: false },
      plugins: { tooltip: { callbacks: { label: (i) => i.dataset.label + ': ' + nf(i.raw, unit === 'ไร่' ? 2 : 0) + ' ' + unit, footer: (it) => 'รวม ' + nf(it.reduce((s, i) => s + i.raw, 0), unit === 'ไร่' ? 2 : 0) + ' ' + unit } } },
      scales: { x: axis(c, { stacked: true, beginAtZero: true, ticks: { color: c.text2 } }), y: noGrid(c, { stacked: true, ticks: { color: c.text, font: { size: 11 } } }) },
    }, opts),
  });
  const landKeys = Object.keys(PJ.land);
  Charts.extend({
    pjMoo(d, c) {
      const cfg = hbar(c, PJ.labels, PJ.moos.map((m, j) => ({ label: 'หมู่ที่ ' + m, data: PJ.keys.map((k) => PJ.byMoo[k][j]), backgroundColor: pal(c)[j] })), 'คน');
      cfg.$meta = 'ผู้เข้าร่วม · ' + nf(PJ.keys.reduce((s, k) => s + PJ.byMoo[k].reduce((a, b) => a + b, 0), 0)) + ' คน-โครงการ';
      return cfg;
    },
    pjSub(d, c) {
      return hbar(c, PJ.subs, PJ.keys.map((k, i) => ({ label: PJ.labels[i], data: PJ.bySub[k], backgroundColor: pal(c)[i] })), 'คน');
    },
    pjLand(d, c) {
      const names = landKeys.map((k) => PJ.labels[PJ.keys.indexOf(k)]);
      return hbar(c, names, [['พื้นที่ MOU', c.s1], ['ที่ดินส่วนกลาง', c.s3], ['ไม่ใช่ส่วนกลางและ MOU', c.s4]].map(([l, col], j) => ({ label: l, data: landKeys.map((k) => PJ.land[k][j]), backgroundColor: col })), 'ไร่');
    },
    pjIncome(d, c) {
      const names = landKeys.map((k) => PJ.labels[PJ.keys.indexOf(k)]);
      return {
        type: 'bar',
        data: { labels: names, datasets: PJ.moos.map((m, j) => ({ label: 'หมู่ที่ ' + m, data: landKeys.map((k) => PJ.income[k][j]), backgroundColor: pal(c)[j], borderRadius: 3, maxBarThickness: 34 })) },
        options: {
          interaction: { mode: 'index', intersect: false },
          plugins: { tooltip: { callbacks: { label: (i) => i.dataset.label + ': ' + nf(i.raw) + ' บาท/ปี' } } },
          scales: { x: noGrid(c, { ticks: { color: c.text } }), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, callback: (v) => v >= 1e6 ? nf(v / 1e6, 1) + ' ล้าน' : nf(v) } }) },
        },
      };
    },
    pjSex(d, c) {
      const tot = PJ.keys.map((k) => (PJ.male[k] + PJ.female[k]) || 1);
      const ds = [['ชาย', PJ.male, c.s1], ['หญิง', PJ.female, c.s6]].map(([l, src, col]) => ({ label: l, data: PJ.keys.map((k, i) => +(src[k] / tot[i] * 100).toFixed(1)), raw: PJ.keys.map((k) => src[k]), backgroundColor: col }));
      const cfg = hbar(c, PJ.labels, ds, '%');
      cfg.options.scales.x.max = 100;
      cfg.options.scales.x.ticks.callback = (v) => v + '%';
      cfg.options.plugins.tooltip.callbacks = { label: (i) => i.dataset.label + ': ' + nf(i.dataset.raw[i.dataIndex]) + ' คน (' + i.raw + '%)' };
      return cfg;
    },
  });
  document.addEventListener('DOMContentLoaded', () => Charts.lazy(PJ));
})();
</script>
<?php endif ?>
<script>
function participation() {
    return {
        tab: 'nawruam', form: null, q: '', hits: [],
        projects: <?= json_encode(array_map(static fn ($p) => ['label' => $p[0], 'f' => $p[2]], $P), JSON_UNESCAPED_UNICODE) ?>,
        go(k) { this.tab = k; history.replaceState(null, '', '#' + k); },
        openForm(key, data) { this.q = ''; this.hits = []; this.form = Object.assign({ key, resident_id: null, label: '', edit: !!data }, data || {}); },
        async search() {
            if (this.q.trim().length < 2) { this.hits = []; return; }
            try { this.hits = await App.api('participation/search?q=' + encodeURIComponent(this.q.trim())); } catch (e) { this.hits = []; }
        },
    };
}
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\Energy;

$k     = $e['kpi'];
$hh    = max(1, $k['hh']);
$pc    = static fn ($n, $d) => $d > 0 ? nf($n / $d * 100, 1) : '0.0';
$solar = $k['solar_home'] + $k['microgrid'];
$sys   = max(1, $k['working'] + $k['partial'] + $k['broken']);
$isAdmin = can('super_admin');
$canArea = can('super_admin', 'registrar_analyst');
$grid0   = count(array_filter($e['sub'], static fn ($s) => $s['grid_status'] === 'none'));
?>
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-xl sm:text-2xl font-semibold">พลังงานและการเข้าถึงไฟฟ้า</h2>
        <p class="text-sm muted mt-1">ไฟฟ้าจาก กฟภ. ยังเข้าไม่ถึงพื้นที่ · แหล่งไฟฟ้าหลักคือโซลาร์เซลล์ครัวเรือนและไมโครกริดชุมชน · <?= nf($k['hh']) ?> ครัวเรือน <?= nf($k['people']) ?> คน</p>
    </div>
    <a href="<?= site_url('gis-map') ?>" class="btn-ghost"><?= icon('map', 'w-4 h-4') ?>ดูบนแผนที่</a>
</div>

<?php if ($k['synthetic']): ?>
    <div class="mt-4 rounded-lg border px-4 py-2.5 text-sm flex items-start gap-2.5" style="border-color:color-mix(in srgb,var(--warn) 45%,transparent);background:color-mix(in srgb,var(--warn) 7%,var(--surface))" role="note">
        <?= icon('info', 'w-4 h-4 mt-0.5 shrink-0') ?>
        <span><b>ข้อมูลตัวอย่าง:</b> สภาพระบบ ชั่วโมงไฟ แบตเตอรี่ ปีที่ติดตั้ง และระยะถึงสายส่ง ของ <?= nf($k['synthetic']) ?> ครัวเรือนเป็นค่าสังเคราะห์เพื่อสาธิต · แหล่งไฟฟ้า (โซลาร์/ไมโครกริด/ไม่มี) มาจากทะเบียน · แก้เป็นข้อมูลจริงได้ที่หน้าครัวเรือนแต่ละหลัง</span>
    </div>
<?php endif ?>

<!-- บริบทพื้นที่ -->
<section class="card card-pad mt-4" x-data="{ edit: false }"<?= hide_attr('energy.context', 'บริบทพื้นที่ (ที่ดิน ไฟ น้ำ ถนน)') ?>>
    <div class="flex items-start justify-between gap-3">
        <div><h3 class="card-title">บริบทพื้นที่</h3><p class="card-sub"><?= esc($b['area_source']) ?></p></div>
        <?php if ($isAdmin): ?><button type="button" class="chip" @click="edit = !edit" x-text="edit ? 'ยกเลิก' : 'แก้ไข'"></button><?php endif ?>
    </div>
    <dl class="mt-4 grid sm:grid-cols-2 xl:grid-cols-4 gap-3" x-show="!edit">
        <?php foreach ($ctx as [$ic, $l, $v]): ?>
            <div class="rounded-lg border hairline p-3.5 flex gap-3">
                <span class="w-9 h-9 rounded-md grid place-items-center shrink-0 surface-2" style="color:var(--brand)"><?= icon($ic, 'w-5 h-5') ?></span>
                <div class="min-w-0"><dt class="text-xs muted"><?= $l ?></dt><dd class="text-sm font-medium leading-snug mt-0.5"><?= esc($v ?: '—') ?></dd></div>
            </div>
        <?php endforeach ?>
    </dl>
    <?php if ($isAdmin): ?>
        <form x-show="edit" x-cloak method="post" action="<?= site_url('energy/context') ?>" class="mt-4 grid sm:grid-cols-2 gap-3">
            <?= csrf_field() ?>
            <?php foreach (['area_land' => 'ที่ดิน', 'area_power' => 'ไฟฟ้า', 'area_water' => 'น้ำใช้', 'area_road' => 'ถนน', 'area_source' => 'ที่มาของข้อมูล'] as $f => $l): ?>
                <div class="<?= $f === 'area_source' ? 'sm:col-span-2' : '' ?>"><label class="label"><?= $l ?></label><input name="<?= $f ?>" value="<?= esc($b[$f]) ?>" maxlength="300" class="input"></div>
            <?php endforeach ?>
            <div class="sm:col-span-2 flex justify-end"><button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึก</button></div>
        </form>
    <?php endif ?>
</section>

<!-- ตัวเลขสำคัญ -->
<section<?= hide_attr('energy.kpis', 'ตัวเลขสำคัญ') ?> class="mt-4 grid grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-3">
    <?php foreach ([
        ['ไฟฟ้า กฟภ. เข้าถึง', nf($k['grid_hh']), 'ครัวเรือน', $grid0 === count($e['sub']) ? 'ไม่มีสายส่งในทุกกลุ่มบ้าน (' . $grid0 . '/' . count($e['sub']) . ')' : $pc($k['grid_hh'], $hh) . '% ของครัวเรือน', 'var(--crit)'],
        ['ใช้โซลาร์เซลล์', nf($solar), 'ครัวเรือน', $pc($solar, $hh) . '% · ครัวเรือน ' . nf($k['solar_home']) . ' · ไมโครกริด ' . nf($k['microgrid']), 'var(--text)'],
        ['ไม่มีไฟฟ้าเลย', nf($k['none']), 'ครัวเรือน', $pc($k['none'], $hh) . '% ของครัวเรือน', 'var(--crit)'],
        ['ระบบชำรุด/ใช้ไม่ได้', nf($k['broken']), 'ครัวเรือน', $pc($k['broken'], $sys) . '% ของบ้านที่มีระบบ · ไฟไม่พอ ' . nf($k['partial']), 'var(--warn)'],
        ['คนที่ไม่มีไฟใช้', nf($k['people_dark']), 'คน', 'อยู่ในบ้านที่ไม่มีไฟฟ้าหรือระบบเสีย', 'var(--crit)'],
        ['มีไฟใช้ได้เฉลี่ย', $k['avg_hours'] === null ? '—' : nf($k['avg_hours'], 1), 'ชม./วัน', 'เฉพาะบ้านที่มีระบบ (รวมระบบที่เสีย = 0 ชม.)', 'var(--text)'],
    ] as [$l, $v, $u, $sub, $col]): ?>
        <div class="card p-4">
            <div class="text-xs muted"><?= $l ?></div>
            <div class="mt-1 text-2xl font-semibold num" style="color:<?= $col ?>"><?= $v ?> <span class="text-xs font-normal muted"><?= $u ?></span></div>
            <div class="mt-1 text-[11px] muted leading-snug"><?= $sub ?></div>
        </div>
    <?php endforeach ?>
</section>

<!-- กราฟ -->
<section class="mt-4 grid xl:grid-cols-2 gap-4">
    <?= chart_card('enSource', 'แต่ละกลุ่มบ้านได้ไฟฟ้าจากแหล่งใด?', [
        'tag' => 'พลังงาน', 'icon' => 'bolt', 'h' => 'h-80',
        'q' => 'สัดส่วนครัวเรือนตามแหล่งไฟฟ้าหลัก (100% ต่อกลุ่มบ้าน)',
        'read' => 'แต่ละแถวคือหนึ่งกลุ่มบ้าน ความยาวแต่ละสีคือร้อยละของครัวเรือน · ไม่มีแหล่งไฟฟ้า กฟภ. ในทุกกลุ่มบ้าน จึงไม่มีในกราฟ',
        'x' => 'ร้อยละของครัวเรือน',
    ]) ?>
    <?= chart_card('enStatus', 'ระบบโซลาร์ที่มีอยู่ ยังใช้งานได้หรือไม่?', [
        'tag' => 'พลังงาน', 'icon' => 'bolt', 'h' => 'h-80', 'tone' => 'warn',
        'q' => 'สภาพระบบของบ้านที่มีโซลาร์เซลล์หรือต่อไมโครกริด (100% ต่อกลุ่มบ้าน)',
        'read' => '“ใช้ได้บางส่วน” คือมีไฟแต่ไม่พอใช้ เช่น แบตเตอรี่เสื่อม · “ชำรุด” คือใช้ไม่ได้เลย',
        'x' => 'ร้อยละของบ้านที่มีระบบ',
    ]) ?>
    <?= chart_card('enHours', 'มีไฟใช้ได้วันละกี่ชั่วโมง?', [
        'tag' => 'พลังงาน', 'icon' => 'clock', 'h' => 'h-72',
        'q' => 'จำนวนครัวเรือนที่มีระบบ แยกตามชั่วโมงที่มีไฟใช้ได้ต่อวัน',
        'y' => 'ครัวเรือน', 'x' => 'ชั่วโมงต่อวัน',
    ]) ?>
    <?= chart_card('enUses', 'ใช้ไฟฟ้าทำอะไรบ้าง?', [
        'tag' => 'พลังงาน', 'icon' => 'bulb', 'h' => 'h-72',
        'q' => 'ร้อยละของบ้านที่มีระบบ ที่ใช้ไฟฟ้ากับแต่ละกิจกรรม (ตอบได้หลายข้อ)',
        'x' => 'ร้อยละของบ้านที่มีระบบ',
    ]) ?>
</section>

<!-- รายกลุ่มบ้าน -->
<section id="area" class="card mt-4 overflow-hidden" x-data="{ ed: null }"<?= hide_attr('energy.area', 'ตารางรายกลุ่มบ้าน') ?>>
    <div class="card-pad pb-3">
        <h3 class="card-title">การเข้าถึงไฟฟ้ารายกลุ่มบ้าน</h3>
        <p class="card-sub">สถานะสายส่ง กฟภ. ระยะถึงแนวสายส่งที่ใกล้ที่สุด ไมโครกริดชุมชน และข้อจำกัด<?= $canArea ? ' · กด “แก้ไข” เพื่อบันทึกข้อมูลจริงของกลุ่มบ้าน' : '' ?></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[980px]" data-tbl="energy-area">
            <thead class="surface-2"><tr class="text-left text-xs muted">
                <th class="px-4 py-2 font-medium">กลุ่มบ้าน</th><th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_hh', 'รายกลุ่มบ้าน › ครัวเรือน') ?>>ครัวเรือน</th><th class="px-3 py-2 font-medium"<?= col_attr('energy.a_pea', 'รายกลุ่มบ้าน › ไฟฟ้า กฟภ.') ?>>ไฟฟ้า กฟภ.</th>
                <th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_grid', 'รายกลุ่มบ้าน › ถึงสายส่ง') ?>>ถึงสายส่ง</th><th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_solar', 'รายกลุ่มบ้าน › โซลาร์ครัวเรือน') ?>>โซลาร์ครัวเรือน</th><th class="px-3 py-2 font-medium"<?= col_attr('energy.a_micro', 'รายกลุ่มบ้าน › ไมโครกริด') ?>>ไมโครกริด</th>
                <th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_none', 'รายกลุ่มบ้าน › ไม่มีไฟ') ?>>ไม่มีไฟ</th><th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_broken', 'รายกลุ่มบ้าน › ระบบชำรุด') ?>>ระบบชำรุด</th><th class="px-3 py-2 font-medium text-right"<?= col_attr('energy.a_hours', 'รายกลุ่มบ้าน › ชม./วัน') ?>>ชม./วัน</th>
                <th class="px-3 py-2 font-medium"<?= col_attr('energy.a_limit', 'รายกลุ่มบ้าน › ข้อจำกัด') ?>>ข้อจำกัด</th><?php if ($canArea): ?><th class="px-3 py-2"></th><?php endif ?>
            </tr></thead>
            <tbody>
            <?php foreach ($e['sub'] as $s): $sysN = $s['working'] + $s['partial'] + $s['broken']; ?>
                <tr class="border-t hairline align-top">
                    <td class="px-4 py-2.5 whitespace-nowrap"><b>ม.<?= $s['moo'] ?></b> <?= esc($s['name']) ?></td>
                    <td class="px-3 py-2.5 text-right num"><?= nf($s['hh']) ?></td>
                    <td class="px-3 py-2.5 whitespace-nowrap"><span style="color:<?= $s['grid_status'] === 'none' ? 'var(--crit)' : 'var(--text)' ?>"><?= esc(Energy::GRID[$s['grid_status']] ?? '') ?></span></td>
                    <td class="px-3 py-2.5 text-right num"><?= $s['grid_km'] === null ? '<span class="muted">—</span>' : nf($s['grid_km'], 1) . ' กม.' ?></td>
                    <td class="px-3 py-2.5 text-right num"><?= $pc($s['solar_home'], $s['hh']) ?>%</td>
                    <td class="px-3 py-2.5"><?= $s['mg_status'] && $s['mg_status'] !== 'none' ? ($s['mg_kw'] ? nf($s['mg_kw'], 1) . ' kW · ' : '') . esc(Energy::STATUS[$s['mg_status']]) . ' <span class="muted text-xs">(' . nf($s['microgrid']) . ' หลัง)</span>' : '<span class="muted">ไม่มี</span>' ?></td>
                    <td class="px-3 py-2.5 text-right num" style="color:<?= $s['none'] ? 'var(--crit)' : 'inherit' ?>"><?= $pc($s['none'], $s['hh']) ?>%</td>
                    <td class="px-3 py-2.5 text-right num" style="color:<?= $s['broken'] ? 'var(--warn)' : 'inherit' ?>"><?= $pc($s['broken'], $sysN) ?>%</td>
                    <td class="px-3 py-2.5 text-right num"><?= $s['hours_n'] ? nf($s['hours_sum'] / $s['hours_n'], 1) : '—' ?></td>
                    <td class="px-3 py-2.5 text-xs muted max-w-[260px]"><?= esc($s['note'] ?: '—') ?><?= $s['area_synthetic'] ? ' <span class="whitespace-nowrap">(ค่าตัวอย่าง)</span>' : '' ?></td>
                    <?php if ($canArea): ?><td class="px-3 py-2.5"><button type="button" class="chip" @click="ed = ed === <?= $s['id'] ?> ? null : <?= $s['id'] ?>">แก้ไข</button></td><?php endif ?>
                </tr>
                <?php if ($canArea): ?>
                <tr x-show="ed === <?= $s['id'] ?>" x-cloak class="surface-2">
                    <td colspan="11" class="px-4 py-3">
                        <form method="post" action="<?= site_url('energy/area/' . $s['id']) ?>" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                            <?= csrf_field() ?>
                            <div><label class="label">ไฟฟ้า กฟภ.</label><select name="grid_status" class="input"><?php foreach (Energy::GRID as $gk => $gl): ?><option value="<?= $gk ?>" <?= $s['grid_status'] === $gk ? 'selected' : '' ?>><?= $gl ?></option><?php endforeach ?></select></div>
                            <div><label class="label">ระยะถึงสายส่ง (กม.)</label><input name="grid_distance_km" type="number" step="0.1" min="0" value="<?= $s['grid_km'] ?>" class="input num"></div>
                            <div><label class="label">ไมโครกริด (kW)</label><input name="microgrid_kw" type="number" step="0.1" min="0" value="<?= $s['mg_kw'] ?>" class="input num"></div>
                            <div><label class="label">สภาพไมโครกริด</label><select name="microgrid_status" class="input"><?php foreach (Energy::STATUS as $sk => $sl): ?><option value="<?= $sk ?>" <?= ($s['mg_status'] ?? 'none') === $sk ? 'selected' : '' ?>><?= $sk === 'none' ? 'ไม่มีไมโครกริด' : $sl ?></option><?php endforeach ?></select></div>
                            <div class="lg:col-span-2"><label class="label">ข้อจำกัด/หมายเหตุ</label><input name="constraint_note" value="<?= esc($s['note']) ?>" maxlength="500" class="input"></div>
                            <div class="sm:col-span-2 lg:col-span-6 flex justify-end gap-2"><button type="button" class="btn-ghost" @click="ed = null">ยกเลิก</button><button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึก</button></div>
                        </form>
                    </td>
                </tr>
                <?php endif ?>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ครัวเรือนที่ต้องช่วยเหลือ -->
<section class="card mt-4" x-data="energyNeeds()"<?= hide_attr('energy.needs', 'ครัวเรือนที่ต้องช่วยเหลือ') ?>>
    <div class="card-pad pb-3 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h3 class="card-title">ครัวเรือนที่ต้องช่วยเหลือด้านไฟฟ้า</h3>
            <p class="card-sub">ไม่มีไฟฟ้า · ระบบชำรุด · มีไฟใช้ได้ไม่เกิน 2 ชม./วัน — เรียงตามจำนวนสมาชิกกลุ่มวิกฤตในบ้าน</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <?php foreach (['' => 'ทั้งหมด', 'none' => 'ไม่มีไฟฟ้า', 'broken' => 'ระบบชำรุด', 'low' => 'ไฟไม่พอ'] as $rk => $rl): ?>
                <button type="button" class="chip" :class="r === '<?= $rk ?>' && 'active'" @click="r = '<?= $rk ?>'; lim = 30"><?= $rl ?> <span class="num muted" x-text="count('<?= $rk ?>')"></span></button>
            <?php endforeach ?>
            <select class="input !w-auto !py-1.5 text-sm" x-model.number="sub" @change="lim = 30" aria-label="กลุ่มบ้าน">
                <option value="0">ทุกกลุ่มบ้าน</option>
                <?php foreach ($e['sub'] as $s): ?><option value="<?= $s['id'] ?>">ม.<?= $s['moo'] ?> <?= esc($s['name']) ?></option><?php endforeach ?>
            </select>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[720px]">
            <thead class="surface-2"><tr class="text-left text-xs muted"><th class="px-4 py-2 font-medium">บ้าน</th><th class="px-3 py-2 font-medium">หัวหน้าครัวเรือน</th><th class="px-3 py-2 font-medium text-right">สมาชิก</th><th class="px-3 py-2 font-medium">ปัญหา</th><th class="px-3 py-2"></th></tr></thead>
            <tbody>
                <template x-for="h in list().slice(0, lim)" :key="h.id">
                    <tr class="border-t hairline">
                        <td class="px-4 py-2.5"><b x-text="h.house_no + '/ม.' + h.moo"></b><div class="text-xs muted" x-text="h.sub + ' · ' + h.code"></div></td>
                        <td class="px-3 py-2.5" x-text="h.head"></td>
                        <td class="px-3 py-2.5 text-right num"><span x-text="h.n"></span> คน<span x-show="h.red" class="text-xs" style="color:var(--crit)" x-text="' · วิกฤต ' + h.red"></span></td>
                        <td class="px-3 py-2.5"><span class="text-xs px-2 py-0.5 rounded border hairline" :style="'color:' + RC[h.reason]" x-text="RL[h.reason] + (h.reason === 'low' ? ' (' + h.hours + ' ชม./วัน)' : '')"></span></td>
                        <td class="px-3 py-2.5 text-right"><a class="chip" :href="'<?= site_url('households') ?>/' + h.id + '#energy'">เปิดบ้าน</a></td>
                    </tr>
                </template>
                <tr x-show="!list().length"><td colspan="5" class="px-4 py-8 text-center muted">ไม่พบครัวเรือนตามเงื่อนไข</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-pad pt-3 flex items-center justify-between text-sm" x-show="list().length > lim"><span class="muted" x-text="'แสดง ' + lim + ' จาก ' + list().length + ' ครัวเรือน'"></span><button type="button" class="btn-ghost" @click="lim += 50">แสดงเพิ่ม</button></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script src="<?= base_url('assets/js/energy-charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/energy-charts.js') ?>"></script>
<script>
const EN = <?= json_encode(['sub' => $e['sub'], 'hist' => $e['hist'], 'uses' => $e['uses'], 'useLabels' => Energy::USES, 'kpi' => $e['kpi']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const NEEDS = <?= json_encode($e['needs'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const RL = { none: 'ไม่มีไฟฟ้า', broken: 'ระบบชำรุด', low: 'ไฟไม่พอ' }, RC = { none: 'var(--crit)', broken: 'var(--warn)', low: 'var(--text-2)' };
function energyNeeds() {
    return {
        r: '', sub: 0, lim: 30,
        list() { return NEEDS.filter((h) => (!this.r || h.reason === this.r) && (!this.sub || h.sub_id === this.sub)); },
        count(k) { return NEEDS.filter((h) => (!k || h.reason === k) && (!this.sub || h.sub_id === this.sub)).length; },
    };
}
document.addEventListener('DOMContentLoaded', () => Charts.lazy(EN));
</script>
<?= $this->endSection() ?>

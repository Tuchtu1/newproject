<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div x-data="gis()" class="relative -mx-4 sm:-mx-6 xl:-mx-8 -my-5 md:-my-6">
    <div id="gis-map" class="h-[calc(100dvh-56px-64px)] md:h-[calc(100dvh-64px)] min-h-[320px] w-full"></div>

    <!-- layer panel -->
    <div class="absolute z-10 top-3 left-3 right-3 sm:right-auto sm:w-80 space-y-3 pointer-events-none">
        <div class="card p-4 pointer-events-auto" x-data="{open: window.innerWidth >= 640 && window.innerHeight >= 600}">
            <button @click="open=!open" class="w-full flex items-center justify-between">
                <span class="flex items-center gap-2 font-semibold text-sm"><?= icon('layers', 'w-4 h-4 text-sbpac-500') ?>ชั้นข้อมูลแผนที่ (Layer Switcher)</span>
                <span class="muted text-xs" x-text="open ? 'ซ่อน' : 'แสดง'"></span>
            </button>
            <div x-show="open" x-transition class="mt-3 space-y-3">
                <div>
                    <div class="text-[11px] muted mb-1.5">ชั้นที่ 1 · หมุดครัวเรือน <?= nf($s['reg_households']) ?> หลัง (สีตามสมาชิกที่เปราะบางที่สุด · ตัวเลข = จำนวนคน)</div>
                    <?php foreach ([['red', 'วิกฤต', '#dc3c3d', $s['tier']['red']], ['yellow', 'เฝ้าระวัง', '#fbb315', $s['tier']['yellow']], ['green', 'ปกติ', '#0aac23', $s['tier']['green']]] as [$k, $l, $c, $cnt]): ?>
                        <label class="flex items-center gap-3 py-1 cursor-pointer text-sm">
                            <input type="checkbox" class="rounded text-sbpac-600" x-model="on.<?= $k ?>" @change="api.toggle('<?= $k ?>', on.<?= $k ?>)">
                            <span class="w-3 h-3 rounded-full <?= $k === 'red' ? '' : '' ?>" style="background:<?= $c ?>"></span>
                            <span class="flex-1"><?= $l ?></span><span class="muted num"><?= $cnt ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
                <div class="border-t hairline pt-3">
                    <label class="flex items-center gap-3 py-1 cursor-pointer text-sm">
                        <input type="checkbox" class="rounded text-sbpac-600" x-model="on.landmarks" @change="api.toggle('landmarks', on.landmarks)">
                        <span>📍</span><span class="flex-1">ชั้นที่ 2 · สถานที่สำคัญ</span><span class="muted num"><?= $s['landmarks'] ?></span>
                    </label>
                    <label class="flex items-center gap-3 py-1 cursor-pointer text-sm">
                        <input type="checkbox" class="rounded text-sbpac-600" x-model="on.hazards" @change="api.toggle('hazards', on.hazards)">
                        <span>⚠️</span><span class="flex-1">ชั้นที่ 3 · จุดเสี่ยงภัย/แนวกันไฟ</span><span class="muted num"><?= count($s['hazards']) ?></span>
                    </label>
                    <label class="flex items-center gap-3 py-1 cursor-pointer text-sm">
                        <input type="checkbox" class="rounded text-sbpac-600" x-model="on.villages" @change="api.toggle('villages', on.villages)">
                        <span>🏘️</span><span class="flex-1">ป้ายชื่อกลุ่มบ้าน</span>
                    </label>
                    <label class="flex items-center gap-3 py-1 cursor-pointer text-sm">
                        <input type="checkbox" class="rounded text-sbpac-600" x-model="on.boundaries" @change="api.toggle('boundaries', on.boundaries)">
                        <span>▱</span><span class="flex-1">ขอบเขตแปลงกลุ่มบ้าน</span><span class="muted num"><?= $boundaryCount ? $boundaryCount . '/' . $subCount : '—' ?></span>
                    </label>
                    <?php if (can('super_admin', 'registrar_analyst')): ?>
                        <a href="<?= site_url('gis-map/boundaries') ?>" class="text-xs underline muted">วาด / นำเข้าขอบเขตแปลง →</a>
                    <?php endif ?>
                </div>
                <div class="border-t hairline pt-3">
                    <label class="text-[11px] muted mb-1.5 block" for="ind-sel">ระบายสีตัวชี้วัดรายกลุ่มบ้าน</label>
                    <select id="ind-sel" class="input !py-1.5 text-sm" x-model="ind" @change="setInd()">
                        <option value="">— ไม่แสดง —</option>
                        <?php foreach (\App\Libraries\Monitoring::targets() as $k => $t): if ($k === 'school') continue; ?><option value="<?= $k ?>"><?= esc($t['label']) ?></option><?php endforeach ?>
                    </select>
                    <div x-show="ind" x-cloak class="mt-2 text-[11px] muted leading-relaxed">ซ่อนหมุดครัวเรือนชั่วคราว (เลือก “ไม่แสดง” เพื่อคืนค่า) · 
                        <span x-text="indInfo && indInfo.polygons ? ('ระบายสีตามขอบเขตแปลง ' + indInfo.polygons + '/' + indInfo.total + ' กลุ่มบ้าน' + (indInfo.polygons < indInfo.total ? ' (ที่เหลือใช้วงกลม ขนาด = จำนวนคน)' : '')) : 'ขนาดวง = จำนวนคน'"></span> · <span style="color:var(--good)">●</span> ถึงเป้า <span style="color:var(--warn)">●</span> ใกล้เป้า <span style="color:var(--crit)">●</span> ห่างเป้า
                        <span x-show="indInfo && indInfo.target !== null" x-text="'(เป้า ' + (indInfo?.direction === 'down' ? '≤ ' : '≥ ') + indInfo?.target + '%)'"></span>
                    </div>
                </div>
                <div class="border-t hairline pt-3">
                    <div class="text-[11px] muted mb-1.5">แผนที่ฐาน</div>
                    <div class="grid grid-cols-3 gap-1.5">
                        <template x-for="b in [['street','ถนน'],['satellite','ดาวเทียม'],['dark','กลางคืน']]" :key="b[0]">
                            <button class="chip justify-center" :class="base === b[0] && 'active'" @click="base = b[0]; api.base(b[0])" x-text="b[1]"></button>
                        </template>
                    </div>
                </div>
                <div class="border-t hairline pt-3">
                    <div class="text-[11px] muted mb-1.5">บินไปยังพื้นที่</div>
                    <div class="flex flex-wrap gap-1.5">
                        <button class="chip" @click="api.fit()">ทั้งหมด</button>
                        <?php foreach ($s['villages'] as $v): ?>
                            <button class="chip" @click="api.flyTo(<?= $v['center_lat'] ?>, <?= $v['center_lng'] ?>, 13)">หมู่ <?= $v['moo_no'] ?></button>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- hazard legend (desktop) -->
    <div class="hidden lg:block absolute z-10 top-3 right-3 w-80 card p-4 delay-2">
        <div class="font-semibold text-sm mb-2 flex items-center gap-2"><?= icon('alert', 'w-4 h-4 text-red-500') ?>จุดเสี่ยงภัยพิบัติและแนวกันไฟ</div>
        <div class="space-y-2.5">
            <?php foreach ($s['hazards'] as $h):
                $col = str_contains($h['severity_level'], 'สูงมาก') ? '#dc3c3d' : (str_contains($h['severity_level'], 'ปานกลาง') ? '#f47230' : '#fbb315'); ?>
                <button class="w-full text-left flex gap-3 rounded-xl p-2 hover:bg-black/5 dark:hover:bg-white/5" @click="api.flyTo(<?= $h['center_lat'] ?>, <?= $h['center_lng'] ?>, 14)">
                    <span class="mt-1 w-3 h-3 rounded-full shrink-0 border-2 border-dashed" style="border-color:<?= $col ?>;background:<?= $col ?>33"></span>
                    <span class="min-w-0">
                        <span class="block text-sm font-medium leading-snug"><?= esc($h['zone_name']) ?></span>
                        <span class="block text-[11px] muted"><?= esc($h['hazard_type']) ?> · <span style="color:<?= $col ?>"><?= esc($h['severity_level']) ?></span></span>
                    </span>
                </button>
            <?php endforeach ?>
        </div>
    </div>

    <!-- landmark legend strip -->
    <div class="absolute z-10 bottom-3 left-3 right-14 sm:right-auto flex gap-1.5 overflow-x-auto no-scrollbar">
        <?php foreach (['🏥 สุขศาลา', '📚 ศศช.', '☀️ โซลาร์', '💧 ประปาภูเขา', '🚙 จุดจอด 4WD', '🛡️ พิทักษ์ป่า'] as $lg): ?>
            <span class="card !rounded-full px-3 py-1.5 text-[11px] whitespace-nowrap"><?= $lg ?></span>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/map.js') ?>"></script>
<script>
function gis() {
    return {
        api: { toggle() {}, base() {}, flyTo() {}, fit() {} }, ind: '', indInfo: null, saved: null,
        // เปิดตัวชี้วัด → ซ่อนหมุดครัวเรือนชั่วคราวให้อ่านวงได้ชัด · ปิด → คืนค่าเดิม
        setInd() {
            if (this.ind && !this.saved) {
                this.saved = { red: this.on.red, yellow: this.on.yellow, green: this.on.green, villages: this.on.villages };
                ['red', 'yellow', 'green', 'villages'].forEach((k) => { if (this.on[k]) { this.on[k] = false; this.api.toggle(k, false); } });
            } else if (!this.ind && this.saved) {
                Object.entries(this.saved).forEach(([k, v]) => { if (v) { this.on[k] = true; this.api.toggle(k, true); } });
                this.saved = null;
            }
            this.indInfo = this.api.indicator ? this.api.indicator(this.ind) : null;
        },
        on: { red: true, yellow: true, green: true, landmarks: true, hazards: true, villages: window.innerWidth >= 768, boundaries: true },
        base: App.isDark() ? 'dark' : 'street',
        async init() {
            try {
                // freeze = ไม่ให้ Alpine ห่อแผนที่ Leaflet ด้วย Proxy (ทำให้ป๊อปอัป/เลเยอร์เพี้ยน)
                this.api = Object.freeze(await SbMap.full('gis-map'));
                document.addEventListener('themechange', (e) => {
                    if (this.base === 'satellite') return;
                    this.base = e.detail.dark ? 'dark' : 'street';
                    this.api.base(this.base);
                });
                if (!this.on.villages) this.api.toggle('villages', false);
                const focus = new URLSearchParams(location.search).get('focus');
                if (focus) {
                    const h = this.api.data.households.find((x) => x.code === focus || x.codes.includes(focus) || String(x.id) === focus);
                    if (h) {
                        this.api.flyTo(h.lat, h.lng, 16);
                        setTimeout(() => L.popup().setLatLng([h.lat, h.lng]).setContent('<b>' + h.code + '</b> ครอบครัว' + h.name + '<br>สมาชิก ' + h.members + ' คน · คะแนนสูงสุด ' + h.score + '<br><a href="' + App.url('households/' + h.id) + '">เปิดข้อมูลครอบครัว →</a>').openOn(this.api.map), 1500);
                    }
                }
            } catch (e) { App.toast(e.message, 'error'); }
        },
    };
}
</script>
<?= $this->endSection() ?>

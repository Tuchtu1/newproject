<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div x-data="fieldwork()">
    <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold"><?= $mine ? 'งานภาคสนามของฉัน' : 'มอบหมายงานภาคสนาม' ?></h2>
            <p class="text-sm muted mt-1">
                รอบสำรวจ <?= esc($round['code'] ?? '—') ?> (เริ่ม <?= $round ? thdate($round['start_date']) : '—' ?>) ·
                <?= $mine ? 'ครัวเรือนที่ได้รับมอบหมาย — เมื่อบันทึกข้อมูลสมาชิกครบ ระบบปิดงานให้อัตโนมัติ' : 'เลือกครัวเรือนที่ยังไม่ได้สำรวจในรอบนี้ แล้วมอบหมายให้เจ้าหน้าที่ภาคสนาม' ?>
            </p>
        </div>
        <?php if ($mine): ?><a href="<?= site_url('field-offline') ?>" class="btn-primary"><?= icon('wifi-off', 'w-4 h-4') ?>เปิดแบบสำรวจออฟไลน์</a><?php endif ?>
    </div>

    <?php if (! $mine): ?>
    <!-- ความครอบคลุม -->
    <section class="mt-5 grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] gap-4">
        <div class="card card-pad">
            <h3 class="card-title">ความครอบคลุมการสำรวจรายกลุ่มบ้าน</h3>
            <p class="card-sub mb-4">ครัวเรือนที่สมาชิกทุกคนได้รับการสำรวจในรอบนี้ · แถบอ่อน = มอบหมายแล้ว</p>
            <div class="space-y-3">
                <?php foreach ($coverage as $c): $t = max(1, $c['total']); ?>
                    <div>
                        <div class="flex justify-between text-sm gap-2"><span>ม.<?= $c['moo'] ?> <?= esc($c['sub']) ?></span><span class="num"><b><?= nf($c['done']) ?></b> / <?= nf($c['total']) ?> <span class="muted text-xs">(<?= nf($c['done'] / $t * 100, 0) ?>%)</span></span></div>
                        <div class="flex h-2.5 rounded-full overflow-hidden mt-1 gap-[2px]" style="background:var(--surface-3)">
                            <div style="width:<?= $c['done'] / $t * 100 ?>%;background:var(--good)"></div>
                            <div style="width:<?= $c['assigned'] / $t * 100 ?>%;background:color-mix(in srgb,var(--brand) 45%,var(--surface))"></div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs muted">
                <span><span class="inline-block w-2.5 h-2.5 rounded-sm align-middle mr-1" style="background:var(--good)"></span>สำรวจครบแล้ว</span>
                <span><span class="inline-block w-2.5 h-2.5 rounded-sm align-middle mr-1" style="background:color-mix(in srgb,var(--brand) 45%,var(--surface))"></span>มอบหมายแล้ว รอสำรวจ</span>
                <span><span class="inline-block w-2.5 h-2.5 rounded-sm align-middle mr-1" style="background:var(--surface-3)"></span>ยังไม่ได้มอบหมาย</span>
            </div>
        </div>
        <div class="card overflow-hidden"><div id="fw-map" class="h-[340px] lg:h-full min-h-[340px]" role="img" aria-label="แผนที่ครัวเรือนตามสถานะการสำรวจ"></div></div>
    </section>
    <?php endif ?>

    <!-- รายการ -->
    <section class="mt-5 card card-pad">
        <div class="flex flex-wrap items-center gap-2">
            <?php if (! $mine): ?>
                <select x-model="f.moo" class="input !w-auto" aria-label="หมู่"><option value="">ทุกหมู่</option><?php foreach (array_unique(array_column($subs, 'moo_no')) as $m): ?><option value="<?= $m ?>">หมู่ <?= $m ?></option><?php endforeach ?></select>
                <select x-model="f.sub" class="input !w-auto" aria-label="กลุ่มบ้าน"><option value="">ทุกกลุ่มบ้าน</option><?php foreach ($subs as $s): ?><option value="<?= $s['id'] ?>" x-show="!f.moo || f.moo == '<?= $s['moo_no'] ?>'"><?= esc($s['subvillage_name_th']) ?></option><?php endforeach ?></select>
                <select x-model="f.st" class="input !w-auto" aria-label="สถานะ">
                    <option value="todo">ยังไม่ได้สำรวจ (ทั้งหมด)</option><option value="free">ยังไม่ได้สำรวจ และยังไม่มอบหมาย</option><option value="assigned">มอบหมายแล้ว</option><option value="done">สำรวจครบแล้ว</option><option value="">ทุกสถานะ</option>
                </select>
                <label class="flex items-center gap-2 text-sm ml-1"><input type="checkbox" x-model="f.red" class="w-4 h-4">มีสมาชิกกลุ่มวิกฤต</label>
            <?php endif ?>
            <span class="ml-auto text-sm muted">พบ <b class="num" style="color:var(--text)" x-text="list.length"></b> ครัวเรือน</span>
        </div>

        <?php if (! $mine): ?>
        <form method="post" action="<?= site_url('fieldwork/assign') ?>" class="mt-4 rounded-lg border hairline p-3 surface-2 flex flex-wrap items-end gap-3" x-show="sel.length" x-cloak>
            <?= csrf_field() ?>
            <template x-for="id in sel" :key="id"><input type="hidden" name="households[]" :value="id"></template>
            <div class="text-sm font-medium self-center">เลือก <span class="num" x-text="sel.length"></span> ครัวเรือน →</div>
            <div><label class="label">มอบหมายให้</label><select name="user_id" class="input" required><?php foreach ($officers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['full_name']) ?><?= $o['assigned_moo'] ? ' (หมู่ ' . $o['assigned_moo'] . ')' : '' ?></option><?php endforeach ?></select></div>
            <div><label class="label">กำหนดเสร็จ</label><input type="date" name="due_date" class="input num" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></div>
            <div class="flex-1 min-w-[200px]"><label class="label">หมายเหตุถึงเจ้าหน้าที่</label><input name="note" maxlength="255" class="input" placeholder="เช่น ติดตามข้อมูลรายได้/ความยินยอม"></div>
            <button class="btn-primary"><?= icon('check', 'w-4 h-4') ?>มอบหมาย</button>
            <button type="button" class="btn-ghost" @click="sel = []">ยกเลิกการเลือก</button>
        </form>
        <?php endif ?>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm min-w-[720px]">
                <thead><tr class="text-left text-xs muted border-b hairline">
                    <?php if (! $mine): ?><th class="py-2 pr-2 w-8"><input type="checkbox" class="w-4 h-4" aria-label="เลือกทั้งหมดในหน้านี้" @change="toggleAll($event.target.checked)" :checked="page.length && page.every(r => sel.includes(r.id))"></th><?php endif ?>
                    <th class="py-2 pr-3 font-medium">บ้าน</th><th class="py-2 pr-3 font-medium">หัวหน้าครัวเรือน</th><th class="py-2 pr-3 font-medium">สมาชิก</th><th class="py-2 pr-3 font-medium">สำรวจล่าสุด</th><th class="py-2 pr-3 font-medium">งาน</th><th></th>
                </tr></thead>
                <tbody>
                    <template x-for="r in page" :key="r.id">
                        <tr class="border-b hairline">
                            <?php if (! $mine): ?><td class="py-2 pr-2"><input type="checkbox" class="w-4 h-4" :value="r.id" x-model.number="sel" :aria-label="'เลือกบ้าน ' + r.no"></td><?php endif ?>
                            <td class="py-2 pr-3"><a class="font-medium hover:underline" :href="'<?= site_url('households') ?>/' + r.id" x-text="r.no"></a><div class="text-[11px] muted" x-text="'ม.' + r.moo + ' ' + r.subname"></div></td>
                            <td class="py-2 pr-3" x-text="r.head || '—'"></td>
                            <td class="py-2 pr-3 num"><span x-text="r.n"></span> คน <span x-show="r.red" class="text-[11px]" style="color:var(--crit)" x-text="'· วิกฤต ' + r.red"></span></td>
                            <td class="py-2 pr-3 text-xs"><span x-text="r.last ? thd(r.last) : '—'"></span><div x-show="!r.done" class="text-[11px]" style="color:var(--warn)" x-text="'ยังไม่สำรวจ ' + r.stale + ' คน'"></div></td>
                            <td class="py-2 pr-3 text-xs">
                                <template x-if="r.task"><span><span x-text="r.task.who"></span><span class="block text-[11px]" :style="late(r.task.due) ? 'color:var(--crit)' : ''" x-text="r.task.due ? 'กำหนด ' + thd(r.task.due) : 'ไม่กำหนดวัน'"></span></span></template>
                                <span x-show="!r.task" class="muted" x-text="r.done ? 'สำรวจครบแล้ว' : 'ยังไม่มอบหมาย'"></span>
                            </td>
                            <td class="py-2 text-right whitespace-nowrap">
                                <template x-if="r.task">
                                    <form method="post" :action="'<?= site_url('fieldwork') ?>/' + r.task.id + '/status'" class="inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <button name="status" value="done" class="chip" title="ทำเครื่องหมายว่าเสร็จ"><?= icon('check', 'w-3.5 h-3.5') ?>เสร็จ</button>
                                        <button name="status" value="skipped" class="chip" title="เข้าพื้นที่ไม่ได้/ไม่พบผู้ให้ข้อมูล">ข้าม</button>
                                        <?php if (! $mine): ?><button name="status" value="cancel" class="chip" title="ยกเลิกการมอบหมาย"><?= icon('x', 'w-3.5 h-3.5') ?></button><?php endif ?>
                                    </form>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <p x-show="!list.length" class="text-sm muted text-center py-10"><?= $mine ? 'ไม่มีงานค้าง — ขอบคุณครับ/ค่ะ' : 'ไม่พบครัวเรือนตามเงื่อนไข' ?></p>
        </div>
        <div class="mt-3 flex items-center justify-between text-sm" x-show="pages > 1">
            <button class="btn-ghost" :disabled="p <= 1" @click="p--">ก่อนหน้า</button>
            <span class="muted">หน้า <span x-text="p"></span> / <span x-text="pages"></span></span>
            <button class="btn-ghost" :disabled="p >= pages" @click="p++">ถัดไป</button>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/map.js') ?>"></script>
<script>
const FW = <?= json_encode($rows, JSON_UNESCAPED_UNICODE) ?>;
function fieldwork() {
    return {
        all: FW, sel: [], p: 1, per: 40,
        f: { moo: '', sub: '', st: <?= json_encode($mine ? '' : 'todo') ?>, red: false },
        get list() {
            const f = this.f;
            return this.all.filter((r) => (!f.moo || r.moo == f.moo) && (!f.sub || r.sub == f.sub) && (!f.red || r.red > 0) &&
                (!f.st || (f.st === 'todo' && !r.done) || (f.st === 'free' && !r.done && !r.task) || (f.st === 'assigned' && r.task) || (f.st === 'done' && r.done)));
        },
        get pages() { return Math.max(1, Math.ceil(this.list.length / this.per)); },
        get page() { return this.list.slice((this.p - 1) * this.per, this.p * this.per); },
        toggleAll(on) { const ids = this.page.map((r) => r.id); this.sel = on ? [...new Set([...this.sel, ...ids])] : this.sel.filter((i) => !ids.includes(i)); },
        thd(d) { return new Date(String(d).replace(' ', 'T')).toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: '2-digit' }); },
        late(d) { return d && d < new Date().toISOString().slice(0, 10); },
        init() {
            this.$watch('f', () => (this.p = 1), { deep: true });
            const el = document.getElementById('fw-map');
            if (!el || !window.L) return;
            const map = L.map(el, { zoomControl: true, scrollWheelZoom: false });
            (App.isDark() ? SbMap.tiles.dark() : SbMap.tiles.street()).addTo(map);
            const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
            const pts = this.all.filter((r) => r.lat && r.lng);
            pts.forEach((r) => {
                const col = r.done ? css('--good') : r.task ? css('--brand') : css('--text-3');
                L.circleMarker([r.lat, r.lng], { radius: 5, color: '#fff', weight: 1, fillColor: col, fillOpacity: 0.9 })
                    .bindPopup(`<b>บ้านเลขที่ ${r.no}</b><br>ม.${r.moo} ${r.subname}<br>${r.n} คน · ${r.done ? 'สำรวจครบแล้ว' : r.task ? 'มอบหมาย: ' + r.task.who : 'ยังไม่มอบหมาย'}`).addTo(map);
            });
            const b = L.latLngBounds(pts.map((r) => [r.lat, r.lng]));
            if (b.isValid()) map.fitBounds(b.pad(0.1)); else map.setView([15.39, 98.59], 11);
            const lg = L.control({ position: 'bottomleft' });
            lg.onAdd = () => { const d = L.DomUtil.create('div', 'leaflet-bar'); d.style.cssText = 'background:var(--surface);padding:6px 8px;font-size:11px;line-height:1.7'; d.innerHTML = [['--good', 'สำรวจครบแล้ว'], ['--brand', 'มอบหมายแล้ว'], ['--text-3', 'ยังไม่มอบหมาย']].map(([c, l]) => `<div><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:${css(c)};margin-right:6px"></span>${l}</div>`).join(''); return d; };
            lg.addTo(map);
            setTimeout(() => map.invalidateSize(), 300);
        },
    };
}
</script>
<?= $this->endSection() ?>

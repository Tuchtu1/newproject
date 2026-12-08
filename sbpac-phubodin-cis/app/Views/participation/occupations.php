<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div x-data="occupations()">
    <div class="flex flex-col lg:flex-row lg:items-end gap-3 justify-between">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold">อาชีพ</h2>
            <p class="text-sm muted mt-1">แยก 2 ระดับ: ประเภทอาชีพ → อาชีพ · หนึ่งคนมีได้หลายอาชีพ (อาชีพหลัก 1 + อาชีพรอง)<?= $canEdit ? ' · คลิกรายชื่อเพื่อแก้ไข' : '' ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <select x-model="f.moo" class="input !w-auto" aria-label="หมู่บ้าน"><option value="">ทุกหมู่บ้าน</option><template x-for="m in moos" :key="m"><option :value="m" x-text="'หมู่ที่ ' + m"></option></template></select>
            <select x-model="f.cat" @change="f.occ = ''" class="input !w-auto" aria-label="ประเภทอาชีพ"><option value="">ทุกประเภทอาชีพ</option><template x-for="c in cats" :key="c"><option :value="c" x-text="c"></option></template></select>
            <select x-model="f.occ" class="input !w-auto max-w-[14rem]" aria-label="อาชีพ" x-show="f.cat"><option value="">ทุกอาชีพในประเภทนี้</option><template x-for="o in occsOf(f.cat)" :key="o"><option :value="o" x-text="o"></option></template></select>
            <label class="search-field !w-56"><?= icon('search', 'w-4 h-4') ?><input x-model.debounce.200ms="f.q" type="search" placeholder="ค้นหา รหัส / ชื่อ / อาชีพ" aria-label="ค้นหา"></label>
            <a :href="'<?= site_url('occupations/report') ?>' + (f.moo ? '?moo=' + f.moo : '')" target="_blank" class="btn-ghost" title="รายงานอาชีพรายหมู่บ้าน พิมพ์เป็น PDF ได้"><?= icon('printer', 'w-4 h-4') ?>รายงาน PDF</a>
            <a :href="'<?= site_url('occupations/report') ?>?format=csv' + (f.moo ? '&moo=' + f.moo : '')" class="btn-ghost" title="ดาวน์โหลดตารางอาชีพรายหมู่บ้าน เปิดด้วย Excel"><?= icon('download', 'w-4 h-4') ?>Excel</a>
        </div>
    </div>

    <!-- ตัวเลขสรุป -->
    <div class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3"<?= hide_attr('occupations.kpi', 'ตัวเลขสรุปอาชีพ') ?>>
        <div class="card card-pad"><div class="text-xs muted">ประชากร</div><div class="text-2xl font-semibold num" x-text="nf(scoped.length)"></div><div class="text-[11px] muted" x-text="f.moo ? 'หมู่ที่ ' + f.moo : 'ทุกหมู่บ้าน'"></div></div>
        <div class="card card-pad"><div class="text-xs muted">ทำงานมีอาชีพ (ไม่รวมนักเรียน/ไม่ได้ทำงาน)</div><div class="text-2xl font-semibold num" x-text="nf(working)"></div><div class="text-[11px] muted" x-text="pct(working, scoped.length) + ' ของประชากร'"></div></div>
        <div class="card card-pad"><div class="text-xs muted">มีมากกว่า 1 อาชีพ</div><div class="text-2xl font-semibold num" style="color:var(--accent)" x-text="nf(multi)"></div><div class="text-[11px] muted" x-text="pct(multi, working) + ' ของผู้มีอาชีพ'"></div></div>
        <div class="card card-pad"><div class="text-xs muted">จำนวนอาชีพที่พบ</div><div class="text-2xl font-semibold num" x-text="nf(byOcc.length)"></div><div class="text-[11px] muted" x-text="byCat.length + ' ประเภท'"></div></div>
    </div>

    <!-- กราฟ -->
    <div class="mt-4 grid xl:grid-cols-2 gap-4">
        <?= chart_card('ocCat', 'คนในพื้นที่ทำอาชีพประเภทใดบ้าง?', [
            'tag' => 'อาชีพ', 'icon' => 'briefcase', 'h' => 'h-80',
            'q' => 'จำนวนคน (คน) ต่อประเภทอาชีพ แยกเป็นอาชีพหลัก / อาชีพรอง',
            'read' => 'คนหนึ่งทำได้หลายอาชีพ จึงนับในทุกประเภทที่ทำ · แท่งเข้ม = เป็นอาชีพหลัก แท่งอ่อน = ทำเป็นอาชีพรอง',
            'x' => 'จำนวนคน',
        ]) ?>
        <?= chart_card('ocTop', 'อาชีพที่ทำกันมากที่สุด 15 อันดับ', [
            'tag' => 'อาชีพ', 'icon' => 'chart', 'h' => 'h-80',
            'q' => 'ไม่รวมนักเรียน เด็กเล็ก และผู้สูงอายุที่ไม่ได้ทำงาน · นับทั้งอาชีพหลักและรอง',
            'x' => 'จำนวนคน',
        ]) ?>
        <?= chart_card('ocMoo', 'แต่ละหมู่บ้านทำอาชีพประเภทใด?', [
            'tag' => 'อาชีพ', 'icon' => 'village', 'h' => 'h-72',
            'q' => 'สัดส่วนอาชีพหลักของผู้ที่ทำงาน (100% ต่อหมู่บ้าน)',
            'x' => 'ร้อยละของผู้ที่ทำงาน',
        ]) ?>
        <?= chart_card('ocSex', 'ผู้ชายและผู้หญิงทำอาชีพประเภทใด?', [
            'tag' => 'อาชีพ', 'icon' => 'users', 'h' => 'h-72',
            'q' => 'จำนวนคน (คน) ต่อประเภทอาชีพ แยกชาย / หญิง (นับทุกอาชีพที่ทำ)',
            'x' => 'จำนวนคน',
        ]) ?>
    </div>

    <!-- ตารางประเภท → อาชีพ -->
    <section class="card mt-4 overflow-hidden"<?= hide_attr('occupations.summary', 'ตารางจำนวนคนแยกตามประเภทอาชีพ / อาชีพ') ?>>
        <div class="card-pad pb-3 flex flex-wrap items-end justify-between gap-2">
            <div><h3 class="card-title">จำนวนคนแยกตามประเภทอาชีพและอาชีพ</h3><p class="card-sub">คลิกประเภทเพื่อดูอาชีพย่อย · คลิกอาชีพเพื่อกรองรายชื่อ</p></div>
            <button type="button" class="text-sm underline" @click="open = open.length ? [] : byCat.map((c) => c.name)" x-text="open.length ? 'ย่อทั้งหมด' : 'ขยายทั้งหมด'"></button>
        </div>
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>ประเภทอาชีพ / อาชีพ</th><th class="text-right">อาชีพหลัก</th><th class="text-right">อาชีพรอง</th><th class="text-right">รวม (คน)</th><th class="text-right">ชาย</th><th class="text-right">หญิง</th><th class="w-1/5"></th></tr></thead>
            <tbody>
                <template x-for="t in tableRows" :key="t.key">
                    <tr class="cursor-pointer" :class="t.cat ? 'font-semibold' : 'text-sm' + (f.occ === t.name ? ' font-semibold' : '')" :style="t.cat ? 'background:var(--surface-2)' : ''" @click="clickRow(t)">
                        <td :class="t.cat ? '' : 'pl-8'">
                            <span x-text="t.cat ? (open.includes(t.name) ? '▾ ' : '▸ ') : '· '"></span><span x-text="t.name"></span>
                            <span x-show="t.cat" class="text-xs muted font-normal" x-text="'(' + (t.items || []).length + ' อาชีพ)'"></span>
                            <span x-show="t.custom" class="badge text-[10px] ml-1" style="background:var(--surface-2)">ระบุเอง</span>
                        </td>
                        <td class="text-right num" x-text="nf(t.main)"></td><td class="text-right num" x-text="nf(t.total - t.main)"></td><td class="text-right num" x-text="nf(t.total)"></td>
                        <td class="text-right num" x-text="nf(t.male)"></td><td class="text-right num" x-text="nf(t.female)"></td>
                        <td><div class="bar-track"><div class="bar-fill" :style="{ background: 'var(--accent)', opacity: t.cat ? 1 : .55, width: (t.total / maxCat * 100) + '%' }"></div></div></td>
                    </tr>
                </template>
            </tbody>
        </table></div>
    </section>

    <!-- รายชื่อ -->
    <section class="card mt-4 overflow-hidden" x-ref="list"<?= hide_attr('occupations.list', 'รายชื่อและอาชีพรายบุคคล') ?>>
        <div class="card-pad pb-3 flex flex-wrap items-end justify-between gap-2">
            <h3 class="card-title">รายชื่อ <span class="muted font-normal text-sm" x-text="(f.occ ? '· ' + f.occ + ' ' : f.cat ? '· ' + f.cat + ' ' : '') + '(' + nf(list.length) + ' คน)'"></span></h3>
            <div class="flex items-center gap-3">
                <button type="button" class="text-sm underline" x-show="f.cat || f.occ || f.q" @click="f.cat = ''; f.occ = ''; f.q = ''">ล้างตัวกรอง</button>
                <label class="text-sm flex items-center gap-2"><input type="checkbox" x-model="f.multi" class="rounded"> เฉพาะคนที่มีหลายอาชีพ</label>
            </div>
        </div>
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>รหัส</th><th>ชื่อ-นามสกุล</th><th>หมู่ / กลุ่มบ้าน</th><th>อาชีพหลัก</th><th>อาชีพรอง</th></tr></thead>
            <tbody>
                <template x-for="p in list.slice(0, show)" :key="p.id">
                    <tr @click="openEdit(p)" :class="canEdit ? 'cursor-pointer' : ''">
                        <td class="num" x-text="p.code"></td><td class="font-medium" x-text="p.name"></td><td class="text-xs" x-text="'ม.' + p.moo + ' ' + p.sub"></td>
                        <td><template x-if="p.occ[0]"><div><div x-text="p.occ[0].n"></div><div class="text-[11px] muted" x-text="p.occ[0].c"></div></div></template><span x-show="!p.occ[0]" class="muted text-xs" x-text="p.broad"></span></td>
                        <td><div class="flex flex-wrap gap-1"><template x-for="o in p.occ.slice(1)" :key="o.n"><span class="badge" style="background:var(--surface-2)" :title="o.c" x-text="o.n"></span></template></div></td>
                    </tr>
                </template>
            </tbody>
        </table></div>
        <div class="p-3 text-center" x-show="list.length > show"><button class="btn-ghost !py-1.5" @click="show += 50">แสดงเพิ่ม</button></div>
    </section>

    <!-- แก้ไขอาชีพ -->
    <div x-show="ed" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4" @keydown.escape.window="ed = null" @click.self="ed = null">
        <template x-if="ed">
            <div class="card card-pad w-full max-w-2xl max-h-[90vh] overflow-y-auto" x-data="occPicker(ed.occ)">
                <h3 class="card-title" x-text="ed.code + ' · ' + ed.name"></h3>
                <p class="card-sub mb-3">เลือกประเภทอาชีพ → อาชีพ · ไม่มีในรายการเลือก “อื่น ๆ (ระบุ)” แล้วพิมพ์เอง · เลือกอาชีพหลัก 1 รายการ</p>
                <?= view('partials/occ_picker', ['withScript' => false]) ?>
                <p class="text-[11px] muted mt-3" x-show="broadOf()" x-text="'กลุ่มอาชีพมาตรฐานจะเปลี่ยนเป็น: ' + broadOf()"></p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" @click="ed = null">ยกเลิก</button>
                    <button type="button" class="btn-primary" @click="save(out(), mainOut())" :disabled="busy || !out().length"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
                </div>
            </div>
        </template>
    </div>
</div>
<?= view('partials/occ_picker', ['withScript' => true, 'scriptOnly' => true]) ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/charts.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/charts.js') ?>"></script>
<script>
const OCC_ALL = <?= json_encode($people, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const NOT_WORK = 'ไม่ได้ประกอบอาชีพ';
// สรุปตามประเภท/อาชีพ (ใช้ทั้งตารางและกราฟ)
function occStats(people) {
    const cat = {}, occ = {};
    people.forEach((p) => p.occ.forEach((o) => {
        const c = (cat[o.c] ??= { name: o.c, total: 0, main: 0, male: 0, female: 0, items: new Set() });
        const k = o.c + '|' + o.n;
        const s = (occ[k] ??= { cat: o.c, name: o.n, total: 0, main: 0, male: 0, female: 0, custom: !(window.OCC.tree[o.c] || []).includes(o.n) });
        [c, s].forEach((x) => { x.total++; if (o.m) x.main++; if (p.gender === 'ชาย') x.male++; else if (p.gender === 'หญิง') x.female++; });
        c.items.add(o.n);
    }));
    const order = Object.keys(window.OCC.tree);
    return {
        cat: Object.values(cat).map((c) => Object.assign(c, { items: [...c.items] })).sort((a, b) => order.indexOf(a.name) - order.indexOf(b.name)),
        occ: Object.values(occ).sort((a, b) => b.total - a.total),
    };
}
function occupations() {
    return {
        all: OCC_ALL,
        canEdit: <?= $canEdit ? 'true' : 'false' ?>,
        f: { moo: '', q: '', cat: '', occ: '', multi: false }, show: 50, ed: null, busy: false, open: [],
        get cats() { return Object.keys(window.OCC.tree); },
        occsOf(c) { return [...new Set(this.all.flatMap((p) => p.occ.filter((o) => o.c === c).map((o) => o.n)))].sort((a, b) => a.localeCompare(b, 'th')); },
        get moos() { return [...new Set(this.all.map((p) => p.moo))].sort(); },
        get scoped() { return this.all.filter((p) => !this.f.moo || p.moo == this.f.moo); },
        get stats() { return occStats(this.scoped); },
        get byCat() { return this.stats.cat; },
        get byOcc() { return this.stats.occ; },
        get maxCat() { return Math.max(1, ...this.byCat.map((c) => c.total)); },
        get working() { return this.scoped.filter((p) => p.occ.some((o) => o.c !== NOT_WORK)).length; },
        get multi() { return this.scoped.filter((p) => p.occ.filter((o) => o.c !== NOT_WORK).length > 1).length; },
        pct: (a, b) => (b ? (a / b * 100).toFixed(1) : '0') + '%',
        get tableRows() {
            return this.byCat.flatMap((c) => [Object.assign({ key: 'c:' + c.name, cat: true }, c)]
                .concat(this.open.includes(c.name) ? this.byOcc.filter((o) => o.cat === c.name).map((o) => Object.assign({ key: 'o:' + c.name + o.name }, o, { cat: false, group: c.name })) : []));
        },
        clickRow(t) {
            if (t.cat) return this.toggle(t.name);
            this.f.cat = t.group; this.f.occ = t.name;
            this.$nextTick(() => this.$refs.list.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        toggle(c) { this.open = this.open.includes(c) ? this.open.filter((x) => x !== c) : [...this.open, c]; },
        get list() {
            const q = this.f.q.trim().toLowerCase();
            return this.scoped.filter((p) => (!this.f.cat || p.occ.some((o) => o.c === this.f.cat && (!this.f.occ || o.n === this.f.occ)))
                && (!this.f.multi || p.occ.length > 1)
                && (!q || (p.code + ' ' + p.name + ' ' + p.occ.map((o) => o.n).join(' ')).toLowerCase().includes(q)));
        },
        openEdit(p) { if (this.canEdit) this.ed = p; },
        async save(rows, main) {
            this.busy = true;
            try {
                const r = await App.api('participation/occupations/' + this.ed.id, { method: 'POST', json: { rows, main } });
                if (r && r.ok) { this.ed.occ = r.occ; if (r.broad) this.ed.broad = r.broad; App.toast('บันทึกอาชีพแล้ว', 'success'); this.ed = null; }
                else App.toast((r && r.error) || 'บันทึกไม่สำเร็จ', 'error');
            } catch (e) { App.toast(e.message || 'บันทึกไม่สำเร็จ', 'error'); }
            this.busy = false;
        },
        nf: (n) => App.nf(n),
    };
}
(function () {
    const { axis, noGrid, nf } = Charts.util;
    const pal = (c) => [c.s1, c.s2, c.s3, c.s4, c.s5, c.s6, c.s7, c.s8, c.text2, c.line];
    const hbar = (c, labels, datasets, opts = {}) => ({
        type: 'bar',
        data: { labels, datasets: datasets.map((d) => Object.assign({ borderColor: c.surface, borderWidth: { right: 2 }, borderRadius: 0, barPercentage: 0.8, categoryPercentage: 0.9 }, d)) },
        options: Object.assign({
            indexAxis: 'y', interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: (i) => i.dataset.label + ': ' + nf(i.raw) + ' คน' } } },
            scales: { x: axis(c, { stacked: true, beginAtZero: true, ticks: { color: c.text2, precision: 0 } }), y: noGrid(c, { stacked: true, ticks: { color: c.text, font: { size: 11 } } }) },
        }, opts),
    });
    const S = occStats(OCC_ALL);
    const work = S.cat.filter((x) => x.name !== NOT_WORK);
    Charts.extend({
        ocCat(d, c) {
            const cfg = hbar(c, S.cat.map((x) => x.name), [
                { label: 'อาชีพหลัก', data: S.cat.map((x) => x.main), backgroundColor: c.s1 },
                { label: 'อาชีพรอง', data: S.cat.map((x) => x.total - x.main), backgroundColor: Charts.util.alpha(c.s1, 0.45) },
            ]);
            cfg.$meta = 'ประชากร n = ' + nf(OCC_ALL.length) + ' คน';
            return cfg;
        },
        ocTop(d, c) {
            const top = S.occ.filter((o) => o.cat !== NOT_WORK).slice(0, 15);
            const cats = Object.keys(window.OCC.tree);
            return hbar(c, top.map((o) => o.name), [{ label: 'จำนวนคน', data: top.map((o) => o.total), backgroundColor: top.map((o) => pal(c)[cats.indexOf(o.cat) % 10]) }],
                { plugins: { legend: { display: false }, tooltip: { callbacks: { title: (it) => top[it[0].dataIndex].cat + ' › ' + it[0].label, label: (i) => nf(i.raw) + ' คน (หลัก ' + nf(top[i.dataIndex].main) + ')' } } } });
        },
        ocMoo(d, c) {
            const moos = [...new Set(OCC_ALL.map((p) => p.moo))].sort();
            const cnt = moos.map((m) => { const o = {}; OCC_ALL.filter((p) => p.moo === m && p.occ[0] && p.occ[0].c !== NOT_WORK).forEach((p) => { o[p.occ[0].c] = (o[p.occ[0].c] || 0) + 1; }); return o; });
            const tot = cnt.map((o) => Object.values(o).reduce((a, b) => a + b, 0) || 1);
            const cfg = hbar(c, moos.map((m) => 'หมู่ที่ ' + m), work.map((x, i) => ({ label: x.name, data: cnt.map((o, j) => +((o[x.name] || 0) / tot[j] * 100).toFixed(1)), raw: cnt.map((o) => o[x.name] || 0), backgroundColor: pal(c)[i % 10] })));
            cfg.options.scales.x.max = 100;
            cfg.options.scales.x.ticks.callback = (v) => v + '%';
            cfg.options.plugins.tooltip.callbacks = { label: (i) => i.dataset.label + ': ' + nf(i.dataset.raw[i.dataIndex]) + ' คน (' + i.raw + '%)' };
            return cfg;
        },
        ocSex(d, c) {
            return hbar(c, work.map((x) => x.name), [{ label: 'ชาย', data: work.map((x) => x.male), backgroundColor: c.s1 }, { label: 'หญิง', data: work.map((x) => x.female), backgroundColor: c.s6 }],
                { scales: { x: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }), y: noGrid(c, { ticks: { color: c.text, font: { size: 11 } } }) } });
        },
    });
    document.addEventListener('DOMContentLoaded', () => Charts.lazy({}));
})();
</script>
<?= $this->endSection() ?>

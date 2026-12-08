<?php
/**
 * ตัวเลือกอาชีพ 2 ระดับ: ประเภทอาชีพ → อาชีพ (หรือ “อื่น ๆ (ระบุ)”) · หลายอาชีพต่อคน เลือกอาชีพหลัก 1 รายการ
 * ใช้ภายใน x-data="occPicker([...])" — rows / main / out() / mainOut()
 * $withScript = true ครั้งแรกในหน้าเพื่อประกาศข้อมูลรายการและฟังก์ชัน occPicker
 */
use App\Libraries\Occupations;

if (! empty($withScript)): ?>
<script>
window.OCC = {
    tree: <?= json_encode(Occupations::tree(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
    broad: <?= json_encode(array_map(static fn ($c) => ['d' => $c[0], 'i' => $c[1]], Occupations::CATALOG), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
    other: <?= json_encode(Occupations::OTHER, JSON_UNESCAPED_UNICODE) ?>,
};
function occPicker(init) {
    const O = window.OCC;
    const rows = (init || []).map((r) => {
        const known = r.c && (O.tree[r.c] || []).includes(r.n);
        return { c: r.c || '', n: known ? r.n : (r.c ? O.other : ''), o: known ? '' : (r.n || '') };
    });
    const m = Math.max(0, (init || []).findIndex((r) => r.m));
    return {
        rows: rows.length ? rows : [{ c: '', n: '', o: '' }],
        main: rows.length ? m : 0,
        cats: Object.keys(O.tree), O,
        add() { this.rows.push({ c: '', n: '', o: '' }); },
        remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.add(); if (this.main >= this.rows.length || this.main === i) this.main = 0; else if (this.main > i) this.main--; },
        valid(r) { return r.c && r.n && (r.n !== O.other || r.o.trim()); },
        out() { return this.rows.filter((r) => this.valid(r)).map((r) => ({ c: r.c, n: r.n === O.other ? r.o.trim() : r.n })); },
        mainOut() { return Math.max(0, this.rows.filter((r, i) => i < this.main && this.valid(r)).length); },
        broadOf() {
            const r = this.rows[this.main];
            if (!r || !this.valid(r)) return null;
            const b = O.broad[r.c];
            return b ? ((r.n in b.i) ? b.i[r.n] : b.d) : null;
        },
    };
}
</script>
<?php endif;
if (! empty($scriptOnly)) {
    return;
} ?>
<div class="space-y-2">
    <template x-for="(r, i) in rows" :key="i">
        <div class="rounded-lg border hairline p-2.5 grid gap-2 sm:grid-cols-[auto_minmax(0,1fr)_minmax(0,1fr)_auto] items-center" :class="main === i ? 'ring-1 ring-[var(--accent)]' : ''">
            <label class="flex items-center gap-1.5 text-xs whitespace-nowrap cursor-pointer" title="อาชีพหลัก">
                <input type="radio" :checked="main === i" @change="main = i"><span x-text="main === i ? 'อาชีพหลัก' : 'อาชีพรอง'"></span>
            </label>
            <select class="input !py-2" x-model="r.c" @change="r.n = ''; r.o = ''" aria-label="ประเภทอาชีพ">
                <option value="">— ประเภทอาชีพ —</option>
                <template x-for="c in cats" :key="c"><option :value="c" x-text="c" :selected="c === r.c"></option></template>
            </select>
            <select class="input !py-2" x-model="r.n" :disabled="!r.c" aria-label="อาชีพ">
                <option value="">— อาชีพ —</option>
                <template x-for="n in (O.tree[r.c] || []).concat([O.other])" :key="n"><option :value="n" x-text="n" :selected="n === r.n"></option></template>
            </select>
            <button type="button" class="chip !px-2 justify-self-end" @click="remove(i)" aria-label="ลบอาชีพนี้"><?= icon('x', 'w-3.5 h-3.5') ?></button>
            <input x-show="r.n === O.other" x-cloak x-model="r.o" maxlength="100" class="input !py-2 sm:col-start-2 sm:col-span-2" placeholder="ระบุอาชีพ เช่น ทำไม้กวาดดอกหญ้า">
        </div>
    </template>
    <button type="button" class="btn-ghost !py-1.5 text-sm" @click="add()"><?= icon('plus', 'w-4 h-4') ?>เพิ่มอาชีพ</button>
</div>

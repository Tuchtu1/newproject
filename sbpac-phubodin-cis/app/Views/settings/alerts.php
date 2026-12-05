<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'alerts']) ?>
<?php
$A    = \App\Libraries\AlertRules::class;
$defs = [];
foreach ($A::CONDITIONS as $k => $d) {
    $defs[$k] = ['label' => $d[0], 'type' => $d[1], 'choices' => $d[1] === 'choice' ? $A::choices($k) : []];
}
?>
<div class="grid gap-5 items-start" :class="open && 'xl:grid-cols-[minmax(0,1fr)_420px]'" x-data="alertEditor()">
    <section class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold">กฎเตือนภัย</h3>
                <p class="text-sm muted">ระบบนับจำนวนคนที่เข้าเงื่อนไขทุกครั้งที่เปิดแดชบอร์ด · กฎที่เปิด “ส่งอีเมล” จะส่งสรุปจำนวน (ไม่มีชื่อ) ทุกวันเมื่อจำนวนเปลี่ยนแปลง</p>
            </div>
            <button type="button" class="btn-primary shrink-0" @click="edit(null)"><?= icon('plus', 'w-4 h-4') ?>เพิ่มกฎ</button>
        </div>
        <?php foreach ($rules as $r): [$sl, $sc] = $A::SEVERITY[$r['severity']]; ?>
            <article class="card p-4 flex flex-col sm:flex-row sm:items-center gap-3" style="border-left:3px solid <?= $sc ?>">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="font-semibold"><?= esc($r['name']) ?></h4>
                        <span class="text-[11px] px-1.5 py-0.5 rounded border hairline" style="color:<?= $sc ?>">ความรุนแรง<?= $sl ?></span>
                        <?php if (! $r['enabled']): ?><span class="text-[11px] px-1.5 py-0.5 rounded surface-2 muted">ปิดใช้</span><?php endif ?>
                        <?php if ($r['notify']): ?><span class="text-[11px] px-1.5 py-0.5 rounded surface-2 muted inline-flex items-center gap-1"><?= icon('mail', 'w-3 h-3') ?>ส่งอีเมล</span><?php endif ?>
                    </div>
                    <p class="text-xs muted mt-1"><?= esc($r['text']) ?></p>
                </div>
                <a href="<?= site_url('residents') ?>?rule=<?= $r['id'] ?>" class="text-2xl font-semibold num shrink-0 hover:underline" style="color:<?= $r['count'] ? $sc : 'var(--text-3)' ?>" title="ดูรายชื่อ"><?= nf($r['count']) ?> <span class="text-xs font-normal muted">คน</span></a>
                <div class="flex gap-1 shrink-0">
                    <button type="button" class="chip" @click='edit(<?= json_encode(['id' => (int) $r['id'], 'name' => $r['name'], 'severity' => $r['severity'], 'enabled' => (int) $r['enabled'], 'notify' => (int) $r['notify'], 'cond' => $r['cond']], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS) ?>)'><?= icon('cog', 'w-3.5 h-3.5') ?>แก้ไข</button>
                    <form method="post" action="<?= site_url('settings/alerts/delete/' . $r['id']) ?>" onsubmit="return confirm('ลบกฎนี้?')"><?= csrf_field() ?><button class="chip" title="ลบ"><?= icon('x', 'w-3.5 h-3.5') ?></button></form>
                </div>
            </article>
        <?php endforeach ?>
        <?php if (! $rules): ?><div class="card p-8 text-center muted">ยังไม่มีกฎ — กด “เพิ่มกฎ” เพื่อเริ่ม</div><?php endif ?>
    </section>

    <form method="post" action="<?= site_url('settings/alerts') ?>" class="card card-pad xl:sticky xl:top-24 space-y-4" x-show="open" x-cloak x-transition>
        <?= csrf_field() ?>
        <input type="hidden" name="id" :value="r.id || ''">
        <input type="hidden" name="conditions" :value="JSON.stringify(r.cond)">
        <div class="flex items-center justify-between"><h3 class="card-title" x-text="r.id ? 'แก้ไขกฎ' : 'กฎใหม่'"></h3><button type="button" class="chip" @click="open = false"><?= icon('x', 'w-3.5 h-3.5') ?></button></div>
        <div><label class="label">ชื่อกฎ</label><input name="name" x-model="r.name" maxlength="120" required class="input" placeholder="เช่น เด็กนอกระบบการศึกษาในบ้านที่ไม่มีไฟฟ้า"></div>
        <div>
            <label class="label">เงื่อนไข (ต้องเป็นจริงทุกข้อ)</label>
            <div class="space-y-2">
                <template x-for="(c, i) in r.cond" :key="i">
                    <div class="flex items-center gap-2 rounded-md border hairline px-2.5 py-2">
                        <span class="text-sm flex-1 min-w-0" x-text="defs[c[0]].label"></span>
                        <template x-if="defs[c[0]].type === 'int'"><input type="number" min="0" max="120" class="input !w-20 !py-1 num" x-model.number="c[1]"></template>
                        <template x-if="defs[c[0]].type === 'choice'"><select class="input !w-auto !py-1 max-w-[180px]" x-model="c[1]"><template x-for="o in defs[c[0]].choices" :key="o"><option :value="o" x-text="o" :selected="o == c[1]"></option></template></select></template>
                        <button type="button" class="chip !px-1.5" @click="r.cond.splice(i, 1)" aria-label="ลบเงื่อนไข"><?= icon('x', 'w-3.5 h-3.5') ?></button>
                    </div>
                </template>
                <select class="input" @change="add($event.target.value); $event.target.value = ''" aria-label="เพิ่มเงื่อนไข">
                    <option value="">+ เพิ่มเงื่อนไข…</option>
                    <template x-for="(d, k) in defs" :key="k"><option :value="k" x-text="d.label" :disabled="d.type !== 'int' && r.cond.some(c => c[0] === k)"></option></template>
                </select>
            </div>
        </div>
        <div class="flex items-center justify-between gap-3 rounded-md surface-2 px-3 py-2">
            <span class="text-sm">ตัวอย่างผลลัพธ์</span>
            <span class="text-sm muted" x-text="r.cond.length ? 'บันทึกแล้วระบบจะนับให้' : 'ยังไม่มีเงื่อนไข'"></span>
        </div>
        <div><label class="label">ความรุนแรง</label>
            <div class="grid grid-cols-3 gap-2"><?php foreach ($A::SEVERITY as $k => [$l, $c]): ?><label class="chip justify-center !py-2" :class="r.severity === '<?= $k ?>' && 'active'"><input type="radio" name="severity" value="<?= $k ?>" x-model="r.severity" class="sr-only"><span class="w-2 h-2 rounded-full" style="background:<?= $c ?>"></span><?= $l ?></label><?php endforeach ?></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="enabled" value="1" x-model="r.enabled" class="w-4 h-4">เปิดใช้ (แสดงบนแดชบอร์ด)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify" value="1" x-model="r.notify" class="w-4 h-4">ส่งอีเมลสรุปเมื่อจำนวนเปลี่ยน (ต้องเปิดอีเมลแจ้งเตือน)</label>
        <button class="btn-primary w-full" :disabled="!r.name || !r.cond.length"><?= icon('save', 'w-4 h-4') ?>บันทึกกฎ</button>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function alertEditor() {
    return {
        defs: <?= json_encode($defs, JSON_UNESCAPED_UNICODE) ?>,
        open: false,
        r: { id: null, name: '', severity: 'medium', enabled: true, notify: false, cond: [] },
        edit(x) {
            this.r = x ? Object.assign({}, x, { enabled: !!x.enabled, notify: !!x.notify, cond: x.cond.map((c) => [c[0], c[1]]) }) : { id: null, name: '', severity: 'medium', enabled: true, notify: false, cond: [] };
            this.open = true;
            this.$nextTick(() => this.$root.querySelector('form[x-show] input[name=name]')?.focus());
        },
        add(k) {
            if (!k) return;
            const d = this.defs[k];
            this.r.cond.push([k, d.type === 'int' ? (k === 'age_min' ? 60 : 17) : d.type === 'choice' ? d.choices[0] : 1]);
        },
    };
}
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'menu']) ?>
<?php
use App\Libraries\NavMenu;

$iconSvg = [];
foreach (array_unique(array_merge(NavMenu::ICONS, ['menu'])) as $n) {
    $iconSvg[$n] = icon($n, 'w-[18px] h-[18px] shrink-0');
}
$J = static fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>

<div x-data="menuEditor()" class="space-y-5">
    <section class="card card-pad reveal">
        <div class="flex flex-wrap items-start gap-4">
            <span class="card-head-ico !w-11 !h-11"><?= icon('menu', 'w-5 h-5') ?></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold">จัดเมนูหลักของระบบ</h2>
                <p class="text-sm muted mt-1">เลือกตำแหน่งเมนู จัดลำดับ ย้ายหมวด เปลี่ยนชื่อ/ไอคอน ซ่อนเมนู กำหนดว่าบทบาทใดเห็น เลือกปุ่มลัดบนมือถือ และเพิ่มลิงก์เอง — มีผลกับ <b style="color:var(--text)">ผู้ใช้ทุกคน</b> หลังบันทึก</p>
                <p class="text-xs mt-2 flex items-start gap-1.5" style="color:var(--text-3)"><?= icon('shield', 'w-3.5 h-3.5 mt-0.5 shrink-0') ?>การซ่อนเมนูเป็นการจัดหน้าจอเท่านั้น ไม่ได้เพิ่มหรือถอนสิทธิ์ — สิทธิ์เข้าแต่ละหน้ายังเป็นไปตามบทบาทเสมอ และเมนู “ตั้งค่าระบบ” จะแสดงให้ผู้ดูแลระบบเห็นเสมอ</p>
            </div>
        </div>
    </section>

    <!-- 1) ตำแหน่ง -->
    <div class="sec-head reveal"><span class="sec-num">1</span><div><h2 class="sec-title">ตำแหน่งเมนู</h2><p class="sec-sub">บนคอมพิวเตอร์และแท็บเล็ต · มือถือใช้แถบล่าง + เมนูเลื่อนเสมอ</p></div><span class="sec-line"></span></div>
    <div class="grid sm:grid-cols-3 gap-4">
        <?php foreach (NavMenu::POSITIONS as $k => [$l, $d]): ?>
            <button type="button" class="preset-card reveal text-left" :class="cfg.position === '<?= $k ?>' && 'on'" @click="cfg.position = '<?= $k ?>'" :aria-pressed="cfg.position === '<?= $k ?>'">
                <span class="pc-check"><?= icon('check', 'w-4 h-4') ?></span>
                <span class="mock" style="background:var(--bg);height:96px;<?= $k === 'top' ? 'flex-direction:column' : ($k === 'right' ? 'flex-direction:row-reverse' : '') ?>">
                    <?php if ($k === 'top'): ?>
                        <span style="height:18px;background:var(--accent-base);display:flex;align-items:center;gap:6px;padding:0 8px"><i style="width:9px;height:9px;border-radius:50%;background:#e2c056"></i><?php for ($i = 0; $i < 4; $i++): ?><i style="width:<?= [22, 30, 28, 16][$i] ?>px;height:4px;border-radius:2px;background:rgba(255,255,255,<?= $i === 1 ? '.95' : '.45' ?>)"></i><?php endfor ?></span>
                        <span style="flex:1;display:flex;gap:6px;padding:8px"><i style="flex:1;background:var(--surface);border:1px solid var(--border);border-radius:4px"></i><i style="flex:1;background:var(--surface);border:1px solid var(--border);border-radius:4px"></i><i style="flex:1;background:var(--surface);border:1px solid var(--border);border-radius:4px"></i></span>
                    <?php else: ?>
                        <span style="width:30%;background:var(--accent-base);display:flex;flex-direction:column;gap:5px;padding:8px 7px"><i style="width:10px;height:10px;border-radius:50%;background:#e2c056"></i><?php for ($i = 0; $i < 5; $i++): ?><i style="height:4px;border-radius:2px;width:<?= [80, 62, 74, 56, 68][$i] ?>%;background:rgba(255,255,255,<?= $i === 1 ? '.95' : '.45' ?>)"></i><?php endfor ?></span>
                        <span style="flex:1;display:flex;flex-direction:column;gap:6px;padding:8px"><i style="height:10px;background:var(--surface);border:1px solid var(--border);border-radius:3px"></i><span style="flex:1;display:flex;gap:6px"><i style="flex:1;background:var(--surface);border:1px solid var(--border);border-radius:4px"></i><i style="flex:1;background:var(--surface);border:1px solid var(--border);border-radius:4px"></i></span></span>
                    <?php endif ?>
                </span>
                <span><span class="block font-semibold"><?= $l ?></span><span class="block text-xs muted mt-1 leading-relaxed"><?= $d ?></span></span>
            </button>
        <?php endforeach ?>
    </div>
    <label class="card card-pad reveal flex items-center justify-between gap-4 cursor-pointer">
        <span><span class="block font-medium">แสดงชื่อหมวดเมนู</span><span class="block text-xs muted mt-1">เช่น “ภาพรวม”, “ข้อมูลพื้นที่” — ปิดไว้จะเห็นเป็นเส้นคั่นแทน (ในแถบด้านบน ชื่อหมวดใช้เป็นปุ่มเปิดเมนูย่อยเสมอ)</span></span>
        <span class="relative inline-flex items-center shrink-0">
            <input type="checkbox" class="sr-only peer" x-model="cfg.showGroups">
            <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
            <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
        </span>
    </label>

    <!-- 2) จัดเมนู + ตัวอย่าง -->
    <div class="sec-head reveal"><span class="sec-num">2</span><div><h2 class="sec-title">จัดลำดับและหมวดเมนู</h2><p class="sec-sub">ใช้ลูกศรเลื่อนขึ้น–ลง หรือลากวาง (บนคอมพิวเตอร์) · กดรูปตาเพื่อซ่อน/แสดง · กดรูปเฟืองเพื่อเปลี่ยนไอคอนและบทบาทที่เห็น</p></div><span class="sec-line"></span></div>
    <div class="grid xl:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">
        <div class="space-y-4">
            <template x-for="(g, gi) in cfg.groups" :key="g.id">
                <section class="card reveal in" @dragover.prevent @drop.prevent="dropTo(gi, g.items.length)">
                    <div class="flex items-center gap-2 px-4 py-3 border-b hairline">
                        <span class="sec-num !w-8 !h-8 !text-xs" x-text="gi + 1"></span>
                        <input class="input !py-1.5 font-semibold flex-1 min-w-0" maxlength="30" x-model="g.label" aria-label="ชื่อหมวด">
                        <button type="button" class="btn-icon !w-9 !h-9" @click="moveGroup(gi, -1)" :disabled="gi === 0" title="เลื่อนหมวดขึ้น"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="m18 15-6-6-6 6"/></svg></button>
                        <button type="button" class="btn-icon !w-9 !h-9" @click="moveGroup(gi, 1)" :disabled="gi === cfg.groups.length - 1" title="เลื่อนหมวดลง"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="m6 9 6 6 6-6"/></svg></button>
                        <button type="button" class="btn-icon !w-9 !h-9 text-red-600" @click="removeGroup(gi)" x-show="cfg.groups.length > 1" title="ลบหมวด (ย้ายเมนูไปหมวดก่อนหน้า)"><?= icon('x', 'w-4 h-4') ?></button>
                    </div>
                    <ul class="divide-y hairline">
                        <template x-for="(k, ii) in g.items" :key="k">
                            <li class="px-3 sm:px-4 py-2.5" draggable="true" @dragstart="drag = k" @dragend="drag = null" @dragover.prevent.stop @drop.prevent.stop="dropTo(gi, ii)"
                                :class="{ 'opacity-50': isHidden(k), 'ring-2 ring-inset': drag && drag !== k }" style="--tw-ring-color:color-mix(in srgb,var(--brand) 25%,transparent)">
                                <div class="flex items-center gap-2">
                                    <span class="hidden sm:grid place-items-center w-5 cursor-grab muted" title="ลากเพื่อย้าย"><svg viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg></span>
                                    <span class="grid place-items-center w-9 h-9 rounded-md shrink-0" style="background:var(--surface-2);color:var(--text-2)" x-html="svg(iconOf(k))"></span>
                                    <div class="min-w-0 flex-1">
                                        <input class="input !py-1.5 !text-sm w-full" maxlength="40" :value="labelOf(k) || meta(k).label" @input="setLabel(k, $event.target.value)" :placeholder="meta(k).label" :aria-label="'ชื่อเมนู ' + meta(k).label">
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px]" style="color:var(--text-3)">
                                            <span x-show="meta(k).isLink" class="badge">ลิงก์เพิ่มเติม</span>
                                            <span x-show="meta(k).pinned" class="badge">แสดงให้ผู้ดูแลเสมอ</span>
                                            <span x-show="cfg.bottom.includes(k)" class="badge badge-approved">ปุ่มลัดมือถือ</span>
                                            <span x-text="rolesText(k)"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" class="btn-icon !w-8 !h-8" @click="move(gi, ii, -1)" :disabled="gi === 0 && ii === 0" title="เลื่อนขึ้น"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="m18 15-6-6-6 6"/></svg></button>
                                        <button type="button" class="btn-icon !w-8 !h-8" @click="move(gi, ii, 1)" :disabled="gi === cfg.groups.length - 1 && ii === g.items.length - 1" title="เลื่อนลง"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="m6 9 6 6 6-6"/></svg></button>
                                        <button type="button" class="btn-icon !w-8 !h-8" @click="toggleHidden(k)" :disabled="meta(k).pinned" :title="isHidden(k) ? 'แสดงเมนูนี้' : 'ซ่อนเมนูนี้'" :aria-pressed="!isHidden(k)">
                                            <span x-show="!isHidden(k)"><?= icon('eye', 'w-4 h-4') ?></span>
                                            <svg x-show="isHidden(k)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 4.3-1"/></svg>
                                        </button>
                                        <button type="button" class="btn-icon !w-8 !h-8" @click="open = open === k ? null : k" :aria-expanded="open === k" title="ไอคอน หมวด และบทบาท"><?= icon('cog', 'w-4 h-4') ?></button>
                                    </div>
                                </div>
                                <div x-show="open === k" x-transition.opacity class="mt-3 ml-0 sm:ml-16 space-y-3 text-sm">
                                    <div>
                                        <div class="text-xs font-semibold mb-1.5">ย้ายไปหมวด</div>
                                        <select class="input !py-1.5 !text-sm w-full sm:w-auto" @change="moveTo(k, +$event.target.value)">
                                            <template x-for="(g2, gj) in cfg.groups" :key="g2.id"><option :value="gj" :selected="gj === gi" x-text="g2.label"></option></template>
                                        </select>
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold mb-1.5">ไอคอน</div>
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="n in iconNames" :key="n">
                                                <button type="button" class="grid place-items-center w-9 h-9 rounded-md border" :title="n" @click="setIcon(k, n)"
                                                        :style="iconOf(k) === n ? 'border-color:var(--brand);background:var(--brand-soft);color:var(--brand)' : 'border-color:var(--border);color:var(--text-2)'" x-html="svg(n)"></button>
                                            </template>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold mb-1.5">บทบาทที่เห็นเมนูนี้</div>
                                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                                            <template x-for="(rl, r) in ROLES" :key="r">
                                                <label class="inline-flex items-center gap-2" :class="!meta(k).allowed.includes(r) && 'opacity-45'">
                                                    <input type="checkbox" class="w-4 h-4 accent-[var(--brand)]" :checked="roleSees(k, r)" :disabled="!meta(k).allowed.includes(r) || (meta(k).pinned && r === 'super_admin')" @change="toggleRole(k, r)">
                                                    <span x-text="rl"></span><span x-show="!meta(k).allowed.includes(r)" class="text-[11px] muted">(ไม่มีสิทธิ์เข้าหน้านี้)</span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                    <div x-show="meta(k).isLink" class="grid sm:grid-cols-[1fr_auto] gap-2 items-end">
                                        <label class="block"><span class="text-xs font-semibold">ที่อยู่ลิงก์</span>
                                            <input class="input !py-1.5 !text-sm w-full mt-1" :value="meta(k).isLink ? cfg.links[k].url : ''" @change="cfg.links[k].url = $event.target.value.trim()" placeholder="https://... หรือ เส้นทางในระบบ เช่น residents?tier=red"></label>
                                        <button type="button" class="btn-ghost !text-red-600" @click="removeLink(k)"><?= icon('x', 'w-4 h-4') ?>ลบลิงก์นี้</button>
                                    </div>
                                </div>
                            </li>
                        </template>
                        <li x-show="!g.items.length" class="px-4 py-6 text-center text-sm muted">ยังไม่มีเมนูในหมวดนี้ — ลากเมนูมาวาง หรือใช้ “ย้ายไปหมวด”</li>
                    </ul>
                </section>
            </template>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn-ghost" @click="addGroup()" :disabled="cfg.groups.length >= 8"><?= icon('plus', 'w-4 h-4') ?>เพิ่มหมวด</button>
            </div>
        </div>

        <!-- ตัวอย่างสด -->
        <aside class="card reveal xl:sticky xl:top-24 overflow-hidden">
            <div class="px-4 py-3 border-b hairline">
                <div class="font-semibold text-sm">ตัวอย่างเมนู</div>
                <label class="mt-2 flex items-center gap-2 text-xs muted">มองในฐานะ
                    <select class="input !py-1 !text-xs flex-1" x-model="viewAs"><template x-for="(rl, r) in ROLES" :key="r"><option :value="r" x-text="rl"></option></template></select>
                </label>
            </div>
            <div class="sidepanel p-2.5 max-h-[60vh] overflow-y-auto" style="background:var(--surface)">
                <template x-for="(g, gi) in preview()" :key="gi">
                    <div>
                        <div x-show="cfg.showGroups || cfg.position === 'top'" class="nav-group" x-text="g.label"></div>
                        <div x-show="!cfg.showGroups && cfg.position !== 'top' && gi > 0" class="my-2 mx-3 border-t" style="border-color:var(--border)"></div>
                        <template x-for="k in g.items" :key="k">
                            <div class="nav-link"><span x-html="svg(iconOf(k))"></span><span class="truncate" x-text="labelOf(k) || meta(k).label"></span></div>
                        </template>
                    </div>
                </template>
                <p x-show="!preview().length" class="text-xs p-3" style="color:var(--text-3)">บทบาทนี้จะไม่เห็นเมนูใดเลย</p>
            </div>
            <div class="border-t hairline px-2 py-1.5 flex" style="background:var(--surface)" aria-label="ตัวอย่างแถบล่างมือถือ">
                <template x-for="k in bottomPreview()" :key="k">
                    <div class="bottom-link min-w-0"><span class="bl-icon" x-html="svg(iconOf(k))"></span><span class="truncate max-w-full" x-text="shortOf(k)"></span></div>
                </template>
                <div class="bottom-link"><span class="bl-icon" x-html="svg('menu')"></span>เมนู</div>
            </div>
        </aside>
    </div>

    <!-- 3) ปุ่มลัดมือถือ -->
    <div class="sec-head reveal"><span class="sec-num">3</span><div><h2 class="sec-title">ปุ่มลัดแถบล่าง (มือถือ)</h2><p class="sec-sub">เลือกได้ 4 ปุ่ม + ปุ่ม “เมนู” ท้ายแถบเสมอ · ผู้ใช้ที่ไม่มีสิทธิ์ในหน้านั้นจะไม่เห็นปุ่ม</p></div><span class="sec-line"></span></div>
    <section class="card card-pad reveal">
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <template x-for="i in [0, 1, 2, 3]" :key="i">
                <label class="block">
                    <span class="text-xs font-semibold" x-text="'ปุ่มที่ ' + (i + 1)"></span>
                    <select class="input w-full mt-1" @change="setBottom(i, $event.target.value)">
                        <option value="" :selected="!cfg.bottom[i]">— ไม่ใช้ —</option>
                        <template x-for="k in allKeys()" :key="k"><option :value="k" :selected="cfg.bottom[i] === k" x-text="labelOf(k) || meta(k).label"></option></template>
                    </select>
                </label>
            </template>
        </div>
    </section>

    <!-- 4) ลิงก์เพิ่มเติม -->
    <div class="sec-head reveal"><span class="sec-num">4</span><div><h2 class="sec-title">เพิ่มลิงก์เอง</h2><p class="sec-sub">เช่น เว็บไซต์มูลนิธิ แบบฟอร์มออนไลน์ หรือหน้าในระบบที่กรองไว้แล้ว (สูงสุด 12 ลิงก์)</p></div><span class="sec-line"></span></div>
    <section class="card card-pad reveal">
        <div class="grid md:grid-cols-[1fr_1.4fr_auto] gap-3 items-end">
            <label class="block"><span class="text-xs font-semibold">ชื่อเมนู</span><input class="input w-full mt-1" maxlength="40" x-model="nl.label" placeholder="เช่น เว็บไซต์มูลนิธิภูบดินทร์"></label>
            <label class="block"><span class="text-xs font-semibold">ที่อยู่ลิงก์</span><input class="input w-full mt-1" x-model="nl.url" placeholder="https://... หรือ residents?tier=red"></label>
            <button type="button" class="btn-primary" @click="addLink()"><?= icon('plus', 'w-4 h-4') ?>เพิ่มลิงก์</button>
        </div>
        <p class="text-xs mt-2" :class="nlErr ? 'text-red-600' : 'muted'" x-text="nlErr || 'ลิงก์ภายนอกจะเปิดในแท็บใหม่ · ลิงก์ใหม่จะอยู่ท้ายหมวดสุดท้าย ย้ายได้ในข้อ 2'"></p>
    </section>

    <!-- แถบบันทึก -->
    <div class="savebar sticky z-30 -mx-4 sm:-mx-6 xl:-mx-8 border-t hairline bottom-[calc(60px+env(safe-area-inset-bottom))] md:bottom-0" style="background:var(--surface);box-shadow:0 -8px 24px -16px rgba(0,0,0,.25)">
        <div class="max-w-[1720px] mx-auto px-4 sm:px-6 xl:px-8 py-3 flex flex-wrap items-center gap-2">
            <span class="text-sm min-w-0 flex-1 leading-snug"><span class="muted hidden sm:inline">ตำแหน่ง:</span> <b x-text="posNames[cfg.position]"></b> · <span x-text="countVisible() + ' เมนูที่แสดง'"></span></span>
            <form method="post" action="<?= site_url('settings/menu/reset') ?>" onsubmit="return confirm('คืนค่าเมนูเริ่มต้นทั้งหมด? การจัดเมนู ชื่อ ไอคอน และลิงก์ที่เพิ่มจะถูกล้าง')">
                <?= csrf_field() ?><button class="btn-ghost"><?= icon('reset', 'w-4 h-4') ?><span class="hidden sm:inline">คืนค่าเริ่มต้น</span></button>
            </form>
            <a href="<?= site_url('settings/menu') ?>" class="btn-ghost">ยกเลิก</a>
            <form method="post" action="<?= site_url('settings/menu') ?>" @submit="$refs.json.value = JSON.stringify(cfg)">
                <?= csrf_field() ?><input type="hidden" name="nav_json" x-ref="json">
                <button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึกเมนู</button>
            </form>
        </div>
    </div>
</div>

<script>
function menuEditor() {
    const CAT = <?= $J(NavMenu::catalog()) ?>;
    const ICON = <?= $J($iconSvg) ?>;
    const ROLE_KEYS = <?= $J(array_keys(NavMenu::ROLES)) ?>;
    const obj = (v) => (v && !Array.isArray(v) ? v : {});
    const init = <?= $J($cfg) ?>;
    ['labels', 'icons', 'roles', 'links'].forEach((k) => { init[k] = obj(init[k]); });
    return {
        cfg: init,
        ROLES: <?= $J(NavMenu::ROLES) ?>,
        iconNames: <?= $J(NavMenu::ICONS) ?>,
        posNames: <?= $J(array_map(static fn ($p) => $p[0], NavMenu::POSITIONS)) ?>,
        open: null, drag: null, viewAs: 'super_admin',
        nl: { label: '', url: '' }, nlErr: '',
        svg(n) { return ICON[n] || ICON.link; },
        meta(k) {
            if (CAT[k]) return { ...CAT[k], isLink: false };
            const l = this.cfg.links[k] || { label: k, icon: 'link' };
            return { label: l.label, short: l.label.slice(0, 12), icon: l.icon, allowed: ROLE_KEYS, pinned: false, isLink: true };
        },
        labelOf(k) { return this.meta(k).isLink ? this.cfg.links[k].label : (this.cfg.labels[k] || ''); },
        shortOf(k) { const l = this.labelOf(k); return l ? l.slice(0, 12) : this.meta(k).short; },
        setLabel(k, v) {
            if (this.meta(k).isLink) { this.cfg.links[k].label = v; return; }
            v = v.trim();
            if (!v || v === CAT[k].label) delete this.cfg.labels[k]; else this.cfg.labels[k] = v;
        },
        iconOf(k) { return this.meta(k).isLink ? this.cfg.links[k].icon : (this.cfg.icons[k] || CAT[k].icon); },
        setIcon(k, n) {
            if (this.meta(k).isLink) { this.cfg.links[k].icon = n; return; }
            if (n === CAT[k].icon) delete this.cfg.icons[k]; else this.cfg.icons[k] = n;
        },
        isHidden(k) { return this.cfg.hidden.includes(k); },
        toggleHidden(k) {
            if (this.meta(k).pinned) return;
            this.cfg.hidden = this.isHidden(k) ? this.cfg.hidden.filter((x) => x !== k) : [...this.cfg.hidden, k];
        },
        roleSees(k, r) {
            const m = this.meta(k);
            if (!m.allowed.includes(r)) return false;
            return !this.cfg.roles[k] || this.cfg.roles[k].includes(r);
        },
        toggleRole(k, r) {
            const allowed = this.meta(k).allowed;
            let cur = this.cfg.roles[k] ? [...this.cfg.roles[k]] : [...allowed];
            cur = cur.includes(r) ? cur.filter((x) => x !== r) : [...cur, r];
            if (allowed.every((x) => cur.includes(x))) delete this.cfg.roles[k]; else this.cfg.roles[k] = cur.filter((x) => allowed.includes(x));
        },
        rolesText(k) {
            const m = this.meta(k);
            const seen = ROLE_KEYS.filter((r) => this.roleSees(k, r));
            if (this.isHidden(k)) return 'ซ่อนจากเมนู';
            if (seen.length === ROLE_KEYS.length) return 'ทุกบทบาท';
            if (!seen.length) return 'ไม่มีบทบาทใดเห็น';
            return 'เห็น: ' + seen.map((r) => this.ROLES[r]).join(', ');
        },
        flat() { return this.cfg.groups.flatMap((g, gi) => g.items.map((k, ii) => ({ k, gi, ii }))); },
        move(gi, ii, dir) {
            const g = this.cfg.groups[gi], k = g && g.items[ii];
            if (k === undefined) return;
            const j = ii + dir;
            if (j >= 0 && j < g.items.length) { g.items.splice(ii, 1); g.items.splice(j, 0, k); return; }
            const ng = gi + dir;                       // ข้ามไปหมวดถัดไป/ก่อนหน้า
            if (ng < 0 || ng >= this.cfg.groups.length) return;
            g.items.splice(ii, 1);
            if (dir < 0) this.cfg.groups[ng].items.push(k); else this.cfg.groups[ng].items.unshift(k);
        },
        moveTo(k, gj) {
            this.cfg.groups.forEach((g) => { const i = g.items.indexOf(k); if (i > -1) g.items.splice(i, 1); });
            this.cfg.groups[gj].items.push(k);
        },
        dropTo(gi, ii) {
            const k = this.drag; this.drag = null;
            if (!k) return;
            let src = null;
            this.cfg.groups.forEach((g, x) => { const i = g.items.indexOf(k); if (i > -1) { src = [x, i]; g.items.splice(i, 1); } });
            if (src && src[0] === gi && src[1] < ii) ii--;
            this.cfg.groups[gi].items.splice(Math.max(0, ii), 0, k);
        },
        moveGroup(gi, dir) {
            const j = gi + dir, gs = this.cfg.groups;
            if (j < 0 || j >= gs.length) return;
            [gs[gi], gs[j]] = [gs[j], gs[gi]];
        },
        addGroup() {
            let n = 1; while (this.cfg.groups.some((g) => g.id === 'gn' + n)) n++;
            this.cfg.groups.push({ id: 'gn' + n, label: 'หมวดใหม่', items: [] });
        },
        removeGroup(gi) {
            const g = this.cfg.groups[gi];
            if (g.items.length && !confirm('ลบหมวด “' + g.label + '”? เมนูในหมวดนี้จะย้ายไปหมวด' + (gi ? 'ก่อนหน้า' : 'ถัดไป'))) return;
            const to = this.cfg.groups[gi ? gi - 1 : 1];
            to.items.push(...g.items);
            this.cfg.groups.splice(gi, 1);
        },
        allKeys() { return this.flat().map((x) => x.k); },
        setBottom(i, k) {
            const b = [...this.cfg.bottom];
            if (k) { const d = b.indexOf(k); if (d > -1 && d !== i) b[d] = b[i]; b[i] = k; } else b.splice(i, 1);
            this.cfg.bottom = b.filter(Boolean).slice(0, 4);
        },
        visibleFor(k, r) {
            if (this.meta(k).pinned && r === 'super_admin') return true;
            return !this.isHidden(k) && this.roleSees(k, r);
        },
        preview() {
            return this.cfg.groups.map((g) => ({ label: g.label, items: g.items.filter((k) => this.visibleFor(k, this.viewAs)) })).filter((g) => g.items.length);
        },
        bottomPreview() { return this.cfg.bottom.filter((k) => this.meta(k).allowed.includes(this.viewAs) && this.roleSees(k, this.viewAs)); },
        countVisible() { return this.allKeys().filter((k) => !this.isHidden(k)).length; },
        addLink() {
            const label = this.nl.label.trim(), url = this.nl.url.trim();
            this.nlErr = '';
            if (!label || !url) { this.nlErr = 'กรอกชื่อเมนูและที่อยู่ลิงก์'; return; }
            const ok = /^https?:\/\/[^\s<>"']+$/i.test(url) || /^\/?[a-z0-9\-_\/]+(\?[a-z0-9\-_=&%.]*)?$/i.test(url);
            if (!ok) { this.nlErr = 'ที่อยู่ลิงก์ต้องขึ้นต้นด้วย https:// หรือเป็นเส้นทางในระบบ (ตัวอักษรอังกฤษ ตัวเลข / - _)'; return; }
            if (Object.keys(this.cfg.links).length >= 12) { this.nlErr = 'เพิ่มได้สูงสุด 12 ลิงก์'; return; }
            const k = 'x_' + Math.random().toString(36).slice(2, 10);
            this.cfg.links[k] = { label, url, icon: 'link' };
            this.cfg.groups[this.cfg.groups.length - 1].items.push(k);
            this.nl = { label: '', url: '' };
            this.open = k;
        },
        removeLink(k) {
            delete this.cfg.links[k];
            this.cfg.groups.forEach((g) => { const i = g.items.indexOf(k); if (i > -1) g.items.splice(i, 1); });
            this.cfg.bottom = this.cfg.bottom.filter((x) => x !== k);
            this.cfg.hidden = this.cfg.hidden.filter((x) => x !== k);
            delete this.cfg.roles[k];
        },
    };
}
</script>
<?= $this->endSection() ?>

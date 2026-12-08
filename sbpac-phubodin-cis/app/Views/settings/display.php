<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'display']) ?>
<?php
$totalHidden = count($hidden);
$GI = ['ส่วนและกราฟ' => 'layers', 'คอลัมน์ในตาราง' => 'database', 'ช่องข้อมูลในโปรไฟล์รายบุคคล' => 'id'];
?>
<?php $roles = \App\Libraries\NavMenu::ROLES; ?>
<form method="post" action="<?= site_url('settings/display') ?>" x-data="{ dirty: false, own: <?= $role === '' || $own ? 'true' : 'false' ?> }" @change="dirty = true">
    <?= csrf_field() ?>
    <input type="hidden" name="role" value="<?= esc($role, 'attr') ?>">
    <input type="hidden" name="own" :value="own ? '1' : '0'">
    <div class="flex flex-col lg:flex-row lg:items-end gap-3 justify-between">
        <div>
            <h2 class="text-xl font-semibold">การแสดงผลแดชบอร์ดและข้อมูลพื้นที่</h2>
            <p class="text-sm muted mt-1 max-w-3xl">ติ๊ก = แสดง · เอาติ๊กออก = ซ่อน สำหรับผู้ใช้ทุกคน (รวมผู้ดูแล) ในหน้าแดชบอร์ดสถานการณ์และหน้าหมวด “ข้อมูลพื้นที่” ·
                เป็นการซ่อนจากหน้าจอเท่านั้น ข้อมูลยังอยู่ในระบบ ส่งออก CSV และรายงานยังมีครบ — การปิดบังข้อมูลส่วนบุคคลยังเป็นไปตาม PDPA เดิม</p>
        </div>
        <div class="text-sm muted shrink-0">ซ่อนอยู่ <b class="num" style="color:var(--text)"><?= $totalHidden ?></b> รายการ</div>
    </div>

    <!-- ชุดการแสดงผลตามบทบาท -->
    <section class="card card-pad mt-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-semibold mr-1">ตั้งค่าสำหรับ</span>
            <a href="<?= site_url('settings/display') ?>" class="chip <?= $role === '' ? 'active' : '' ?>">ทุกบทบาท (ชุดหลัก)</a>
            <?php foreach ($roles as $rk => $rl): ?>
                <a href="<?= site_url('settings/display') ?>?role=<?= $rk ?>" class="chip <?= $role === $rk ? 'active' : '' ?>"><?= esc($rl) ?><?php if (isset($sets[$rk])): ?> <span class="text-[11px]" style="color:var(--accent)">· ชุดเฉพาะ</span><?php endif ?></a>
            <?php endforeach ?>
        </div>
        <?php if ($role === ''): ?>
            <p class="text-xs muted mt-2">ชุดหลักใช้กับทุกบทบาท ยกเว้นบทบาทที่ตั้ง “ชุดเฉพาะ” ไว้<?= $sets ? ' (ตอนนี้: ' . esc(implode(', ', array_map(static fn ($r) => $roles[$r], array_keys($sets)))) . ')' : '' ?> · ใช้แยกให้ผู้บริหาร นักวิเคราะห์ และเจ้าหน้าที่ภาคสนาม เห็นหน้าจอคนละแบบได้</p>
        <?php else: ?>
            <div class="mt-3 grid sm:grid-cols-2 gap-2">
                <label class="flex items-start gap-2 rounded-lg border hairline p-3 cursor-pointer" :class="!own && 'ring-1 ring-[var(--accent)]'">
                    <input type="radio" class="mt-1" :checked="!own" @change="own = false; dirty = true">
                    <span><span class="block text-sm font-medium">ใช้ชุดเดียวกับทุกบทบาท</span><span class="block text-xs muted">ซ่อน/แสดงตามชุดหลัก · ไม่ต้องตั้งแยก</span></span>
                </label>
                <label class="flex items-start gap-2 rounded-lg border hairline p-3 cursor-pointer" :class="own && 'ring-1 ring-[var(--accent)]'">
                    <input type="radio" class="mt-1" :checked="own" @change="own = true; dirty = true">
                    <span><span class="block text-sm font-medium">ตั้งชุดเฉพาะ “<?= esc($roles[$role]) ?>”</span><span class="block text-xs muted">ติ๊กด้านล่างเฉพาะบทบาทนี้ (เริ่มจากค่าของชุดหลัก)</span></span>
                </label>
            </div>
        <?php endif ?>
    </section>

    <nav class="mt-4 flex flex-wrap gap-1.5" aria-label="ไปยังหน้า">
        <?php foreach ($catalog as $page => $p):
            $n = 0; foreach ($p['groups'] as $items) { $n += count(array_intersect_key($items, $hidden)); } ?>
            <a href="#<?= $page ?>" class="chip"><?= esc($p['label']) ?><?php if ($n): ?> <span class="num" style="color:var(--warn)">· ซ่อน <?= $n ?></span><?php endif ?></a>
        <?php endforeach ?>
    </nav>

    <div class="mt-4 space-y-4" :class="!own && 'opacity-50 pointer-events-none select-none'" :aria-disabled="!own">
        <?php foreach ($catalog as $page => $p): ?>
            <section id="<?= $page ?>" class="card card-pad scroll-mt-24">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="card-title"><?= esc($p['label']) ?></h3>
                    <span class="flex items-center gap-3">
                        <button type="submit" name="preview_page" value="<?= esc($page, 'attr') ?>" formaction="<?= site_url('settings/display/preview') ?>" formtarget="_blank" class="btn-ghost !py-1 !px-2.5 text-xs" title="เปิดหน้านี้ในแท็บใหม่ตามที่ติ๊กไว้ — ยังไม่บันทึก"><?= icon('eye', 'w-3.5 h-3.5') ?>ดูตัวอย่างก่อนบันทึก</button>
                        <a href="<?= site_url($page === 'dashboard' ? '/' : $page) ?>" target="_blank" class="text-xs underline muted">เปิดหน้านี้ ↗</a>
                    </span>
                </div>
                <?php foreach ($p['groups'] as $gname => $items): ?>
                    <div class="mt-4" x-data>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="muted"><?= icon($GI[$gname] ?? 'layers', 'w-4 h-4') ?></span>
                            <span class="text-sm font-semibold"><?= $gname ?></span>
                            <span class="text-[11px] muted">(<?= count($items) ?>)</span>
                            <span class="ml-auto flex gap-1.5">
                                <button type="button" class="chip !py-0.5 text-[11px]" @click="$el.closest('[x-data]').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true); $dispatch('change')">แสดงทั้งหมด</button>
                                <button type="button" class="chip !py-0.5 text-[11px]" @click="$el.closest('[x-data]').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false); $dispatch('change')">ซ่อนทั้งหมด</button>
                            </span>
                        </div>
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-x-4 gap-y-1">
                            <?php foreach ($items as $k => $label): $on = ! isset($hidden[$k]); ?>
                                <label class="flex items-start gap-2 py-1 text-sm cursor-pointer">
                                    <input type="checkbox" name="show[]" value="<?= esc($k, 'attr') ?>" class="w-4 h-4 mt-0.5 shrink-0" <?= $on ? 'checked' : '' ?>>
                                    <span class="<?= $on ? '' : 'muted line-through' ?>"><?= esc($label) ?></span>
                                </label>
                            <?php endforeach ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </section>
        <?php endforeach ?>
    </div>

    <div class="sticky bottom-3 z-10 mt-4 flex justify-end">
        <div class="card px-4 py-2.5 flex items-center gap-3 shadow-lg">
            <span class="text-xs muted" x-show="dirty" x-cloak>มีการเปลี่ยนแปลงที่ยังไม่บันทึก</span>
            <button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึก<?= $role ? ' (' . esc($roles[$role]) . ')' : 'การแสดงผล' ?></button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

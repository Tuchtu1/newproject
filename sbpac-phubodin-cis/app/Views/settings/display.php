<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'display']) ?>
<?php
$totalHidden = count($hidden);
$GI = ['ส่วนและกราฟ' => 'layers', 'คอลัมน์ในตาราง' => 'database', 'ช่องข้อมูลในโปรไฟล์รายบุคคล' => 'id'];
?>
<form method="post" action="<?= site_url('settings/display') ?>" x-data="{ dirty: false }" @change="dirty = true">
    <?= csrf_field() ?>
    <div class="flex flex-col lg:flex-row lg:items-end gap-3 justify-between">
        <div>
            <h2 class="text-xl font-semibold">การแสดงผลแดชบอร์ดและข้อมูลพื้นที่</h2>
            <p class="text-sm muted mt-1 max-w-3xl">ติ๊ก = แสดง · เอาติ๊กออก = ซ่อน สำหรับผู้ใช้ทุกคน (รวมผู้ดูแล) ในหน้าแดชบอร์ดสถานการณ์และหน้าหมวด “ข้อมูลพื้นที่” ·
                เป็นการซ่อนจากหน้าจอเท่านั้น ข้อมูลยังอยู่ในระบบ ส่งออก CSV และรายงานยังมีครบ — การปิดบังข้อมูลส่วนบุคคลยังเป็นไปตาม PDPA เดิม</p>
        </div>
        <div class="text-sm muted shrink-0">ซ่อนอยู่ <b class="num" style="color:var(--text)"><?= $totalHidden ?></b> รายการ</div>
    </div>

    <nav class="mt-4 flex flex-wrap gap-1.5" aria-label="ไปยังหน้า">
        <?php foreach ($catalog as $page => $p):
            $n = 0; foreach ($p['groups'] as $items) { $n += count(array_intersect_key($items, $hidden)); } ?>
            <a href="#<?= $page ?>" class="chip"><?= esc($p['label']) ?><?php if ($n): ?> <span class="num" style="color:var(--warn)">· ซ่อน <?= $n ?></span><?php endif ?></a>
        <?php endforeach ?>
    </nav>

    <div class="mt-4 space-y-4">
        <?php foreach ($catalog as $page => $p): ?>
            <section id="<?= $page ?>" class="card card-pad scroll-mt-24">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="card-title"><?= esc($p['label']) ?></h3>
                    <a href="<?= site_url($page === 'dashboard' ? '/' : $page) ?>" target="_blank" class="text-xs underline muted">เปิดหน้านี้ ↗</a>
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
            <button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึกการแสดงผล</button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

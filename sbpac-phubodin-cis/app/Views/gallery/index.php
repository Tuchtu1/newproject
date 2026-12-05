<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$canUpload = can('super_admin', 'registrar_analyst', 'field_officer');
$thM = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$fmtDate = static fn (?string $d) => $d ? (int) substr($d, 8, 2) . ' ' . $thM[(int) substr($d, 5, 2)] . ' ' . ((int) substr($d, 0, 4) + 543) : '';
$js = array_map(static fn ($i) => [
    'id' => (int) $i['id'], 'src' => base_url($i['image_path']), 'title' => $i['title'], 'desc' => $i['description'] ?? '',
    'cat' => $i['category'], 'date' => $fmtDate($i['event_date']), 'moo' => $i['moo_no'] ? (int) $i['moo_no'] : null, 'by' => $i['full_name'] ?? '',
], $items);
?>
<div x-data="gallery()" @keydown.escape.window="lb = null" @keydown.arrow-right.window="lb !== null && step(1)" @keydown.arrow-left.window="lb !== null && step(-1)">
    <section class="hero p-6 sm:p-8">
        <div class="blob w-80 h-80 -top-24 -right-16 bg-royal-500/35"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-end gap-5 justify-between">
            <div>
                <div class="text-sm text-royal-300">อัตลักษณ์องค์กร · Upgrade ด้านที่ 5</div>
                <h2 class="text-2xl sm:text-3xl font-semibold mt-1">แกลเลอรีกิจกรรม <span class="gold-text">และการลงพื้นที่</span></h2>
                <p class="text-slate-300 mt-2 font-body">บันทึกภาพกิจกรรมพระราชทาน การพัฒนา และการลงพื้นที่ใน 3 หมู่บ้าน · ทั้งหมด <b class="num"><?= count($items) ?></b> ภาพ</p>
            </div>
            <?php if ($canUpload): ?>
                <button @click="up = true" class="btn-gold self-start md:self-auto"><?= icon('plus', 'w-4 h-4') ?>เพิ่มภาพกิจกรรม</button>
            <?php endif ?>
        </div>
    </section>

    <!-- filters -->
    <div class="mt-5 flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <button class="chip shrink-0" :class="!cat && 'active'" @click="cat = ''">ทั้งหมด</button>
        <?php foreach ($categories as $c): ?>
            <button class="chip shrink-0" :class="cat === '<?= esc($c, 'js') ?>' && 'active'" @click="cat = '<?= esc($c, 'js') ?>'"><?= esc($c) ?></button>
        <?php endforeach ?>
    </div>

    <!-- masonry -->
    <div class="mt-4 columns-2 md:columns-3 2xl:columns-4 gap-3 sm:gap-4 [&>*]:mb-3 sm:[&>*]:mb-4">
        <template x-for="(it, idx) in shown" :key="it.id">
            <button @click="lb = idx" class="group relative block w-full overflow-hidden rounded-lg break-inside-avoid shadow-glass text-left">
                <img :src="it.src" :alt="it.title" loading="lazy" class="w-full h-auto transition duration-700 group-hover:scale-105">
                <span class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/10 to-transparent opacity-90"></span>
                <span class="absolute left-0 right-0 bottom-0 p-3 sm:p-4 text-white">
                    <span class="inline-block rounded-full bg-royal-500/90 text-sbpac-950 text-[10px] font-semibold px-2 py-0.5" x-text="it.cat"></span>
                    <span class="block mt-1.5 text-sm font-semibold leading-snug line-clamp-2" x-text="it.title"></span>
                    <span class="block text-[11px] text-slate-300" x-text="[it.date, it.moo ? 'หมู่ ' + it.moo : ''].filter(Boolean).join(' · ')"></span>
                </span>
            </button>
        </template>
    </div>

    <div x-show="!shown.length" class="card mt-4 p-12 text-center">
        <div class="mx-auto grid place-items-center w-16 h-16 rounded-lg bg-royal-100 text-royal-700 dark:bg-royal-500/15 dark:text-royal-300"><?= icon('sparkles', 'w-8 h-8') ?></div>
        <h3 class="mt-4 font-semibold">ยังไม่มีภาพในหมวดนี้</h3>
        <p class="text-sm muted mt-1"><?= $canUpload ? 'กดปุ่ม “เพิ่มภาพกิจกรรม” เพื่ออัปโหลดภาพแรก' : 'ภาพจะแสดงเมื่อเจ้าหน้าที่อัปโหลด' ?></p>
    </div>

    <!-- lightbox -->
    <div x-show="lb !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[70] bg-slate-950/95 backdrop-blur flex flex-col">
        <template x-if="cur">
            <div class="flex-1 flex flex-col min-h-0">
                <div class="flex items-center gap-3 p-4 text-white">
                    <span class="text-sm text-slate-400 num" x-text="(lb + 1) + ' / ' + shown.length"></span>
                    <span class="ml-auto"></span>
                    <?php if (can('super_admin')): ?>
                        <form method="post" :action="'<?= site_url('gallery/delete') ?>/' + cur.id" onsubmit="return confirm('ลบภาพนี้ถาวร?')">
                            <?= csrf_field() ?><button class="btn bg-red-600/80 hover:bg-red-600 text-white !py-2"><?= icon('x', 'w-4 h-4') ?>ลบ</button>
                        </form>
                    <?php endif ?>
                    <button @click="lb = null" class="grid place-items-center w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20" aria-label="ปิด"><?= icon('x', 'w-5 h-5') ?></button>
                </div>
                <div class="flex-1 min-h-0 flex items-center justify-center px-2 sm:px-16 relative">
                    <button @click="step(-1)" class="absolute left-2 sm:left-4 grid place-items-center w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white text-2xl">‹</button>
                    <img :src="cur.src" :alt="cur.title" class="max-h-full max-w-full object-contain rounded-xl shadow-2xl">
                    <button @click="step(1)" class="absolute right-2 sm:right-4 grid place-items-center w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white text-2xl">›</button>
                </div>
                <div class="p-5 text-white text-center max-w-3xl mx-auto">
                    <div class="text-xs text-royal-300" x-text="[cur.cat, cur.date, cur.moo ? 'หมู่ที่ ' + cur.moo : ''].filter(Boolean).join(' · ')"></div>
                    <div class="text-lg font-semibold mt-1" x-text="cur.title"></div>
                    <p class="text-sm text-slate-300 mt-1 font-body" x-text="cur.desc"></p>
                </div>
            </div>
        </template>
    </div>

    <?php if ($canUpload): ?>
    <!-- upload modal -->
    <div x-show="up" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="up = false"></div>
        <form method="post" action="<?= site_url('gallery/upload') ?>" enctype="multipart/form-data" x-show="up" x-transition
              class="relative w-full sm:max-w-xl rounded-t-3xl sm:rounded-xl p-5 sm:p-6 space-y-4 max-h-[92vh] overflow-y-auto" style="background:var(--surface)">
            <?= csrf_field() ?>
            <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">เพิ่มภาพกิจกรรม</h3><button type="button" @click="up = false" class="btn-icon"><?= icon('x', 'w-4 h-4') ?></button></div>
            <label class="block rounded-lg border-2 border-dashed hairline p-6 text-center cursor-pointer hover:border-royal-500 transition">
                <input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp" class="sr-only" required
                       @change="previews = [...$event.target.files].slice(0, 12).map(f => URL.createObjectURL(f))">
                <span class="flex flex-col items-center gap-1 text-sm"><?= icon('download', 'w-7 h-7 rotate-180 muted') ?><b>เลือกรูปภาพ (ได้หลายรูป สูงสุด 12)</b><span class="text-xs muted">JPG · PNG · WEBP · รูปละไม่เกิน 8 MB</span></span>
            </label>
            <div x-show="previews.length" class="grid grid-cols-4 gap-2">
                <template x-for="p in previews"><img :src="p" class="aspect-square w-full object-cover rounded-xl"></template>
            </div>
            <div><label class="label">ชื่อกิจกรรม *</label><input name="title" required maxlength="200" class="input" value="<?= esc(old('title')) ?>"></div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div><label class="label">หมวดหมู่ *</label><select name="category" class="input"><?php foreach ($categories as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
                <div><label class="label">วันที่จัดกิจกรรม</label><input type="date" name="event_date" class="input" value="<?= date('Y-m-d') ?>"></div>
                <div><label class="label">หมู่บ้าน</label><select name="village_id" class="input"><option value="">ทุกหมู่บ้าน</option><?php foreach ($villages as $v): ?><option value="<?= $v['id'] ?>">หมู่ที่ <?= $v['moo_no'] ?></option><?php endforeach ?></select></div>
            </div>
            <div><label class="label">รายละเอียด</label><textarea name="description" rows="3" maxlength="2000" class="input"></textarea></div>
            <p class="text-[11px] muted">โปรดหลีกเลี่ยงภาพที่เห็นเอกสารส่วนบุคคล เช่น บัตรประชาชน ตามหลัก PDPA</p>
            <button class="btn-gold w-full !py-3"><?= icon('save', 'w-4 h-4') ?>อัปโหลด</button>
        </form>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function gallery() {
    const all = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    return {
        all, cat: '', lb: null, up: <?= session('error') && old('title') !== null ? 'true' : 'false' ?>, previews: [],
        get shown() { return this.cat ? this.all.filter((i) => i.cat === this.cat) : this.all; },
        get cur() { return this.lb === null ? null : this.shown[this.lb]; },
        step(d) { const n = this.shown.length; if (n) this.lb = (this.lb + d + n) % n; },
    };
}
</script>
<?= $this->endSection() ?>

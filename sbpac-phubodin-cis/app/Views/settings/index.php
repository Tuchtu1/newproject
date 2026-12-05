<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'brand']) ?>
<?php
$logo  = \App\Libraries\Branding::logoUrl();
$photo = \App\Libraries\Branding::royalPhotoUrl();
$val   = static fn (string $k) => esc(old($k, $b[$k]));
?>
<form method="post" action="<?= site_url('settings') ?>" enctype="multipart/form-data"
      x-data="{ logo: '<?= esc($logo) ?>', photo: <?= $photo ? "'" . esc($photo) . "'" : 'null' ?>, name: <?= esc(json_encode(old('site_name', $b['site_name']), JSON_UNESCAPED_UNICODE)) ?>, short: <?= esc(json_encode(old('site_short', $b['site_short']), JSON_UNESCAPED_UNICODE)) ?>,
               preview(e, key) { const f = e.target.files[0]; if (f) this[key] = URL.createObjectURL(f); } }"
      class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start">
    <?= csrf_field() ?>
    <div class="space-y-5">
        <div class="">
            <h2 class="text-xl sm:text-2xl font-semibold">ตั้งค่าระบบ (อัตลักษณ์องค์กร)</h2>
            <p class="text-sm muted mt-1">เปลี่ยนชื่อเว็บ โลโก้ และพระฉายาลักษณ์ได้เอง มีผลกับทุกหน้า รายงาน A4 และโหมดนำเสนอทันที</p>
        </div>

        <!-- names -->
        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><?= icon('info', 'w-5 h-5 text-sbpac-500') ?>ชื่อและข้อความหลัก</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2"><label class="label">ชื่อเว็บ / ชื่อระบบ (แสดงบนแถบเมนู แท็บเบราว์เซอร์ และหน้าเข้าสู่ระบบ)</label><input name="site_name" x-model="name" maxlength="250" class="input" required></div>
                <div><label class="label">ชื่อย่อ / ชื่อหน่วยงาน (แสดงตัวทองบนแถบเมนู)</label><input name="site_short" x-model="short" maxlength="250" class="input" required></div>
                <div><label class="label">คำขวัญ / แนวคิดหลัก</label><input name="motto" value="<?= $val('motto') ?>" maxlength="250" class="input"></div>
                <div class="sm:col-span-2"><label class="label">ชื่อเต็มของระบบ (หัวรายงาน A4)</label><input name="site_subtitle" value="<?= $val('site_subtitle') ?>" maxlength="250" class="input"></div>
                <div class="sm:col-span-2"><label class="label">บรรทัดหน่วยงาน (หัวรายงาน A4)</label><input name="org_line" value="<?= $val('org_line') ?>" maxlength="250" class="input"></div>
            </div>
        </section>

        <!-- logo -->
        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><?= icon('shield', 'w-5 h-5 text-royal-500') ?>โลโก้ / ตราสัญลักษณ์</h3>
            <div class="flex flex-col sm:flex-row gap-5 items-start">
                <div class="grid place-items-center w-32 h-32 rounded-lg shrink-0" style="background:var(--surface-2);border:1px solid var(--border)">
                    <img :src="logo" alt="โลโก้" class="w-24 h-24 object-contain">
                </div>
                <div class="flex-1 space-y-3">
                    <label class="block rounded-lg border-2 border-dashed hairline p-5 text-center cursor-pointer hover:border-sbpac-500 transition">
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="preview($event, 'logo')">
                        <span class="flex flex-col items-center gap-1 text-sm"><?= icon('download', 'w-6 h-6 rotate-180 muted') ?><b>เลือกไฟล์โลโก้</b><span class="text-xs muted">PNG พื้นใส (แนะนำ 512×512 px) · JPG · WEBP · ไม่เกิน 3 MB</span></span>
                    </label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reset_logo" value="1" class="rounded"> กลับไปใช้ตราเริ่มต้นของระบบ</label>
                </div>
            </div>
        </section>

        <!-- royal portrait -->
        <section id="royal" class="card card-pad reveal scroll-mt-24">
            <h3 class="card-title mb-1 flex items-center gap-2"><?= icon('sparkles', 'w-5 h-5 text-royal-500') ?>พระฉายาลักษณ์</h3>
            <p class="card-sub mb-5">กรุณาใช้ภาพจากแหล่งทางการที่หน่วยงานได้รับอนุญาต (ภาพแนวตั้ง สัดส่วนประมาณ 4:5 ความละเอียดสูง) · ภาพจะแสดงในกรอบซุ้มทองโดยอัตโนมัติ</p>
            <div class="grid md:grid-cols-[auto_minmax(0,1fr)] gap-6 items-start">
                <div class="rounded-xl p-6 pt-9 grid place-items-center" style="background:var(--surface-2)">
                    <div class="royal-frame w-40 h-52">
                        <div class="royal-inner">
                            <template x-if="photo"><img :src="photo" alt="" class="w-full h-full object-cover object-top"></template>
                            <template x-if="!photo"><div class="w-full h-full grid place-items-center text-royal-300 text-xs text-center p-3">ยังไม่ได้อัปโหลด</div></template>
                        </div>
                    </div>
                </div>
                <div class="space-y-4">
                    <label class="block rounded-lg border-2 border-dashed hairline p-5 text-center cursor-pointer hover:border-royal-500 transition">
                        <input type="file" name="royal_photo" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="preview($event, 'photo')">
                        <span class="flex flex-col items-center gap-1 text-sm"><?= icon('download', 'w-6 h-6 rotate-180 muted') ?><b>เลือกไฟล์พระฉายาลักษณ์</b><span class="text-xs muted">JPG · PNG · WEBP · ไม่เกิน 8 MB</span></span>
                    </label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="reset_royal_photo" value="1" class="rounded"> นำภาพออก</label>
                    <div><label class="label">ข้อความแถบทอง (ใต้ภาพ)</label><input name="royal_subcaption" value="<?= $val('royal_subcaption') ?>" maxlength="250" class="input"></div>
                    <div><label class="label">พระนาม / คำบรรยายภาพ</label><textarea name="royal_caption" rows="2" maxlength="250" class="input"><?= $val('royal_caption') ?></textarea></div>
                    <div>
                        <div class="label">ตำแหน่งที่แสดง</div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            <?php foreach (['login' => 'หน้าเข้าสู่ระบบ (ข้างหัวข้อ)', 'dashboard' => 'แถบเฉลิมพระเกียรติ บนแดชบอร์ด', 'about' => 'หน้าเกี่ยวกับโครงการ (ภาพใหญ่)', 'briefing' => 'สไลด์แรกของโหมดนำเสนอ'] as $k => $l): ?>
                                <label class="flex items-center gap-2.5 rounded-xl border hairline px-3 py-2.5 text-sm cursor-pointer">
                                    <input type="checkbox" name="royal_on_<?= $k ?>" value="1" class="rounded text-royal-600" <?= $b['royal_on_' . $k] === '1' ? 'checked' : '' ?>><?= $l ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- live preview -->
    <aside class="xl:sticky xl:top-24 space-y-4">
        <div class="card overflow-hidden">
            <div class="px-4 py-2.5 text-xs muted border-b hairline">ตัวอย่างแถบเมนู</div>
            <div class="flex items-center gap-3 px-4 h-16 border-b" style="background:var(--surface);border-color:var(--border)">
                <img :src="logo" alt="" class="w-11 h-11 object-contain">
                <div class="min-w-0 leading-tight">
                    <div class="text-[13px] font-semibold gold-text truncate" x-text="short"></div>
                    <div class="text-[11px] text-slate-400 truncate" x-text="name"></div>
                </div>
            </div>
            <div class="px-4 py-2.5 text-xs muted border-y hairline">ตัวอย่างแท็บเบราว์เซอร์</div>
            <div class="p-4">
                <div class="flex items-center gap-2 rounded-t-xl surface-2 border hairline px-3 py-2 w-full max-w-[300px]">
                    <img :src="logo" alt="" class="w-4 h-4 object-contain"><span class="text-xs truncate" x-text="'แดชบอร์ดสถานการณ์ · ' + short"></span>
                </div>
            </div>
        </div>
        <button class="btn-primary w-full !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึกการตั้งค่า</button>
        <p class="text-[11px] muted">ระบบตรวจชนิดไฟล์จริงและตั้งชื่อไฟล์ใหม่ทุกครั้ง เพื่อความปลอดภัย · การเปลี่ยนแปลงถูกบันทึกใน Audit Log</p>
    </aside>
</form>
<?= $this->endSection() ?>

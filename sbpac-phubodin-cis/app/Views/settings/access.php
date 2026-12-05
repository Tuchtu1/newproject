<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'access']) ?>
<?php $open = $b['site_open'] !== '0'; ?>
<form method="post" action="<?= site_url('settings/access') ?>" class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start" x-data="{ open: <?= $open ? 'true' : 'false' ?>, demo: <?= $b['login_show_demo'] === '1' ? 'true' : 'false' ?> }">
    <?= csrf_field() ?>
    <div class="space-y-5">
        <section class="card card-pad">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="card-title flex items-center gap-2"><?= icon('lock', 'w-5 h-5 text-sbpac-500') ?>เปิด-ปิดเว็บไซต์</h3>
                    <p class="card-sub">เมื่อปิด ผู้ใช้ทุกบทบาทยกเว้นผู้ดูแลระบบจะเห็นหน้า “ปิดปรับปรุง” และเข้าสู่ระบบไม่ได้ · ผู้ดูแลระบบยังใช้งานและเปิดระบบกลับได้ตามปกติ</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0" title="เปิด/ปิดเว็บไซต์">
                    <input type="checkbox" name="site_open" value="1" class="sr-only peer" x-model="open">
                    <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
                    <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </label>
            </div>
            <div class="mt-4 rounded-md border px-4 py-3 text-sm flex items-center gap-2.5" :style="open ? 'border-color:color-mix(in srgb,var(--good) 40%,transparent);color:var(--good)' : 'border-color:color-mix(in srgb,var(--crit) 40%,transparent);color:var(--crit)'">
                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + (open ? 'var(--good)' : 'var(--crit)')"></span>
                <span x-show="open">เปิดให้ใช้งานตามปกติ</span>
                <span x-show="!open" x-cloak>ปิดอยู่ — เฉพาะผู้ดูแลระบบที่ใช้งานได้<?php if (! $open && $b['site_closed_at']): ?> · ปิดเมื่อ <?= thdate($b['site_closed_at'], true) ?><?= $b['site_closed_by'] ? ' โดย ' . esc($b['site_closed_by']) : '' ?><?php endif ?></span>
            </div>
            <div class="mt-5 grid gap-4">
                <div><label class="label" for="ct">หัวข้อที่แสดงเมื่อปิด</label><input id="ct" name="site_closed_title" value="<?= esc($b['site_closed_title']) ?>" maxlength="120" class="input"></div>
                <div><label class="label" for="cm">ข้อความถึงผู้ใช้</label><textarea id="cm" name="site_closed_message" rows="3" maxlength="600" class="input"><?= esc($b['site_closed_message']) ?></textarea></div>
                <div><label class="label" for="cu">คาดว่าจะเปิดอีกครั้ง (ไม่บังคับ)</label><input id="cu" name="site_closed_until" value="<?= esc($b['site_closed_until']) ?>" maxlength="80" class="input" placeholder="เช่น 8 ธ.ค. 2569 เวลา 08.30 น."></div>
            </div>
            <p class="mt-3 text-[11px] muted">ระหว่างปิด แอปสำรวจภาคสนามยังเก็บข้อมูลในเครื่องได้ และจะซิงก์ได้เมื่อเปิดระบบอีกครั้ง (ข้อมูลไม่หาย) · การเปิด-ปิดถูกบันทึกใน PDPA Audit Log</p>
        </section>

        <section class="card card-pad">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="card-title flex items-center gap-2"><?= icon('users', 'w-5 h-5 text-sbpac-500') ?>บัญชีทดลองใช้บนหน้าเข้าสู่ระบบ</h3>
                    <p class="card-sub">แสดงรายชื่อบัญชีสาธิต (username) และรหัสผ่าน พร้อมปุ่มเข้าสู่ระบบด้วยคลิกเดียว — <b>ควรปิดเมื่อเปิดใช้งานจริงบนอินเทอร์เน็ต</b></p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0" title="แสดง/ซ่อนบัญชีทดลองใช้">
                    <input type="checkbox" name="login_show_demo" value="1" class="sr-only peer" x-model="demo">
                    <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
                    <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </label>
            </div>
            <p class="mt-3 text-sm" :style="demo ? 'color:var(--warn)' : 'color:var(--text-2)'" x-text="demo ? 'กำลังแสดง: ใครก็ตามที่เปิดหน้าเข้าสู่ระบบจะเห็นชื่อผู้ใช้และรหัสผ่านสาธิต' : 'ซ่อนอยู่: หน้าเข้าสู่ระบบแสดงเฉพาะช่องกรอกชื่อผู้ใช้และรหัสผ่าน'"></p>
            <p class="mt-2 text-[11px] muted">การซ่อนไม่ได้ปิดบัญชี — บัญชีสาธิตยังเข้าสู่ระบบได้ถ้ารู้รหัสผ่าน ควรเปลี่ยนรหัสผ่านหรือปิดบัญชีที่หน้า <a class="underline" href="<?= site_url('users') ?>">ผู้ใช้งาน</a></p>
        </section>
        <div class="flex justify-end"><button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึก</button></div>
    </div>

    <aside class="card card-pad">
        <h3 class="card-title">ตัวอย่างหน้าที่ผู้ใช้เห็นเมื่อปิด</h3>
        <div class="mt-3 rounded-lg border hairline p-5 text-center surface-2">
            <img src="<?= brand_logo() ?>" class="w-12 h-12 mx-auto object-contain" alt="">
            <div class="mt-3 font-semibold"><?= esc($b['site_closed_title']) ?></div>
            <p class="mt-1.5 text-xs muted"><?= esc($b['site_closed_message']) ?></p>
            <?php if ($b['site_closed_until']): ?><p class="mt-2 text-xs">คาดว่าจะเปิด: <b><?= esc($b['site_closed_until']) ?></b></p><?php endif ?>
        </div>
        <p class="mt-3 text-[11px] muted">ตัวอย่างจะอัปเดตหลังบันทึก · ทดสอบได้โดยเปิดหน้าเว็บในหน้าต่างไม่ระบุตัวตน (Incognito)</p>
    </aside>
</form>
<?= $this->endSection() ?>

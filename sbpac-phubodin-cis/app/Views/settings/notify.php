<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'notify']) ?>
<?php
$v   = static fn (string $k) => esc(old($k, $b[$k]));
$chk = static fn (string $k) => $b[$k] === '1' ? 'checked' : '';
$st  = ['sent' => ['ส่งแล้ว', 'badge-green'], 'failed' => ['ล้มเหลว', 'badge-red'], 'skipped' => ['ข้าม', 'badge-yellow']];
$ev  = ['NEW_RED' => 'กรณีวิกฤตใหม่', 'PENDING' => 'ค้างอนุมัติ', 'POP_EVENT' => 'เหตุการณ์ประชากร', 'DIGEST_DAILY' => 'สรุปรายวัน', 'DIGEST_WEEKLY' => 'สรุปรายสัปดาห์', 'MONTHLY' => 'รายงานประจำเดือน', 'ALERT_RULES' => 'กฎเตือนภัย', 'TEST' => 'ทดสอบ'];
?>
<div class="grid xl:grid-cols-[minmax(0,1fr)_400px] gap-5 items-start">
    <form method="post" action="<?= site_url('settings/notify') ?>" class="space-y-5">
        <?= csrf_field() ?>
        <section class="card card-pad reveal">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="card-title flex items-center gap-2"><?= icon('mail', 'w-5 h-5 text-sbpac-500') ?>อีเมลแจ้งเตือนผู้บริหาร</h3>
                    <p class="card-sub">ส่งผ่าน SMTP ของหน่วยงาน (เช่น อีเมลราชการ, Google Workspace, Microsoft 365) · อีเมลไม่มีชื่อ-สกุลหรือเลขประจำตัว (PDPA)</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="mail_enabled" value="1" class="sr-only peer" <?= $chk('mail_enabled') ?>>
                    <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
                    <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </label>
            </div>
            <div class="mt-5 grid sm:grid-cols-6 gap-4">
                <div class="sm:col-span-3"><label class="label">SMTP Host</label><input name="smtp_host" value="<?= $v('smtp_host') ?>" class="input" placeholder="smtp.gmail.com"></div>
                <div class="sm:col-span-1"><label class="label">Port</label><input name="smtp_port" type="number" value="<?= $v('smtp_port') ?>" class="input num"></div>
                <div class="sm:col-span-2"><label class="label">การเข้ารหัส</label><select name="smtp_crypto" class="input"><?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)', 'none' => 'ไม่เข้ารหัส'] as $k => $l): ?><option value="<?= $k ?>" <?= $b['smtp_crypto'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
                <div class="sm:col-span-3"><label class="label">ชื่อผู้ใช้ SMTP</label><input name="smtp_user" value="<?= $v('smtp_user') ?>" class="input" autocomplete="off"></div>
                <div class="sm:col-span-3"><label class="label">รหัสผ่าน SMTP / App Password</label>
                    <input type="password" name="smtp_pass" class="input" autocomplete="new-password" placeholder="<?= \App\Libraries\Branding::hasSecret('smtp_pass') ? '•••••••• (บันทึกแล้ว — เว้นว่างเพื่อคงเดิม)' : 'ยังไม่ได้ตั้ง' ?>">
                    <?php if (\App\Libraries\Branding::hasSecret('smtp_pass')): ?><label class="flex items-center gap-2 text-xs mt-1.5 muted"><input type="checkbox" name="clear_smtp_pass" value="1" class="rounded"> ลบรหัสผ่านที่บันทึกไว้</label><?php endif ?></div>
                <div class="sm:col-span-3"><label class="label">อีเมลผู้ส่ง</label><input name="mail_from" type="email" value="<?= $v('mail_from') ?>" class="input" placeholder="เว้นว่าง = ใช้ชื่อผู้ใช้ SMTP"></div>
                <div class="sm:col-span-3"><label class="label">ชื่อผู้ส่ง</label><input name="mail_from_name" value="<?= $v('mail_from_name') ?>" class="input" placeholder="<?= esc(brand('site_short')) ?>"></div>
            </div>
            <p class="mt-3 text-[11px] muted">รหัสผ่านถูกเข้ารหัส AES-256 ก่อนจัดเก็บ และจะไม่แสดงกลับบนหน้าเว็บ · Gmail ต้องใช้ “App Password” (เปิด 2-Step Verification ก่อน)</p>
        </section>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-1">ผู้รับ</h3>
            <p class="card-sub mb-4">ใส่อีเมลผู้บริหารเพิ่มได้ (คั่นด้วย , หรือขึ้นบรรทัดใหม่) และ/หรือเลือกผู้ใช้ในระบบ</p>
            <textarea name="mail_recipients" rows="2" class="input" placeholder="director@sbpac.go.th, governor@example.go.th"><?= $v('mail_recipients') ?></textarea>
            <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="mail_to_users" value="1" class="rounded" <?= $chk('mail_to_users') ?>> ส่งถึงผู้ใช้ในระบบที่เลือกด้านล่างด้วย</label>
            <div class="mt-3 rounded-lg border hairline divide-y" style="border-color:var(--border)">
                <?php foreach ($users as $u): ?>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-3">
                        <label class="flex items-center gap-2 text-sm sm:w-64 shrink-0"><input type="checkbox" name="user_notify[<?= $u['id'] ?>]" value="1" class="rounded" <?= $u['notify_email'] ? 'checked' : '' ?>><span class="truncate"><?= esc($u['full_name']) ?> <span class="muted text-xs">· <?= role_label($u['role']) ?></span></span></label>
                        <input type="email" name="user_email[<?= $u['id'] ?>]" value="<?= esc($u['email'] ?? '') ?>" class="input !py-2 flex-1" placeholder="อีเมลของ <?= esc($u['username']) ?>">
                    </div>
                <?php endforeach ?>
            </div>
        </section>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-4">แจ้งเตือนเมื่อใด</h3>
            <div class="grid sm:grid-cols-2 gap-2.5">
                <?php foreach ([
                    ['notify_new_red', 'กรณีวิกฤต (สีแดง) ใหม่', 'ทันทีที่บันทึก/ซิงก์/แก้ไขแล้วคะแนนเข้าเกณฑ์แดง (รวมเป็นอีเมลเดียวต่อครั้ง)'],
                    ['notify_pending', 'ข้อมูลค้างอนุมัติ', 'วันละครั้ง เมื่อรอตรวจสอบเกินจำนวนที่กำหนด'],
                    ['notify_pop_event', 'เสียชีวิต / ย้ายออก', 'เมื่อมีการบันทึกเหตุการณ์ประชากร'],
                    ['notify_daily', 'สรุปรายวัน', 'ทุกวัน ตามเวลาที่ตั้ง'],
                    ['notify_weekly', 'สรุปรายสัปดาห์', 'ทุกวันจันทร์ ตามเวลาที่ตั้ง'],
                    ['notify_monthly', 'รายงานประจำเดือน', 'วันที่ 1 ของทุกเดือน: ตัวเลขสรุป + ลิงก์รายงาน A4'],
                    ['notify_alert_rules', 'สัญญาณเตือนตามกฎ', 'วันละครั้ง เมื่อจำนวนคนที่เข้าเงื่อนไขเปลี่ยน (เฉพาะกฎที่เลือก “ส่งอีเมล”)'],
                    ['notify_include_ai', 'แนบบทสรุป AI ในอีเมลสรุป', 'ใช้ Gemini (ถ้าเปิดใช้งาน)'],
                ] as [$k, $l, $d]): ?>
                    <label class="flex gap-3 rounded-xl border hairline p-3 cursor-pointer"><input type="checkbox" name="<?= $k ?>" value="1" class="rounded mt-1" <?= $chk($k) ?>><span><span class="text-sm font-medium block"><?= $l ?></span><span class="text-xs muted"><?= $d ?></span></span></label>
                <?php endforeach ?>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4">
                <div><label class="label">เวลาส่งสรุป (ชั่วโมง 0–23)</label><input type="number" name="notify_hour" min="0" max="23" value="<?= (int) $b['notify_hour'] ?>" class="input num"></div>
                <div><label class="label">แจ้งค้างอนุมัติเมื่อมีตั้งแต่ (รายการ)</label><input type="number" name="notify_pending_min" min="1" value="<?= (int) $b['notify_pending_min'] ?>" class="input num"></div>
            </div>
        </section>
        <button class="btn-primary w-full sm:w-auto !px-8 !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึกการตั้งค่าอีเมล</button>
    </form>

    <aside class="space-y-4 xl:sticky xl:top-24">
        <a href="<?= site_url('reports/emails') ?>" class="card card-pad flex items-center gap-3 hover:border-[color:var(--brand)]">
            <span class="w-10 h-10 rounded-md grid place-items-center surface-2 shrink-0" style="color:var(--brand)"><?= icon('eye', 'w-5 h-5') ?></span>
            <span class="min-w-0"><span class="block font-semibold text-sm">ดูตัวอย่างอีเมลทุกแบบ</span><span class="block text-xs muted">หน้าตาอีเมลแต่ละประเภทจากข้อมูลจริง สำหรับนำเสนอผู้บริหาร</span></span>
        </a>
        <div class="card card-pad">
            <h3 class="card-title mb-1">ทดสอบ</h3>
            <p class="card-sub mb-3">ผู้รับปัจจุบัน <?= count($resolved) ?> คน<?= $resolved ? ': ' . esc(implode(', ', array_slice($resolved, 0, 3))) . (count($resolved) > 3 ? ' …' : '') : '' ?></p>
            <form method="post" action="<?= site_url('settings/notify/test') ?>" class="flex gap-2">
                <?= csrf_field() ?><input type="email" name="test_to" class="input !py-2" placeholder="อีเมลทดสอบ" value="<?= esc($resolved[0] ?? '') ?>"><button class="btn-ghost shrink-0">ส่งทดสอบ</button>
            </form>
            <form method="post" action="<?= site_url('settings/notify/digest') ?>" class="mt-3 grid grid-cols-2 gap-2">
                <?= csrf_field() ?>
                <button name="type" value="daily" class="btn-ghost !text-xs">ส่งสรุปรายวันตอนนี้</button>
                <button name="type" value="weekly" class="btn-gold !text-xs">ส่งสรุปรายสัปดาห์ตอนนี้</button>
            </form>
        </div>
        <div class="card card-pad text-xs leading-relaxed">
            <div class="font-semibold text-sm mb-1">การส่งตามรอบ</div>
            ระบบตรวจรอบทุก 30 นาทีขณะมีผู้ใช้งาน · เพื่อให้ส่งตรงเวลาแม้ไม่มีผู้ใช้ ให้ตั้ง Windows Task Scheduler รันทุกชั่วโมง:
            <code class="block mt-2 p-2 rounded-lg surface-2 break-all">C:\xampp\php\php.exe <?= esc(ROOTPATH) ?>spark notify:run</code>
        </div>
        <div class="card overflow-hidden">
            <div class="px-4 py-3 text-sm font-semibold border-b hairline">ประวัติการส่งล่าสุด</div>
            <ul class="divide-y text-sm" style="border-color:var(--border)">
                <?php foreach ($logs as $l): [$sl, $sc] = $st[$l['status']]; ?>
                    <li class="px-4 py-2.5">
                        <div class="flex items-center justify-between gap-2"><span class="truncate"><?= esc($ev[$l['event']] ?? $l['event']) ?></span><span class="badge <?= $sc ?>"><?= $sl ?></span></div>
                        <div class="text-[11px] muted"><?= thdate($l['created_at'], true) ?><?= $l['error'] ? ' · ' . esc(mb_substr($l['error'], 0, 90)) : '' ?></div>
                    </li>
                <?php endforeach ?>
                <?php if (! $logs): ?><li class="px-4 py-6 text-center muted">ยังไม่มีการส่ง</li><?php endif ?>
            </ul>
        </div>
    </aside>
</div>
<?= $this->endSection() ?>

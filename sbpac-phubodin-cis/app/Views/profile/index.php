<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $u = session('user'); ?>
<div class="max-w-3xl mx-auto grid md:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-5">
    <div class="hero p-6">
        <div class="blob w-60 h-60 -top-20 -right-16 bg-royal-500/40"></div>
        <div class="relative z-10">
            <div class="avatar !w-16 !h-16 !text-2xl" style="--k:var(--brand)"><?= esc(mb_substr($u['full_name'], 0, 1)) ?></div>
            <div class="mt-4 text-lg font-semibold"><?= esc($u['full_name']) ?></div>
            <div class="text-sm text-slate-300">@<?= esc($u['username']) ?></div>
            <div class="mt-4 space-y-1 text-sm">
                <div><span class="text-slate-400">บทบาท:</span> <?= role_label($u['role']) ?></div>
                <div><span class="text-slate-400">หน่วยงาน:</span> <?= esc($u['agency_code']) ?></div>
                <div><span class="text-slate-400">พื้นที่:</span> <?= $u['assigned_moo'] ? 'หมู่ที่ ' . $u['assigned_moo'] : 'ทุกหมู่บ้าน' ?></div>
            </div>
        </div>
    </div>
    <form method="post" action="<?= site_url('profile/password') ?>" class="card card-pad space-y-4 delay-1">
        <?= csrf_field() ?>
        <h3 class="card-title flex items-center gap-2"><?= icon('lock', 'w-5 h-5 text-sbpac-500') ?>เปลี่ยนรหัสผ่าน</h3>
        <div><label class="label">รหัสผ่านปัจจุบัน</label><input type="password" name="current_password" required autocomplete="current-password" class="input"></div>
        <div><label class="label">รหัสผ่านใหม่ (8 ตัวขึ้นไป มีตัวอักษรและตัวเลข)</label><input type="password" name="new_password" required minlength="8" autocomplete="new-password" class="input"></div>
        <div><label class="label">ยืนยันรหัสผ่านใหม่</label><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" class="input"></div>
        <button class="btn-primary w-full"><?= icon('save', 'w-4 h-4') ?>บันทึกรหัสผ่านใหม่</button>
    </form>
</div>
<?= $this->endSection() ?>

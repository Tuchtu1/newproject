<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$roleColor = ['super_admin' => '#dc3c3d', 'registrar_analyst' => '#257de0', 'field_officer' => '#0aac23', 'executive_viewer' => '#d4af37'];
$jsUsers   = array_map(static fn ($u) => array_intersect_key($u, array_flip(['id', 'username', 'full_name', 'role', 'agency_code', 'assigned_moo', 'is_active'])), $users);
?>
<div x-data="{ open: false, f: {}, edit(u) { this.f = Object.assign({ id: '', username: '', full_name: '', role: 'field_officer', agency_code: 'SBPAC', assigned_moo: '', is_active: 1 }, u || {}); this.open = true; } }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold">จัดการผู้ใช้งาน (RBAC 4 ระดับ)</h2>
            <p class="text-sm muted mt-1">เพิ่มบัญชี กำหนดบทบาท จำกัดหมู่บ้านที่รับผิดชอบ และระงับการใช้งาน</p>
        </div>
        <button @click="edit()" class="btn-primary self-start"><?= icon('plus', 'w-4 h-4') ?>เพิ่มผู้ใช้</button>
    </div>

    <div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($roles as $i => $r): $cnt = count(array_filter($users, static fn ($u) => $u['role'] === $r)); ?>
            <div class="card p-4 reveal delay-<?= $i + 1 ?>">
                <div class="flex items-center gap-2 text-xs muted"><span class="w-2 h-2 rounded-full" style="background:<?= $roleColor[$r] ?>"></span><?= role_label($r) ?></div>
                <div class="text-2xl font-semibold num mt-1"><?= $cnt ?></div>
            </div>
        <?php endforeach ?>
    </div>

    <div class="mt-5 grid md:grid-cols-2 xl:grid-cols-3 gap-3">
        <?php foreach ($users as $i => $u): ?>
            <div class="card p-4 flex items-center gap-4 min-w-0 reveal <?= $u['is_active'] ? '' : 'opacity-60' ?>">
                <span class="avatar !w-11 !h-11" style="--k:<?= $roleColor[$u['role']] ?>"><?= esc(mb_substr($u['full_name'], 0, 1)) ?></span>
                <div class="min-w-0 flex-1">
                    <div class="font-medium truncate"><?= esc($u['full_name']) ?></div>
                    <div class="text-xs muted truncate">@<?= esc($u['username']) ?> · <?= role_label($u['role']) ?><?= $u['assigned_moo'] ? ' · หมู่ ' . $u['assigned_moo'] : '' ?></div>
                    <div class="text-[11px] muted mt-0.5 break-words"><?= $u['is_active'] ? 'ใช้งาน' : '<span class="text-red-500">ระงับแล้ว</span>' ?> · เข้าระบบล่าสุด <?= $u['last_seen'] ? esc($u['last_seen']) : '—' ?></div>
                </div>
                <button @click='edit(<?= esc(json_encode($jsUsers[$i], JSON_UNESCAPED_UNICODE), 'attr') ?>)' class="btn-ghost !px-3 !py-2 text-xs shrink-0">แก้ไข</button>
            </div>
        <?php endforeach ?>
    </div>

    <!-- modal -->
    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="open = false"></div>
        <form method="post" action="<?= site_url('users/save') ?>" x-show="open" x-transition class="relative w-full sm:max-w-lg rounded-t-3xl sm:rounded-xl p-5 sm:p-6 space-y-4 max-h-[92vh] overflow-y-auto" style="background:var(--surface)">
            <?= csrf_field() ?>
            <input type="hidden" name="id" :value="f.id">
            <div class="flex items-center justify-between"><h3 class="text-lg font-semibold" x-text="f.id ? 'แก้ไขผู้ใช้' : 'เพิ่มผู้ใช้ใหม่'"></h3><button type="button" @click="open = false" class="btn-icon"><?= icon('x', 'w-4 h-4') ?></button></div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="label">ชื่อผู้ใช้ (อังกฤษ/ตัวเลข)</label><input name="username" x-model="f.username" required pattern="[a-zA-Z0-9_.\-]{3,60}" class="input"></div>
                <div><label class="label">ชื่อ-สกุล / ตำแหน่ง</label><input name="full_name" x-model="f.full_name" required class="input"></div>
                <div><label class="label">บทบาท</label>
                    <select name="role" x-model="f.role" class="input"><?php foreach ($roles as $r): ?><option value="<?= $r ?>"><?= role_label($r) ?></option><?php endforeach ?></select></div>
                <div><label class="label">หมู่บ้านที่รับผิดชอบ</label>
                    <select name="assigned_moo" x-model="f.assigned_moo" class="input"><option value="">ทุกหมู่บ้าน</option><option value="4">หมู่ 4</option><option value="5">หมู่ 5</option><option value="6">หมู่ 6</option></select></div>
                <div class="sm:col-span-2"><label class="label">หน่วยงาน</label>
                    <select name="agency_code" x-model="f.agency_code" class="input"><?php foreach ($agencies as $a): ?><option value="<?= esc($a['agency_code']) ?>"><?= esc($a['agency_name_th']) ?></option><?php endforeach ?></select></div>
                <div class="sm:col-span-2"><label class="label" x-text="f.id ? 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)' : 'รหัสผ่าน (8 ตัวขึ้นไป มีตัวอักษรและตัวเลข)'"></label>
                    <input type="password" name="password" :required="!f.id" minlength="8" autocomplete="new-password" class="input"></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" :checked="f.is_active == 1" class="rounded"> เปิดใช้งานบัญชี</label>
            <div class="rounded-xl surface-2 p-3 text-xs muted leading-relaxed">
                <b>ผู้ดูแลระบบ</b> สิทธิ์เต็ม · <b>นักวิเคราะห์</b> อนุมัติ/ส่งออก/ดูเลขเต็มตามหมู่ที่รับผิดชอบ · <b>เจ้าหน้าที่ภาคสนาม</b> บันทึก/แก้ไขข้อมูลที่ตนกรอก/ออฟไลน์ · <b>ผู้บริหาร</b> ดูแดชบอร์ด รายงาน และงานติดตามช่วยเหลือ
            </div>
            <button class="btn-primary w-full !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

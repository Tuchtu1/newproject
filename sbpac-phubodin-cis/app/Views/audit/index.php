<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$labels = [
    'LOGIN' => ['เข้าสู่ระบบ', '#257de0'], 'LOGOUT' => ['ออกจากระบบ', '#64748b'], 'VIEW_PROFILE' => ['เปิดดูโปรไฟล์', '#00b894'],
    'VIEW_UNMASKED_CID' => ['ดูเลขประจำตัวเต็ม', '#dc3c3d'], 'EXPORT_CSV' => ['ส่งออก CSV', '#f47230'], 'APPROVE_RECORD' => ['อนุมัติข้อมูล', '#0aac23'],
    'OFFLINE_SYNC' => ['ซิงก์ออฟไลน์', '#6a4ce2'], 'CREATE_RECORD' => ['บันทึกข้อมูลใหม่', '#1e3a8a'], 'PRINT_REPORT' => ['พิมพ์รายงาน', '#d4af37'],
    'UPDATE_RECORD' => ['แก้ไขข้อมูล', '#257de0'], 'ASSIST_ADD' => ['บันทึกการช่วยเหลือ', '#0aac23'], 'UPDATE_SETTINGS' => ['แก้ไขการตั้งค่าระบบ', '#d4af37'],
    'USER_CREATE' => ['เพิ่มผู้ใช้', '#6a4ce2'], 'USER_UPDATE' => ['แก้ไขผู้ใช้', '#6a4ce2'], 'CHANGE_PASSWORD' => ['เปลี่ยนรหัสผ่าน', '#64748b'],
    'GALLERY_UPLOAD' => ['อัปโหลดภาพกิจกรรม', '#f47230'], 'GALLERY_DELETE' => ['ลบภาพกิจกรรม', '#dc3c3d'],
    'VIEW_EDUCATION' => ['เปิดดูรายชื่อเด็กนอกระบบ', '#6a4ce2'], 'SCHOOL_SAVE' => ['แก้ไขข้อมูลสถานศึกษา', '#257de0'],
    'VIEW_HOUSEHOLD' => ['เปิดดูครัวเรือน', '#00b894'], 'UPDATE_HOUSEHOLD' => ['แก้ไขข้อมูลบ้าน', '#257de0'], 'HOUSE_PHOTO_UPLOAD' => ['อัปโหลดรูปบ้าน', '#f47230'], 'HOUSE_PHOTO_DELETE' => ['ลบรูปบ้าน', '#dc3c3d'],
    'POP_EVENT_BIRTH' => ['บันทึกการเกิด', '#0aac23'], 'POP_EVENT_DEATH' => ['บันทึกการตาย', '#64748b'], 'POP_EVENT_MOVE_IN' => ['บันทึกย้ายเข้า', '#257de0'], 'POP_EVENT_MOVE_OUT' => ['บันทึกย้ายออก', '#f47230'],
    'AI_SUMMARY' => ['สร้างบทสรุป AI', '#a855f7'], 'REGISTRY_CHECK' => ['ตรวจสอบทะเบียนราษฎร', '#1e3a8a'], 'REGISTRY_BATCH' => ['ตรวจสอบทะเบียนแบบกลุ่ม', '#1e3a8a'],
];
?>
<div class="">
    <h2 class="text-xl sm:text-2xl font-semibold flex items-center gap-2"><?= icon('shield', 'w-6 h-6 text-forest-500') ?>บันทึกการเข้าถึงข้อมูลส่วนบุคคล (PDPA Audit Log)</h2>
    <p class="text-sm muted mt-1">บันทึกอัตโนมัติทุกการเปิดดู ส่งออก อนุมัติ และขอดูเลขประจำตัวเต็ม · แสดง 300 รายการล่าสุด</p>
</div>

<div class="mt-5 grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3">
    <?php foreach ($stats as $i => $st): [$l, $c] = $labels[$st['action_type']] ?? [$st['action_type'], '#64748b']; ?>
        <div class="card p-4 reveal delay-<?= $i % 5 + 1 ?>">
            <div class="flex items-center gap-2 text-xs muted"><span class="w-2 h-2 rounded-full" style="background:<?= $c ?>"></span><?= esc($l) ?></div>
            <div class="text-2xl font-semibold num mt-1" data-count="<?= $st['c'] ?>">0</div>
        </div>
    <?php endforeach ?>
</div>

<div class="card mt-5 overflow-hidden reveal">
    <div class="overflow-x-auto max-h-[70vh]">
        <table class="table">
            <thead><tr><th>เวลา</th><th>ผู้ใช้งาน</th><th>การกระทำ</th><th>เป้าหมาย</th><th class="hidden md:table-cell">IP</th><th class="hidden xl:table-cell">อุปกรณ์</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): [$lb, $c] = $labels[$l['action_type']] ?? [$l['action_type'], '#64748b']; ?>
                <tr class="!cursor-default">
                    <td class="num text-xs whitespace-nowrap"><?= esc($l['created_at']) ?></td>
                    <td><div class="text-sm"><?= esc($l['full_name'] ?? '—') ?></div><div class="text-[11px] muted"><?= esc(role_label($l['role'] ?? '')) ?></div></td>
                    <td><span class="badge" style="background:<?= $c ?>1f;color:<?= $c ?>"><?= esc($lb) ?></span></td>
                    <td class="num text-xs"><?= esc($l['target_sample_code'] ?? '—') ?></td>
                    <td class="hidden md:table-cell num text-xs"><?= esc($l['ip_address']) ?></td>
                    <td class="hidden xl:table-cell text-[11px] muted max-w-xs truncate"><?= esc($l['user_agent']) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $logs): ?><tr><td colspan="6" class="text-center muted py-10">ยังไม่มีบันทึก</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

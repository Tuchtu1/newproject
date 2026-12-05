<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\CivilRegistry;

$modeMeta = [
    'off'     => ['ปิดการเชื่อมต่อ', 'bg-slate-500', 'ยังไม่เปิดใช้งาน'],
    'sandbox' => ['โหมดจำลอง (Sandbox)', 'bg-amber-500', 'สาธิตขั้นตอน — ผลลัพธ์ไม่ใช่ข้อมูลจริงจากกรมการปกครอง'],
    'api'     => ['เชื่อมต่อจริงผ่าน Gateway', 'bg-forest-500', esc(parse_url($b['registry_endpoint'], PHP_URL_HOST) ?: '-')],
];
[$ml, $mc, $md] = $modeMeta[$mode];
$pct  = $stats['total'] ? $stats['checked'] / $stats['total'] * 100 : 0;
$canCheck = in_array(session('user')['role'], ['super_admin', 'registrar_analyst'], true);
$badge = ['verified' => 'badge-green', 'mismatch' => 'badge-yellow', 'not_found' => 'badge-red', 'deceased' => 'badge-red', 'moved_out' => 'badge-yellow', 'error' => 'badge-red'];
?>
<section class="hero p-6 sm:p-8">
    <div class="blob w-96 h-96 -top-32 -right-24 bg-sbpac-500/35"></div>
    <div class="relative z-10 grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-6 items-center">
        <div>
            <div class="text-sm text-royal-300">การเชื่อมโยงข้อมูลภาครัฐ</div>
            <h2 class="text-2xl sm:text-3xl font-semibold mt-1">เชื่อมต่อ<span class="gold-text">ระบบทะเบียนราษฎร</span>ส่วนกลาง</h2>
            <p class="text-slate-300 mt-2 font-body">ตรวจสอบสถานะบุคคล (มีชีวิต/เสียชีวิต/ย้ายออก/สถานะทะเบียน) กับฐานข้อมูลกลาง เพื่อให้ข้อมูลในพื้นที่ถูกต้องเป็นปัจจุบัน — เลขประจำตัวถูกถอดรหัสเฉพาะตอนส่งตรวจสอบ และบันทึกทุกครั้งใน Audit Log</p>
            <div class="mt-4 inline-flex items-center gap-2 glass rounded-full px-4 py-2 text-sm">
                <span class="relative flex w-2.5 h-2.5"><span class="absolute inline-flex w-full h-full rounded-full <?= $mc ?> opacity-60 <?= $mode !== 'off' ? 'animate-ping' : '' ?>"></span><span class="relative inline-flex w-2.5 h-2.5 rounded-full <?= $mc ?>"></span></span>
                <b><?= $ml ?></b><span class="text-slate-300 text-xs">· <?= $md ?></span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php if ($canCheck && $mode !== 'off'): ?>
                    <form method="post" action="<?= site_url('registry/batch') ?>" onsubmit="this.querySelector('button').disabled=true;this.querySelector('span').textContent='กำลังตรวจสอบ…'">
                        <?= csrf_field() ?><button class="btn btn-gold"><?= icon('sync', 'w-4 h-4') ?><span>ตรวจสอบระเบียนที่ยังไม่ได้ตรวจ (ทีละ <?= $mode === 'sandbox' ? 40 : 20 ?> ราย)</span></button>
                    </form>
                <?php endif ?>
                <?php if (session('user')['role'] === 'super_admin'): ?><a href="<?= site_url('settings/registry') ?>" class="btn glass text-white hover:bg-white/15"><?= icon('cog', 'w-4 h-4') ?>ตั้งค่าการเชื่อมต่อ</a><?php endif ?>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="glass rounded-lg p-4 col-span-2">
                <div class="text-[11px] text-slate-300">ตรวจสอบแล้ว</div>
                <div class="text-3xl font-semibold num"><span data-count="<?= $stats['checked'] ?>">0</span><span class="text-base text-slate-400"> / <?= nf($stats['total']) ?> คน</span></div>
                <div class="mt-2 h-1.5 rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full bg-royal-400" style="width:0;transition:width 1.4s" data-width="<?= $pct ?>%"></div></div>
            </div>
            <div class="glass rounded-lg p-3"><div class="text-[11px] text-slate-300">ตรงกับทะเบียน</div><div class="text-2xl font-semibold num text-forest-300" data-count="<?= $stats['verified'] ?>">0</div></div>
            <div class="glass rounded-lg p-3"><div class="text-[11px] text-slate-300">ไม่พบในทะเบียน</div><div class="text-2xl font-semibold num text-rose-300" data-count="<?= $stats['not_found'] ?>">0</div></div>
            <div class="glass rounded-lg p-3"><div class="text-[11px] text-slate-300">ข้อมูลไม่ตรง</div><div class="text-2xl font-semibold num text-amber-300" data-count="<?= $stats['mismatch'] ?>">0</div></div>
            <div class="glass rounded-lg p-3"><div class="text-[11px] text-slate-300">ทะเบียนระบุตาย/ย้าย</div><div class="text-2xl font-semibold num text-amber-300" data-count="<?= $stats['changed'] ?>">0</div></div>
        </div>
    </div>
</section>

<!-- สถาปัตยกรรมการเชื่อมต่อ -->
<section class="card card-pad mt-5 reveal">
    <h3 class="card-title">สถาปัตยกรรมการเชื่อมโยงข้อมูล</h3>
    <p class="card-sub mb-5">ข้อมูลเดินทางผ่านช่องทางเข้ารหัส และส่งเฉพาะฟิลด์ที่จำเป็นต่อการยืนยันตัวตน (Data Minimization)</p>
    <div class="grid md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)_auto_minmax(0,1fr)] items-stretch gap-3">
        <?php
        $node = static fn (string $ic, string $t, string $d, string $c) => '<div class="rounded-lg border hairline p-4 text-center"><div class="mx-auto w-12 h-12 rounded-lg grid place-items-center text-white ' . $c . '">' . icon($ic, 'w-6 h-6') . '</div><div class="mt-2 font-semibold text-sm">' . $t . '</div><div class="text-xs muted mt-1 leading-relaxed">' . $d . '</div></div>';
        $arrow = static fn (string $t) => '<div class="flex md:flex-col items-center justify-center gap-1 text-[11px] muted"><span class="hidden md:block">' . $t . '</span><svg class="w-10 h-6 text-sbpac-500 rotate-90 md:rotate-0" viewBox="0 0 40 24" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="4 3"><path d="M2 12h34m-6-6 6 6-6 6"><animate attributeName="stroke-dashoffset" from="14" to="0" dur="1s" repeatCount="indefinite"/></path></svg><span class="md:hidden">' . $t . '</span></div>';
        echo $node('users', 'ระบบ CIS ศอ.บต. × ภูบดินทร์', 'ข้อมูลพื้นที่ 3 หมู่บ้าน · เลขประจำตัวเข้ารหัส AES-256', 'bg-sbpac-600');
        echo $arrow('HTTPS/TLS 1.2+ · Token');
        echo $node('shield', 'Gateway ที่ได้รับอนุญาต', 'Linkage Center / GDX · ตรวจสิทธิ์รหัสหน่วยงาน · บันทึกการเรียกใช้', 'bg-royal-600');
        echo $arrow('ยืนยันตัวตน');
        echo $node('database', 'ฐานข้อมูลทะเบียนราษฎร', 'กรมการปกครอง กระทรวงมหาดไทย · ท.ร.14 / ท.ร.13 / ท.ร.38ก', 'bg-forest-600');
        ?>
    </div>
    <div class="mt-4 grid sm:grid-cols-3 gap-3 text-xs">
        <div class="rounded-xl surface-2 p-3"><b>ส่งไป:</b> เลขประจำตัว 13 หลัก ชื่อ-สกุล ปีเกิด</div>
        <div class="rounded-xl surface-2 p-3"><b>รับกลับ:</b> สถานะบุคคล ประเภททะเบียน สัญชาติ ความตรงกันของชื่อ</div>
        <div class="rounded-xl surface-2 p-3"><b>ใช้ประโยชน์:</b> คัดกรองผู้ไร้สถานะ เร่งพิสูจน์สัญชาติ ปรับปรุงสถิติการตาย/ย้าย</div>
    </div>
    <?php if ($mode === 'sandbox'): ?>
        <p class="mt-4 text-xs rounded-xl p-3 bg-amber-500/10 text-amber-800 dark:text-amber-200">⚠ ขณะนี้ทำงานใน <b>โหมดจำลอง</b> — การเชื่อมต่อจริงต้องได้รับอนุญาตจากกรมการปกครองและทำข้อตกลงการใช้ข้อมูลก่อน จากนั้นตั้งค่า Endpoint และ Key ที่หน้า “ตั้งค่า → ทะเบียนราษฎร” ได้ทันทีโดยไม่ต้องแก้โปรแกรม</p>
    <?php endif ?>
</section>

<section class="card overflow-hidden mt-5 reveal">
    <div class="px-5 py-4 border-b hairline"><h3 class="card-title">ผลการตรวจสอบล่าสุด</h3><p class="card-sub">ตรวจรายบุคคลได้จากปุ่ม “ตรวจสอบกับทะเบียนราษฎร” ในโปรไฟล์ 360°</p></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>เวลา</th><th>รหัส</th><th>หมู่</th><th>ผล</th><th>รายละเอียด</th><th>ผู้ตรวจ</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $c): $j = json_decode($c['result_json'], true) ?: []; ?>
                <tr>
                    <td class="whitespace-nowrap text-xs"><?= thdate($c['created_at'], true) ?></td>
                    <td><a href="<?= site_url('residents?q=' . $c['sample_code']) ?>" class="num text-sbpac-600 hover:underline"><?= esc($c['sample_code']) ?></a></td>
                    <td><?= (int) $c['moo_no'] ?></td>
                    <td><span class="badge <?= $badge[$c['status']] ?? '' ?>"><?= CivilRegistry::STATUS_LABEL[$c['status']] ?? esc($c['status']) ?></span><?= $c['mode'] === 'sandbox' ? ' <span class="badge">จำลอง</span>' : '' ?></td>
                    <td class="text-xs muted max-w-md"><?= esc(mb_substr((string) ($j['message'] ?? ''), 0, 120)) ?></td>
                    <td class="text-xs"><?= esc($c['full_name'] ?? '-') ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $recent): ?><tr><td colspan="6" class="text-center muted py-8">ยังไม่มีการตรวจสอบ</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$step = isset($preview) ? 3 : (isset($file) ? 2 : 1);
$steps = [1 => 'อัปโหลดไฟล์', 2 => 'จับคู่คอลัมน์', 3 => 'ตรวจสอบและยืนยัน'];
?>
<div class="max-w-6xl">
    <h2 class="text-xl sm:text-2xl font-semibold">นำเข้าข้อมูลประชากรจากไฟล์</h2>
    <p class="text-sm muted mt-1">รองรับไฟล์ CSV จาก Excel / Google Sheets (UTF-8 หรือ TIS-620) สูงสุด 2,000 แถวต่อครั้ง · ข้อมูลที่นำเข้าจะอยู่ในสถานะ “รอตรวจสอบ” จนกว่าจะอนุมัติ</p>

    <ol class="mt-5 flex flex-wrap gap-2 text-sm" aria-label="ขั้นตอน">
        <?php foreach ($steps as $i => $l): ?>
            <li class="flex items-center gap-2 rounded-md border hairline px-3 py-1.5 <?= $i === $step ? 'font-semibold' : 'muted' ?>" <?= $i === $step ? 'aria-current="step" style="border-color:var(--brand);color:var(--brand)"' : '' ?>>
                <span class="grid place-items-center w-5 h-5 rounded-full text-[11px] <?= $i < $step ? 'text-white' : '' ?>" style="<?= $i < $step ? 'background:var(--good)' : 'border:1px solid currentColor' ?>"><?= $i < $step ? '✓' : $i ?></span><?= $l ?>
            </li>
        <?php endforeach ?>
    </ol>

    <?php if ($step === 1): ?>
        <section class="mt-5 grid lg:grid-cols-[minmax(0,1fr)_360px] gap-4 items-start">
            <form method="post" action="<?= site_url('import/upload') ?>" enctype="multipart/form-data" class="card card-pad" x-data="{ name: '' }">
                <?= csrf_field() ?>
                <label class="block rounded-lg border-2 border-dashed hairline p-8 text-center cursor-pointer hover:bg-[var(--surface-2)]">
                    <input type="file" name="csv" accept=".csv,.txt,text/csv" class="sr-only" required @change="name = $event.target.files[0]?.name || ''">
                    <?= icon('download', 'w-8 h-8 mx-auto muted rotate-180') ?>
                    <div class="mt-2 font-medium" x-text="name || 'เลือกไฟล์ CSV'"></div>
                    <div class="text-xs muted mt-1">แถวแรกต้องเป็นหัวคอลัมน์ · ขนาดไม่เกิน 5 MB</div>
                </label>
                <button class="btn-primary mt-4 w-full sm:w-auto" :disabled="!name">อัปโหลดและจับคู่คอลัมน์ <?= icon('arrow-right', 'w-4 h-4') ?></button>
            </form>
            <aside class="card card-pad text-sm space-y-3">
                <h3 class="card-title">ก่อนนำเข้า</h3>
                <ol class="list-decimal pl-5 space-y-1.5 muted">
                    <li>ดาวน์โหลดแม่แบบ ซึ่งมีหัวคอลัมน์และรายการค่าที่ระบบรองรับ</li>
                    <li>กรอกข้อมูล 1 แถวต่อ 1 คน ใช้ค่าตามรายการมาตรฐาน (พิมพ์บางส่วนได้ เช่น “โซลาร์”)</li>
                    <li>Excel: บันทึกเป็น → <b>CSV UTF-8 (คั่นด้วยจุลภาค)</b></li>
                    <li>อัปโหลด แล้วตรวจผลก่อนยืนยัน — แถวที่ผิดหรืออาจซ้ำจะไม่ถูกนำเข้า</li>
                </ol>
                <a href="<?= site_url('import/template') ?>" class="btn-ghost w-full"><?= icon('download', 'w-4 h-4') ?>ดาวน์โหลดแม่แบบ CSV</a>
                <p class="text-[11px] muted">ไม่นำเข้าเลขประจำตัว 13 หลักจากไฟล์ เพื่อลดความเสี่ยงข้อมูลรั่วไหล — บันทึกเลขในหน้าแก้ไขรายบุคคล ซึ่งเข้ารหัสทันที</p>
            </aside>
        </section>

    <?php elseif ($step === 2): ?>
        <form method="post" action="<?= site_url('import/preview') ?>" class="mt-5 card card-pad">
            <?= csrf_field() ?><input type="hidden" name="token" value="<?= esc($token) ?>">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="card-title">จับคู่คอลัมน์ในไฟล์กับช่องข้อมูลของระบบ</h3>
                    <p class="card-sub">ไฟล์ <b><?= esc($file['name']) ?></b> · <?= nf(count($file['rows'])) ?> แถว · <?= count($file['cols']) ?> คอลัมน์ · รหัสอักษร <?= esc($file['enc']) ?> · ระบบเดาการจับคู่ให้แล้ว ตรวจและแก้ได้</p>
                </div>
                <a href="<?= site_url('import') ?>" class="chip">เปลี่ยนไฟล์</a>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm min-w-[640px]">
                    <thead><tr class="text-left text-xs muted border-b hairline"><th class="py-2 pr-3 font-medium">ช่องในระบบ</th><th class="py-2 pr-3 font-medium">คอลัมน์ในไฟล์</th><th class="py-2 font-medium">ตัวอย่างค่า (แถวแรก)</th></tr></thead>
                    <tbody>
                    <?php foreach ($fields as $k => [$label, , $req]): $cur = (string) ($mapping[$k] ?? ''); ?>
                        <tr class="border-b hairline" x-data="{ c: <?= esc(json_encode($cur), 'attr') ?> }">
                            <td class="py-2 pr-3"><?= esc($label) ?><?= $req ? ' <span class="text-red-500">*</span>' : '' ?></td>
                            <td class="py-2 pr-3"><select name="map[<?= $k ?>]" x-model="c" class="input !py-1.5"><option value="">— ไม่นำเข้า —</option><?php foreach ($file['cols'] as $i => $c): ?><option value="<?= $i ?>"><?= esc($c) ?></option><?php endforeach ?></select></td>
                            <td class="py-2 text-xs muted"><?php foreach ($file['cols'] as $i => $c): ?><span x-show="c === '<?= $i ?>'"><?= esc(mb_strimwidth((string) ($file['rows'][0][$i] ?? ''), 0, 60, '…')) ?></span><?php endforeach ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex justify-end"><button class="btn-primary">ตรวจสอบข้อมูล <?= icon('arrow-right', 'w-4 h-4') ?></button></div>
        </form>

    <?php else: ?>
        <?php
        $ok = count(array_filter($preview, static fn ($r) => ! $r['err'] && ! $r['dups'] && ! $r['in_file']));
        $bad = count(array_filter($preview, static fn ($r) => (bool) $r['err']));
        $dup = count($preview) - $ok - $bad;
        ?>
        <section class="mt-5 grid grid-cols-3 gap-3">
            <div class="card p-4"><div class="text-xs muted">พร้อมนำเข้า</div><div class="text-2xl font-semibold num" style="color:var(--good)"><?= nf($ok) ?></div></div>
            <div class="card p-4"><div class="text-xs muted">อาจซ้ำกับข้อมูลเดิม/ในไฟล์</div><div class="text-2xl font-semibold num" style="color:var(--warn)"><?= nf($dup) ?></div></div>
            <div class="card p-4"><div class="text-xs muted">มีข้อผิดพลาด (ไม่นำเข้า)</div><div class="text-2xl font-semibold num" style="color:var(--crit)"><?= nf($bad) ?></div></div>
        </section>
        <section class="mt-4 card card-pad" x-data="{ show: 'issue' }">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <button type="button" class="chip" :class="show === 'issue' && 'active'" @click="show = 'issue'">เฉพาะแถวที่มีปัญหา</button>
                <button type="button" class="chip" :class="show === 'all' && 'active'" @click="show = 'all'">ทุกแถว</button>
            </div>
            <div class="overflow-x-auto max-h-[480px] overflow-y-auto border hairline rounded-md">
                <table class="w-full text-sm min-w-[640px]">
                    <thead class="surface-2 sticky top-0"><tr class="text-left text-xs muted"><th class="px-3 py-2 font-medium">แถว</th><th class="px-3 py-2 font-medium">ชื่อ</th><th class="px-3 py-2 font-medium">ผลตรวจ</th></tr></thead>
                    <tbody>
                    <?php foreach ($preview as $r): $issue = $r['err'] || $r['dups'] || $r['in_file']; ?>
                        <tr class="border-t hairline align-top" <?= $issue ? '' : 'x-show="show === \'all\'"' ?>>
                            <td class="px-3 py-2 num muted"><?= $r['line'] ?></td>
                            <td class="px-3 py-2"><?= esc($r['name'] ?: '—') ?><?= $r['age'] !== '' ? ' <span class="muted text-xs">· ' . $r['age'] . ' ปี</span>' : '' ?></td>
                            <td class="px-3 py-2 text-xs">
                                <?php if ($r['err']): ?>
                                    <ul style="color:var(--crit)"><?php foreach ($r['err'] as $k => $e): ?><li><?= esc(($fields[$k][0] ?? ($k === 'subvillage_id' ? 'กลุ่มบ้าน' : $k)) . ': ' . $e) ?></li><?php endforeach ?></ul>
                                <?php elseif ($r['dups']): ?>
                                    <span style="color:var(--warn)">อาจซ้ำกับ <?php foreach ($r['dups'] as $d): ?><a class="underline" target="_blank" href="<?= site_url('residents') ?>?highlight=<?= esc($d['code']) ?>"><?= esc($d['code']) ?></a> <?= esc($d['name']) ?> (<?= $d['age'] ?> ปี<?= ! empty($d['why']) && $d['match'] !== 'exact' ? ' · ' . esc($d['why']) : '' ?>) <?php endforeach ?></span>
                                <?php elseif ($r['in_file']): ?>
                                    <span style="color:var(--warn)">ซ้ำกับแถวที่ <?= $r['in_file'] ?> ในไฟล์เดียวกัน</span>
                                <?php else: ?>
                                    <span style="color:var(--good)">พร้อมนำเข้า</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <form method="post" action="<?= site_url('import/confirm') ?>" class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <?= csrf_field() ?><input type="hidden" name="token" value="<?= esc($token) ?>">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="include_dups" value="1" class="w-4 h-4"> นำเข้าแถวที่อาจซ้ำด้วย (ตรวจแล้วว่าเป็นคนละคน)</label>
                <div class="flex gap-2">
                    <a href="<?= site_url('import') ?>?t=<?= esc($token) ?>" class="btn-ghost">กลับไปจับคู่ใหม่</a>
                    <button class="btn-primary" <?= $ok + $dup ? '' : 'disabled' ?>><?= icon('check', 'w-4 h-4') ?>ยืนยันนำเข้า</button>
                </div>
            </form>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

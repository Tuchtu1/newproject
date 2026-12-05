<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$G   = \App\Libraries\DataQuality::GROUPS;
$sev = ['high' => ['สำคัญ', 'var(--crit)'], 'medium' => ['ควรแก้', 'var(--warn)'], 'low' => ['ตรวจทาน', 'var(--text-3)']];
$by  = [];
foreach ($dq['checks'] as $c) { $by[$c['group']][] = $c; }
$issues = array_sum(array_map(static fn ($c) => $c['severity'] !== 'low' ? $c['count'] : 0, $dq['checks']));
?>
<div x-data="{ open: null }">
    <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold">คุณภาพข้อมูล</h2>
            <p class="text-sm muted mt-1">ตรวจอัตโนมัติทุกครั้งที่เปิดหน้า · คลิกรายการเพื่อดูรายชื่อ แล้วกด “แก้ไข” เพื่อแก้ทีละคน หรือ “เปิดในทะเบียน” เพื่อกรองรายชื่อทั้งหมด</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= site_url('fieldwork') ?>" class="btn-ghost"><?= icon('gps', 'w-4 h-4') ?>มอบหมายงานสำรวจซ้ำ</a>
            <a href="<?= site_url('import') ?>" class="btn-ghost"><?= icon('download', 'w-4 h-4') ?>นำเข้าข้อมูล</a>
        </div>
    </div>

    <section class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="card p-4 col-span-2 lg:col-span-1">
            <div class="text-xs muted">คะแนนคุณภาพข้อมูล</div>
            <div class="mt-1 flex items-baseline gap-1"><span class="text-3xl font-semibold num"><?= nf($dq['score'], 1) ?></span><span class="muted">%</span></div>
            <div class="bar-track mt-2"><div class="bar-fill" style="width:0;background:<?= $dq['score'] >= 90 ? 'var(--good)' : ($dq['score'] >= 70 ? 'var(--warn)' : 'var(--crit)') ?>" data-width="<?= $dq['score'] ?>%"></div></div>
            <p class="text-[11px] muted mt-2">ร้อยละของระเบียนที่ไม่มีปัญหาระดับ “สำคัญ” หรือ “ควรแก้”</p>
        </div>
        <div class="card p-4"><div class="text-xs muted">ระเบียนทั้งหมด</div><div class="text-2xl font-semibold num mt-1"><?= nf($dq['total']) ?></div></div>
        <div class="card p-4"><div class="text-xs muted">ระเบียนที่ไม่มีปัญหา</div><div class="text-2xl font-semibold num mt-1" style="color:var(--good)"><?= nf($dq['clean']) ?></div></div>
        <div class="card p-4"><div class="text-xs muted">จุดที่ต้องแก้ (นับซ้ำได้)</div><div class="text-2xl font-semibold num mt-1" style="color:var(--crit)"><?= nf($issues) ?></div></div>
    </section>

    <?php foreach ($G as $g => $gl): if (empty($by[$g])) continue; ?>
        <section class="mt-6">
            <h3 class="text-base font-semibold mb-2"><?= $gl ?></h3>
            <div class="card divide-y hairline overflow-hidden">
                <?php foreach ($by[$g] as $c): [$sl, $sc] = $sev[$c['severity']]; ?>
                    <div>
                        <button type="button" class="w-full flex items-center gap-3 px-4 py-3 text-left hover:bg-[var(--surface-2)] disabled:cursor-default" @click="open = open === '<?= $c['key'] ?>' ? null : '<?= $c['key'] ?>'" <?= $c['count'] ? '' : 'disabled' ?> :aria-expanded="open === '<?= $c['key'] ?>'">
                            <span class="w-1 self-stretch rounded" style="background:<?= $c['count'] ? $sc : 'var(--good)' ?>"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium"><?= esc($c['label']) ?></span>
                                <span class="block text-xs muted"><?= $c['count'] ? esc($c['hint']) : 'ไม่พบปัญหา' ?></span>
                            </span>
                            <span class="text-[11px] px-2 py-0.5 rounded border hairline shrink-0 hidden sm:inline" style="color:<?= $sc ?>"><?= $sl ?></span>
                            <span class="text-lg font-semibold num w-14 text-right" style="color:<?= $c['count'] ? $sc : 'var(--good)' ?>"><?= $c['count'] ? nf($c['count']) : icon('check', 'w-5 h-5 inline') ?></span>
                        </button>
                        <?php if ($c['count']): ?>
                            <div x-show="open === '<?= $c['key'] ?>'" x-cloak class="px-4 pb-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="text-xs muted">แสดง <?= nf(count($c['rows'])) ?> จาก <?= nf($c['count']) ?> รายการ</span>
                                    <a href="<?= site_url('residents') ?>?dq=<?= $c['key'] ?>" class="chip"><?= icon('users', 'w-3.5 h-3.5') ?>เปิดในทะเบียนประชากร</a>
                                </div>
                                <div class="overflow-x-auto max-h-96 overflow-y-auto border hairline rounded-md">
                                    <table class="w-full text-sm">
                                        <thead class="surface-2 sticky top-0"><tr class="text-left text-xs muted"><th class="px-3 py-2 font-medium">รหัส</th><th class="px-3 py-2 font-medium">ชื่อ</th><th class="px-3 py-2 font-medium">ที่อยู่</th><th class="px-3 py-2 font-medium">รายละเอียด</th><th></th></tr></thead>
                                        <tbody>
                                        <?php foreach ($c['rows'] as $r): ?>
                                            <tr class="border-t hairline">
                                                <td class="px-3 py-2 num whitespace-nowrap"><?= esc($r['code']) ?></td>
                                                <td class="px-3 py-2"><?= esc($r['name']) ?> <span class="muted text-xs">· <?= $r['age'] ?> ปี</span></td>
                                                <td class="px-3 py-2 text-xs muted whitespace-nowrap">ม.<?= $r['moo'] ?> <?= esc($r['sub']) ?> · <?= esc($r['house']) ?></td>
                                                <td class="px-3 py-2 text-xs"><?= esc($r['detail']) ?></td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <a href="<?= site_url('residents') ?>?highlight=<?= esc($r['code']) ?>" class="text-xs underline mr-2">ดู</a>
                                                    <a href="<?= site_url('residents/edit/' . $r['code']) ?>" class="text-xs underline" style="color:var(--brand)">แก้ไข</a>
                                                </td>
                                            </tr>
                                        <?php endforeach ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>

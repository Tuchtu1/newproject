<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'targets']) ?>
<?php $tot = end($card) ?: ['v' => []]; ?>
<div class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start">
    <form method="post" action="<?= site_url('settings/targets') ?>" class="card card-pad">
        <?= csrf_field() ?>
        <h3 class="card-title flex items-center gap-2"><?= icon('target', 'w-5 h-5 text-sbpac-500') ?>ค่าเป้าหมายของตัวชี้วัด</h3>
        <p class="card-sub">ใช้วาดเส้นเป้าหมายบนกราฟ และระบายสีตารางคะแนนรายหมู่บ้าน · <b>ค่าที่ตั้งไว้เป็นค่าตัวอย่าง</b> ควรปรับตามแผนของหน่วยงาน · ค่าอ้างอิง (เช่น ค่าเฉลี่ยจังหวัด) ไม่บังคับ</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm min-w-[680px]">
                <thead><tr class="text-left text-xs muted border-b hairline"><th class="py-2 pr-3 font-medium">ตัวชี้วัด (ร้อยละ)</th><th class="py-2 pr-3 font-medium">ทิศทาง</th><th class="py-2 pr-3 font-medium">ค่าปัจจุบัน</th><th class="py-2 pr-3 font-medium w-28">เป้าหมาย</th><th class="py-2 pr-3 font-medium w-28">ค่าอ้างอิง</th><th class="py-2 font-medium">ที่มาค่าอ้างอิง</th></tr></thead>
                <tbody>
                <?php foreach ($targets as $k => $t): $cur = $tot['v'][$k] ?? null; $g = \App\Libraries\Monitoring::grade($cur, $t); ?>
                    <tr class="border-b hairline">
                        <td class="py-2 pr-3"><?= esc($t['label']) ?></td>
                        <td class="py-2 pr-3 text-xs muted"><?= $t['direction'] === 'down' ? 'ยิ่งน้อยยิ่งดี' : 'ยิ่งมากยิ่งดี' ?></td>
                        <td class="py-2 pr-3 num font-semibold" style="color:<?= ['good' => 'var(--good)', 'near' => 'var(--warn)', 'bad' => 'var(--crit)'][$g] ?? 'var(--text-3)' ?>"><?= $cur === null ? '—' : nf($cur, 1) . '%' ?></td>
                        <td class="py-2 pr-3"><input type="number" step="0.1" min="0" max="100" name="t[<?= $k ?>][target]" value="<?= $t['target'] === null ? '' : (float) $t['target'] ?>" class="input !py-1.5 num"></td>
                        <td class="py-2 pr-3"><input type="number" step="0.1" min="0" max="100" name="t[<?= $k ?>][benchmark]" value="<?= $t['benchmark'] === null ? '' : (float) $t['benchmark'] ?>" class="input !py-1.5 num" placeholder="—"></td>
                        <td class="py-2"><input name="t[<?= $k ?>][bench_label]" value="<?= esc((string) $t['bench_label']) ?>" maxlength="120" class="input !py-1.5" placeholder="เช่น ค่าเฉลี่ย จ.กาญจนบุรี (จปฐ. 2568)"></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex justify-end"><button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึกค่าเป้าหมาย</button></div>
    </form>

    <aside class="space-y-4">
        <section class="card card-pad">
            <h3 class="card-title">รอบสำรวจ</h3>
            <p class="card-sub mb-3">ใช้แยกประวัติคะแนนเพื่อเทียบแนวโน้ม · คะแนนที่บันทึกระหว่างรอบจะนับเข้ารอบปัจจุบัน</p>
            <ol class="space-y-2 text-sm">
                <?php foreach (array_reverse($rounds) as $r): ?>
                    <li class="flex items-center justify-between gap-2 rounded-md border hairline px-3 py-2">
                        <span><b><?= esc($r['code']) ?></b> <span class="muted text-xs"><?= esc($r['title']) ?></span><span class="block text-[11px] muted"><?= thdate($r['start_date']) ?> – <?= $r['end_date'] ? thdate($r['end_date']) : 'ปัจจุบัน' ?></span></span>
                        <?php if ((int) $r['is_current']): ?><span class="text-[11px] px-2 py-0.5 rounded text-white" style="background:var(--brand)">รอบปัจจุบัน</span><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
        </section>
        <form method="post" action="<?= site_url('settings/targets/round') ?>" class="card card-pad space-y-3" onsubmit="return confirm('เริ่มรอบสำรวจใหม่? รอบปัจจุบันจะถูกปิด และความครอบคลุมจะเริ่มนับใหม่')">
            <?= csrf_field() ?>
            <h3 class="card-title">เริ่มรอบสำรวจใหม่</h3>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">รหัสรอบ</label><input name="code" required pattern="\d{4}/\d{1,2}" class="input num" placeholder="<?= date('Y') + 544 ?>/1"></div>
                <div><label class="label">วันเริ่ม</label><input type="date" name="start_date" required value="<?= date('Y-m-d') ?>" class="input num"></div>
            </div>
            <div><label class="label">ชื่อรอบ</label><input name="title" required maxlength="120" class="input" value="สำรวจข้อมูลประชากรประจำปี <?= date('Y') + 544 ?>"></div>
            <button class="btn-ghost w-full">เริ่มรอบใหม่</button>
        </form>
    </aside>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<style>
    .mail-frame { width: 100%; border: 0; display: block; background: #eef1f6; }
    @media print {
        .no-print { display: none !important; }
        .mail-page { break-after: page; }
        .mail-page:last-child { break-after: auto; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isAdmin = can('super_admin');
$groups  = ['ทันที (ตามเหตุการณ์)' => ['red', 'pop'], 'ตามรอบเวลา' => ['daily', 'weekly', 'pending', 'rules', 'monthly'], 'ผู้ดูแลระบบสั่ง' => ['test']];
$byKey   = array_column($samples, null, 'key');
$autoN   = count(array_filter($samples, static fn ($s) => $s['setting'] !== null));
$onN     = count(array_filter($samples, static fn ($s) => $s['on'] && $s['setting'] !== null));
?>

<?php if ($print): ?>
<!-- ======================= โหมดพิมพ์: ทุกแบบต่อกัน ======================= -->
<div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= site_url('reports/emails') ?>" class="btn-ghost">กลับ</a>
    <button type="button" class="btn-primary" onclick="window.print()"><?= icon('printer', 'w-4 h-4') ?>พิมพ์ / บันทึกเป็น PDF</button>
</div>
<h2 class="text-xl font-semibold mb-1">ตัวอย่างอีเมลแจ้งเตือนผู้บริหาร <?= count($samples) ?> แบบ</h2>
<p class="text-sm muted mb-5">จากข้อมูลในระบบ ณ <?= thdate(date('Y-m-d H:i:s'), true) ?> · อีเมลทุกแบบไม่มีชื่อ-สกุลหรือเลขประจำตัว</p>
<?php foreach ($samples as $i => $s): ?>
    <section class="mail-page mb-8">
        <div class="mb-1 text-sm"><b>แบบที่ <?= $i + 1 ?>: <?= esc($s['name']) ?></b></div>
        <div class="text-xs muted mb-1">ส่งเมื่อ: <?= esc($s['when']) ?></div>
        <div class="text-xs muted mb-2">หัวเรื่อง: <?= esc($s['subject']) ?></div>
        <iframe class="mail-frame rounded-md border hairline" title="<?= esc($s['name'], 'attr') ?>" srcdoc="<?= esc($s['doc'], 'attr') ?>" onload="this.style.height = this.contentDocument.documentElement.scrollHeight + 'px'"></iframe>
    </section>
<?php endforeach ?>

<?php else: ?>
<!-- ======================= หน้าหลัก ======================= -->
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-xl sm:text-2xl font-semibold">ตัวอย่างอีเมลแจ้งเตือนผู้บริหาร</h2>
        <p class="text-sm muted mt-1">ระบบส่งอีเมลอัตโนมัติ <?= count($samples) ?> แบบ · สร้างจากแม่แบบที่ใช้ส่งจริงและข้อมูลในระบบ ณ <?= thdate(date('Y-m-d H:i:s'), true) ?> · หน้านี้ไม่ได้ส่งอีเมลจริง</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= site_url('reports/emails?print=1') ?>" class="btn-ghost" target="_blank" rel="noopener"><?= icon('printer', 'w-4 h-4') ?>พิมพ์ทุกแบบ</a>
        <?php if ($isAdmin): ?><a href="<?= site_url('settings/notify') ?>" class="btn-ghost"><?= icon('cog', 'w-4 h-4') ?>ตั้งค่าการส่ง</a><?php endif ?>
    </div>
</div>

<!-- สถานะระบบส่ง -->
<section class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card p-4"><div class="text-xs muted">ระบบส่งอีเมล</div><div class="mt-1 font-semibold" style="color:<?= $enabled ? 'var(--good)' : 'var(--warn)' ?>"><?= $enabled ? 'เปิดใช้งานแล้ว' : 'ยังไม่ได้เปิด/ตั้งค่า SMTP' ?></div></div>
    <div class="card p-4"><div class="text-xs muted">ผู้รับ</div><div class="mt-1 font-semibold num"><?= nf($recipients) ?> <span class="text-xs font-normal muted">คน · ส่งแบบ BCC</span></div></div>
    <div class="card p-4"><div class="text-xs muted">แบบที่เปิดส่งอัตโนมัติ</div><div class="mt-1 font-semibold num"><?= $onN ?> <span class="text-xs font-normal muted">จาก <?= $autoN ?> แบบ</span></div></div>
    <div class="card p-4"><div class="text-xs muted">การคุ้มครองข้อมูล</div><div class="mt-1 text-sm font-medium leading-snug">ไม่มีชื่อ-สกุลหรือเลขประจำตัวในอีเมลทุกแบบ</div></div>
</section>

<div class="mt-4 grid xl:grid-cols-[380px_minmax(0,1fr)] gap-4 items-start" x-data="mailPreview()">
    <!-- รายการแบบอีเมล -->
    <nav class="card overflow-hidden xl:sticky xl:top-24" aria-label="แบบอีเมล">
        <?php $no = 0; foreach ($groups as $gl => $keys): ?>
            <div class="px-4 pt-3 pb-1.5 text-xs muted font-medium <?= $no ? 'border-t hairline' : '' ?>"><?= $gl ?></div>
            <?php foreach ($keys as $k): $s = $byKey[$k]; $no++; ?>
                <button type="button" class="w-full text-left px-4 py-2.5 flex gap-3 items-start border-l-[3px]" :class="k === '<?= $k ?>' ? 'surface-2' : 'border-transparent hover:bg-black/5 dark:hover:bg-white/5'" :style="k === '<?= $k ?>' ? 'border-left-color:var(--brand)' : ''" @click="go('<?= $k ?>')">
                    <span class="num text-xs muted w-4 pt-0.5"><?= $no ?></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2 flex-wrap"><span class="text-sm font-medium"><?= esc($s['name']) ?></span>
                            <?php if ($s['setting'] !== null): ?><span class="text-[10px] px-1.5 py-px rounded border hairline whitespace-nowrap" style="color:<?= $s['on'] ? 'var(--good)' : 'var(--text-3)' ?>"><?= $s['on'] ? 'เปิดส่ง' : 'ปิดอยู่' ?></span><?php endif ?>
                        </span>
                        <span class="block text-xs muted leading-snug mt-0.5"><?= esc($s['freq']) ?></span>
                    </span>
                </button>
            <?php endforeach ?>
        <?php endforeach ?>
    </nav>

    <!-- ตัวอย่าง -->
    <div class="min-w-0">
        <?php foreach ($samples as $i => $s): ?>
            <section id="<?= $s['key'] ?>" x-show="k === '<?= $s['key'] ?>'" <?= $i ? 'x-cloak' : '' ?> class="card overflow-hidden scroll-mt-24">
                <div class="card-pad pb-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="chart-tag">แบบที่ <?= $i + 1 ?> จาก <?= count($samples) ?></div>
                            <h3 class="card-title"><?= esc($s['name']) ?></h3>
                        </div>
                        <div class="flex gap-1 surface-2 rounded-md p-1" role="group" aria-label="ขนาดหน้าจอ">
                            <button type="button" class="chip !border-0" :class="w === 'pc' && 'active'" @click="w = 'pc'"><?= icon('monitor', 'w-3.5 h-3.5') ?>คอมพิวเตอร์</button>
                            <button type="button" class="chip !border-0" :class="w === 'mb' && 'active'" @click="w = 'mb'">มือถือ</button>
                        </div>
                    </div>
                    <dl class="mt-3 grid sm:grid-cols-[100px_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-sm">
                        <dt class="muted">ส่งเมื่อ</dt><dd><?= esc($s['when']) ?></dd>
                        <dt class="muted">การตั้งค่า</dt><dd><?= $s['setting'] === null ? 'ส่งเมื่อผู้ดูแลกดเท่านั้น' : ($s['on'] ? '<span style="color:var(--good)">เปิดส่งอยู่</span>' : '<span class="muted">ปิดอยู่</span> — เปิดได้ที่ ตั้งค่าระบบ → อีเมลแจ้งเตือน') ?></dd>
                        <?php if ($s['note']): ?><dt class="muted">ข้อมูลในตัวอย่าง</dt><dd><?= esc($s['note']) ?></dd><?php endif ?>
                    </dl>
                </div>
                <!-- หัวอีเมลแบบโปรแกรมอ่านอีเมล -->
                <div class="border-t hairline surface-2 px-4 sm:px-5 py-3 text-sm space-y-1">
                    <div class="flex gap-2"><span class="muted w-12 shrink-0">จาก</span><span class="min-w-0 break-words"><?= esc($from) ?></span></div>
                    <div class="flex gap-2"><span class="muted w-12 shrink-0">ถึง</span><span>ผู้บริหารและผู้รับที่กำหนด (<?= nf($recipients) ?> คน)</span></div>
                    <div class="flex gap-2"><span class="muted w-12 shrink-0">เรื่อง</span><b class="min-w-0 break-words"><?= esc($s['subject']) ?></b></div>
                </div>
                <div class="border-t hairline py-4 px-2 sm:px-4" style="background:#eef1f6">
                    <iframe class="mail-frame mx-auto" :style="'max-width:' + (w === 'mb' ? '390px' : '680px')" title="ตัวอย่างอีเมล <?= esc($s['name'], 'attr') ?>" srcdoc="<?= esc($s['doc'], 'attr') ?>" x-init="fit($el)"></iframe>
                </div>
                <?php if ($isAdmin): ?>
                    <form method="post" action="<?= site_url('reports/emails/send') ?>" class="border-t hairline card-pad pt-4 flex flex-col sm:flex-row sm:items-center gap-2">
                        <?= csrf_field() ?><input type="hidden" name="key" value="<?= $s['key'] ?>">
                        <label class="text-sm muted shrink-0" for="to-<?= $s['key'] ?>">ส่งตัวอย่างนี้ไปที่</label>
                        <input id="to-<?= $s['key'] ?>" type="email" name="to" required class="input !py-2 sm:max-w-xs" placeholder="อีเมลผู้รับ">
                        <button class="btn-ghost shrink-0"<?= $enabled ? '' : ' disabled title="ต้องเปิดใช้งานและตั้งค่า SMTP ก่อน"' ?>><?= icon('mail', 'w-4 h-4') ?>ส่งตัวอย่าง</button>
                        <span class="text-xs muted">หัวเรื่องขึ้นต้นด้วย [ตัวอย่าง]<?= $enabled ? '' : ' · ต้องตั้งค่า SMTP ก่อน' ?></span>
                    </form>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function mailPreview() {
    const keys = <?= json_encode(array_column($samples, 'key')) ?>;
    return {
        k: keys.includes(location.hash.slice(1)) ? location.hash.slice(1) : keys[0],
        w: 'pc',
        go(k) {
            this.k = k;
            history.replaceState(null, '', '#' + k);
            if (window.innerWidth < 1280) this.$nextTick(() => document.getElementById(k).scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        // ความสูงกรอบตามเนื้อหาอีเมล (ปรับใหม่เมื่อสลับแบบหรือขนาดจอ)
        fit(f) {
            const h = () => { try { f.style.height = '0px'; f.style.height = f.contentDocument.documentElement.scrollHeight + 'px'; } catch (e) {} };
            f.addEventListener('load', h);
            if (f.contentDocument && f.contentDocument.readyState === 'complete') requestAnimationFrame(h); // โหลดเสร็จก่อน Alpine เริ่ม
            window.addEventListener('resize', () => setTimeout(h, 60));
            this.$watch('w', () => setTimeout(h, 60));
            this.$watch('k', () => setTimeout(h, 30));
        },
    };
}
</script>
<?= $this->endSection() ?>

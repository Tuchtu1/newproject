<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$tot     = count($rows);
$people  = array_sum(array_column($rows, 'n'));
$big     = count(array_filter($rows, static fn ($h) => $h['n'] >= 6));
$poor    = count(array_filter($rows, static fn ($h) => $h['cond'] === 'ทรุดโทรม/ต้องซ่อมด่วน'));
$redHH   = count(array_filter($rows, static fn ($h) => $h['red'] > 0));
$lowInc  = count(array_filter($rows, static fn ($h) => $h['pc'] * 12 < 38000));
$maxSize = max(1, ...array_values($sizes ?: [1]));
?>
<div x-data="households()">
    <section class="hero p-6 sm:p-8">
        <div class="blob w-96 h-96 -top-32 -right-24 bg-forest-500/30"></div>
        <div class="relative z-10 grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-6 items-center">
            <div>
                <div class="text-sm text-royal-300">ทะเบียนครัวเรือน</div>
                <h2 class="text-2xl sm:text-3xl font-semibold mt-1 leading-snug">ครัวเรือนและบ้าน <span class="gold-text"><?= nf($tot) ?> หลัง</span></h2>
                <p class="text-slate-300 mt-2 font-body">สมาชิกรวม <b class="text-white num"><?= nf($people) ?></b> คน · เฉลี่ย <b class="text-white num"><?= nf($people / max(1, $tot), 1) ?></b> คน/ครัวเรือน · ดูได้ทันทีว่าแต่ละบ้านมีกี่คน ใครบ้าง และบ้านมีสภาพอย่างไร</p>
                <div class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <?php foreach ([[$redHH, 'บ้านที่มีสมาชิกวิกฤต', 'var(--crit)'], [$poor, 'บ้านทรุดโทรม', 'var(--text)'], [$big, 'ครอบครัวใหญ่ (6+ คน)', 'var(--text)'], [$lowInc, 'รายได้/คน ต่ำกว่า จปฐ.', 'var(--text)']] as [$v, $l, $c]): ?>
                        <div class="glass rounded-lg p-3"><div class="text-2xl font-semibold num" style="color:<?= $c ?>" data-count="<?= $v ?>">0</div><div class="text-[11px] text-slate-300 leading-snug"><?= $l ?></div></div>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="glass rounded-lg p-4">
                <?php $topSize = array_search(max($sizes ?: [0]), $sizes ?: [0]); ?>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold">ครอบครัวในพื้นที่มีกี่คน?</div>
                        <div class="text-[11px] text-slate-300">จำนวนบ้าน (หลัง) แยกตามจำนวนสมาชิกในครอบครัว · คลิกแท่งเพื่อกรองรายการด้านล่าง</div>
                    </div>
                </div>
                <div class="chart-key mt-2 mb-3 !text-[12px]" style="--k:var(--warn)"><span class="chart-key-ico"><?= icon('bulb', 'w-3.5 h-3.5') ?></span><div class="min-w-0"><span class="chart-key-label">ข้อค้นพบสำคัญ</span>ส่วนใหญ่เป็นครอบครัว <b class="text-white"><?= $topSize ?> คน</b> (<?= nf($sizes[$topSize] ?? 0) ?> หลัง) · ครอบครัวใหญ่ 6 คนขึ้นไป <b class="text-white"><?= nf($big) ?> หลัง</b> (<?= nf($big / max(1, $tot) * 100, 0) ?>%) · อยู่คนเดียว <?= nf($sizes[1] ?? 0) ?> หลัง</div></div>
                <div class="text-[10px] text-slate-400 mb-1">จำนวนบ้าน (หลัง)</div>
                <div class="flex items-end gap-1.5 h-36">
                    <?php foreach ($sizes as $k => $c): ?>
                        <button @click="f.size = f.size == <?= $k ?> ? '' : <?= $k ?>" class="group flex-1 flex flex-col items-center justify-end h-full" title="<?= $k ?><?= $k >= 8 ? '+' : '' ?> คน: <?= $c ?> ครัวเรือน">
                            <span class="w-full flex-1 min-h-0 flex flex-col items-center justify-end"><span class="text-[10px] num text-slate-300 mb-1 leading-none"><?= $c ?></span><span class="block w-full rounded-t-[4px] group-hover:opacity-80" :class="f.size == <?= $k ?> ? 'bg-royal-400' : 'bg-sbpac-400'" style="height:0;min-height:2px;transition:height 1.2s cubic-bezier(.2,.8,.2,1)" data-height="calc((100% - 14px) * <?= round($c / $maxSize, 3) ?>)"></span></span>
                            <span class="text-[11px] num text-slate-300 mt-1"><?= $k ?><?= $k >= 8 ? '+' : '' ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
                <div class="mt-1 border-t border-white/20 pt-1 text-center text-[10px] text-slate-400">จำนวนสมาชิกในครอบครัว (คน)</div>
            </div>
        </div>
    </section>

    <div class="mt-5"><?= view('partials/ai_panel', ['scope' => 'households', 'ai_title' => 'AI สรุปสภาพครัวเรือนและที่อยู่อาศัย']) ?></div>

    <!-- filters -->
    <div class="card mt-5 p-3 sm:p-4 grid grid-cols-2 md:grid-cols-6 gap-2">
        <label class="col-span-2 search-field">
            <?= icon('search', 'w-4 h-4') ?>
            <input x-model.debounce.250ms="f.q" type="search" placeholder="ค้นหา บ้านเลขที่ / HH / ชื่อหัวหน้าครัวเรือน" aria-label="ค้นหาครัวเรือน">
            <button type="button" class="search-clear" x-show="f.q" x-cloak @click="f.q = ''" aria-label="ล้างคำค้น"><?= icon('x', 'w-3.5 h-3.5') ?></button>
        </label>

        <select x-model="f.sub" class="input" aria-label="กลุ่มบ้าน"><option value="">ทุกกลุ่มบ้าน</option><?php foreach ($subvillages as $sv): ?><option value="<?= $sv['id'] ?>"><?= esc($sv['subvillage_name_th']) ?> (ม.<?= $sv['moo_no'] ?>)</option><?php endforeach ?></select>
        <select x-model="f.tier" class="input" aria-label="ระดับ"><option value="">ทุกระดับ</option><option value="red">มีสมาชิกวิกฤต</option><option value="yellow">สูงสุดเฝ้าระวัง</option><option value="green">ปกติทั้งบ้าน</option></select>
        <select x-model="f.cond" class="input" aria-label="สภาพบ้าน"><option value="">ทุกสภาพบ้าน</option><option>มั่นคงแข็งแรง</option><option>ชำรุดบางส่วน</option><option>ทรุดโทรม/ต้องซ่อมด่วน</option></select>
        <select x-model="f.flag" class="input" aria-label="กลุ่มพิเศษ"><option value="">ทุกครัวเรือน</option><option value="elder_alone">ผู้สูงอายุอยู่ลำพัง</option><option value="kids3">เด็ก 3 คนขึ้นไป</option><option value="lowinc">รายได้/คน ต่ำกว่า จปฐ.</option><option value="oos">มีเด็กนอกระบบการศึกษา</option><option value="photo">มีรูปบ้านแล้ว</option><option value="nophoto">ยังไม่มีรูปบ้าน</option></select>
    </div>
    <div class="mt-3 flex items-center justify-between text-sm">
        <span class="muted">พบ <b class="num" x-text="nf(filtered.length)"></b> ครัวเรือน · <b class="num" x-text="nf(filtered.reduce((a, h) => a + h.n, 0))"></b> คน</span>
        <button x-show="Object.values(f).some(Boolean)" @click="Object.keys(f).forEach(k => f[k] = '')" class="text-sbpac-600 dark:text-sbpac-400">ล้างตัวกรอง</button>
    </div>

    <!-- cards -->
    <div class="mt-3 grid sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3 sm:gap-4">
        <template x-for="h in page" :key="h.id">
            <a :href="'<?= site_url('households') ?>/' + h.id" class="card overflow-hidden group transition">
                <div class="relative h-36 overflow-hidden" :class="'stripe-' + h.tier">
                    <template x-if="h.photo"><img :src="h.photo" alt="" loading="lazy" class="w-full h-full object-cover transition duration-700 group-hover:scale-105"></template>
                    <template x-if="!h.photo">
                        <div class="w-full h-full grid place-items-center" style="background:var(--surface-2)">
                            <?= view('partials/house_art') ?>
                        </div>
                    </template>
                    <span class="absolute top-2.5 left-2.5 badge bg-slate-950/70 text-white backdrop-blur" x-text="h.code"></span>
                    <span class="absolute top-2.5 right-2.5 grid place-items-center min-w-9 h-9 px-2 rounded-xl text-white font-semibold num shadow" :style="'background:' + color(h.tier)" x-text="h.score"></span>
                    <span class="absolute bottom-0 inset-x-0 px-3 py-1.5 text-[11px] text-white bg-gradient-to-t from-slate-950/80 to-transparent" x-text="h.cond + ' · ' + h.type"></span>
                </div>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-semibold truncate" x-text="'ครอบครัว' + (h.head || '-')"></div>
                            <div class="text-xs muted truncate" x-text="'บ้านเลขที่ ' + h.no + ' · ' + h.subname"></div>
                        </div>
                        <div class="text-right shrink-0"><div class="text-2xl font-semibold num leading-none" x-text="h.n"></div><div class="text-[10px] muted">คน</div></div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                        <span x-show="h.red" class="badge badge-red" x-text="'วิกฤต ' + h.red + ' คน'"></span>
                        <span x-show="h.kids" class="badge bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300" x-text="'เด็ก ' + h.kids"></span>
                        <span x-show="h.students" class="badge badge-green" x-text="'กำลังเรียน ' + h.students"></span>
                        <span x-show="h.oos" class="badge badge-pending" x-text="'เด็กนอกระบบ ' + h.oos"></span>
                        <span x-show="h.elders" class="badge bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300" x-text="'ผู้สูงอายุ ' + h.elders"></span>
                        <span class="badge" :class="h.pc * 12 < 38000 ? 'badge-yellow' : 'badge-green'" x-text="'รายได้/คน ' + nf(h.pc) + ' ฿/ด.'"></span>
                        <span x-show="!h.toilet" class="badge bg-slate-200 text-slate-700 dark:bg-white/10 dark:text-slate-300">ไม่มีห้องส้วม</span>
                    </div>
                </div>
            </a>
        </template>
    </div>
    <div class="mt-5 flex items-center justify-center gap-2" x-show="pages > 1">
        <button class="btn-ghost !py-2" :disabled="p <= 1" @click="p--; window.scrollTo({top: 300, behavior: 'smooth'})">‹ ก่อนหน้า</button>
        <span class="text-sm muted num" x-text="p + ' / ' + pages"></span>
        <button class="btn-ghost !py-2" :disabled="p >= pages" @click="p++; window.scrollTo({top: 300, behavior: 'smooth'})">ถัดไป ›</button>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function households() {
    const all = <?= json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const qs = new URLSearchParams(location.search);
    return {
        all, p: 1, per: 24,
        f: { q: qs.get('q') || '', sub: qs.get('sub') || '', tier: qs.get('tier') || '', cond: '', flag: qs.get('flag') || '', size: '' },
        init() {
            this.$watch('f', () => (this.p = 1), { deep: true });
            document.querySelectorAll('[data-height]').forEach((el, i) => setTimeout(() => (el.style.height = el.dataset.height), 200 + i * 60));
        },
        get filtered() {
            const f = this.f, q = f.q.trim().toLowerCase();
            return this.all.filter((h) =>
                (!q || (h.code + ' ' + h.no + ' ' + h.head).toLowerCase().includes(q)) &&
                (!f.sub || h.sub == f.sub) && (!f.cond || h.cond === f.cond) &&
                (!f.size || (f.size >= 8 ? h.n >= 8 : h.n == f.size)) &&
                (!f.tier || (f.tier === 'red' ? h.red > 0 : h.tier === f.tier)) &&
                (!f.flag || { elder_alone: h.n === 1 && h.elders === 1, kids3: h.kids >= 3, lowinc: h.pc * 12 < 38000, oos: h.oos > 0, photo: !!h.photo, nophoto: !h.photo }[f.flag]));
        },
        get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.per)); },
        get page() { return this.filtered.slice((this.p - 1) * this.per, this.p * this.per); },
        color: (t) => ({ red: '#dc3c3d', yellow: '#e0a100', green: '#0aac23' }[t]),
        nf: (n) => App.nf(n),
    };
}
</script>
<?= $this->endSection() ?>

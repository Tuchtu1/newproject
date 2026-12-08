<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'appearance']) ?>
<?php
use App\Libraries\UiTheme;

$presets = UiTheme::PRESETS;
$accents = UiTheme::ACCENT_LIST;
$cur = [
    'preset' => $org['preset'], 'motion' => $org['motion'],
    'accent' => $b['ui_accent'], 'lock' => $org['lock'],
];
$jsPresets = array_map(static fn ($p) => array_intersect_key($p, array_flip(['accent', 'tone', 'side', 'bar', 'radius', 'size'])), $presets);

/* ภาพจำลองหน้าจอเล็ก ๆ ของแต่ละชุดดีไซน์ */
$mock = static function (array $m): string {
    $r     = (int) $m['r'];
    $float = ! empty($m['float']);
    $side  = '<div style="width:28%;margin:' . ($float ? '6px 0 6px 6px' : '0') . ';border-radius:' . ($float ? '10px' : '0') . ';background:' . $m['side'] . ';display:flex;flex-direction:column;gap:5px;padding:8px 7px;position:relative;overflow:hidden' . ($m['side'] === '#ffffff' ? ';border-right:1px solid ' . $m['line'] : '') . '">';
    $ink   = $m['side'] === '#ffffff' ? 'rgba(0,0,0,.18)' : 'rgba(255,255,255,.35)';
    $side .= '<span style="width:14px;height:14px;border-radius:50%;background:' . ($m['side'] === '#ffffff' ? $m['accent'] : '#e2c056') . '"></span>';
    for ($i = 0; $i < (! empty($m['dense']) ? 7 : 5); $i++) {
        $side .= '<span style="height:' . (! empty($m['dense']) ? 4 : 5) . 'px;border-radius:3px;width:' . [80, 64, 72, 58, 70, 60, 66][$i] . '%;background:' . ($i === 1 ? ($m['side'] === '#ffffff' ? $m['accent'] : '#fff') : $ink) . '"></span>';
    }
    if (! empty($m['hills'])) {
        $side .= '<svg viewBox="0 0 100 30" preserveAspectRatio="none" style="position:absolute;left:0;right:0;bottom:0;height:34px;width:100%"><path d="M0 30V18l14-8 10 5 14-11 12 9 12-6 14 10 10-6 14 7v12z" fill="#fff" fill-opacity=".12"/></svg>';
    }
    $side .= '</div>';
    $card = static fn ($w) => '<div style="flex:' . $w . ';background:' . $m['card'] . ';border:' . (! empty($m['bold']) ? 2 : 1) . 'px solid ' . $m['line'] . ';border-radius:' . $r . 'px;' . (! empty($m['gold']) ? 'border-top:3px solid #c9a13b;' : '') . ($m['line'] === 'transparent' ? 'box-shadow:0 4px 10px -6px rgba(16,24,40,.25);' : '') . 'padding:5px;display:flex;flex-direction:column;gap:3px"><span style="height:4px;width:55%;border-radius:2px;background:' . $m['accent'] . ';opacity:.8"></span><span style="height:3px;width:80%;border-radius:2px;background:rgba(0,0,0,.12)"></span><span style="flex:1;display:flex;align-items:flex-end;gap:2px">' . str_repeat('<i style="flex:1;background:' . $m['accent'] . ';opacity:.55;border-radius:1px;height:', 1) . '40%"></i><i style="flex:1;background:' . $m['accent'] . ';opacity:.55;border-radius:1px;height:75%"></i><i style="flex:1;background:' . $m['accent'] . ';opacity:.55;border-radius:1px;height:55%"></i></span></div>';
    $main  = '<div style="flex:1;display:flex;flex-direction:column;min-width:0">';
    $main .= '<div style="height:16px;background:' . $m['bar'] . ';' . (! empty($m['gold']) ? 'box-shadow:inset 0 -2px 0 #c9a13b;' : '') . ($m['bar'] === '#ffffff' || $m['bar'] === 'transparent' ? 'border-bottom:1px solid ' . ($m['line'] === 'transparent' ? 'rgba(0,0,0,.05)' : $m['line']) : '') . '"></div>';
    $gap   = ! empty($m['dense']) ? 4 : 7;
    $main .= '<div style="flex:1;display:flex;flex-direction:column;gap:' . $gap . 'px;padding:' . $gap . 'px">';
    $main .= '<div style="display:flex;gap:' . $gap . 'px;height:' . (! empty($m['dense']) ? 22 : 26) . 'px">' . str_repeat('<div style="flex:1;background:' . $m['card'] . ';border:' . (! empty($m['bold']) ? 2 : 1) . 'px solid ' . $m['line'] . ';border-radius:' . $r . 'px;' . ($m['line'] === 'transparent' ? 'box-shadow:0 3px 8px -5px rgba(16,24,40,.25);' : '') . '"></div>', ! empty($m['dense']) ? 4 : 3) . '</div>';
    $main .= '<div style="flex:1;display:flex;gap:' . $gap . 'px">' . $card(1.4) . $card(1) . '</div>';
    $main .= '</div></div>';

    return '<div class="mock" style="background:' . $m['bg'] . '">' . $side . $main . '</div>';
};
?>

<form method="post" action="<?= site_url('settings/appearance') ?>" x-data="appearance()" x-init="preview()" class="space-y-5">
    <?= csrf_field() ?>

    <section class="card card-pad reveal">
        <div class="flex flex-wrap items-start gap-4">
            <span class="card-head-ico !w-11 !h-11"><?= icon('palette', 'w-5 h-5') ?></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold">รูปแบบหน้าตาของทั้งระบบ</h2>
                <p class="text-sm muted mt-1">เลือกชุดดีไซน์ สีหลักของหน่วยงาน และระดับอนิเมชัน — ใช้กับ <b style="color:var(--text)">ผู้ใช้ทุกคน</b> ทันทีหลังบันทึก
                    · <span class="font-medium" style="color:var(--brand)">หน้านี้แสดงตัวอย่างสดตามที่เลือก</span> (ยังไม่มีผลกับคนอื่นจนกว่าจะกดบันทึก)</p>
            </div>
        </div>
    </section>

    <!-- 1) ชุดดีไซน์ -->
    <div class="sec-head reveal"><span class="sec-num">1</span><div><h2 class="sec-title">ชุดดีไซน์</h2><p class="sec-sub">โครงหน้า สี มุม และความหนาแน่นของข้อมูล</p></div><span class="sec-line"></span></div>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($presets as $k => $p): ?>
            <label class="preset-card reveal" :class="preset === '<?= $k ?>' && 'on'">
                <input type="radio" name="ui_preset" value="<?= $k ?>" class="sr-only" x-model="preset" @change="preview()">
                <span class="pc-check"><?= icon('check', 'w-4 h-4') ?></span>
                <?= $mock($p['mock']) ?>
                <span>
                    <span class="block font-semibold"><?= esc($p['name']) ?><?= $k === 'civic' ? ' <span class="badge ml-1">มาตรฐาน</span>' : '' ?></span>
                    <span class="block text-xs muted mt-1 leading-relaxed"><?= esc($p['desc']) ?></span>
                </span>
            </label>
        <?php endforeach ?>
    </div>

    <!-- 2) สีหลัก -->
    <div class="sec-head reveal"><span class="sec-num">2</span><div><h2 class="sec-title">สีหลักของหน่วยงาน</h2><p class="sec-sub">ใช้กับเมนู ปุ่ม และจุดเน้นทั้งระบบ</p></div><span class="sec-line"></span></div>
    <section class="card card-pad reveal">
        <div class="flex flex-wrap gap-x-4 gap-y-4">
            <label class="flex flex-col items-center gap-1.5 text-xs cursor-pointer w-20 text-center">
                <input type="radio" name="ui_accent" value="" class="sr-only" x-model="accent" @change="preview()">
                <span class="tp-swatch !w-11 !h-11" style="background:conic-gradient(#1f3c88 0 25%,#1f6a3b 0 50%,#0b5cad 0 75%,#343a44 0)" :aria-pressed="accent === ''"><span x-show="accent === ''"><?= icon('check', 'w-4 h-4') ?></span></span>
                <span class="muted leading-tight">ตามชุดดีไซน์</span>
            </label>
            <?php foreach ($accents as $k => [$l, $hex]): ?>
                <label class="flex flex-col items-center gap-1.5 text-xs cursor-pointer w-16 text-center">
                    <input type="radio" name="ui_accent" value="<?= $k ?>" class="sr-only" x-model="accent" @change="preview()">
                    <span class="tp-swatch !w-11 !h-11" style="background:<?= $hex ?>" :aria-pressed="accent === '<?= $k ?>'"><span x-show="accent === '<?= $k ?>'"><?= icon('check', 'w-4 h-4') ?></span></span>
                    <span class="muted"><?= $l ?></span>
                </label>
            <?php endforeach ?>
            <!-- สีที่ผู้ดูแลเพิ่มเอง -->
            <template x-for="(c, i) in colors" :key="c.c + i">
                <label class="relative flex flex-col items-center gap-1.5 text-xs cursor-pointer w-16 text-center">
                    <input type="radio" name="ui_accent" :value="c.c" class="sr-only" x-model="accent" @change="preview()">
                    <span class="tp-swatch !w-11 !h-11" :style="'background:' + c.c" :aria-pressed="accent === c.c"><span x-show="accent === c.c"><?= icon('check', 'w-4 h-4') ?></span></span>
                    <span class="muted truncate max-w-full" x-text="c.n"></span>
                    <button type="button" class="absolute -top-1.5 right-0.5 w-5 h-5 grid place-items-center rounded-full border hairline" style="background:var(--surface)" @click.prevent="removeColor(i)" :aria-label="'ลบสี ' + c.n" title="ลบสีนี้"><?= icon('x', 'w-3 h-3') ?></button>
                    <input type="hidden" name="ui_colors_c[]" :value="c.c"><input type="hidden" name="ui_colors_n[]" :value="c.n">
                </label>
            </template>
        </div>

        <!-- เพิ่มสีเอง -->
        <div class="mt-5 pt-4 border-t hairline">
            <div class="font-medium text-sm">เพิ่มสีของหน่วยงานเอง</div>
            <p class="text-xs muted mt-0.5">เลือกสีแล้วกด “เพิ่มสี” · สีที่เพิ่มจะเลือกเป็นสีหลักของทั้งระบบได้ และผู้ใช้ทุกคนเลือกใช้ได้ในแผงปรับแต่งหน้าตา (สูงสุด <?= UiTheme::MAX_COLORS ?> สี) · กด “บันทึกให้ทุกคน” เพื่อบันทึก</p>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <label class="flex flex-col gap-1 text-xs muted">สี
                    <span class="flex items-center gap-2">
                        <input type="color" x-model="nc.c" @input="previewHex(nc.c)" class="w-11 h-11 rounded-lg border hairline cursor-pointer p-0.5" style="background:var(--surface)" aria-label="เลือกสี">
                        <input x-model="nc.c" maxlength="7" class="input !w-28 num" placeholder="#f26a10" aria-label="รหัสสี" @input="okHex(nc.c) && previewHex(nc.c)">
                    </span>
                </label>
                <label class="flex flex-col gap-1 text-xs muted">ชื่อสี
                    <input x-model="nc.n" maxlength="30" class="input !w-44" placeholder="เช่น ส้มสดหน่วยงาน">
                </label>
                <button type="button" class="btn-ghost" @click="addColor()" :disabled="!okHex(nc.c) || colors.length >= <?= UiTheme::MAX_COLORS ?>"><?= icon('plus', 'w-4 h-4') ?>เพิ่มสี</button>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    <span class="muted self-center">แนะนำ:</span>
                    <?php foreach ([['#ff7a00', 'ส้มแสด'], ['#f59e0b', 'เหลืองอำพัน'], ['#e11d48', 'แดงชมพู'], ['#0891b2', 'ฟ้าน้ำทะเล'], ['#16a34a', 'เขียวใบไม้']] as [$hx, $nm]): ?>
                        <button type="button" class="chip" @click="nc = { c: '<?= $hx ?>', n: '<?= $nm ?>' }; previewHex('<?= $hx ?>')"><span class="w-3 h-3 rounded-full" style="background:<?= $hx ?>"></span><?= $nm ?></button>
                    <?php endforeach ?>
                </div>
            </div>
            <p class="text-xs mt-2" x-show="okHex(nc.c) && App.inkFor(nc.c) !== '#ffffff'" x-cloak style="color:var(--warn)">สีนี้ค่อนข้างสว่าง — ระบบจะใช้ตัวอักษรสีเข้มบนปุ่มและแถบเมนูให้อ่านง่ายอัตโนมัติ</p>
        </div>
    </section>

    <!-- 3) อนิเมชัน -->
    <div class="sec-head reveal"><span class="sec-num">3</span><div><h2 class="sec-title">ระดับอนิเมชัน</h2><p class="sec-sub">คลิกการ์ดเพื่อดูตัวอย่างการเคลื่อนไหว · ผู้ใช้แต่ละคนยังเลือก “ลดการเคลื่อนไหว” ให้ตัวเองได้</p></div><span class="sec-line"></span></div>
    <div class="grid md:grid-cols-3 gap-4">
        <?php foreach (UiTheme::MOTIONS as $k => [$l, $d]):
            $demo = ['off' => '--d:0s;--st:0s', 'subtle' => '--d:.7s;--st:.04s;--e:ease-out', 'lively' => '--d:.9s;--st:.12s;--e:cubic-bezier(.18,.89,.32,1.5)'][$k]; ?>
            <label class="motion-card reveal" :class="{ on: motion === '<?= $k ?>', play: play === '<?= $k ?>' }" @click="replay('<?= $k ?>')">
                <input type="radio" name="ui_motion" value="<?= $k ?>" class="sr-only" x-model="motion" @change="preview()">
                <span class="pc-check" style="position:absolute;top:.6rem;right:.6rem;width:1.5rem;height:1.5rem;border-radius:999px;display:grid;place-items:center;background:var(--brand);color:var(--brand-ink)" x-show="motion === '<?= $k ?>'"><?= icon('check', 'w-3.5 h-3.5') ?></span>
                <span class="motion-demo" style="<?= $demo ?>"><?php foreach ([45, 80, 60, 95, 70, 50] as $n => $h): ?><i style="height:<?= $h ?>%;--n:<?= $n ?>"></i><?php endforeach ?></span>
                <span class="font-semibold flex items-center gap-2"><?= $l ?><?= $k === 'lively' ? '<span class="badge badge-approved">แนะนำ</span>' : '' ?></span>
                <span class="text-xs muted leading-relaxed"><?= $d ?></span>
            </label>
        <?php endforeach ?>
    </div>

    <!-- 4) สิทธิ์ผู้ใช้ -->
    <div class="sec-head reveal"><span class="sec-num">4</span><div><h2 class="sec-title">สิทธิ์ปรับแต่งของผู้ใช้</h2><p class="sec-sub">ผู้ใช้ปรับหน้าตาส่วนตัวผ่านปุ่มจานสีบนแถบด้านบน</p></div><span class="sec-line"></span></div>
    <section class="card card-pad reveal">
        <label class="flex items-start justify-between gap-4 cursor-pointer">
            <span>
                <span class="block font-medium">ล็อกรูปแบบหน้าตาให้เหมือนกันทั้งหน่วยงาน</span>
                <span class="block text-xs muted mt-1">เปิดไว้ = ผู้ใช้เปลี่ยนสี/โทน/มุม/ขนาดตัวอักษรเองไม่ได้ (ยังสลับสว่าง–มืด และลดการเคลื่อนไหวได้) · ปิด = ผู้ใช้ปรับทับค่าของหน่วยงานได้ในเครื่องตนเอง</span>
            </span>
            <span class="relative inline-flex items-center shrink-0">
                <input type="checkbox" name="ui_lock" value="1" class="sr-only peer" <?= $cur['lock'] ? 'checked' : '' ?>>
                <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
                <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
            </span>
        </label>
    </section>

    <!-- แถบบันทึก -->
    <div class="savebar sticky z-30 -mx-4 sm:-mx-6 xl:-mx-8 border-t hairline bottom-[calc(60px+env(safe-area-inset-bottom))] md:bottom-0" style="background:var(--surface);box-shadow:0 -8px 24px -16px rgba(0,0,0,.25)">
        <div class="max-w-[1720px] mx-auto px-4 sm:px-6 xl:px-8 py-3 flex flex-wrap items-center gap-3">
            <span class="text-sm min-w-0 flex-1 leading-snug"><span class="muted hidden sm:inline">กำลังแสดงตัวอย่าง:</span> <b x-text="names[preset]"></b> · <span x-text="motionNames[motion]"></span></span>
            <a href="<?= site_url('settings/appearance') ?>" class="btn-ghost">ยกเลิก</a>
            <button class="btn-primary"><?= icon('save', 'w-4 h-4') ?>บันทึกให้ทุกคน</button>
        </div>
    </div>
</form>

<script>
function appearance() {
    const P = <?= json_encode($jsPresets) ?>;
    return {
        preset: <?= json_encode($cur['preset']) ?>,
        accent: <?= json_encode($cur['accent']) ?>,
        colors: <?= json_encode(UiTheme::colors(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
        nc: { c: '#f26a10', n: '' },
        okHex: (v) => /^#[0-9a-f]{6}$/i.test(v || ''),
        addColor() {
            const c = this.nc.c.toLowerCase();
            if (!this.okHex(c)) return;
            if (!this.colors.some((x) => x.c === c)) this.colors.push({ c, n: this.nc.n.trim() || c });
            this.accent = c; this.preview();
            this.nc = { c: '#f26a10', n: '' };
        },
        removeColor(i) {
            const c = this.colors[i].c;
            this.colors.splice(i, 1);
            if (this.accent === c) { this.accent = ''; this.preview(); }
        },
        /* ลองดูสีที่กำลังเลือก (ยังไม่เพิ่ม) */
        previewHex(h) { if (this.okHex(h)) this.applyHex(h.toLowerCase()); },
        applyHex(h) {
            const d = document.documentElement, ink = App.inkFor(h);
            d.dataset.accent = 'custom'; d.style.setProperty('--accent-base', h); d.style.setProperty('--ink-custom', ink); d.dataset.ink = ink === '#ffffff' ? 'light' : 'dark';
        },
        motion: <?= json_encode($cur['motion']) ?>,
        play: '',
        names: <?= json_encode(array_map(static fn ($p) => $p['name'], $presets), JSON_UNESCAPED_UNICODE) ?>,
        motionNames: <?= json_encode(array_map(static fn ($m) => 'อนิเมชัน' . $m[0], UiTheme::MOTIONS), JSON_UNESCAPED_UNICODE) ?>,
        /* ตัวอย่างสดบนหน้านี้: ใส่ค่าที่เลือกลงบน <html> โดยตรง (ไม่รวมค่าส่วนตัวของผู้ดูแล) */
        preview() {
            const d = document.documentElement, p = P[this.preset];
            d.dataset.preset = this.preset; d.dataset.bar = p.bar; d.dataset.tone = p.tone; d.dataset.side = p.side;
            d.dataset.radius = p.radius; d.dataset.size = p.size; d.dataset.accent = this.accent || p.accent; d.dataset.motion = this.motion;
            d.style.removeProperty('--accent-base'); d.style.removeProperty('--ink-custom'); delete d.dataset.ink;
            if (this.okHex(this.accent)) this.applyHex(this.accent);
        },
        replay(k) { this.play = ''; requestAnimationFrame(() => requestAnimationFrame(() => { this.play = k; })); },
    };
}
</script>
<?= $this->endSection() ?>

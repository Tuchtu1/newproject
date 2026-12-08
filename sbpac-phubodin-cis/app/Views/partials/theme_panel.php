<?php
/* แผงปรับแต่งหน้าตา — ค่าเก็บในเบราว์เซอร์ของเครื่องนี้ (localStorage 'ui') */
$accents = [];
foreach (\App\Libraries\UiTheme::ACCENT_LIST as $k => [$l, $hex]) {
    $accents[] = [$k, $l, $hex];
}
$orgColors = \App\Libraries\UiTheme::colors();
$tones = [
    ['warm', 'อุ่น (กระดาษ)', '#f3f3ef', '#ffffff', '#e2e1da'],
    ['cool', 'เย็น (เทาฟ้า)', '#f2f4f7', '#ffffff', '#e0e4ea'],
    ['white', 'ขาวล้วน', '#ffffff', '#ffffff', '#e5e5e5'],
];
$check = icon('check', 'w-4 h-4');
?>
<div x-data="themePanel()" @open-theme.window="open = true; ui = App.getUI()" @keydown.escape.window="open = false">
    <div x-cloak x-show="open" class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="ปรับแต่งหน้าตา">
        <div class="absolute inset-0 bg-black/30" @click="open = false" x-show="open" x-transition.opacity></div>
        <aside class="absolute inset-y-0 right-0 w-[min(23rem,100vw)] flex flex-col border-l pt-safe pb-safe"
               style="background:var(--surface);border-color:var(--border);box-shadow:var(--shadow-lg)"
               x-show="open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full">
            <header class="flex items-center gap-3 px-5 h-16 border-b shrink-0 hairline">
                <span class="card-head-ico"><?= icon('palette', 'w-5 h-5') ?></span>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="font-semibold">ปรับแต่งหน้าตา</div>
                    <div class="text-[11px] muted">เห็นผลทันที · บันทึกไว้ในเครื่องนี้</div>
                </div>
                <button @click="open = false" class="btn-icon !w-9 !h-9 !border-0" aria-label="ปิด"><?= icon('x', 'w-5 h-5') ?></button>
            </header>

            <div class="flex-1 overflow-y-auto px-5 py-5 space-y-6">
                <!-- โหมด -->
                <section>
                    <div class="tp-label">โหมดการแสดงผล</div>
                    <div class="tp-seg grid-cols-3">
                        <?php foreach ([['light', 'สว่าง', 'sun', '#f3f3ef', '#ffffff'], ['dark', 'มืด', 'moon', '#111214', '#1e2023'], ['auto', 'ตามเครื่อง', 'monitor', '#f3f3ef', '#111214']] as [$k, $l, $ic, $a, $b]): ?>
                            <button type="button" class="tp-opt" :aria-pressed="ui.mode === '<?= $k ?>'" @click="set('mode', '<?= $k ?>')">
                                <span class="tp-mini"><span class="flex-1" style="background:<?= $a ?>"></span><span class="flex-1" style="background:<?= $b ?>"></span></span>
                                <span class="inline-flex items-center gap-1"><?= icon($ic, 'w-3.5 h-3.5') ?><?= $l ?></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                </section>

                <!-- การเคลื่อนไหว (ส่วนตัว) -->
                <section>
                    <div class="tp-label">การเคลื่อนไหว <small>ระบบตั้งไว้: <?= esc(\App\Libraries\UiTheme::MOTIONS[\App\Libraries\UiTheme::org()['motion']][0]) ?></small></div>
                    <div class="tp-seg grid-cols-2">
                        <button type="button" class="tp-opt" :aria-pressed="ui.motion !== 'off'" @click="set('motion', '')"><?= icon('sparkles', 'w-4 h-4') ?><span>ตามที่ระบบตั้ง</span></button>
                        <button type="button" class="tp-opt" :aria-pressed="ui.motion === 'off'" @click="set('motion', 'off')"><?= icon('eye', 'w-4 h-4') ?><span>ลดการเคลื่อนไหว</span></button>
                    </div>
                </section>

                <p x-show="locked" class="text-xs rounded-lg p-3 surface-2 muted flex gap-2"><?= icon('lock', 'w-4 h-4 shrink-0') ?>ผู้ดูแลระบบกำหนดรูปแบบหน้าตาของหน่วยงานไว้แล้ว ปรับได้เฉพาะโหมดสว่าง/มืดและการเคลื่อนไหว</p>
                <div x-show="!locked" class="space-y-6">

                <!-- สีหลัก -->
                <section>
                    <div class="tp-label">สีหลักของระบบ <small x-text="ui.accent === 'custom' ? ui.custom : ''"></small></div>
                    <div class="grid grid-cols-5 gap-x-2 gap-y-3">
                        <?php foreach ($accents as [$k, $l, $hex]): ?>
                            <button type="button" class="flex flex-col items-center gap-1.5 text-[11px] muted" @click="set('accent', '<?= $k ?>')" title="<?= $l ?>">
                                <span class="tp-swatch" style="background:<?= $hex ?>" :aria-pressed="ui.accent === '<?= $k ?>'"><span x-show="ui.accent === '<?= $k ?>'"><?= $check ?></span></span>
                                <span class="truncate max-w-full"><?= $l ?></span>
                            </button>
                        <?php endforeach ?>
                        <label class="flex flex-col items-center gap-1.5 text-[11px] muted cursor-pointer" title="เลือกสีเอง">
                            <span class="tp-swatch overflow-hidden" :style="'background:' + ui.custom" :aria-pressed="ui.accent === 'custom'">
                                <input type="color" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" :value="ui.custom" @input="pickCustom($event.target.value)">
                                <span class="pointer-events-none" x-show="ui.accent !== 'custom'"><?= icon('plus', 'w-4 h-4') ?></span>
                                <span class="pointer-events-none" x-show="ui.accent === 'custom'"><?= $check ?></span>
                            </span>
                            <span>เลือกเอง</span>
                        </label>
                    </div>
                    <?php if ($orgColors): ?>
                        <div class="tp-label mt-4">สีของหน่วยงาน <small>ผู้ดูแลระบบเพิ่มไว้</small></div>
                        <div class="grid grid-cols-5 gap-x-2 gap-y-3">
                            <?php foreach ($orgColors as $oc): $c = esc($oc['c'], 'attr'); ?>
                                <button type="button" class="flex flex-col items-center gap-1.5 text-[11px] muted" @click="pickCustom('<?= $c ?>')" title="<?= esc($oc['n'], 'attr') ?>">
                                    <span class="tp-swatch" style="background:<?= $c ?>" :aria-pressed="ui.accent === 'custom' && ui.custom === '<?= $c ?>'"><span x-show="ui.accent === 'custom' && ui.custom === '<?= $c ?>'"><?= $check ?></span></span>
                                    <span class="truncate max-w-full"><?= esc($oc['n']) ?></span>
                                </button>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </section>

                <!-- โทนพื้นหลัง -->
                <section>
                    <div class="tp-label">โทนพื้นหลัง</div>
                    <div class="tp-seg grid-cols-3">
                        <?php foreach ($tones as [$k, $l, $bg, $sf, $bd]): ?>
                            <button type="button" class="tp-opt" :aria-pressed="ui.tone === '<?= $k ?>'" @click="set('tone', '<?= $k ?>')">
                                <span class="tp-mini p-1.5 gap-1" style="background:<?= $bg ?>"><span class="flex-1 rounded-sm border" style="background:<?= $sf ?>;border-color:<?= $bd ?>"></span><span class="flex-1 rounded-sm border" style="background:<?= $sf ?>;border-color:<?= $bd ?>"></span></span>
                                <span><?= $l ?></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                </section>

                <!-- แถบเมนู -->
                <section>
                    <div class="tp-label">สีแถบเมนู <small>ด้านข้าง + ด้านบน</small></div>
                    <div class="tp-seg grid-cols-2">
                        <button type="button" class="tp-opt" :aria-pressed="ui.side === 'brand'" @click="set('side', 'brand')">
                            <span class="tp-mini"><span class="w-1/3" style="background:var(--accent-base)"></span><span class="flex-1 flex flex-col"><span class="h-2.5" style="background:var(--accent-base);opacity:.85"></span><span class="flex-1" style="background:var(--bg)"></span></span></span>
                            <span>สีหลัก</span>
                        </button>
                        <button type="button" class="tp-opt" :aria-pressed="ui.side === 'light'" @click="set('side', 'light')">
                            <span class="tp-mini"><span class="w-1/3 border-r" style="background:var(--surface);border-color:var(--border)"></span><span class="flex-1" style="background:var(--bg)"></span></span>
                            <span>สว่าง (ขาว)</span>
                        </button>
                    </div>
                </section>

                <!-- มุม -->
                <section>
                    <div class="tp-label">ความโค้งของมุม</div>
                    <div class="tp-seg grid-cols-3">
                        <?php foreach ([['sharp', 'เหลี่ยม', '3px'], ['normal', 'มาตรฐาน', '8px'], ['round', 'โค้งมน', '16px']] as [$k, $l, $r]): ?>
                            <button type="button" class="tp-opt" :aria-pressed="ui.radius === '<?= $k ?>'" @click="set('radius', '<?= $k ?>')">
                                <span class="block w-10 h-7 border-2" style="border-radius:<?= $r ?>;border-color:var(--brand);background:var(--brand-soft)"></span>
                                <span><?= $l ?></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                </section>

                <!-- ขนาดตัวอักษร -->
                <section>
                    <div class="tp-label">ขนาดตัวอักษร</div>
                    <div class="tp-seg grid-cols-3">
                        <?php foreach ([['md', 'ปกติ', 'text-sm'], ['lg', 'ใหญ่', 'text-base'], ['xl', 'ใหญ่มาก', 'text-lg']] as [$k, $l, $c]): ?>
                            <button type="button" class="tp-opt" :aria-pressed="ui.size === '<?= $k ?>'" @click="set('size', '<?= $k ?>')">
                                <span class="<?= $c ?> font-semibold leading-none h-7 grid place-items-center" style="color:var(--text)">กข</span>
                                <span><?= $l ?></span>
                            </button>
                        <?php endforeach ?>
                    </div>
                </section>
                </div>

                <!-- ตัวอย่าง -->
                <section class="card p-4">
                    <div class="text-[11px] muted mb-2">ตัวอย่าง</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="btn-primary !min-h-[34px] !py-1 !px-3 text-xs">ปุ่มหลัก</span>
                        <span class="btn-ghost !min-h-[34px] !py-1 !px-3 text-xs">ปุ่มรอง</span>
                        <span class="chip active">ตัวกรอง</span>
                        <span class="badge badge-red"><span class="dot"></span>วิกฤต</span>
                    </div>
                </section>
            </div>

            <footer class="flex items-center gap-2 px-5 py-3 border-t hairline shrink-0">
                <button type="button" @click="reset()" class="btn-ghost !min-h-[38px] text-xs" title="กลับไปใช้ค่าที่ผู้ดูแลระบบกำหนด"><?= icon('reset', 'w-4 h-4') ?>คืนค่าเริ่มต้น</button>
                <button type="button" @click="open = false" class="btn-primary !min-h-[38px] flex-1">เสร็จสิ้น</button>
            </footer>
        </aside>
    </div>
</div>

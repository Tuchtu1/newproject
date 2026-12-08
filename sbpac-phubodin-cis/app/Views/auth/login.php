<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f4f4f1">
    <title>เข้าสู่ระบบ · <?= esc(brand('site_name')) ?></title>
    <link rel="icon" href="<?= brand_logo() ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>?v=<?= @filemtime(FCPATH . 'assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?>">
    <?= view('partials/theme_boot') ?>
</head>
<body class="min-h-screen overflow-x-hidden">
<?= view('partials/page_loader', ['plText' => 'กำลังเข้าสู่ระบบ']) ?>
<div class="min-h-screen grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
    <!-- ด้านข้อมูลโครงการ -->
    <section class="hidden lg:flex flex-col justify-between p-10 xl:p-14 text-white relative overflow-hidden" style="background:color-mix(in srgb,var(--accent-base) 90%,#04060c)">
        <svg class="absolute bottom-0 inset-x-0 w-full h-40 pointer-events-none" viewBox="0 0 1200 200" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 140 160 70l120 45 170-90 150 70 130-50 170 75 140-40 160 60v60H0z" fill="#ffffff" opacity=".05"/>
            <path d="M0 175 200 115l140 40 160-60 170 65 150-40 190 50 190-30v60H0z" fill="#ffffff" opacity=".06"/>
        </svg>
        <div class="relative flex items-center gap-3.5">
            <img src="<?= brand_logo() ?>" class="w-12 h-12 object-contain" alt="">
            <div class="leading-tight">
                <div class="font-semibold"><?= esc(brand('site_short')) ?></div>
                <div class="text-sm text-white/70">อ.สังขละบุรี จ.กาญจนบุรี</div>
            </div>
        </div>
        <div class="relative flex items-end gap-10 xl:gap-14">
            <div class="max-w-xl min-w-0">
                <div class="text-sm text-white/70"><?= esc(brand('site_subtitle')) ?></div>
                <h1 class="mt-2 text-3xl xl:text-[40px] font-semibold leading-[1.25]"><?= esc(brand('site_name')) ?></h1>
                <p class="mt-4 text-lg text-white/85 pl-4 border-l-2" style="border-color:#d8b65a">“<?= esc(brand('motto')) ?>”</p>
                <dl class="mt-10 grid grid-cols-3 max-w-md border-t border-white/20 pt-5">
                    <?php foreach ([['4,200', 'ประชากรในทะเบียน'], ['3', 'หมู่บ้าน'], ['7', 'หน่วยงานภาคี']] as [$v, $l]): ?>
                        <div><dt class="text-xs text-white/65"><?= $l ?></dt><dd class="text-2xl font-semibold num mt-0.5"><?= $v ?></dd></div>
                    <?php endforeach ?>
                </dl>
            </div>
            <?php if (\App\Libraries\Branding::showRoyal('login')): ?>
                <div class="hidden xl:block shrink-0"><?= view('partials/royal_portrait', ['size' => 'md']) ?></div>
            <?php endif ?>
        </div>
        <div class="relative text-xs text-white/60">ข้อมูลเพื่อการวางแผนพัฒนาพื้นที่ · คุ้มครองข้อมูลส่วนบุคคลตาม PDPA · ใช้งานออฟไลน์ได้</div>
    </section>

    <!-- แบบฟอร์ม -->
    <section class="flex items-center justify-center px-5 py-8 sm:p-10">
        <div class="w-full max-w-[400px]">
            <div class="lg:hidden flex items-center gap-3 mb-8">
                <img src="<?= brand_logo() ?>" class="w-11 h-11 object-contain" alt="">
                <div class="leading-tight min-w-0"><div class="font-semibold"><?= esc(brand('site_short')) ?></div><div class="text-xs muted truncate"><?= esc(brand('site_name')) ?></div></div>
            </div>
            <h2 class="text-2xl font-semibold">เข้าสู่ระบบ</h2>
            <p class="text-sm muted mt-1">ใช้บัญชีที่ได้รับมอบสิทธิ์ตามบทบาทหน้าที่</p>
            <?php if (! \App\Libraries\Branding::siteOpen()): ?>
                <div class="mt-5 rounded-lg border px-4 py-3 text-sm" style="border-color:color-mix(in srgb,var(--warn) 45%,transparent);background:color-mix(in srgb,var(--warn) 8%,var(--surface))" role="status">
                    <b><?= esc(brand('site_closed_title')) ?></b> — ขณะนี้เข้าสู่ระบบได้เฉพาะผู้ดูแลระบบ<?= brand('site_closed_until') !== '' ? ' · คาดว่าจะเปิด ' . esc(brand('site_closed_until')) : '' ?>
                </div>
            <?php endif ?>

            <?php if ($e = session()->getFlashdata('error')): ?>
                <div class="mt-5 rounded-lg border px-4 py-3 text-sm" style="border-color:color-mix(in srgb,var(--crit) 40%,transparent);background:color-mix(in srgb,var(--crit) 7%,var(--surface));color:var(--crit)" role="alert"><?= esc($e) ?></div>
            <?php endif ?>

            <form method="post" action="<?= site_url('login') ?>" class="mt-6 space-y-4" id="loginForm">
                <?= csrf_field() ?>
                <div>
                    <label class="label" for="username">ชื่อผู้ใช้</label>
                    <input id="username" name="username" value="<?= esc(old('username')) ?>" required autocomplete="username" class="input !min-h-[44px]">
                </div>
                <div>
                    <label class="label" for="password">รหัสผ่าน</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="input !min-h-[44px]">
                </div>
                <button class="btn-primary w-full !min-h-[46px] text-[15px]">เข้าสู่ระบบ</button>
            </form>

            <?php if (brand('login_show_demo') === '1'): ?>
            <div class="mt-9">
                <div class="text-xs muted mb-2.5">บัญชีทดลองใช้ · รหัสผ่าน <span class="num font-medium" style="color:var(--text)">Sbpac@2569</span></div>
                <div class="card divide-y overflow-hidden" style="--tw-divide-opacity:1">
                    <?php foreach ([
                        ['executive', 'ผู้บริหาร', 'ดูภาพรวม รายงาน และโหมดนำเสนอ'],
                        ['admin', 'ผู้ดูแลระบบกลาง', 'สิทธิ์เต็ม ตั้งค่าระบบ บันทึกการเข้าถึง'],
                        ['analyst', 'นักวิเคราะห์ / งานทะเบียน', 'อนุมัติข้อมูล และส่งออกรายงาน'],
                        ['field6', 'เจ้าหน้าที่ภาคสนาม หมู่ 6', 'บันทึกข้อมูล ใช้งานออฟไลน์'],
                    ] as [$u, $l, $d]): ?>
                        <button type="button" data-user="<?= $u ?>" class="demo w-full flex items-center gap-3 text-left px-3.5 py-3 transition-colors hover:bg-[var(--surface-2)]" style="border-color:var(--border)">
                            <span class="min-w-0 flex-1"><span class="block text-sm font-medium"><?= $l ?></span><span class="block text-xs muted mt-0.5"><?= $d ?></span></span>
                            <span class="text-xs num muted"><?= $u ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>
            <?php endif ?>
            <p class="mt-8 text-[11px] muted leading-relaxed">ระบบบันทึกการเข้าถึงข้อมูลส่วนบุคคลทุกครั้งตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562</p>
        </div>
    </section>
</div>
<?php if (brand('login_show_demo') === '1'): ?>
<script>
    document.querySelectorAll('.demo').forEach((b) => b.addEventListener('click', () => {
        document.getElementById('username').value = b.dataset.user;
        document.getElementById('password').value = 'Sbpac@2569';
        document.getElementById('loginForm').requestSubmit();
    }));
</script>
<?php endif ?>
</body>
</html>

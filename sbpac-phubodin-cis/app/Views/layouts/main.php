<?php
$user = session('user');
$nav  = $nav ?? '';
// เมนูจัดโดยผู้ดูแลระบบ (ตั้งค่าระบบ → เมนู) — ดู App\Libraries\NavMenu
$navCfg     = \App\Libraries\NavMenu::config();
$navPos     = $navCfg['position'];           // left | right | top
$navGroups  = \App\Libraries\NavMenu::groups($navCfg);
$bottom     = \App\Libraries\NavMenu::bottom($navCfg);
$showGroups = $navCfg['showGroups'];
$isRight    = $navPos === 'right';
$ext        = static fn (array $it) => $it['external'] ? ' target="_blank" rel="noopener noreferrer"' : '';
$extMark    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3 h-3 shrink-0 opacity-60" aria-label="(เปิดแท็บใหม่)"><path d="M7 17 17 7M8 7h9v9"/></svg>';
$initial = esc(mb_substr($user['full_name'] ?? '?', 0, 1));
$roleTxt = esc(role_label($user['role'] ?? '')) . (isset($user['assigned_moo']) ? ' · ม.' . $user['assigned_moo'] : '');
?>
<!DOCTYPE html>
<html lang="th" data-nav="<?= $navPos ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f3ef">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'ระบบสารสนเทศ') ?> · <?= esc(brand('site_short')) ?></title>
    <link rel="manifest" href="<?= site_url('manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= site_url('app-icon/180') ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= esc(mb_substr(brand('site_short'), 0, 24), 'attr') ?>">
    <link rel="icon" href="<?= brand_logo() ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>?v=<?= @filemtime(FCPATH . 'assets/vendor/fonts/fonts.css') ?>">
    <?= $this->renderSection('head') ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?>">
    <?= view('partials/theme_boot') ?>
    <script>
        window.APP = {
            base: <?= json_encode(rtrim(base_url(), '/') . '/') ?>,
            role: <?= json_encode($user['role'] ?? '') ?>,
            user: <?= json_encode($user['full_name'] ?? '') ?>,
            assignedMoo: <?= json_encode($user['assigned_moo'] ?? null) ?>
        };
    </script>
</head>
<body class="min-h-screen" x-data="{ drawer: false }" @keydown.escape.window="drawer = false">
<?= view('partials/page_loader') ?>

<?php if ($navPos !== 'top'): ?>
<!-- ===== Sidebar: แท็บเล็ต = แถบไอคอน · เดสก์ท็อป = เมนูเต็ม (ย่อได้) · ซ้ายหรือขวาตามที่ผู้ดูแลตั้ง ===== -->
<aside id="sidebar"
       class="sidepanel hidden md:flex fixed inset-y-0 <?= $isRight ? 'right-0 border-l' : 'left-0 border-r' ?> z-40 flex-col transition-[width] duration-200 w-[72px] lg:w-64 [.rail_&]:lg:w-[72px]"
       style="background:var(--surface);border-color:var(--border)">
    <a href="<?= site_url('/') ?>" class="side-brand flex items-center gap-3 px-4 h-16 border-b shrink-0 justify-center lg:justify-start [.rail_&]:lg:justify-center" style="border-color:var(--border)">
        <img src="<?= brand_logo() ?>" alt="" class="w-9 h-9 object-contain shrink-0">
        <div class="hidden lg:block [.rail_&]:lg:hidden leading-tight min-w-0">
            <div class="text-[13.5px] font-semibold truncate"><?= esc(brand('site_short')) ?></div>
            <div class="text-[11px] muted truncate"><?= esc(brand('site_name')) ?></div>
        </div>
    </a>
    <nav class="flex-1 overflow-y-auto no-scrollbar px-2.5 pb-4" aria-label="เมนูหลัก">
        <?php foreach ($navGroups as $gi => $g): ?>
            <?php if ($showGroups): ?>
                <div class="nav-group hidden lg:block [.rail_&]:lg:hidden"><?= esc($g['label']) ?></div>
            <?php elseif ($gi > 0): ?>
                <div class="hidden lg:block [.rail_&]:lg:hidden my-2 mx-3 border-t" style="border-color:var(--border)"></div>
            <?php else: ?>
                <div class="hidden lg:block [.rail_&]:lg:hidden h-3"></div>
            <?php endif ?>
            <div class="lg:hidden [.rail_&]:lg:block my-2 mx-3 border-t" style="border-color:var(--border)"></div>
            <div class="space-y-0.5">
                <?php foreach ($g['items'] as $it): ?>
                    <a href="<?= esc($it['url']) ?>"<?= $ext($it) ?> title="<?= esc($it['label']) ?>" <?= $nav === $it['key'] ? 'aria-current="page"' : '' ?>
                       class="nav-link justify-center lg:justify-start [.rail_&]:lg:justify-center <?= $nav === $it['key'] ? 'active' : '' ?>">
                        <?= icon($it['icon'], 'w-[18px] h-[18px] shrink-0') ?>
                        <span class="hidden lg:inline [.rail_&]:lg:hidden truncate flex-1"><?= esc($it['label']) ?></span>
                        <?php if ($it['external']): ?><span class="hidden lg:inline [.rail_&]:lg:hidden"><?= $extMark ?></span><?php endif ?>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
    </nav>
    <div class="side-foot p-2.5 border-t shrink-0" style="border-color:var(--border)">
        <div class="flex items-center gap-2.5 rounded-md p-1.5 justify-center lg:justify-start [.rail_&]:lg:justify-center">
            <a href="<?= site_url('profile') ?>" title="บัญชีของฉัน" class="avatar !w-8 !h-8 !text-xs" style="--k:var(--brand)"><?= $initial ?></a>
            <a href="<?= site_url('profile') ?>" class="hidden lg:block [.rail_&]:lg:hidden min-w-0 flex-1 hover:opacity-80">
                <div class="text-[13px] font-medium truncate"><?= esc($user['full_name'] ?? '') ?></div>
                <div class="text-[11px] muted truncate"><?= $roleTxt ?></div>
            </a>
            <a href="<?= site_url('logout') ?>" title="ออกจากระบบ" class="hidden lg:grid [.rail_&]:lg:hidden place-items-center w-8 h-8 rounded-md muted hover:bg-[var(--surface-2)]"><?= icon('logout', 'w-4 h-4') ?></a>
        </div>
        <button type="button" data-install hidden onclick="App.install()" class="flex w-full mt-1 items-center justify-center lg:justify-start [.rail_&]:lg:justify-center gap-2 text-[12px] font-medium py-2 px-2 rounded-md hover:bg-[var(--surface-2)]" style="color:var(--brand)" title="ติดตั้งเป็นแอปบนเครื่องนี้"><?= icon('download', 'w-4 h-4') ?><span class="hidden lg:inline [.rail_&]:lg:hidden">ติดตั้งแอปบนเครื่องนี้</span></button>
        <button type="button" onclick="App.toggleRail()" class="hidden lg:flex w-full mt-1 items-center justify-center gap-2 text-[11px] muted hover:text-[var(--text)] py-1.5 rounded-md hover:bg-[var(--surface-2)]">
            <span class="<?= $isRight ? 'rotate-180 [.rail_&]:rotate-0' : '[.rail_&]:rotate-180' ?> transition"><?= icon('chevrons', 'w-4 h-4') ?></span>
            <span class="[.rail_&]:hidden">ย่อเมนู</span>
        </button>
    </div>
</aside>
<?php endif ?>

<!-- ===== Mobile top bar ===== -->
<header id="mobile-topbar" class="topbar md:hidden sticky top-0 z-30 flex items-center gap-2 px-3 h-14 border-b pt-safe"
        style="background:var(--surface);border-color:var(--border)">
    <button @click="drawer = true" class="btn-icon !w-10 !h-10 !border-0" aria-label="เปิดเมนู"><?= icon('menu', 'w-5 h-5') ?></button>
    <img src="<?= brand_logo() ?>" alt="" class="w-7 h-7 object-contain">
    <div class="min-w-0 flex-1 leading-tight">
        <div class="text-[14px] font-semibold truncate"><?= esc($title ?? '') ?></div>
        <div class="text-[10.5px] muted truncate"><?= esc(brand('site_short')) ?></div>
    </div>
    <span class="net-pill text-[10px] px-2 py-0.5 rounded-md border hairline">●</span>
    <button type="button" data-install hidden onclick="App.install()" class="btn-gold !min-h-0 !h-9 !px-2.5 !text-xs !gap-1 shrink-0" title="ติดตั้งเป็นแอปบนเครื่องนี้"><?= icon('download', 'w-4 h-4') ?>ติดตั้ง</button>
    <button @click="$dispatch('open-theme')" class="tp-open btn-icon !w-10 !h-10 !border-0" aria-label="ปรับแต่งหน้าตา สีและธีม"><?= icon('palette', 'w-5 h-5') ?></button>
    <button onclick="App.toggleTheme()" class="tp-alt btn-icon !w-10 !h-10 !border-0" aria-label="สลับโหมดสว่าง/มืด"><span class="dark:hidden"><?= icon('moon', 'w-[18px] h-[18px]') ?></span><span class="hidden dark:block"><?= icon('sun', 'w-[18px] h-[18px]') ?></span></button>
</header>

<!-- ===== Mobile drawer (เมนูทั้งหมด) ===== -->
<div x-cloak x-show="drawer" class="md:hidden fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-label="เมนู">
    <div class="absolute inset-0 bg-black/40" @click="drawer = false" x-show="drawer" x-transition.opacity></div>
    <div class="sidepanel absolute inset-y-0 <?= $isRight ? 'right-0 border-l' : 'left-0 border-r' ?> w-[min(20rem,86vw)] flex flex-col pt-safe pb-safe" style="background:var(--surface);border-color:var(--border)"
         x-show="drawer" x-transition:enter="transition duration-200" x-transition:enter-start="<?= $isRight ? 'translate-x-full' : '-translate-x-full' ?>" x-transition:leave="transition duration-150" x-transition:leave-end="<?= $isRight ? 'translate-x-full' : '-translate-x-full' ?>">
        <div class="flex items-center gap-3 px-4 h-14 border-b shrink-0" style="border-color:var(--border)">
            <img src="<?= brand_logo() ?>" alt="" class="w-8 h-8 object-contain">
            <div class="min-w-0 flex-1 leading-tight"><div class="text-[13.5px] font-semibold truncate"><?= esc(brand('site_short')) ?></div><div class="text-[11px] muted truncate"><?= esc(brand('site_name')) ?></div></div>
            <button @click="drawer = false" class="btn-icon !w-9 !h-9 !border-0" aria-label="ปิดเมนู"><?= icon('x', 'w-5 h-5') ?></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-2.5 pb-3">
            <?php foreach ($navGroups as $gi => $g): ?>
                <?php if ($showGroups): ?><div class="nav-group"><?= esc($g['label']) ?></div><?php else: ?><div class="<?= $gi ? 'my-2 mx-3 border-t' : 'h-2' ?>" style="border-color:var(--border)"></div><?php endif ?>
                <?php foreach ($g['items'] as $it): ?>
                    <a href="<?= esc($it['url']) ?>"<?= $ext($it) ?> class="nav-link !py-2.5 <?= $nav === $it['key'] ? 'active' : '' ?>"><?= icon($it['icon'], 'w-[18px] h-[18px] shrink-0') ?><span class="flex-1"><?= esc($it['label']) ?></span><?= $it['external'] ? $extMark : '' ?></a>
                <?php endforeach ?>
            <?php endforeach ?>
            <div class="nav-group">เครื่องมือ</div>
            <a href="<?= site_url('briefing') ?>" class="nav-link !py-2.5"><?= icon('presentation', 'w-[18px] h-[18px]') ?>โหมดนำเสนอผู้บริหาร</a>
            <button type="button" @click="drawer = false; $dispatch('open-theme')" class="nav-link !py-2.5 w-full"><?= icon('palette', 'w-[18px] h-[18px]') ?>ปรับแต่งหน้าตา (สี / ธีม)</button>
            <button type="button" onclick="App.toggleTheme()" class="nav-link !py-2.5 w-full"><span class="dark:hidden"><?= icon('moon', 'w-[18px] h-[18px]') ?></span><span class="hidden dark:block"><?= icon('sun', 'w-[18px] h-[18px]') ?></span>สลับโหมดสว่าง / มืด</button>
        </nav>
        <div class="p-3 border-t flex items-center gap-3 shrink-0" style="border-color:var(--border)">
            <span class="avatar !w-9 !h-9" style="--k:var(--brand)"><?= $initial ?></span>
            <a href="<?= site_url('profile') ?>" class="min-w-0 flex-1"><div class="text-sm font-medium truncate"><?= esc($user['full_name'] ?? '') ?></div><div class="text-[11px] muted truncate"><?= $roleTxt ?></div></a>
            <a href="<?= site_url('logout') ?>" class="btn-ghost !min-h-0 !py-1.5 !px-3 text-xs text-red-600"><?= icon('logout', 'w-4 h-4') ?>ออก</a>
        </div>
    </div>
</div>

<!-- ===== Main ===== -->
<div id="main" class="<?= ['left' => 'md:ml-[72px] lg:ml-64 [.rail_&]:lg:ml-[72px]', 'right' => 'md:mr-[72px] lg:mr-64 [.rail_&]:lg:mr-[72px]', 'top' => ''][$navPos] ?> transition-[margin] duration-200 pb-24 md:pb-10">
<?php if ($navPos === 'top'): ?>
    <!-- แถบเมนูด้านบน (ผู้ดูแลเลือกตำแหน่ง "ด้านบน") -->
    <header id="desk-topbar" class="topbar hidden md:flex sticky top-0 z-30 items-center gap-1 px-4 xl:px-8 h-16 border-b" style="background:var(--surface);border-color:var(--border)">
        <a href="<?= site_url('/') ?>" class="side-brand flex items-center gap-2.5 shrink-0 mr-1 xl:mr-3">
            <img src="<?= brand_logo() ?>" alt="" class="w-9 h-9 object-contain">
            <span class="hidden xl:block leading-tight max-w-[13rem]"><span class="block text-[13.5px] font-semibold truncate"><?= esc(brand('site_short')) ?></span><span class="block text-[11px] muted truncate"><?= esc(brand('site_name')) ?></span></span>
        </a>
        <nav class="flex items-center gap-0.5 min-w-0" aria-label="เมนูหลัก">
            <?php foreach ($navGroups as $g):
                $here = in_array($nav, array_column($g['items'], 'key'), true);
                if (count($g['items']) === 1): $it = $g['items'][0]; ?>
                    <a href="<?= esc($it['url']) ?>"<?= $ext($it) ?> class="topnav-btn <?= $here ? 'on' : '' ?>"><?= icon($it['icon'], 'w-4 h-4') ?><span class="hidden lg:inline"><?= esc($it['label']) ?></span></a>
                <?php else: ?>
                    <div class="relative" x-data="{ o: false }" @click.outside="o = false" @keydown.escape="o = false" @mouseleave="o = false">
                        <button type="button" title="<?= esc($g['label']) ?>" class="topnav-btn <?= $here ? 'on' : '' ?>" @click="o = !o" @mouseenter="if (matchMedia('(hover:hover)').matches) o = true" :aria-expanded="o" aria-haspopup="true">
                            <?= icon($g['items'][0]['icon'], 'w-4 h-4 lg:hidden') ?><span class="hidden lg:inline"><?= esc($g['label']) ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5 opacity-70 transition" :class="o && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div x-cloak x-show="o" x-transition.origin.top.left class="topnav-menu" role="menu">
                            <div class="px-3 pt-1 pb-1.5 text-[11px] font-medium lg:hidden" style="color:var(--text-3)"><?= esc($g['label']) ?></div>
                            <?php foreach ($g['items'] as $it): ?>
                                <a href="<?= esc($it['url']) ?>"<?= $ext($it) ?> role="menuitem" class="nav-link <?= $nav === $it['key'] ? 'active' : '' ?>"><?= icon($it['icon'], 'w-[18px] h-[18px] shrink-0') ?><span class="flex-1 truncate"><?= esc($it['label']) ?></span><?= $it['external'] ? $extMark : '' ?></a>
                            <?php endforeach ?>
                        </div>
                    </div>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
        <div class="flex-1"></div>
        <div class="hidden 2xl:flex items-center gap-2 text-xs muted px-2 h-10"><?= icon('clock', 'w-4 h-4') ?><span id="live-clock" class="num">--</span></div>
        <span class="net-pill hidden xl:inline-flex items-center gap-1.5 text-xs px-2.5 h-10 rounded-lg border hairline" style="background:var(--surface)">●</span>
        <button type="button" data-install hidden onclick="App.install()" class="btn-gold" title="ติดตั้งเป็นแอปบนเครื่องนี้"><?= icon('download', 'w-4 h-4') ?>ติดตั้งแอป</button>
        <button onclick="App.toggleTheme()" class="btn-icon" title="สลับโหมดสว่าง/มืด"><span class="dark:hidden"><?= icon('moon', 'w-[18px] h-[18px]') ?></span><span class="hidden dark:block"><?= icon('sun', 'w-[18px] h-[18px]') ?></span></button>
        <button @click="$dispatch('open-theme')" class="tp-open btn-icon" title="ปรับแต่งหน้าตา (สี / ธีม)" aria-label="ปรับแต่งหน้าตา"><?= icon('palette', 'w-[18px] h-[18px]') ?></button>
        <button onclick="App.toggleWarRoom()" class="btn-icon hidden lg:grid" title="โหมดเต็มจอ"><?= icon('expand', 'w-[18px] h-[18px]') ?></button>
        <div class="relative" x-data="{ o: false }" @click.outside="o = false" @keydown.escape="o = false">
            <button type="button" @click="o = !o" class="avatar !w-9 !h-9 !text-xs ml-1" style="--k:var(--brand)" :aria-expanded="o" aria-label="บัญชีของฉัน"><?= $initial ?></button>
            <div x-cloak x-show="o" x-transition.origin.top.right class="topnav-menu !left-auto right-0">
                <div class="px-3 py-2 border-b hairline mb-1"><div class="text-sm font-medium truncate"><?= esc($user['full_name'] ?? '') ?></div><div class="text-[11px] muted truncate"><?= $roleTxt ?></div></div>
                <a href="<?= site_url('briefing') ?>" class="nav-link"><?= icon('presentation', 'w-[18px] h-[18px]') ?>โหมดนำเสนอ</a>
                <a href="<?= site_url('profile') ?>" class="nav-link"><?= icon('id', 'w-[18px] h-[18px]') ?>บัญชีของฉัน</a>
                <button type="button" data-install hidden onclick="App.install()" class="nav-link w-full"><?= icon('download', 'w-[18px] h-[18px]') ?>ติดตั้งแอปบนเครื่องนี้</button>
                <a href="<?= site_url('logout') ?>" class="nav-link"><?= icon('logout', 'w-[18px] h-[18px]') ?>ออกจากระบบ</a>
            </div>
        </div>
    </header>
    <div class="hidden md:block px-4 sm:px-6 xl:px-8 pt-5 max-w-[1720px] mx-auto">
        <div class="text-[11px] muted flex items-center gap-1.5 truncate"><span>อ.สังขละบุรี จ.กาญจนบุรี</span><span aria-hidden="true">/</span><span class="truncate"><?= esc($title ?? '') ?></span></div>
        <h1 class="text-xl font-semibold truncate leading-tight mt-0.5"><?= esc($title ?? '') ?></h1>
    </div>
<?php else: ?>
    <!-- desktop/tablet top bar -->
    <div id="desk-topbar" class="topbar hidden md:flex sticky top-0 z-20 items-center gap-2.5 px-5 xl:px-8 h-16 border-b" style="background:var(--surface);border-color:var(--border)">
        <div class="min-w-0 flex-1">
            <div class="text-[11px] muted flex items-center gap-1.5 truncate">
                <span>อ.สังขละบุรี จ.กาญจนบุรี</span><span aria-hidden="true">/</span><span class="truncate"><?= esc($title ?? '') ?></span>
            </div>
            <h1 class="text-lg font-semibold truncate leading-tight"><?= esc($title ?? '') ?></h1>
        </div>
        <div class="hidden xl:flex items-center gap-2 text-xs muted px-2.5 h-10 rounded-lg">
            <?= icon('clock', 'w-4 h-4') ?><span id="live-clock" class="num">--</span>
        </div>
        <span class="net-pill hidden sm:inline-flex items-center gap-1.5 text-xs px-2.5 h-10 rounded-lg border hairline" style="background:var(--surface)">●</span>
        <button type="button" data-install hidden onclick="App.install()" class="btn-gold" title="ติดตั้งเป็นแอปบนเครื่องนี้"><?= icon('download', 'w-4 h-4') ?>ติดตั้งแอป</button>
        <button onclick="App.toggleTheme()" class="btn-icon" title="สลับโหมดสว่าง/มืด">
            <span class="dark:hidden"><?= icon('moon', 'w-[18px] h-[18px]') ?></span><span class="hidden dark:block"><?= icon('sun', 'w-[18px] h-[18px]') ?></span>
        </button>
        <button @click="$dispatch('open-theme')" class="tp-open btn-icon" title="ปรับแต่งหน้าตา (สี / ธีม)" aria-label="ปรับแต่งหน้าตา"><?= icon('palette', 'w-[18px] h-[18px]') ?></button>
        <button onclick="App.toggleWarRoom()" class="btn-icon" title="โหมดเต็มจอ"><?= icon('expand', 'w-[18px] h-[18px]') ?></button>
        <a href="<?= site_url('briefing') ?>" class="btn-gold hidden lg:inline-flex"><?= icon('presentation', 'w-4 h-4') ?>นำเสนอ</a>
    </div>
<?php endif ?>

    <main class="px-4 sm:px-6 xl:px-8 py-5 md:py-6 max-w-[1720px] mx-auto">
        <?php if (! \App\Libraries\Branding::siteOpen()): ?>
            <div class="mb-4 rounded-lg border px-4 py-2.5 text-sm flex flex-wrap items-center gap-x-3 gap-y-1" style="border-color:color-mix(in srgb,var(--crit) 40%,transparent);background:color-mix(in srgb,var(--crit) 6%,var(--surface))" role="status">
                <span class="w-2 h-2 rounded-full shrink-0" style="background:var(--crit)"></span>
                <span><b style="color:var(--crit)">เว็บไซต์ปิดอยู่</b> — ผู้ใช้อื่นเห็นหน้า “<?= esc(brand('site_closed_title')) ?>” มีเพียงผู้ดูแลระบบที่ใช้งานได้</span>
                <a href="<?= site_url('settings/access') ?>" class="underline ml-auto">เปิดระบบ</a>
            </div>
        <?php endif ?>
        <?php if ($dpPrev = \App\Libraries\DisplayPrefs::preview()): ?>
            <div class="mb-4 rounded-lg border px-4 py-2.5 text-sm flex flex-wrap items-center gap-x-3 gap-y-1" style="border-color:color-mix(in srgb,var(--accent) 45%,transparent);background:color-mix(in srgb,var(--accent) 8%,var(--surface))" role="status">
                <?= icon('eye', 'w-4 h-4 shrink-0') ?>
                <span><b>โหมดดูตัวอย่าง — ยังไม่บันทึก</b> · มุมมองของ <?= esc($dpPrev['role'] !== '' ? (\App\Libraries\NavMenu::ROLES[$dpPrev['role']] ?? $dpPrev['role']) : 'ทุกบทบาท (ชุดหลัก)') ?> · ซ่อน <?= count($dpPrev['keys']) ?> รายการ · ผู้ใช้คนอื่นยังเห็นแบบเดิม</span>
                <button type="button" onclick="window.close()" class="underline ml-auto">ปิดแท็บนี้ แล้วกลับไปกดบันทึก</button>
            </div>
        <?php endif ?>
        <?php if (can('super_admin') && isset(\App\Libraries\DisplayPrefs::PAGES[$nav ?? ''])): ?>
            <div id="admin-hidden-note" class="admin-hidden-note" hidden><?= icon('eye', 'w-4 h-4') ?><span>หน้านี้ซ่อนไว้ <b class="num"></b> รายการ (ตามชุดการแสดงผลของบทบาทคุณ)</span><a href="<?= site_url('settings/display') ?>#<?= esc($nav) ?>">ตั้งค่าการแสดงผล</a></div>
        <?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
</div>

<!-- ===== War-room ticker ===== -->
<div id="ticker" class="hidden fixed bottom-0 inset-x-0 z-40 h-11 items-center overflow-hidden text-sm border-t" style="background:var(--surface);border-color:var(--border)">
    <div class="shrink-0 h-full flex items-center gap-2 px-4 font-semibold bg-red-600 text-white"><?= icon('alert', 'w-4 h-4') ?>LIVE</div>
    <div class="flex whitespace-nowrap animate-marquee" id="ticker-track"><?= $this->renderSection('ticker') ?></div>
    <button onclick="App.toggleWarRoom()" class="shrink-0 h-full px-4 border-l hairline text-xs hover:bg-[var(--surface-2)]">ออกจากโหมดเต็มจอ</button>
</div>

<!-- ===== Mobile bottom navigation ===== -->
<nav id="bottom-nav" class="md:hidden fixed bottom-0 inset-x-0 z-40 border-t pb-safe" style="background:var(--surface);border-color:var(--border)" aria-label="เมนูลัด">
    <div class="flex px-1 pt-1">
        <?php foreach ($bottom as $it): ?>
            <a href="<?= esc($it['url']) ?>"<?= $ext($it) ?> class="bottom-link min-w-0 <?= $nav === $it['key'] ? 'active' : '' ?>">
                <span class="bl-icon"><?= icon($it['icon'], 'w-5 h-5') ?></span><span class="truncate max-w-full px-0.5"><?= esc($it['short']) ?></span>
            </a>
        <?php endforeach ?>
        <button type="button" @click="drawer = true" class="bottom-link"><span class="bl-icon"><?= icon('menu', 'w-5 h-5') ?></span>เมนู</button>
    </div>
</nav>

<?= view('partials/theme_panel') ?>

<!-- ===== Toasts ===== -->
<div id="toasts" class="fixed z-[60] top-4 right-4 left-4 sm:left-auto sm:w-96 space-y-2 pointer-events-none"></div>

<script src="<?= base_url('assets/js/app.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
<script defer src="<?= base_url('assets/vendor/alpine/alpine.min.js') ?>"></script>
<script>
    <?php if ($m = session()->getFlashdata('success')): ?>App.toast(<?= json_encode($m) ?>, 'success');<?php endif ?>
    <?php if ($m = session()->getFlashdata('error')): ?>App.toast(<?= json_encode($m) ?>, 'error');<?php endif ?>
    <?php if (session()->getFlashdata('welcome')): ?>App.toast(<?= json_encode('ยินดีต้อนรับ ' . ($user['full_name'] ?? '')) ?>, 'success');<?php endif ?>
</script>
</body>
</html>

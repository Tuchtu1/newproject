<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title><?= esc(brand('site_closed_title')) ?> · <?= esc(brand('site_name')) ?></title>
    <link rel="icon" href="<?= brand_logo() ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/fonts.css') ?>?v=<?= @filemtime(FCPATH . 'assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/app.css') ?>">
    <?= view('partials/theme_boot') ?>
</head>
<body class="min-h-screen grid place-items-center px-5 py-10">
<main class="w-full max-w-lg text-center">
    <img src="<?= brand_logo() ?>" class="w-16 h-16 mx-auto object-contain" alt="">
    <div class="mt-4 text-sm muted"><?= esc(brand('site_short')) ?></div>
    <h1 class="mt-1 text-2xl font-semibold"><?= esc(brand('site_closed_title')) ?></h1>
    <div class="mx-auto mt-4 h-0.5 w-12 rounded" style="background:#b08d3c"></div>
    <?php if (brand('site_closed_message') !== ''): ?><p class="mt-4 muted leading-relaxed"><?= nl2br(esc(brand('site_closed_message'))) ?></p><?php endif ?>
    <?php if (brand('site_closed_until') !== ''): ?><p class="mt-3 text-sm">คาดว่าจะเปิดให้ใช้งาน: <b><?= esc(brand('site_closed_until')) ?></b></p><?php endif ?>
    <div class="mt-8 flex flex-wrap justify-center gap-2 text-sm">
        <?php if (! empty($user)): ?>
            <a href="<?= site_url('logout') ?>" class="btn-ghost">ออกจากระบบ</a>
        <?php else: ?>
            <a href="<?= site_url('login') ?>" class="btn-ghost">สำหรับผู้ดูแลระบบ</a>
        <?php endif ?>
    </div>
    <p class="mt-10 text-[11px] muted"><?= esc(brand('site_name')) ?></p>
</main>
</body>
</html>

<?php
/**
 * กรอบพระบรมฉายาลักษณ์: กรอบสี่เหลี่ยมแบบทางการ (สัดส่วน 4:5)
 * เส้นทองบางด้านนอก · ช่องรองภาพสีงาช้าง · เส้นทองเส้นในรอบภาพ · ไม่มีลวดลายตกแต่ง
 * @var string $size    sm | md | lg
 * @var bool   $caption แสดงพระนามใต้ภาพ
 */
$photo   = \App\Libraries\Branding::royalPhotoUrl();
$size    = $size ?? 'md';
$caption = $caption ?? true;
$dims    = ['sm' => 'w-16', 'md' => 'w-40 sm:w-44', 'lg' => 'w-52 sm:w-60'][$size];
?>
<figure class="royal-portrait flex flex-col items-center text-center <?= $size === 'sm' ? '' : 'gap-4' ?>">
    <div class="royal-frame royal-<?= $size ?> <?= $dims ?>">
        <div class="royal-inner">
            <?php if ($photo): ?>
                <img src="<?= esc($photo) ?>" alt="<?= esc(brand('royal_caption')) ?>" class="w-full h-full object-cover object-top" loading="lazy">
            <?php elseif (can('super_admin')): ?>
                <a href="<?= site_url('settings') ?>#royal" class="royal-empty" title="อัปโหลดพระบรมฉายาลักษณ์ในหน้าตั้งค่า">
                    <?php if ($size !== 'sm'): ?><span>ยังไม่ได้อัปโหลดพระบรมฉายาลักษณ์<br><u>ไปที่หน้าตั้งค่า</u></span><?php endif ?>
                </a>
            <?php else: ?>
                <div class="royal-empty" aria-hidden="true"></div>
            <?php endif ?>
        </div>
    </div>
    <?php if ($caption && $size !== 'sm'): ?>
        <figcaption class="royal-caption">
            <div class="royal-sub"><?= esc(brand('royal_subcaption')) ?></div>
            <p class="royal-name"><?= esc(brand('royal_caption')) ?></p>
        </figcaption>
    <?php endif ?>
</figure>

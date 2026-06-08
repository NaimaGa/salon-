<?php
/** @var string $pageBanner */
$map = coffer_banner_map();
$info = $map[$pageBanner] ?? $map['clients'];
$img = coffer_banner_image($pageBanner);
?>
<section class="page-banner img-animate-in">
    <img src="<?= e($img) ?>" alt="" class="page-banner-bg img-hover-zoom" loading="lazy">
    <div class="page-banner-overlay"></div>
    <div class="page-banner-content">
        <h2 class="page-banner-title brand-font"><?= e($info['title']) ?></h2>
        <p class="page-banner-subtitle"><?= e($info['subtitle']) ?></p>
    </div>
</section>

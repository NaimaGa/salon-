<?php
$settings = get_settings($pdo);
$appName = e($settings['app_name'] ?? 'Coffer');
$salonName = e($settings['salon_name'] ?? 'Coffer Beauty Salon');
$themePrimary = e($settings['theme_primary'] ?? '#c9a87c');
$themeSecondary = e($settings['theme_secondary'] ?? '#f8e8ee');
$darkMode = !empty($settings['dark_mode']);
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $darkMode ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= $appName ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --coffer-primary: <?= $themePrimary ?>;
            --coffer-secondary: <?= $themeSecondary ?>;
        }
    </style>
</head>
<body class="app-body">
<div class="app-wrapper">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="app-main">
    <header class="app-topbar">
        <button class="btn btn-link sidebar-toggle d-lg-none" type="button" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <p class="page-subtitle text-muted mb-0"><?= $salonName ?></p>
        </div>
        <div class="topbar-user">
            <?php
            $topPhoto = $_SESSION['user_photo'] ?? null;
            $topPhotoUrl = $topPhoto ? coffer_staff_photo_url($topPhoto) : null;
            ?>
            <span class="user-badge">
                <?php if ($topPhotoUrl): ?>
                    <img src="<?= e($topPhotoUrl) ?>" alt="" class="user-avatar img-pulse">
                <?php else: ?>
                    <i class="bi bi-person-circle"></i>
                <?php endif; ?>
                <?= e($_SESSION['user_name'] ?? '') ?>
            </span>
        </div>
    </header>
    <div class="app-content container-fluid">
<?php
$flash = get_flash();
if ($flash) { ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
<?php } ?>
<?php if (!empty($pageBanner)) { require __DIR__ . '/banner.php'; } ?>

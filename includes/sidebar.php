<?php
$current = basename($_SERVER['PHP_SELF']);
$isAdmin = ($_SESSION['user_role'] ?? '') === 'Admin';
$settings = get_settings($pdo);
$logoUrl = coffer_logo_url($settings);
$appName = e($settings['app_name'] ?? 'Coffer');

$nav = [
    ['file' => 'dashboard.php', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
    ['file' => 'add_client.php', 'icon' => 'bi-person-plus', 'label' => 'Add Client'],
    ['file' => 'clients.php', 'icon' => 'bi-people', 'label' => 'Clients'],
    ['file' => 'appointments.php', 'icon' => 'bi-calendar-plus', 'label' => 'New Appointment'],
    ['file' => 'view_appointments.php', 'icon' => 'bi-calendar-week', 'label' => 'Appointments'],
    ['file' => 'services.php', 'icon' => 'bi-scissors', 'label' => 'Services'],
    ['file' => 'payments.php', 'icon' => 'bi-credit-card', 'label' => 'Payments'],
    ['file' => 'reports.php', 'icon' => 'bi-bar-chart', 'label' => 'Reports'],
];
if ($isAdmin) {
    $nav[] = ['file' => 'register.php', 'icon' => 'bi-person-badge', 'label' => 'Register Staff'];
    $nav[] = ['file' => 'settings.php', 'icon' => 'bi-gear', 'label' => 'Settings'];
}
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <?php if ($logoUrl): ?>
            <img src="<?= e($logoUrl) ?>" alt="Logo" class="sidebar-logo img-pulse">
        <?php else: ?>
            <div class="brand-icon"><i class="bi bi-flower1"></i></div>
        <?php endif; ?>
        <span><?= $appName ?></span>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($nav as $item): ?>
            <a href="<?= e($item['file']) ?>" class="nav-link <?= $current === $item['file'] ? 'active' : '' ?>">
                <i class="bi <?= e($item['icon']) ?>"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="logout.php" class="nav-link nav-logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </nav>
</aside>

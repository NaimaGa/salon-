<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function get_settings(PDO $pdo): array
{
    static $settings = null;
    if ($settings === null) {
        $stmt = $pdo->query('SELECT * FROM settings LIMIT 1');
        $settings = $stmt->fetch() ?: [];
    }
    return $settings;
}

function format_money(float $amount, string $currency = 'USD'): string
{
    if ($currency === 'SLSH') {
        return number_format($amount, 0) . ' SLSH';
    }
    return '$' . number_format($amount, 2);
}

function validate_phone(string $phone): bool
{
    $clean = preg_replace('/[\s\-]/', '', $phone);
    return (bool) preg_match('/^(\+?252|0)?[67]\d{7,8}$/', $clean);
}

function render_stat_card(string $imageKey, string $value, string $label, string $iconBg = '#f8e8ee', string $iconColor = '#c9a87c'): void
{
    $img = coffer_card_image($imageKey);
    ?>
    <div class="stat-card stat-card-visual img-animate-in">
        <div class="stat-card-photo">
            <img src="<?= e($img) ?>" alt="" class="stat-card-img img-hover-zoom" loading="lazy">
            <div class="stat-card-photo-overlay"></div>
        </div>
        <div class="stat-card-body">
            <div class="stat-value"><?= $value ?></div>
            <div class="stat-label"><?= e($label) ?></div>
        </div>
    </div>
    <?php
}

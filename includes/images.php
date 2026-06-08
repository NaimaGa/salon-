<?php
declare(strict_types=1);

function coffer_ensure_image_columns(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    try {
        $pdo->query('SELECT photo FROM users LIMIT 1');
    } catch (PDOException $e) {
        try {
            $pdo->exec('ALTER TABLE users ADD COLUMN photo VARCHAR(255) DEFAULT NULL');
        } catch (PDOException $ignored) {
        }
    }
    try {
        $pdo->query('SELECT image FROM services LIMIT 1');
    } catch (PDOException $e) {
        try {
            $pdo->exec('ALTER TABLE services ADD COLUMN image VARCHAR(255) DEFAULT NULL');
        } catch (PDOException $ignored) {
        }
    }
    $done = true;
}

function coffer_banner_map(): array
{
    return [
        'clients' => ['image' => 'banners/clients.jpg', 'title' => 'Client care', 'subtitle' => 'Build lasting relationships with every visit'],
        'add-client' => ['image' => 'banners/add-client.jpg', 'title' => 'Welcome new clients', 'subtitle' => 'Add details quickly and keep your salon organized'],
        'appointments' => ['image' => 'banners/appointments.jpg', 'title' => 'Book appointments', 'subtitle' => 'Schedule beautiful experiences for your clients'],
        'view-appointments' => ['image' => 'banners/view-appointments.jpg', 'title' => 'Salon schedule', 'subtitle' => 'View and manage your daily and weekly calendar'],
        'services' => ['image' => 'banners/services.jpg', 'title' => 'Our services', 'subtitle' => 'Hair, nails, makeup, and henna — curated for you'],
        'payments' => ['image' => 'banners/payments.jpg', 'title' => 'Payments', 'subtitle' => 'Record Zaad, Edahab, and cash with ease'],
        'register' => ['image' => 'banners/register.jpg', 'title' => 'Team members', 'subtitle' => 'Register staff and personalize your salon brand'],
        'settings' => ['image' => 'banners/settings.jpg', 'title' => 'Salon settings', 'subtitle' => 'Branding, colors, and business details'],
    ];
}

function coffer_is_valid_image_file(string $absolutePath): bool
{
    if (!is_file($absolutePath) || filesize($absolutePath) < 5000) {
        return false;
    }
    $info = @getimagesize($absolutePath);
    return $info !== false && !empty($info[0]);
}

function coffer_asset_image(string $relativePath, string $fallbackRelative): string
{
    $base = dirname(__DIR__) . '/assets/images/';
    $path = $base . $relativePath;
    if (coffer_is_valid_image_file($path)) {
        return 'assets/images/' . $relativePath;
    }
    if (coffer_is_valid_image_file($base . $fallbackRelative)) {
        return 'assets/images/' . $fallbackRelative;
    }
    return 'assets/images/banners/clients.jpg';
}

function coffer_card_image(string $key): string
{
    return coffer_asset_image('cards/' . $key . '.jpg', 'cards/clients.jpg');
}

function coffer_banner_image(string $key): string
{
    $map = coffer_banner_map();
    $file = $map[$key]['image'] ?? 'banners/clients.jpg';
    return coffer_asset_image($file, 'banners/clients.jpg');
}

function coffer_upload_image(array $file, string $folder, string $prefix): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) {
        return null;
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => 'jpg',
    };

    $dir = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return $filename;
}

function coffer_set_app_logo(PDO $pdo, string $filename, string $sourceFolder = 'staff'): bool
{
    $from = dirname(__DIR__) . '/uploads/' . $sourceFolder . '/' . $filename;
    $logoDir = dirname(__DIR__) . '/uploads/logos';
    if (!is_dir($logoDir)) {
        mkdir($logoDir, 0755, true);
    }

    $logoName = 'logo_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    $to = $logoDir . '/' . $logoName;

    if (!copy($from, $to)) {
        return false;
    }

    $row = $pdo->query('SELECT id FROM settings LIMIT 1')->fetch();
    $id = $row['id'] ?? 1;
    $pdo->prepare('UPDATE settings SET logo = ? WHERE id = ?')->execute([$logoName, $id]);
    return true;
}

function coffer_service_image_url(array $service): string
{
    if (!empty($service['image'])) {
        $path = dirname(__DIR__) . '/uploads/services/' . $service['image'];
        if (file_exists($path)) {
            return 'uploads/services/' . $service['image'];
        }
    }

    $category = strtolower($service['category'] ?? '');
    $defaults = [
        'hair' => 'defaults/hair.jpg',
        'nails' => 'defaults/nails.jpg',
        'makeup' => 'defaults/makeup.jpg',
        'henna' => 'defaults/henna.jpg',
    ];
    $file = $defaults[$category] ?? 'defaults/service.jpg';
    return coffer_asset_image($file, 'defaults/service.jpg');
}

function coffer_staff_photo_url(?string $photo): ?string
{
    if ($photo && file_exists(dirname(__DIR__) . '/uploads/staff/' . $photo)) {
        return 'uploads/staff/' . $photo;
    }
    return null;
}

function coffer_logo_url(array $settings): ?string
{
    $logo = $settings['logo'] ?? null;
    if ($logo && file_exists(dirname(__DIR__) . '/uploads/logos/' . $logo)) {
        return 'uploads/logos/' . $logo;
    }
    return null;
}

<?php
declare(strict_types=1);

function coffer_stock_image_sources(): array
{
    return [
        'banners/appointments.jpg' => 'https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/view-appointments.jpg' => 'https://images.pexels.com/photos/5069437/pexels-photo-5069437.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/payments.jpg' => 'https://images.pexels.com/photos/3785147/pexels-photo-3785147.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/register.jpg' => 'https://images.pexels.com/photos/7750094/pexels-photo-7750094.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/settings.jpg' => 'https://images.pexels.com/photos/3738341/pexels-photo-3738341.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/login.jpg' => 'https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?auto=compress&cs=tinysrgb&w=1400',
        'banners/clients.jpg' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1400&q=85',
        'banners/add-client.jpg' => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1400&q=85',
        'banners/services.jpg' => 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?auto=format&fit=crop&w=1400&q=85',
        'cards/appointments.jpg' => 'https://images.pexels.com/photos/3993449/pexels-photo-3993449.jpeg?auto=compress&cs=tinysrgb&w=800',
        'cards/monthly-revenue.jpg' => 'https://images.pexels.com/photos/3738341/pexels-photo-3738341.jpeg?auto=compress&cs=tinysrgb&w=800',
        'cards/report-appointments.jpg' => 'https://images.pexels.com/photos/5069437/pexels-photo-5069437.jpeg?auto=compress&cs=tinysrgb&w=800',
        'cards/clients.jpg' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=800&q=85',
        'cards/revenue.jpg' => 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=800&q=85',
        'cards/daily-revenue.jpg' => 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=800&q=85',
        'cards/services.jpg' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=800&q=85',
        'cards/report-clients.jpg' => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=800&q=85',
        'defaults/hair.jpg' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=600&q=85',
        'defaults/nails.jpg' => 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=600&q=85',
        'defaults/makeup.jpg' => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=600&q=85',
        'defaults/henna.jpg' => 'https://images.pexels.com/photos/7750094/pexels-photo-7750094.jpeg?auto=compress&cs=tinysrgb&w=600',
        'defaults/service.jpg' => 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?auto=format&fit=crop&w=600&q=85',
    ];
}

function coffer_is_valid_stock_file(string $path): bool
{
    return is_file($path) && filesize($path) > 5000 && @getimagesize($path) !== false;
}

/** @return array{ok: int, skipped: int, failed: int} */
function coffer_download_stock_images(?string $projectRoot = null): array
{
    $root = $projectRoot ?? dirname(__DIR__);
    $base = $root . '/assets/images';
    $fallback = $base . '/banners/clients.jpg';
    $stats = ['ok' => 0, 'skipped' => 0, 'failed' => 0];

    foreach (['banners', 'cards', 'defaults'] as $sub) {
        $dir = $base . '/' . $sub;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    $ctx = stream_context_create([
        'http' => ['header' => "User-Agent: Mozilla/5.0\r\n", 'timeout' => 45],
    ]);

    foreach (coffer_stock_image_sources() as $rel => $url) {
        $dest = $base . '/' . str_replace('/', DIRECTORY_SEPARATOR, $rel);

        if (coffer_is_valid_stock_file($dest)) {
            $stats['skipped']++;
            continue;
        }

        $data = @file_get_contents($url, false, $ctx);
        if ($data !== false && strlen($data) > 5000) {
            file_put_contents($dest, $data);
            $stats['ok']++;
        } elseif (coffer_is_valid_stock_file($fallback)) {
            copy($fallback, $dest);
            $stats['ok']++;
        } else {
            $stats['failed']++;
        }
    }

    return $stats;
}

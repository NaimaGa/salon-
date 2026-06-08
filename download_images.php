<?php
/**
 * Repair stock images. Also runs automatically during install.
 * http://localhost/coffer/download_images.php
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/stock_images.php';

$stats = coffer_download_stock_images();

header('Content-Type: text/plain; charset=utf-8');
echo "Coffer image download complete\n";
echo "Downloaded/updated: {$stats['ok']}\n";
echo "Already valid: {$stats['skipped']}\n";
echo "Failed: {$stats['failed']}\n";

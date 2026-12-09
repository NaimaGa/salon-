<?php
declare(strict_types=1);

require_once __DIR__ . '/install_check.php';

if (!install_is_setup_page()) {
    install_require_or_redirect();
}

$config = load_database_config();
if ($config === null) {
    if (!install_is_setup_page()) {
        install_redirect('install.php');
    }
    return;
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $config['host'],
    (int) ($config['port'] ?? 3306),
    $config['database']
);

try {
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    if (install_is_setup_page()) {
        return;
    }
    install_redirect('install.php?error=connection');
}

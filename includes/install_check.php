<?php
declare(strict_types=1);

function install_config_path(): string
{
    return dirname(__DIR__) . '/config/config.php';
}

function install_lock_path(): string
{
    return dirname(__DIR__) . '/config/installed.lock';
}

function install_is_setup_page(): bool
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === 'install.php';
}

function install_redirect(string $path = 'install.php'): void
{
    if (!headers_sent()) {
        header('Location: ' . $path);
    }
    exit;
}

function is_app_installed(): bool
{
    $config = load_database_config();
    if (!is_array($config) || empty($config['host']) || empty($config['database'])) {
        return false;
    }

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            (int) ($config['port'] ?? 3306),
            $config['database']
        );
        $pdo = new PDO($dsn, $config['username'] ?? '', $config['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->query('SELECT 1 FROM users LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function install_require_or_redirect(): void
{
    if (install_is_setup_page()) {
        return;
    }
    if (!is_app_installed()) {
        install_redirect('install.php');
    }
}

function load_database_config(): ?array
{
    // Railway MySQL (or any env-based deployment) takes precedence over the config file.
    $envHost = getenv('MYSQLHOST');
    if ($envHost !== false && $envHost !== '') {
        return [
            'host' => $envHost,
            'port' => (int) (getenv('MYSQLPORT') ?: 3306),
            'database' => getenv('MYSQLDATABASE') ?: 'railway',
            'username' => getenv('MYSQLUSER') ?: 'root',
            'password' => getenv('MYSQLPASSWORD') ?: '',
        ];
    }

    $path = install_config_path();
    if (!file_exists($path)) {
        return null;
    }
    $config = require $path;
    return is_array($config) ? $config : null;
}

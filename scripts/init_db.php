<?php
// Runs at container start: creates tables on an empty database and sets the admin
// account from ADMIN_USERNAME / ADMIN_PASSWORD. Does nothing once tables exist.
declare(strict_types=1);

require_once __DIR__ . '/../includes/install_check.php';
require_once __DIR__ . '/../includes/installer.php';

$config = load_database_config();
if ($config === null) {
    fwrite(STDERR, "init_db: no database configuration, skipping\n");
    exit(0);
}

$pdo = null;
for ($i = 0; $i < 30 && $pdo === null; $i++) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], (int) ($config['port'] ?? 3306), $config['database']),
            $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } catch (Throwable $e) {
        fwrite(STDERR, "init_db: waiting for database...\n");
        sleep(2);
    }
}
if ($pdo === null) {
    fwrite(STDERR, "init_db: database unreachable\n");
    exit(1);
}

$exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetch() !== false;
if ($exists) {
    echo "init_db: tables already present, nothing to do\n";
    exit(0);
}

$adminPass = getenv('ADMIN_PASSWORD') ?: '';
if (strlen($adminPass) < 6) {
    fwrite(STDERR, "init_db: ADMIN_PASSWORD (min 6 chars) is required to initialise an empty database\n");
    exit(1);
}

install_create_directories();
install_run_schema($pdo, $config['database']);
install_set_admin($pdo, getenv('ADMIN_NAME') ?: 'System Administrator', getenv('ADMIN_USERNAME') ?: 'admin', $adminPass);
echo "init_db: schema created and admin account set\n";

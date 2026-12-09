<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/install_check.php';
require_once __DIR__ . '/includes/installer.php';

$alreadyInstalled = is_app_installed();
$errors = [];
$success = false;
$requirements = install_check_requirements();
$allRequirementsOk = !in_array(false, array_column($requirements, 'ok'), true);

// Once installed, the installer is closed for every request (GET and POST).
if ($alreadyInstalled) {
    header('Location: login.php');
    exit;
}

$imageStats = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = install_run($_POST);
    if ($result['success']) {
        $success = true;
        $imageStats = $result['image_stats'] ?? null;
    } else {
        $errors = $result['errors'];
    }
}

$defaults = [
    'db_host' => $_POST['db_host'] ?? 'localhost',
    'db_name' => $_POST['db_name'] ?? 'coffer_salon',
    'db_username' => $_POST['db_username'] ?? 'root',
    'admin_name' => $_POST['admin_name'] ?? 'System Administrator',
    'admin_username' => $_POST['admin_username'] ?? 'admin',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Coffer Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .install-card { max-width: 640px; width: 100%; }
        .req-ok { color: #0f5132; }
        .req-fail { color: #842029; }
    </style>
</head>
<body class="login-page">
    <div class="login-card install-card">
        <div class="login-brand">
            <div class="brand-icon"><i class="bi bi-gear-wide-connected"></i></div>
            <h1>Coffer Installer</h1>
            <p>Set up the database on this computer</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>Installation complete!</strong>
                <ul class="mb-0 mt-2 small">
                    <li>Database <code>coffer_salon</code> and all tables created</li>
                    <li>Includes <strong>users.photo</strong> and <strong>services.image</strong> for staff &amp; service photos</li>
                    <li>Upload folders ready (<code>uploads/staff</code>, <code>uploads/services</code>, <code>uploads/logos</code>)</li>
                    <?php if ($imageStats): ?>
                        <li>Stock images: <?= (int) $imageStats['ok'] ?> downloaded,
                            <?= (int) $imageStats['skipped'] ?> already present
                            <?php if ((int) $imageStats['failed'] > 0): ?>
                                , <?= (int) $imageStats['failed'] ?> failed (run <code>download_images.php</code> later)
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            <a href="login.php" class="btn btn-coffer w-100">Go to Login</a>
        <?php else: ?>

            <h6 class="mb-2">Server requirements</h6>
            <ul class="list-unstyled small mb-4">
                <?php foreach ($requirements as $req): ?>
                    <li class="<?= $req['ok'] ? 'req-ok' : 'req-fail' ?>">
                        <i class="bi <?= $req['ok'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i>
                        <?= htmlspecialchars($req['label']) ?> — <?= htmlspecialchars($req['detail']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'connection'): ?>
                <div class="alert alert-warning">Database connection failed. Re-run the installer with correct credentials.</div>
            <?php endif; ?>

            <form method="post" action="">
                <h6 class="text-muted mb-3">MySQL connection</h6>
                <div class="mb-3">
                    <label class="form-label">Host</label>
                    <input type="text" name="db_host" class="form-control" required value="<?= htmlspecialchars($defaults['db_host']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Database name</label>
                    <input type="text" name="db_name" class="form-control" required pattern="[a-zA-Z0-9_]+"
                           title="Letters, numbers, underscores only" value="<?= htmlspecialchars($defaults['db_name']) ?>">
                    <div class="form-text">Created automatically if it does not exist.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">MySQL username</label>
                    <input type="text" name="db_username" class="form-control" required value="<?= htmlspecialchars($defaults['db_username']) ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label">MySQL password</label>
                    <input type="password" name="db_password" class="form-control" autocomplete="new-password">
                    <div class="form-text">Leave empty if your MySQL user has no password (common on XAMPP).</div>
                </div>

                <h6 class="text-muted mb-3">Admin account</h6>
                <div class="mb-3">
                    <label class="form-label">Full name</label>
                    <input type="text" name="admin_name" class="form-control" required value="<?= htmlspecialchars($defaults['admin_name']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="admin_username" class="form-control" required value="<?= htmlspecialchars($defaults['admin_username']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="admin_password" class="form-control" required minlength="6">
                </div>
                <div class="mb-4">
                    <label class="form-label">Confirm password</label>
                    <input type="password" name="admin_password_confirm" class="form-control" required minlength="6">
                </div>

                <button type="submit" class="btn btn-coffer w-100" <?= $allRequirementsOk ? '' : 'disabled' ?>>
                    Install database, folders &amp; images
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

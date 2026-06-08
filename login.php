<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                login_user($user);
                redirect('dashboard.php');
            }
            $error = 'Invalid username or password.';
        }
    }
}

$settings = get_settings($pdo);
$appName = e($settings['app_name'] ?? 'Coffer');
$logoUrl = coffer_logo_url($settings);
$loginHero = coffer_asset_image('banners/login.jpg', 'banners/clients.jpg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?= $appName ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page-split">
    <div class="login-hero img-animate-in">
        <img src="<?= e($loginHero) ?>" alt="Salon beauty" class="img-hover-zoom">
        <div class="login-hero-caption">
            <h2><?= $appName ?></h2>
            <p class="mb-0">Elegant salon management for Somaliland</p>
        </div>
    </div>
    <div class="login-panel">
        <div class="login-card">
            <div class="login-brand">
                <?php if ($logoUrl): ?>
                    <img src="<?= e($logoUrl) ?>" alt="Logo" class="staff-photo-preview img-pulse mb-3">
                <?php else: ?>
                    <div class="brand-icon"><i class="bi bi-flower1"></i></div>
                <?php endif; ?>
                <h1><?= $appName ?></h1>
                <p>Salon Management System</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required autofocus
                           value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-coffer w-100">Sign In</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>

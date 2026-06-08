<?php
require_once __DIR__ . '/includes/install_check.php';

if (!is_app_installed()) {
    install_redirect('install.php');
}

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}
redirect('login.php');

<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pageTitle = 'Settings';
$pageBanner = 'settings';
$showLayout = true;

$settings = get_settings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $logo = $settings['logo'] ?? null;

    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime = mime_content_type($_FILES['logo']['tmp_name']);
        if (in_array($mime, $allowed, true)) {
            $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $logo = 'logo_' . time() . '.' . preg_replace('/[^a-z0-9]/i', '', $ext);
            $dest = __DIR__ . '/uploads/logos/' . $logo;
            if (!is_dir(__DIR__ . '/uploads/logos')) {
                mkdir(__DIR__ . '/uploads/logos', 0755, true);
            }
            move_uploaded_file($_FILES['logo']['tmp_name'], $dest);
        }
    }

    $stmt = $pdo->prepare('UPDATE settings SET
        app_name = ?, salon_name = ?, logo = ?, phone = ?, address = ?, email = ?,
        currency = ?, timezone = ?, theme_primary = ?, theme_secondary = ?, dark_mode = ?
        WHERE id = ?');
    $stmt->execute([
        trim($_POST['app_name'] ?? 'Coffer'),
        trim($_POST['salon_name'] ?? ''),
        $logo,
        trim($_POST['phone'] ?? '') ?: null,
        trim($_POST['address'] ?? '') ?: null,
        trim($_POST['email'] ?? '') ?: null,
        $_POST['currency'] ?? 'USD',
        $_POST['timezone'] ?? 'Africa/Mogadishu',
        trim($_POST['theme_primary'] ?? '#c9a87c'),
        trim($_POST['theme_secondary'] ?? '#f8e8ee'),
        isset($_POST['dark_mode']) ? 1 : 0,
        $settings['id'],
    ]);

    flash('success', 'Settings saved successfully.');
    redirect('settings.php');
}

$settings = get_settings($pdo);

require __DIR__ . '/includes/header.php';
?>

<form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-elegant mb-4">
                <div class="card-header">Branding</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">App Name</label>
                        <input type="text" name="app_name" class="form-control" value="<?= e($settings['app_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Salon Name</label>
                        <input type="text" name="salon_name" class="form-control" value="<?= e($settings['salon_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Logo</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                        <?php if (!empty($settings['logo'])): ?>
                            <p class="small text-muted mt-1">Current: <?= e($settings['logo']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="card-elegant">
                <div class="card-header">Business Details</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" value="<?= e($settings['phone'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($settings['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?= e($settings['address'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-elegant mb-4">
                <div class="card-header">Appearance</div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Primary Color</label>
                            <input type="color" name="theme_primary" class="form-control form-control-color w-100"
                                   value="<?= e($settings['theme_primary'] ?? '#c9a87c') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Secondary Color</label>
                            <input type="color" name="theme_secondary" class="form-control form-control-color w-100"
                                   value="<?= e($settings['theme_secondary'] ?? '#f8e8ee') ?>">
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="dark_mode" class="form-check-input" id="darkMode"
                               <?= !empty($settings['dark_mode']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="darkMode">Dark mode</label>
                    </div>
                </div>
            </div>
            <div class="card-elegant">
                <div class="card-header">System</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Default Currency</label>
                        <select name="currency" class="form-select">
                            <option value="USD" <?= ($settings['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD</option>
                            <option value="SLSH" <?= ($settings['currency'] ?? '') === 'SLSH' ? 'selected' : '' ?>>Somaliland Shilling</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Timezone</label>
                        <select name="timezone" class="form-select">
                            <?php
                            $zones = ['Africa/Mogadishu', 'Africa/Nairobi', 'UTC'];
                            foreach ($zones as $z):
                            ?>
                                <option value="<?= $z ?>" <?= ($settings['timezone'] ?? '') === $z ? 'selected' : '' ?>><?= $z ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-coffer">Save Settings</button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>

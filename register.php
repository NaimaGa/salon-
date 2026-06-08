<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pageTitle = 'Register Staff';
$pageBanner = 'register';
$showLayout = true;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid request.');
        redirect('register.php');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $useAsLogo = isset($_POST['use_as_logo']);

    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($username === '') $errors[] = 'Username is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!in_array($role, ['Admin', 'Receptionist'], true)) $errors[] = 'Invalid role.';
    if ($phone !== '' && !validate_phone($phone)) $errors[] = 'Invalid phone number format.';

    $photoFile = coffer_upload_image($_FILES['photo'] ?? [], 'staff', 'staff');
    if (empty($_FILES['photo']['name'])) {
        $errors[] = 'Staff photo is required.';
    } elseif ($photoFile === null) {
        $errors[] = 'Please upload a valid image (JPG, PNG, GIF, or WebP).';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            $errors[] = 'Username already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, username, password, role, phone, photo) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $fullName,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $phone ?: null,
                $photoFile,
            ]);

            if ($useAsLogo) {
                coffer_set_app_logo($pdo, $photoFile, 'staff');
            }

            flash('success', 'Staff registered.' . ($useAsLogo ? ' Photo set as salon logo.' : ''));
            redirect('register.php');
        }
    }
}

$staffList = $pdo->query('SELECT id, full_name, username, role, phone, photo, created_at FROM users ORDER BY created_at DESC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-elegant">
            <div class="card-header">New Staff Member</div>
            <div class="card-body">
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3 text-center">
                        <label class="form-label d-block">Staff photo</label>
                        <input type="file" name="photo" class="form-control" accept="image/*" required>
                        <div class="form-text">Used in staff list and optionally as the salon logo.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required value="<?= e($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="Receptionist">Receptionist</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="+25263..." value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="use_as_logo" class="form-check-input" id="useAsLogo" checked>
                        <label class="form-check-label" for="useAsLogo">Use this photo as application logo</label>
                    </div>
                    <button type="submit" class="btn btn-coffer">Register Staff</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-elegant">
            <div class="card-header">Staff List</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-elegant mb-0">
                        <thead><tr><th></th><th>Name</th><th>Username</th><th>Role</th><th>Phone</th></tr></thead>
                        <tbody>
                        <?php foreach ($staffList as $s):
                            $photoUrl = coffer_staff_photo_url($s['photo'] ?? null);
                        ?>
                            <tr>
                                <td>
                                    <?php if ($photoUrl): ?>
                                        <img src="<?= e($photoUrl) ?>" alt="" class="staff-list-photo img-hover-zoom">
                                    <?php else: ?>
                                        <span class="staff-list-photo d-inline-flex align-items-center justify-content-center bg-light"><i class="bi bi-person"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($s['full_name']) ?></td>
                                <td><?= e($s['username']) ?></td>
                                <td><span class="badge bg-light text-dark"><?= e($s['role']) ?></span></td>
                                <td><?= e($s['phone'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Services';
$pageBanner = 'services';
$showLayout = true;

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        try {
            $row = $pdo->prepare('SELECT image FROM services WHERE id = ?');
            $row->execute([$id]);
            $img = $row->fetchColumn();
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            if ($img) {
                $path = __DIR__ . '/uploads/services/' . $img;
                if (is_file($path)) {
                    unlink($path);
                }
            }
            flash('success', 'Service deleted.');
        } catch (PDOException $e) {
            flash('danger', 'Cannot delete service with existing appointments.');
        }
        redirect('services.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $name = trim($_POST['service_name'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $duration = (int) ($_POST['duration'] ?? 30);

    $imageFile = coffer_upload_image($_FILES['service_image'] ?? [], 'services', 'svc');
    $errors = [];

    if (!$category || !$name || $price < 0 || $duration <= 0) {
        $errors[] = 'Please fill all service fields correctly.';
    }

    if ($id === 0) {
        if (empty($_FILES['service_image']['name'])) {
            $errors[] = 'Service image is required when adding a new service.';
        } elseif ($imageFile === null) {
            $errors[] = 'Invalid service image. Use JPG, PNG, GIF, or WebP.';
        }
    } elseif ($imageFile === null && !empty($_FILES['service_image']['name'])) {
        $errors[] = 'Invalid service image. Use JPG, PNG, GIF, or WebP.';
    }

    if (empty($errors)) {
        if ($id > 0) {
            if ($imageFile) {
                $pdo->prepare('UPDATE services SET category=?, service_name=?, price=?, duration=?, image=? WHERE id=?')
                    ->execute([$category, $name, $price, $duration, $imageFile, $id]);
            } else {
                $pdo->prepare('UPDATE services SET category=?, service_name=?, price=?, duration=? WHERE id=?')
                    ->execute([$category, $name, $price, $duration, $id]);
            }
            flash('success', 'Service updated.');
        } else {
            $pdo->prepare('INSERT INTO services (category, service_name, price, duration, image) VALUES (?, ?, ?, ?, ?)')
                ->execute([$category, $name, $price, $duration, $imageFile]);
            flash('success', 'Service added.');
        }
        redirect('services.php');
    } else {
        foreach ($errors as $err) {
            flash('danger', $err);
        }
        redirect('services.php' . ($id ? '?edit=' . $id : ''));
    }
}

$services = $pdo->query('SELECT * FROM services ORDER BY category, service_name')->fetchAll();
$grouped = [];
foreach ($services as $s) {
    $grouped[$s['category']][] = $s;
}

$editService = null;
if (isset($_GET['edit'])) {
    $es = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $es->execute([(int) $_GET['edit']]);
    $editService = $es->fetch();
}

$defaultCategories = ['Hair', 'Nails', 'Makeup', 'Henna'];

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-elegant">
            <div class="card-header"><?= $editService ? 'Edit Service' : 'Add Service' ?></div>
            <div class="card-body">
                <?php if ($editService): ?>
                    <div class="mb-3 text-center">
                        <img src="<?= e(coffer_service_image_url($editService)) ?>" alt="" class="staff-photo-preview img-hover-zoom">
                    </div>
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <?php if ($editService): ?>
                        <input type="hidden" name="id" value="<?= (int) $editService['id'] ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Service image<?= $editService ? ' (optional)' : '' ?></label>
                        <input type="file" name="service_image" class="form-control" accept="image/*" <?= $editService ? '' : 'required' ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <input type="text" name="category" class="form-control" list="catList" required
                               value="<?= e($editService['category'] ?? '') ?>">
                        <datalist id="catList">
                            <?php foreach ($defaultCategories as $c): ?>
                                <option value="<?= e($c) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Service Name</label>
                        <input type="text" name="service_name" class="form-control" required
                               value="<?= e($editService['service_name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price (USD)</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" required
                               value="<?= e($editService['price'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration (minutes)</label>
                        <input type="number" name="duration" class="form-control" min="5" required
                               value="<?= e($editService['duration'] ?? '30') ?>">
                    </div>
                    <button type="submit" class="btn btn-coffer"><?= $editService ? 'Update' : 'Add' ?> Service</button>
                    <?php if ($editService): ?>
                        <a href="services.php" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <?php foreach ($grouped as $category => $items): ?>
            <h3 class="category-title"><?= e($category) ?></h3>
            <div class="service-card-grid mb-4">
                <?php foreach ($items as $s):
                    $imgUrl = coffer_service_image_url($s);
                ?>
                <article class="service-card img-animate-in">
                    <div class="service-card-image-wrap">
                        <img src="<?= e($imgUrl) ?>" alt="<?= e($s['service_name']) ?>" class="service-card-image">
                    </div>
                    <div class="service-card-body">
                        <h4 class="service-card-title"><?= e($s['service_name']) ?></h4>
                        <p class="service-card-meta mb-2">$<?= number_format((float) $s['price'], 2) ?> · <?= (int) $s['duration'] ?> min</p>
                        <div class="d-flex gap-1">
                            <a href="services.php?edit=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="services.php?delete=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Delete this service?')">Delete</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <?php if (empty($grouped)): ?>
            <p class="text-muted">No services yet. Add your first service with a photo.</p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

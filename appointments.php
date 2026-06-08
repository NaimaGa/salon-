<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'New Appointment';
$pageBanner = 'appointments';
$showLayout = true;
$errors = [];

$clients = $pdo->query('SELECT id, full_name, phone FROM clients ORDER BY full_name')->fetchAll();
$services = $pdo->query('SELECT * FROM services ORDER BY category, service_name')->fetchAll();
$staff = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('Admin', 'Receptionist') ORDER BY full_name")->fetchAll();
$categories = array_unique(array_column($services, 'category'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid request.');
        redirect('appointments.php');
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $staffId = (int) ($_POST['staff_id'] ?? 0);
    $date = $_POST['appointment_date'] ?? '';
    $time = $_POST['appointment_time'] ?? '';
    $status = $_POST['status'] ?? 'Pending';
    $notes = trim($_POST['notes'] ?? '');

    if ($clientId <= 0) $errors[] = 'Please select a client.';
    if ($serviceId <= 0) $errors[] = 'Please select a service.';
    if ($staffId <= 0) $errors[] = 'Please select staff.';
    if ($date === '') $errors[] = 'Appointment date is required.';
    if ($time === '') $errors[] = 'Appointment time is required.';
    if (!in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO appointments (client_id, service_id, staff_id, appointment_date, appointment_time, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$clientId, $serviceId, $staffId, $date, $time, $status, $notes ?: null]);
        flash('success', 'Appointment created successfully.');
        redirect('view_appointments.php');
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-elegant">
            <div class="card-header">Book Appointment</div>
            <div class="card-body">
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post" id="appointmentForm">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Client</label>
                            <select name="client_id" class="form-select" required>
                                <option value="">Select client...</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['phone']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service Category</label>
                            <select id="categoryFilter" class="form-select">
                                <option value="">All categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service</label>
                            <select name="service_id" id="serviceSelect" class="form-select" required>
                                <option value="">Select service...</option>
                                <?php foreach ($services as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" data-category="<?= e($s['category']) ?>"
                                            data-price="<?= e($s['price']) ?>" data-duration="<?= (int) $s['duration'] ?>">
                                        <?= e($s['service_name']) ?> — $<?= number_format((float) $s['price'], 2) ?> (<?= (int) $s['duration'] ?> min)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Staff</label>
                            <select name="staff_id" class="form-select" required>
                                <option value="">Select staff...</option>
                                <?php foreach ($staff as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>"><?= e($s['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" name="appointment_date" class="form-control" required value="<?= e($_POST['appointment_date'] ?? date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Time</label>
                            <input type="time" name="appointment_time" class="form-control" required value="<?= e($_POST['appointment_time'] ?? '10:00') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                                    <option value="<?= $st ?>"><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"><?= e($_POST['notes'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-coffer">Create Appointment</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = '<script>
document.getElementById("categoryFilter")?.addEventListener("change", function() {
    const cat = this.value;
    document.querySelectorAll("#serviceSelect option").forEach(opt => {
        if (!opt.value) return;
        opt.hidden = cat && opt.dataset.category !== cat;
    });
});
</script>';
require __DIR__ . '/includes/footer.php';

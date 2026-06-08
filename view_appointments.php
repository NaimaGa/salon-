<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Appointments';
$pageBanner = 'view-appointments';
$showLayout = true;

$view = $_GET['view'] ?? 'daily';
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$clientId = (int) ($_GET['client_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    if (verify_csrf()) {
        $id = (int) $_POST['update_id'];
        $pdo->prepare('UPDATE appointments SET status=?, appointment_date=?, appointment_time=?, notes=? WHERE id=?')
            ->execute([
                $_POST['status'] ?? 'Pending',
                $_POST['appointment_date'] ?? date('Y-m-d'),
                $_POST['appointment_time'] ?? '10:00',
                trim($_POST['notes'] ?? '') ?: null,
                $id,
            ]);
        flash('success', 'Appointment updated.');
    }
    redirect('view_appointments.php?' . http_build_query($_GET));
}

$where = ['1=1'];
$params = [];

if ($view === 'daily') {
    $where[] = 'a.appointment_date = ?';
    $params[] = $filterDate;
} else {
    $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($filterDate)));
    $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($filterDate)));
    $where[] = 'a.appointment_date BETWEEN ? AND ?';
    $params[] = $weekStart;
    $params[] = $weekEnd;
}

if ($filterStatus !== '') {
    $where[] = 'a.status = ?';
    $params[] = $filterStatus;
}

if ($search !== '') {
    $where[] = 'c.full_name LIKE ?';
    $params[] = "%{$search}%";
}

if ($clientId > 0) {
    $where[] = 'a.client_id = ?';
    $params[] = $clientId;
}

$sql = "
    SELECT a.*, c.full_name AS client_name, c.phone AS client_phone,
           s.service_name, s.category, s.price, u.full_name AS staff_name
    FROM appointments a
    JOIN clients c ON c.id = a.client_id
    JOIN services s ON s.id = a.service_id
    JOIN users u ON u.id = a.staff_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.appointment_date, a.appointment_time
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);

require __DIR__ . '/includes/header.php';
?>

<div class="card-elegant mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small">View</label>
                <select name="view" class="form-select form-select-sm">
                    <option value="daily" <?= $view === 'daily' ? 'selected' : '' ?>>Daily</option>
                    <option value="weekly" <?= $view === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Date</label>
                <input type="date" name="date" class="form-control form-control-sm" value="<?= e($filterDate) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Search client</label>
                <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Client name...">
            </div>
            <div class="col-md-3">
                <button class="btn btn-sm btn-coffer">Filter</button>
                <a href="appointments.php" class="btn btn-sm btn-outline-secondary">+ New</a>
            </div>
        </form>
    </div>
</div>

<div class="card-elegant">
    <div class="card-header">
        <?= $view === 'daily' ? 'Schedule for ' . date('F j, Y', strtotime($filterDate)) : 'Weekly Schedule' ?>
        (<?= count($appointments) ?>)
    </div>
    <div class="card-body p-0">
        <?php if (empty($appointments)): ?>
            <p class="text-muted p-4 mb-0">No appointments found.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-elegant mb-0">
                <thead>
                    <tr><th>Date & Time</th><th>Client</th><th>Service</th><th>Staff</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($appointments as $apt): ?>
                    <tr>
                        <td>
                            <strong><?= e(date('M j', strtotime($apt['appointment_date']))) ?></strong><br>
                            <span class="text-muted"><?= e(substr($apt['appointment_time'], 0, 5)) ?></span>
                        </td>
                        <td><?= e($apt['client_name']) ?><br><small class="text-muted"><?= e($apt['client_phone']) ?></small></td>
                        <td><?= e($apt['service_name']) ?><br><small class="text-muted"><?= e($apt['category']) ?></small></td>
                        <td><?= e($apt['staff_name']) ?></td>
                        <td><span class="badge-status badge-<?= strtolower($apt['status']) ?>"><?= e($apt['status']) ?></span></td>
                        <td>
                            <a href="?<?= http_build_query(array_merge($_GET, ['edit' => $apt['id']])) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="payments.php?appointment_id=<?= (int) $apt['id'] ?>&client_id=<?= (int) $apt['client_id'] ?>" class="btn btn-sm btn-outline-secondary">Pay</a>
                        </td>
                    </tr>
                    <?php if ($editId === (int) $apt['id']): ?>
                    <tr>
                        <td colspan="6" class="bg-light">
                            <form method="post" class="row g-2 align-items-end p-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="update_id" value="<?= (int) $apt['id'] ?>">
                                <div class="col-md-2">
                                    <input type="date" name="appointment_date" class="form-control form-control-sm" value="<?= e($apt['appointment_date']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="time" name="appointment_time" class="form-control form-control-sm" value="<?= e(substr($apt['appointment_time'], 0, 5)) ?>">
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select form-select-sm">
                                        <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $apt['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes" value="<?= e($apt['notes'] ?? '') ?>">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-coffer">Save</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

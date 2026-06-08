<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Payments';
$pageBanner = 'payments';
$showLayout = true;
$errors = [];

$clients = $pdo->query('SELECT id, full_name FROM clients ORDER BY full_name')->fetchAll();

$preClient = (int) ($_GET['client_id'] ?? 0);
$preAppointment = (int) ($_GET['appointment_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Invalid request.');
        redirect('payments.php');
    }

    $clientId = (int) ($_POST['client_id'] ?? 0);
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0) ?: null;
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = $_POST['payment_method'] ?? '';
    $currency = $_POST['currency'] ?? 'USD';
    $notes = trim($_POST['notes'] ?? '');

    if ($clientId <= 0) $errors[] = 'Select a client.';
    if ($amount <= 0) $errors[] = 'Enter a valid amount.';
    if (!in_array($method, ['Zaad', 'Edahab', 'Cash'], true)) $errors[] = 'Invalid payment method.';
    if (!in_array($currency, ['USD', 'SLSH'], true)) $errors[] = 'Invalid currency.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO payments (client_id, appointment_id, amount, payment_method, currency, notes) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$clientId, $appointmentId, $amount, $method, $currency, $notes ?: null]);
        $paymentId = (int) $pdo->lastInsertId();
        flash('success', 'Payment recorded.');
        redirect('receipt.php?id=' . $paymentId);
    }
}

$appointmentsForClient = [];
if ($preClient > 0) {
    $aptStmt = $pdo->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, s.service_name
        FROM appointments a
        JOIN services s ON s.id = a.service_id
        WHERE a.client_id = ? AND a.status != 'Cancelled'
        ORDER BY a.appointment_date DESC LIMIT 20
    ");
    $aptStmt->execute([$preClient]);
    $appointmentsForClient = $aptStmt->fetchAll();
}

$history = $pdo->query("
    SELECT p.*, c.full_name AS client_name, s.service_name
    FROM payments p
    JOIN clients c ON c.id = p.client_id
    LEFT JOIN appointments a ON a.id = p.appointment_id
    LEFT JOIN services s ON s.id = a.service_id
    ORDER BY p.created_at DESC LIMIT 20
")->fetchAll();

$settings = get_settings($pdo);

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-elegant">
            <div class="card-header">Record Payment</div>
            <div class="card-body">
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post" id="paymentForm">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Client</label>
                        <select name="client_id" id="clientSelect" class="form-select" required>
                            <option value="">Select client...</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= $preClient === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Appointment (optional)</label>
                        <select name="appointment_id" class="form-select">
                            <option value="">No appointment linked</option>
                            <?php foreach ($appointmentsForClient as $a): ?>
                                <option value="<?= (int) $a['id'] ?>" <?= $preAppointment === (int) $a['id'] ? 'selected' : '' ?>>
                                    <?= e(date('M j', strtotime($a['appointment_date']))) ?> — <?= e($a['service_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Amount</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Currency</label>
                            <select name="currency" class="form-select">
                                <option value="USD">USD</option>
                                <option value="SLSH">Somaliland Shilling</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="Zaad">Zaad</option>
                            <option value="Edahab">Edahab</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-coffer">Save Payment</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-elegant">
            <div class="card-header">Payment History</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-elegant mb-0">
                        <thead><tr><th>Date</th><th>Client</th><th>Amount</th><th>Method</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $p): ?>
                            <tr>
                                <td><?= e(date('M j, Y', strtotime($p['created_at']))) ?></td>
                                <td><?= e($p['client_name']) ?></td>
                                <td><?= format_money((float) $p['amount'], $p['currency']) ?></td>
                                <td><?= e($p['payment_method']) ?></td>
                                <td><a href="receipt.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-secondary">Receipt</a></td>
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

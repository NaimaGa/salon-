<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, c.full_name AS client_name, c.phone AS client_phone,
           s.service_name, a.appointment_date
    FROM payments p
    JOIN clients c ON c.id = p.client_id
    LEFT JOIN appointments a ON a.id = p.appointment_id
    LEFT JOIN services s ON s.id = a.service_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    flash('danger', 'Payment not found.');
    redirect('payments.php');
}

$settings = get_settings($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #<?= $id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .receipt-box { max-width: 400px; margin: 2rem auto; padding: 2rem; background: #fff; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
        @media print { .no-print { display: none; } body { background: #fff; } }
    </style>
</head>
<body class="login-page">
    <div class="receipt-box">
        <div class="text-center mb-4">
            <h2 class="brand-font"><?= e($settings['salon_name'] ?? 'Coffer Salon') ?></h2>
            <p class="text-muted small mb-0"><?= e($settings['phone'] ?? '') ?></p>
            <p class="text-muted small"><?= e($settings['address'] ?? '') ?></p>
        </div>
        <hr>
        <p><strong>Receipt #<?= $id ?></strong></p>
        <p class="mb-1">Date: <?= e(date('F j, Y g:i A', strtotime($payment['created_at']))) ?></p>
        <p class="mb-1">Client: <?= e($payment['client_name']) ?></p>
        <p class="mb-1">Phone: <?= e($payment['client_phone']) ?></p>
        <?php if ($payment['service_name']): ?>
            <p class="mb-1">Service: <?= e($payment['service_name']) ?></p>
        <?php endif; ?>
        <hr>
        <p class="fs-4 mb-1"><strong><?= format_money((float) $payment['amount'], $payment['currency']) ?></strong></p>
        <p class="text-muted">Method: <?= e($payment['payment_method']) ?></p>
        <?php if ($payment['notes']): ?>
            <p class="small text-muted">Note: <?= e($payment['notes']) ?></p>
        <?php endif; ?>
        <hr>
        <p class="text-center small text-muted mb-0">Thank you for visiting us!</p>
        <div class="d-flex gap-2 mt-4 no-print">
            <button onclick="window.print()" class="btn btn-coffer flex-fill">Print</button>
            <a href="payments.php" class="btn btn-outline-secondary flex-fill">Back</a>
        </div>
    </div>
</body>
</html>

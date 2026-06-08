<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Dashboard';
$showLayout = true;

$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$totalClients = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
$stmtToday = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE appointment_date = ?');
$stmtToday->execute([$today]);
$todayAppointments = (int) $stmtToday->fetchColumn();

$monthlyRevenue = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE created_at >= ?');
$monthlyRevenue->execute([$monthStart . ' 00:00:00']);
$monthlyRevenue = (float) $monthlyRevenue->fetchColumn();

$settings = get_settings($pdo);
$currency = $settings['currency'] ?? 'USD';

$recentPayments = $pdo->query("
    SELECT p.*, c.full_name AS client_name
    FROM payments p
    JOIN clients c ON c.id = p.client_id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

$upcoming = $pdo->prepare("
    SELECT a.*, c.full_name AS client_name, s.service_name, u.full_name AS staff_name
    FROM appointments a
    JOIN clients c ON c.id = a.client_id
    JOIN services s ON s.id = a.service_id
    JOIN users u ON u.id = a.staff_id
    WHERE a.appointment_date >= ? AND a.status IN ('Pending', 'Confirmed')
    ORDER BY a.appointment_date, a.appointment_time LIMIT 6
");
$upcoming->execute([$today]);
$upcoming = $upcoming->fetchAll();

$popularServices = $pdo->query("
    SELECT s.service_name, s.category, COUNT(a.id) AS total
    FROM services s
    LEFT JOIN appointments a ON a.service_id = s.id
    GROUP BY s.id
    ORDER BY total DESC LIMIT 5
")->fetchAll();

$chartLabels = [];
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-{$i} months"));
    $chartLabels[] = date('M Y', strtotime($m . '-01'));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->execute([$m]);
    $chartData[] = (float) $stmt->fetchColumn();
}

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <?php render_stat_card('clients', (string) $totalClients, 'Total Clients'); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php render_stat_card('appointments', (string) $todayAppointments, "Today's Appointments"); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php render_stat_card('revenue', format_money($monthlyRevenue, $currency), 'Monthly Revenue'); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php render_stat_card('services', (string) count($popularServices), 'Active Services'); ?>
    </div>
</div>

<div class="quick-actions mb-4">
    <div class="d-flex flex-wrap gap-2">
        <a href="add_client.php" class="btn btn-coffer"><i class="bi bi-person-plus me-1"></i> Add Client</a>
        <a href="appointments.php" class="btn btn-outline-secondary"><i class="bi bi-calendar-plus me-1"></i> Book Appointment</a>
        <a href="payments.php" class="btn btn-outline-secondary"><i class="bi bi-credit-card me-1"></i> Record Payment</a>
        <a href="view_appointments.php" class="btn btn-outline-secondary"><i class="bi bi-calendar-week me-1"></i> View Schedule</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-elegant img-animate-in">
            <div class="card-header-img"><img src="<?= e(coffer_card_image('revenue')) ?>" alt="" loading="lazy"></div>
            <div class="card-header">Revenue Overview</div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-elegant mb-4 img-animate-in">
            <div class="card-header-img"><img src="<?= e(coffer_card_image('services')) ?>" alt="" loading="lazy"></div>
            <div class="card-header">Popular Services</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($popularServices as $svc): ?>
                    <li class="list-group-item d-flex justify-content-between border-0 px-4 py-3">
                        <span><?= e($svc['service_name']) ?></span>
                        <span class="badge bg-light text-dark"><?= (int) $svc['total'] ?> bookings</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-elegant">
            <div class="card-header">Upcoming Appointments</div>
            <div class="card-body p-0">
                <?php if (empty($upcoming)): ?>
                    <p class="text-muted p-4 mb-0">No upcoming appointments.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-elegant mb-0">
                        <thead><tr><th>Date</th><th>Client</th><th>Service</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($upcoming as $apt): ?>
                            <tr>
                                <td><?= e(date('M j', strtotime($apt['appointment_date']))) ?> <?= e(substr($apt['appointment_time'], 0, 5)) ?></td>
                                <td><?= e($apt['client_name']) ?></td>
                                <td><?= e($apt['service_name']) ?></td>
                                <td><span class="badge-status badge-<?= strtolower($apt['status']) ?>"><?= e($apt['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-elegant">
            <div class="card-header">Recent Payments</div>
            <div class="card-body p-0">
                <?php if (empty($recentPayments)): ?>
                    <p class="text-muted p-4 mb-0">No payments yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-elegant mb-0">
                        <thead><tr><th>Client</th><th>Amount</th><th>Method</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentPayments as $pay): ?>
                            <tr>
                                <td><?= e($pay['client_name']) ?></td>
                                <td><?= format_money((float) $pay['amount'], $pay['currency'] ?? $currency) ?></td>
                                <td><?= e($pay['payment_method']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = '<script>
const ctx = document.getElementById("revenueChart");
if (ctx) {
    new Chart(ctx, {
        type: "line",
        data: {
            labels: ' . json_encode($chartLabels) . ',
            datasets: [{
                label: "Revenue",
                data: ' . json_encode($chartData) . ',
                borderColor: "#c9a87c",
                backgroundColor: "rgba(201, 168, 124, 0.15)",
                fill: true,
                tension: 0.4
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}
</script>';
require __DIR__ . '/includes/footer.php';

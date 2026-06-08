<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Reports';
$showLayout = true;

$reportType = $_GET['type'] ?? 'revenue';
$month = $_GET['month'] ?? date('Y-m');
$day = $_GET['day'] ?? date('Y-m-d');

$settings = get_settings($pdo);
$currency = $settings['currency'] ?? 'USD';

// Export CSV (Excel-compatible)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="coffer-report-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($reportType === 'clients') {
        fputcsv($out, ['ID', 'Name', 'Phone', 'Address', 'Joined']);
        $rows = $pdo->query('SELECT * FROM clients ORDER BY full_name')->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'], $r['full_name'], $r['phone'], $r['address'], $r['created_at']]);
        }
    } elseif ($reportType === 'appointments') {
        fputcsv($out, ['Date', 'Time', 'Client', 'Service', 'Staff', 'Status']);
        $rows = $pdo->query("
            SELECT a.appointment_date, a.appointment_time, c.full_name, s.service_name, u.full_name AS staff, a.status
            FROM appointments a
            JOIN clients c ON c.id = a.client_id
            JOIN services s ON s.id = a.service_id
            JOIN users u ON u.id = a.staff_id
            ORDER BY a.appointment_date DESC
        ")->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
    } else {
        fputcsv($out, ['Date', 'Client', 'Amount', 'Method', 'Currency']);
        $rows = $pdo->query("
            SELECT p.created_at, c.full_name, p.amount, p.payment_method, p.currency
            FROM payments p JOIN clients c ON c.id = p.client_id ORDER BY p.created_at DESC
        ")->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
    }
    fclose($out);
    exit;
}

$dailyRevenue = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(created_at) = ?');
$dailyRevenue->execute([$day]);
$dailyRevenue = (float) $dailyRevenue->fetchColumn();

$monthlyRevenue = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
$monthlyRevenue->execute([$month]);
$monthlyRevenue = (float) $monthlyRevenue->fetchColumn();

$totalClients = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
$totalAppointments = (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();

$paymentStats = $pdo->query("
    SELECT payment_method, COUNT(*) AS count, SUM(amount) AS total
    FROM payments GROUP BY payment_method
")->fetchAll();

$popularServices = $pdo->query("
    SELECT s.service_name, COUNT(a.id) AS bookings, SUM(s.price) AS potential
    FROM services s
    LEFT JOIN appointments a ON a.service_id = s.id
    GROUP BY s.id ORDER BY bookings DESC LIMIT 8
")->fetchAll();

$revenueByMonth = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-{$i} months"));
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $st->execute([$m]);
    $revenueByMonth[] = ['label' => date('M Y', strtotime($m . '-01')), 'value' => (float) $st->fetchColumn()];
}

require __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <?php render_stat_card('daily-revenue', format_money($dailyRevenue, $currency), 'Daily Revenue (' . $day . ')'); ?>
    </div>
    <div class="col-md-3">
        <?php render_stat_card('monthly-revenue', format_money($monthlyRevenue, $currency), 'Monthly Revenue'); ?>
    </div>
    <div class="col-md-3">
        <?php render_stat_card('report-clients', (string) $totalClients, 'Total Clients'); ?>
    </div>
    <div class="col-md-3">
        <?php render_stat_card('report-appointments', (string) $totalAppointments, 'Total Appointments'); ?>
    </div>
</div>

<div class="card-elegant mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small">Report</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="revenue" <?= $reportType === 'revenue' ? 'selected' : '' ?>>Revenue</option>
                    <option value="clients" <?= $reportType === 'clients' ? 'selected' : '' ?>>Clients</option>
                    <option value="appointments" <?= $reportType === 'appointments' ? 'selected' : '' ?>>Appointments</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Day</label>
                <input type="date" name="day" class="form-control form-control-sm" value="<?= e($day) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Month</label>
                <input type="month" name="month" class="form-control form-control-sm" value="<?= e($month) ?>">
            </div>
            <div class="col-md-4">
                <button class="btn btn-sm btn-coffer">Apply</button>
                <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-sm btn-outline-secondary">Export Excel (CSV)</a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print / PDF</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-elegant">
            <div class="card-header">Revenue Chart</div>
            <div class="card-body"><canvas id="reportRevenueChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-elegant">
            <div class="card-header">Payment Methods</div>
            <div class="card-body"><canvas id="paymentMethodChart" height="120"></canvas></div>
        </div>
        <div class="card-elegant mt-4">
            <div class="card-header">Popular Services</div>
            <div class="card-body p-0">
                <table class="table table-elegant mb-0">
                    <thead><tr><th>Service</th><th>Bookings</th></tr></thead>
                    <tbody>
                    <?php foreach ($popularServices as $s): ?>
                        <tr><td><?= e($s['service_name']) ?></td><td><?= (int) $s['bookings'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = '<script>
new Chart(document.getElementById("reportRevenueChart"), {
    type: "bar",
    data: {
        labels: ' . json_encode(array_column($revenueByMonth, 'label')) . ',
        datasets: [{ label: "Revenue", data: ' . json_encode(array_column($revenueByMonth, 'value')) . ', backgroundColor: "#c9a87c" }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById("paymentMethodChart"), {
    type: "doughnut",
    data: {
        labels: ' . json_encode(array_column($paymentStats, 'payment_method')) . ',
        datasets: [{ data: ' . json_encode(array_map('floatval', array_column($paymentStats, 'total'))) . ', backgroundColor: ["#c9a87c","#f4d4dc","#ddb896"] }]
    }
});
</script>';
require __DIR__ . '/includes/footer.php';

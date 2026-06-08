<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Clients';
$pageBanner = 'clients';
$showLayout = true;

// Delete
if (isset($_GET['delete']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $pdo->prepare('DELETE FROM clients WHERE id = ?')->execute([$id]);
        flash('success', 'Client deleted.');
        redirect('clients.php');
    }
}

// Edit POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    if (verify_csrf()) {
        $id = (int) $_POST['edit_id'];
        $stmt = $pdo->prepare('UPDATE clients SET full_name=?, phone=?, address=?, notes=? WHERE id=?');
        $stmt->execute([
            trim($_POST['full_name'] ?? ''),
            trim($_POST['phone'] ?? ''),
            trim($_POST['address'] ?? '') ?: null,
            trim($_POST['notes'] ?? '') ?: null,
            $id,
        ]);
        flash('success', 'Client updated.');
    }
    redirect('clients.php');
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE full_name LIKE ? OR phone LIKE ?';
    $params = ["%{$search}%", "%{$search}%"];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM clients {$where}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));

$sql = "SELECT * FROM clients {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

$editClient = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $es = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
    $es->execute([$eid]);
    $editClient = $es->fetch();
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($editClient): ?>
<div class="card-elegant mb-4">
    <div class="card-header">Edit Client</div>
    <div class="card-body">
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_id" value="<?= (int) $editClient['id'] ?>">
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required value="<?= e($editClient['full_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control" required value="<?= e($editClient['phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($editClient['address'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control" value="<?= e($editClient['notes'] ?? '') ?>">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-coffer">Update</button>
                <a href="clients.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card-elegant">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>All Clients (<?= $total ?>)</span>
        <form class="d-flex gap-2" method="get">
            <input type="search" name="q" class="form-control form-control-sm" placeholder="Search..." value="<?= e($search) ?>">
            <button class="btn btn-sm btn-coffer">Search</button>
            <a href="add_client.php" class="btn btn-sm btn-outline-secondary">+ Add</a>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-elegant mb-0">
                <thead>
                    <tr><th>Name</th><th>Phone</th><th>Address</th><th>Joined</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($clients)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No clients found.</td></tr>
                <?php else: ?>
                <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><?= e($c['full_name']) ?></td>
                        <td><?= e($c['phone']) ?></td>
                        <td><?= e($c['address'] ?? '—') ?></td>
                        <td><?= e(date('M j, Y', strtotime($c['created_at']))) ?></td>
                        <td>
                            <a href="clients.php?edit=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="view_appointments.php?client_id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-secondary">History</a>
                            <a href="clients.php?delete=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Delete this client?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <nav class="p-3">
            <ul class="pagination pagination-sm mb-0 justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

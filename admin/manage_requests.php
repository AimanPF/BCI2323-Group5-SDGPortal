<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../api/pickup_weather.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $reqId = isset($_POST['request_id']) && ctype_digit($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $newStatus = $_POST['new_status'] ?? '';

    if ($reqId > 0 && in_array($newStatus, ['Pending', 'Approved', 'Collected', 'Rejected'], true)) {
        try {
            $pdo->beginTransaction();
            $lockStmt = $pdo->prepare("SELECT r.*, d.quantity AS stock FROM assistance_requests r JOIN donation_items d ON r.item_id = d.item_id WHERE r.request_id = ? FOR UPDATE");
            $lockStmt->execute([$reqId]);
            $target = $lockStmt->fetch();

            if (!$target) { throw new Exception("Request not found."); }

            if ($target['status'] === 'Pending' && $newStatus === 'Approved') {
                if ((int)$target['stock'] < (int)$target['quantity_requested']) {
                    throw new Exception("Insufficient stock to approve Request #$reqId (Available: {$target['stock']}).");
                }
                $newStock = (int)$target['stock'] - (int)$target['quantity_requested'];
                $itemStatus = ($newStock === 0) ? 'Reserved' : 'Available';
                $deductStmt = $pdo->prepare("UPDATE donation_items SET quantity = ?, status = ? WHERE item_id = ?");
                $deductStmt->execute([$newStock, $itemStatus, (int)$target['item_id']]);
            }

            $updStmt = $pdo->prepare("UPDATE assistance_requests SET status = ? WHERE request_id = ?");
            $updStmt->execute([$newStatus, $reqId]);
            $pdo->commit();
            header("Location: /Group5/admin/manage_requests.php?success=" . urlencode("Request #$reqId status updated to $newStatus."));
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            header("Location: /Group5/admin/manage_requests.php?error=" . urlencode($e->getMessage()));
            exit();
        }
    }
}

$stats = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Pending'), 0) AS pending, COALESCE(SUM(status = 'Approved'), 0) AS approved, COALESCE(SUM(urgency = 'High' AND status = 'Pending'), 0) AS urgent_pending FROM assistance_requests")->fetch();
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$urgencyFilter = $_GET['urgency'] ?? '';
$sortOrder = ($_GET['sort'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

$sql = "SELECT r.*, u.full_name, u.phone, d.item_name, d.quantity AS current_stock, d.location FROM assistance_requests r JOIN users u ON r.user_id = u.user_id JOIN donation_items d ON r.item_id = d.item_id WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR d.item_name LIKE ? OR d.location LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if (in_array($statusFilter, ['Pending', 'Approved', 'Collected', 'Rejected'], true)) { $sql .= " AND r.status = ?"; $params[] = $statusFilter; }
if (in_array($urgencyFilter, ['Low', 'Medium', 'High'], true)) { $sql .= " AND r.urgency = ?"; $params[] = $urgencyFilter; }
$sql .= " ORDER BY r.requested_at $sortOrder";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$weather = fetchPickupForecast('Pekan,MY');
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Admin Aid Distribution & Request Dashboard</h3>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['success']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($_GET['error']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card text-bg-primary shadow-sm"><div class="card-body"><h6 class="card-title">Total Requests</h6><h2 class="mb-0"><?= (int)$stats['total'] ?></h2></div></div></div>
    <div class="col-md-3"><div class="card text-bg-warning shadow-sm"><div class="card-body"><h6 class="card-title">Pending Review</h6><h2 class="mb-0"><?= (int)$stats['pending'] ?></h2></div></div></div>
    <div class="col-md-3"><div class="card text-bg-success shadow-sm"><div class="card-body"><h6 class="card-title">Approved for Pickup</h6><h2 class="mb-0"><?= (int)$stats['approved'] ?></h2></div></div></div>
    <div class="col-md-3"><div class="card text-bg-danger shadow-sm"><div class="card-body"><h6 class="card-title">High-Urgency Pending</h6><h2 class="mb-0"><?= (int)$stats['urgent_pending'] ?></h2></div></div></div>
</div>

<div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center mb-4">
    <span><strong>Distribution Logistics Weather (API #2):</strong></span>
    <?php if ($weather['success']): ?>
        <span class="small"><?php foreach ($weather['forecast'] as $d): ?><span class="badge bg-info text-dark me-1"><?= htmlspecialchars($d['date']) ?>: <?= htmlspecialchars($d['temp']) ?> <?= htmlspecialchars($d['desc']) ?></span><?php endforeach; ?></span>
    <?php else: ?>
        <span class="text-muted small"><?= htmlspecialchars($weather['message']) ?></span>
    <?php endif; ?>
</div>

<form method="GET" class="row g-2 mb-4">
    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search requester, item, or hub..." value="<?= htmlspecialchars($search) ?>"></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <?php foreach (['Pending', 'Approved', 'Collected', 'Rejected'] as $st): ?><option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="urgency" class="form-select">
            <option value="">All Urgencies</option>
            <?php foreach (['Low', 'Medium', 'High'] as $ur): ?><option value="<?= $ur ?>" <?= $urgencyFilter === $ur ? 'selected' : '' ?>><?= $ur ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="sort" class="form-select">
            <option value="DESC" <?= $sortOrder === 'DESC' ? 'selected' : '' ?>>Newest First</option>
            <option value="ASC" <?= $sortOrder === 'ASC' ? 'selected' : '' ?>>Oldest First</option>
        </select>
    </div>
    <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-dark w-100">Filter</button>
        <a href="/Group5/admin/manage_requests.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<?php if (empty($requests)): ?>
    <div class="alert alert-info">No assistance requests match your current filter criteria.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-dark">
                <tr><th>ID</th><th>Requester</th><th>Item (Stock)</th><th>Qty</th><th>Urgency</th><th>Status</th><th>Update Status</th><th>Delete</th></tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <tr>
                        <td>#<?= (int)$row['request_id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row['phone'] ?? 'No phone') ?></small></td>
                        <td><?= htmlspecialchars($row['item_name']) ?><br><small class="text-muted">Stock: <?= (int)$row['current_stock'] ?> | <?= htmlspecialchars($row['location']) ?></small></td>
                        <td><strong><?= (int)$row['quantity_requested'] ?></strong></td>
                        <td><span class="badge bg-<?= $row['urgency'] === 'High' ? 'danger' : ($row['urgency'] === 'Medium' ? 'warning text-dark' : 'secondary') ?>"><?= htmlspecialchars($row['urgency']) ?></span></td>
                        <td><span class="badge bg-primary"><?= htmlspecialchars($row['status']) ?></span></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="request_id" value="<?= (int)$row['request_id'] ?>">
                                <select name="new_status" class="form-select form-select-sm">
                                    <?php foreach (['Pending', 'Approved', 'Collected', 'Rejected'] as $st): ?><option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-success">Save</button>
                            </form>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#adminDelModal<?= (int)$row['request_id'] ?>">Delete</button>
                            <div class="modal fade" id="adminDelModal<?= (int)$row['request_id'] ?>" tabindex="-1">
                                <div class="modal-dialog"><div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title">Confirm Record Deletion</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body">Permanently delete Request <strong>#<?= (int)$row['request_id'] ?></strong> by <strong><?= htmlspecialchars($row['full_name']) ?></strong>?</div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form method="POST" action="/Group5/admin/request_delete.php" class="d-inline">
                                            <input type="hidden" name="request_id" value="<?= (int)$row['request_id'] ?>">
                                            <button type="submit" class="btn btn-danger">Confirm Delete</button>
                                        </form>
                                    </div>
                                </div></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>

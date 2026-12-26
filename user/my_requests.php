<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../api/pickup_weather.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$urgencyFilter = $_GET['urgency'] ?? '';
$sortOrder = ($_GET['sort'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$requests = [];
$dbError = '';

try {
    $sql = "SELECT r.*, d.item_name, d.category, d.location FROM assistance_requests r JOIN donation_items d ON r.item_id = d.item_id WHERE r.user_id = ?";
    $params = [$userId];
    if ($search !== '') {
        $sql .= " AND (d.item_name LIKE ? OR d.location LIKE ? OR r.notes LIKE ?)";
        $like = "%$search%";
        array_push($params, $like, $like, $like);
    }
    if (in_array($statusFilter, ['Pending', 'Approved', 'Collected', 'Rejected'], true)) {
        $sql .= " AND r.status = ?"; $params[] = $statusFilter;
    }
    if (in_array($urgencyFilter, ['Low', 'Medium', 'High'], true)) {
        $sql .= " AND r.urgency = ?"; $params[] = $urgencyFilter;
    }
    $sql .= " ORDER BY r.requested_at $sortOrder";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbError = "Unable to retrieve your assistance requests at this time.";
}

$weather = fetchPickupForecast('Pekan,MY');
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="mb-0">My Assistance Requests</h3>
        <small class="text-muted">Track, update, or cancel your community aid requests (SDG 2)</small>
    </div>
    <a href="/Group5/user/request_create.php" class="btn btn-success">+ New Assistance Request</a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['success']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($_GET['error']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card mb-4 border-info">
    <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center">
        <strong class="text-info-emphasis">Pickup Weather Advisory (Pekan Distribution Hub):</strong>
        <?php if ($weather['success']): ?>
            <div class="d-flex flex-wrap gap-3 small">
                <?php foreach ($weather['forecast'] as $day): ?>
                    <span><strong><?= htmlspecialchars($day['date']) ?>:</strong> <?= htmlspecialchars($day['temp']) ?> (<?= htmlspecialchars($day['desc']) ?>)</span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <span class="text-muted small"><?= htmlspecialchars($weather['message']) ?></span>
        <?php endif; ?>
    </div>
</div>

<form method="GET" class="row g-2 mb-4">
    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search item, location, or notes..." value="<?= htmlspecialchars($search) ?>"></div>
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
        <a href="/Group5/user/my_requests.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<?php if ($dbError): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($dbError) ?></div>
<?php elseif (empty($requests)): ?>
    <div class="alert alert-info">No matching assistance requests found. Click <strong>+ New Assistance Request</strong> to submit one.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-success">
                <tr><th>ID</th><th>Donation Item</th><th>Pickup Location</th><th>Qty</th><th>Urgency</th><th>Status</th><th>Requested At</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <tr>
                        <td>#<?= (int)$row['request_id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['item_name']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row['category']) ?></small></td>
                        <td><?= htmlspecialchars($row['location']) ?></td>
                        <td><?= (int)$row['quantity_requested'] ?></td>
                        <td><span class="badge bg-<?= $row['urgency'] === 'High' ? 'danger' : ($row['urgency'] === 'Medium' ? 'warning text-dark' : 'secondary') ?>"><?= htmlspecialchars($row['urgency']) ?></span></td>
                        <td><span class="badge bg-<?= match($row['status']) { 'Approved' => 'success', 'Collected' => 'primary', 'Rejected' => 'danger', default => 'warning text-dark' } ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                        <td><?= htmlspecialchars(date('d M Y, h:i A', strtotime($row['requested_at']))) ?></td>
                        <td>
                            <?php if ($row['status'] === 'Pending'): ?>
                                <a href="/Group5/user/request_edit.php?id=<?= (int)$row['request_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?= (int)$row['request_id'] ?>">Cancel</button>
                                <div class="modal fade" id="cancelModal<?= (int)$row['request_id'] ?>" tabindex="-1">
                                    <div class="modal-dialog"><div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Confirm Request Cancellation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">Are you sure you want to cancel Request <strong>#<?= (int)$row['request_id'] ?></strong> for <strong><?= htmlspecialchars($row['item_name']) ?></strong>?</div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Request</button>
                                            <form method="POST" action="/Group5/user/request_delete.php" class="d-inline">
                                                <input type="hidden" name="request_id" value="<?= (int)$row['request_id'] ?>">
                                                <button type="submit" class="btn btn-danger">Yes, Cancel Request</button>
                                            </form>
                                        </div>
                                    </div></div>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Locked (<?= htmlspecialchars($row['status']) ?>)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>

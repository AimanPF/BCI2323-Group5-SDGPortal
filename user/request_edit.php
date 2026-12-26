<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$requestId = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT r.*, d.item_name, d.quantity AS available_stock FROM assistance_requests r JOIN donation_items d ON r.item_id = d.item_id WHERE r.request_id = ? AND r.user_id = ?");
$stmt->execute([$requestId, $userId]);
$req = $stmt->fetch();

if (!$req || $req['status'] !== 'Pending') {
    header("Location: /Group5/user/my_requests.php?error=" . urlencode("Request not found or cannot be edited once processed."));
    exit();
}

$errors = [];
$old = ['quantity_requested' => (string)$req['quantity_requested'], 'urgency' => $req['urgency'], 'notes' => $req['notes'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['quantity_requested'] = trim($_POST['quantity_requested'] ?? '');
    $old['urgency'] = trim($_POST['urgency'] ?? 'Medium');
    $old['notes'] = trim($_POST['notes'] ?? '');

    if ($old['quantity_requested'] === '' || !ctype_digit($old['quantity_requested']) || (int)$old['quantity_requested'] < 1) {
        $errors[] = "Quantity requested must be at least 1.";
    } elseif ((int)$old['quantity_requested'] > (int)$req['available_stock']) {
        $errors[] = "Quantity exceeds available stock (" . (int)$req['available_stock'] . " left).";
    }
    if (!in_array($old['urgency'], ['Low', 'Medium', 'High'], true)) {
        $errors[] = "Invalid urgency selected.";
    }

    if (empty($errors)) {
        $upStmt = $pdo->prepare("UPDATE assistance_requests SET quantity_requested = ?, urgency = ?, notes = ? WHERE request_id = ? AND user_id = ? AND status = 'Pending'");
        $upStmt->execute([(int)$old['quantity_requested'], $old['urgency'], $old['notes'], $requestId, $userId]);
        header("Location: /Group5/user/my_requests.php?success=" . urlencode("Request #$requestId updated successfully!"));
        exit();
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white"><h5 class="mb-0">Edit Assistance Request #<?= (int)$req['request_id'] ?></h5></div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Donation Item</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($req['item_name']) ?> (Stock: <?= (int)$req['available_stock'] ?>)" disabled>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Quantity Needed *</label>
                            <input type="number" name="quantity_requested" class="form-control" min="1" max="<?= (int)$req['available_stock'] ?>" value="<?= htmlspecialchars($old['quantity_requested']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Urgency *</label>
                            <select name="urgency" class="form-select">
                                <?php foreach (['Low', 'Medium', 'High'] as $lvl): ?><option value="<?= $lvl ?>" <?= $old['urgency'] === $lvl ? 'selected' : '' ?>><?= $lvl ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($old['notes']) ?></textarea>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="/Group5/user/my_requests.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

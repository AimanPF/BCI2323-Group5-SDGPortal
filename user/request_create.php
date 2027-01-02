<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$errors = [];
$old = ['item_id' => '', 'quantity_requested' => '1', 'urgency' => 'Medium', 'notes' => ''];

try {
    $itemStmt = $pdo->prepare("SELECT id AS item_id, item_name, category, quantity, location FROM donation_items WHERE status = 'Available' AND quantity > 0 ORDER BY item_name ASC");
    $itemStmt->execute();
    $availableItems = $itemStmt->fetchAll();
} catch (PDOException $e) {
    $availableItems = [];
    $errors[] = "Unable to load donation items right now.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['item_id'] = trim($_POST['item_id'] ?? '');
    $old['quantity_requested'] = trim($_POST['quantity_requested'] ?? '');
    $old['urgency'] = trim($_POST['urgency'] ?? 'Medium');
    $old['notes'] = trim($_POST['notes'] ?? '');

    if ($old['item_id'] === '' || !ctype_digit($old['item_id'])) {
        $errors[] = "Please select a valid donation item.";
    }
    if ($old['quantity_requested'] === '' || !ctype_digit($old['quantity_requested']) || (int)$old['quantity_requested'] < 1) {
        $errors[] = "Quantity requested must be a positive whole number (at least 1).";
    }
    if (!in_array($old['urgency'], ['Low', 'Medium', 'High'], true)) {
        $errors[] = "Please select a valid urgency level.";
    }
    if (strlen($old['notes']) > 500) {
        $errors[] = "Notes cannot exceed 500 characters.";
    }

    if (empty($errors)) {
        try {
            $stockStmt = $pdo->prepare("SELECT item_name, quantity, status FROM donation_items WHERE id = ?");
            $stockStmt->execute([(int)$old['item_id']]);
            $item = $stockStmt->fetch();

            if (!$item || $item['status'] !== 'Available') {
                $errors[] = "The selected item is no longer available.";
            } elseif ((int)$old['quantity_requested'] > (int)$item['quantity']) {
                $errors[] = "Requested quantity (" . (int)$old['quantity_requested'] . ") exceeds available stock (" . (int)$item['quantity'] . " units left).";
            }

            $dupStmt = $pdo->prepare("SELECT request_id FROM assistance_requests WHERE user_id = ? AND item_id = ? AND status = 'Pending'");
            $dupStmt->execute([$userId, (int)$old['item_id']]);
            if ($dupStmt->fetch()) {
                $errors[] = "Duplicate request blocked: You already have a Pending request for this item. Please edit your existing request instead.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database validation error occurred.";
        }
    }

    if (empty($errors)) {
        try {
            $insertStmt = $pdo->prepare("INSERT INTO assistance_requests (user_id, item_id, quantity_requested, urgency, notes) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->execute([$userId, (int)$old['item_id'], (int)$old['quantity_requested'], $old['urgency'], $old['notes']]);
            header("Location: /Group5/user/my_requests.php?success=" . urlencode("Assistance request submitted successfully!"));
            exit();
        } catch (PDOException $e) {
            $errors[] = "Failed to save your request. Please try again.";
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="alert alert-success border-start border-4 border-success">
            <strong>SDG 2 Zero Hunger Support:</strong> Request essential food and hygiene supplies directly from verified community donors.
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Submit New Assistance Request</h5>
                <a href="/Group5/user/my_requests.php" class="btn btn-light btn-sm">My Requests</a>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Please fix the following error(s):</strong>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form id="createRequestForm" method="POST" action="" novalidate>
                    <div class="mb-3">
                        <label for="item_id" class="form-label fw-semibold">Select Available Donation Item <span class="text-danger">*</span></label>
                        <select name="item_id" id="item_id" class="form-select" required>
                            <option value="">-- Choose an item --</option>
                            <?php foreach ($availableItems as $it): ?>
                                <option value="<?= (int)$it['item_id'] ?>" data-stock="<?= (int)$it['quantity'] ?>" <?= (string)$old['item_id'] === (string)$it['item_id'] ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($it['category']) ?>] <?= htmlspecialchars($it['item_name']) ?> — <?= (int)$it['quantity'] ?> available (<?= htmlspecialchars($it['location']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select an item from the list.</div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="quantity_requested" class="form-label fw-semibold">Quantity Needed <span class="text-danger">*</span></label>
                            <input type="number" name="quantity_requested" id="quantity_requested" class="form-control" min="1" value="<?= htmlspecialchars($old['quantity_requested']) ?>" required>
                            <div class="invalid-feedback" id="qtyFeedback">Enter a valid quantity (at least 1 and within stock).</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="urgency" class="form-label fw-semibold">Urgency Level <span class="text-danger">*</span></label>
                            <select name="urgency" id="urgency" class="form-select" required>
                                <?php foreach (['Low', 'Medium', 'High'] as $lvl): ?>
                                    <option value="<?= $lvl ?>" <?= $old['urgency'] === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label fw-semibold">Reason / Pickup Notes (Optional)</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3" maxlength="500"><?= htmlspecialchars($old['notes']) ?></textarea>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="/Group5/user/my_requests.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success px-4">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('createRequestForm').addEventListener('submit', function(e) {
    let valid = true;
    const itemSelect = document.getElementById('item_id');
    const qtyInput = document.getElementById('quantity_requested');
    const qtyFeedback = document.getElementById('qtyFeedback');
    itemSelect.classList.remove('is-invalid');
    qtyInput.classList.remove('is-invalid');

    if (!itemSelect.value) { itemSelect.classList.add('is-invalid'); valid = false; }
    const qty = parseInt(qtyInput.value, 10);
    const opt = itemSelect.options[itemSelect.selectedIndex];
    const maxStock = opt && opt.dataset.stock ? parseInt(opt.dataset.stock, 10) : null;

    if (isNaN(qty) || qty < 1) {
        qtyFeedback.textContent = 'Quantity must be at least 1.';
        qtyInput.classList.add('is-invalid'); valid = false;
    } else if (maxStock !== null && qty > maxStock) {
        qtyFeedback.textContent = 'Quantity cannot exceed available stock (' + maxStock + ').';
        qtyInput.classList.add('is-invalid'); valid = false;
    }
    if (!valid) e.preventDefault();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>

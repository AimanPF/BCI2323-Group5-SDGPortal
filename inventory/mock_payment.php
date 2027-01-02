<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../includes/auth_check.php';
requireLogin();
require_once __DIR__ . '/config.php';

$itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT) ?: 0;
$conn = getDbConnection();

$stmt = $conn->prepare("SELECT id, item_name, quantity, unit, donor_name, donation_type FROM donation_items WHERE id = ?");
$stmt->bind_param('i', $itemId);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    header('Location: /Group5/inventory/index.php');
    exit();
}

$paid = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_mock_payment'])) {
    // Mark as Verified since payment was completed via the mock FPX gateway
    $upd = $conn->prepare("UPDATE donation_items SET verification_status = 'Verified' WHERE id = ?");
    $upd->bind_param('i', $itemId);
    $upd->execute();
    $upd->close();

    $paid = true;
    $_SESSION['flash_success'] = "Mock payment confirmed! '{$item['item_name']}' is verified and added to the inventory.";
    header("Refresh: 3; url=/Group5/inventory/index.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mock FPX / DuitNow Payment (Presentation Mode)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f6f8fa; color: #1f2328; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 16px; }
        .box { background: #fff; border: 1px solid #d0d7de; border-radius: 10px; max-width: 480px; width: 100%; padding: 28px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); text-align: center; }
        .banner { background: #fff8c5; border: 1px solid #d4a72c; color: #735c0f; padding: 10px 14px; border-radius: 6px; font-size: 13px; font-weight: 600; margin-bottom: 18px; }
        .summary { background: #f6f8fa; border: 1px solid #d0d7de; border-radius: 6px; padding: 14px; text-align: left; font-size: 14px; margin-bottom: 20px; }
        .summary div { margin-bottom: 6px; }
        .btn { display: inline-block; width: 100%; padding: 11px; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; text-decoration: none; box-sizing: border-box; }
        .btn-pay { background: #198754; color: #fff; margin-bottom: 10px; }
        .btn-cancel { background: #e6edf3; color: #1f2328; }
        .success { color: #198754; font-weight: 700; font-size: 18px; margin-bottom: 8px; }
    </style>
</head>
<body>
<div class="box">
    <div class="banner">
        DEMO MODE: This is a mock payment page for presentation/testing purposes only. No real money is charged.
    </div>

    <?php if ($paid): ?>
        <div class="success">Mock Payment Successful!</div>
        <p style="font-size: 14px; color: #57606a;">
            Your sponsored donation (<strong><?= htmlspecialchars($item['item_name']) ?></strong>) has been verified and recorded.<br><br>
            Redirecting back to the Donation Inventory in <strong>3 seconds...</strong>
        </p>
        <a href="/Group5/inventory/index.php" class="btn btn-pay">Return to Inventory Now</a>
    <?php else: ?>
        <h2 style="margin-top: 0;">Mock FPX / Online Banking</h2>
        <div class="summary">
            <div><strong>Reference ID:</strong> SDG2-MOCK-<?= (int)$item['id'] ?></div>
            <div><strong>Donor:</strong> <?= htmlspecialchars($item['donor_name'] ?? 'Anonymous') ?></div>
            <div><strong>Item Sponsored:</strong> <?= htmlspecialchars($item['item_name']) ?> (<?= (int)$item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?>)</div>
            <div><strong>Payment Method:</strong> FPX / DuitNow (Simulated)</div>
        </div>

        <form method="POST" action="">
            <button type="submit" name="confirm_mock_payment" class="btn btn-pay">
                Complete Mock Payment
            </button>
        </form>
        <a href="/Group5/inventory/index.php" class="btn btn-cancel">Cancel &amp; Back to Inventory</a>
    <?php endif; ?>
</div>
</body>
</html>
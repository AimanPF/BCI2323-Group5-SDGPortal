<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id']) && ctype_digit($_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    try {
        $delStmt = $pdo->prepare("DELETE FROM assistance_requests WHERE request_id = ?");
        $delStmt->execute([$requestId]);
        if ($delStmt->rowCount() > 0) {
            header("Location: /Group5/admin/manage_requests.php?success=" . urlencode("Request #$requestId permanently deleted."));
            exit();
        }
    } catch (PDOException $e) {}
}
header("Location: /Group5/admin/manage_requests.php?error=" . urlencode("Failed to delete request record."));
exit();

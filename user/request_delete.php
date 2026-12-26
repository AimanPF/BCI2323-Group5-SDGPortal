<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db_connect.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id']) && ctype_digit($_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    $userId = (int)$_SESSION['user_id'];
    try {
        $delStmt = $pdo->prepare("DELETE FROM assistance_requests WHERE request_id = ? AND user_id = ? AND status = 'Pending'");
        $delStmt->execute([$requestId, $userId]);
        if ($delStmt->rowCount() > 0) {
            header("Location: /Group5/user/my_requests.php?success=" . urlencode("Request #$requestId has been cancelled and removed."));
            exit();
        }
    } catch (PDOException $e) {}
}
header("Location: /Group5/user/my_requests.php?error=" . urlencode("Unable to cancel request. It may have already been processed."));
exit();

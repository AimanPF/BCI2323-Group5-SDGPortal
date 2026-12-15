<?php
require_once '../includes/auth_check.php';
require_once '../includes/db_connect.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$msg = "";
$err = "";

// UPDATE Profile
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if (empty($full_name)) {
        $err = "Full name cannot be empty.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
        if ($stmt->execute([$full_name, $phone, $user_id])) {
            $_SESSION['full_name'] = $full_name;
            $msg = "Profile updated successfully.";
        }
    }
}

// DELETE Account
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_account'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    if ($stmt->execute([$user_id])) {
        session_destroy();
        header("Location: ../register.php?success=Your account has been deleted.");
        exit();
    }
}

// READ Profile
$stmt = $pdo->prepare("SELECT full_name, email, role, phone, created_at FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card p-4">
            <h3 class="fw-bold text-success mb-3">My Profile</h3>
            <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email (Read-Only)</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
                <button type="submit" name="update_profile" class="btn btn-success">Update Profile</button>
            </form>

            <hr class="my-4">
            <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete your account? Click Cancel to keep your account.');">
                <button type="submit" name="delete_account" class="btn btn-outline-danger btn-sm">Delete My Account</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

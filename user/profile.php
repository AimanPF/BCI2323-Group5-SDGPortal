<?php
require_once '../includes/db_connect.php';
require_once '../includes/auth_check.php'; 

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

$stmt = $pdo->prepare("SELECT user_id, full_name, email, phone, role, created_at FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: /Group5/login.php");
    exit();
}

$full_name = $user['full_name'];
$email = $user['email'];
$phone = $user['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email)) {
        $error_msg = "Full name and email address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } elseif (!empty($phone) && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $error_msg = "Please enter a valid phone number (7–20 digits).";
    } elseif (!empty($new_password) && strlen($new_password) < 6) {
        $error_msg = "New password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "New password and confirmation password do not match.";
    } else {
        $checkStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $checkStmt->execute([$email, $user_id]);

        if ($checkStmt->fetch()) {
            $error_msg = "That email address is already registered to another account.";
        } else {
            $phone_val = ($phone !== '') ? $phone : null;

            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
                $updateStmt->execute([$full_name, $email, $phone_val, $hashed, $user_id]);
            } else {
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $updateStmt->execute([$full_name, $email, $phone_val, $user_id]);
            }

            $_SESSION['full_name'] = $full_name;
            $user['full_name'] = $full_name;
            $user['email'] = $email;
            $user['phone'] = $phone_val;
            $success_msg = "Your profile has been updated successfully!";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    if ($user['email'] === 'admin@sdgportal.org') {
        $error_msg = "The primary system administrator account cannot be deleted.";
    } else {
        $delStmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $delStmt->execute([$user_id]);

        session_unset();
        session_destroy();
        header("Location: /Group5/register.php?deleted=1");
        exit();
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="fw-bold text-success mb-1">My Account Profile</h3>
                <p class="text-muted mb-0">Manage your personal details, password, and account settings.</p>
            </div>
            <span class="badge bg-success text-uppercase px-3 py-2">Role: <?php echo htmlspecialchars($user['role']); ?></span>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold text-success">
                Update Profile Details
            </div>
            <div class="card-body">
                <form method="POST" action="profile.php" id="profileForm" novalidate>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?php echo htmlspecialchars($full_name); ?>" required>
                        <div class="invalid-feedback">Please enter your full name.</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo htmlspecialchars($email); ?>" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               value="<?php echo htmlspecialchars($phone); ?>"
                               pattern="[0-9+\-\s]{7,20}" placeholder="e.g. 012-3456789">
                        <div class="invalid-feedback">Please enter a valid phone number (7–20 digits).</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small">Member Since</label>
                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['created_at']); ?>" readonly>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold text-secondary mb-3">Change Password <small class="text-muted fw-normal">(Leave blank to keep current password)</small></h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" placeholder="Min. 6 characters">
                            <div class="invalid-feedback">Password must be at least 6 characters.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Re-enter new password">
                            <div class="invalid-feedback">Passwords do not match.</div>
                        </div>
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-success px-4">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-danger shadow-sm">
            <div class="card-header bg-danger text-white fw-bold">
                Danger Zone: Delete Account
            </div>
            <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h6 class="fw-bold mb-1">Permanently Delete My Account</h6>
                    <p class="text-muted small mb-0">Once deleted, your profile and session access cannot be recovered.</p>
                </div>
                <form method="POST" action="profile.php" onsubmit="return confirm('Are you sure you want to permanently delete your account? This action cannot be undone.');">
                    <button type="submit" name="delete_account" class="btn btn-outline-danger">
                        Delete Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', function (e) {
    const form = this;
    const newPass = document.getElementById('new_password');
    const confirmPass = document.getElementById('confirm_password');

    confirmPass.setCustomValidity('');
    if (newPass.value !== confirmPass.value) {
        confirmPass.setCustomValidity('Passwords do not match');
    }

    if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
    }
    form.classList.add('was-validated');
});
</script>

<?php include '../includes/footer.php'; ?>
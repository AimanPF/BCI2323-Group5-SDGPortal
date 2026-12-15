<?php
require_once '../includes/auth_check.php';
require_once '../includes/db_connect.php';
requireAdmin();

$msg = "";

// DELETE User (Admin)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_user_id'])) {
    $del_id = (int)$_POST['delete_user_id'];
    if ($del_id !== (int)$_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$del_id]);
        $msg = "User deleted successfully.";
    }
}

// SEARCH & FILTER Users
$search = trim($_GET['search'] ?? '');
$role_filter = $_GET['role'] ?? '';

$query = "SELECT user_id, full_name, email, role, phone, created_at FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($role_filter !== '') {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<h3 class="fw-bold text-success mb-3">Admin: Manage Users</h3>
<?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-3">
        <select name="role" class="form-select">
            <option value="">All Roles</option>
            <option value="admin" <?php if ($role_filter === 'admin') echo 'selected'; ?>>Admin</option>
            <option value="user" <?php if ($role_filter === 'user') echo 'selected'; ?>>User</option>
        </select>
    </div>
    <div class="col-md-4">
        <button type="submit" class="btn btn-success">Search / Filter</button>
        <a href="manage_users.php" class="btn btn-secondary">Reset</a>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-bordered table-hover bg-white">
        <thead class="table-success">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Phone</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="6" class="text-center text-muted">No matching user records found.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><span class="badge bg-<?php echo $u['role'] === 'admin' ? 'warning text-dark' : 'primary'; ?>"><?php echo htmlspecialchars($u['role']); ?></span></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                        <td>
                            <?php if ($u['user_id'] !== $_SESSION['user_id']): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Confirm delete user <?php echo htmlspecialchars($u['full_name']); ?>?');">
                                    <input type="hidden" name="delete_user_id" value="<?php echo $u['user_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">(Current Admin)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>

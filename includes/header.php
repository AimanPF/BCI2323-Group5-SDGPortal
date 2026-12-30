<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Group 5 - Community Aid & Food Bank Portal | SDG 2</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- External Custom Stylesheet (Required by Assessment) -->
    <link rel="stylesheet" href="/Group5/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/Group5/index.php">SDG 2 AidPortal (Group 5)</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="/Group5/index.php">Home & SDG</a></li>
                <li class="nav-item"><a class="nav-link" href="/Group5/api/dropoff_map.php">Drop-Off Map</a></li>
                <li class="nav-item"><a class="nav-link" href="/Group5/inventory/index.php">Inventory</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="/Group5/user/profile.php">My Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="/Group5/user/my_requests.php">My Requests</a></li>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link fw-semibold text-warning" href="/Group5/admin/manage_users.php">Manage Users</a></li>
                        <li class="nav-item"><a class="nav-link fw-semibold text-warning" href="/Group5/admin/manage_requests.php">Manage Requests</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><span class="nav-link text-light">Hi, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span></li>
                    <li class="nav-item"><a class="btn btn-outline-light btn-sm ms-2 mt-1" href="/Group5/logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/Group5/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm text-success fw-bold ms-2 mt-1" href="/Group5/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container my-4 flex-grow-1">


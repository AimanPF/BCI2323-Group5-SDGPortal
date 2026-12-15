<?php include 'includes/header.php'; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
<?php endif; ?>

<div class="hero-sdg mb-4">
    <h1 class="display-5 fw-bold">Community Food & Essential Aid Portal</h1>
    <p class="lead">Connecting local donors, volunteers, and families in need to eliminate food waste and hunger.</p>
    <span class="badge bg-warning text-dark fs-6">Aligned with UN SDG 2: Zero Hunger | Group 5</span>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card h-100 p-3">
            <h5 class="fw-bold text-success">The Problem</h5>
            <p>Local community pantries rely on paper logs and scattered chat messages, causing duplicate aid requests and expired food donations.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 p-3">
            <h5 class="fw-bold text-success">Target Users</h5>
            <p>Community donors listing surplus food/goods, registered recipients requesting essentials, and pantry administrators coordinating distribution.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 p-3">
            <h5 class="fw-bold text-success">SDG 2 Contribution</h5>
            <p>Improves food security and equitable resource distribution through real-time inventory tracking, live drop-off maps, and weather-aware collection schedules.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

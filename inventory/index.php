<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../includes/auth_check.php';
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && (($_SESSION['role'] ?? '') === 'admin');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/weather_helper.php';
require_once __DIR__ . '/actions.php';

$csrfToken = ensureCsrfToken();

$conn = getDbConnection();
$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$dropoffHubs = [
    'UMPSA Pekan Campus Food Pantry',
    'Bandar Pekan Community Aid Center',
    'Kuantan Urban Food Bank Hub',
];

$formData = [
    'id'              => '',
    'item_name'       => '',
    'category'        => 'Food',
    'quantity'        => '1',
    'unit'            => 'unit',
    'status'          => 'Available',
    'donor_name'      => '',
    'pickup_location' => $dropoffHubs[0],
    'notes'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isAdmin) {
    $errors[] = 'Access denied. Only administrators can add, edit, or delete inventory items.';
} else {
    handleDonationActions($conn, $formData, $errors);
}

if ($isAdmin && $errors === [] && isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId && $editId > 0) {
        $existing = findDonationItemById($conn, $editId);
        if ($existing !== null) {
            $formData = [
                'id'              => (string) $existing['id'],
                'item_name'       => (string) $existing['item_name'],
                'category'        => (string) $existing['category'],
                'quantity'        => (string) $existing['quantity'],
                'unit'            => (string) $existing['unit'],
                'status'          => (string) $existing['status'],
                'donor_name'      => (string) ($existing['donor_name'] ?? ''),
                'pickup_location' => (string) ($existing['pickup_location'] ?? ''),
                'notes'           => (string) ($existing['notes'] ?? ''),
            ];
        }
    }
}

$currentLoc = $formData['pickup_location'];
$isHub = in_array($currentLoc, $dropoffHubs, true);
$isCustomLoc = ($currentLoc !== '' && !$isHub);
$customText = $isCustomLoc ? preg_replace('/^Pickup:\s*/i', '', $currentLoc) : '';

$filters = sanitizeFilterInput($_GET);
$items = searchDonationItems($conn, $filters);
$weather = fetchWeatherAdvisory(WEATHER_CITY, WEATHER_API_KEY, WEATHER_UNITS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Inventory &amp; Listings Module (HLI 2)</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f6f8fa; color: #1f2328; }
        .container { max-width: 1120px; margin: 0 auto; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .header-bar h1 { margin: 0; }
        .card { background: #fff; border: 1px solid #d0d7de; border-radius: 8px; padding: 18px; margin-bottom: 18px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 14px; }
        .alert-ok { background: #dafbe1; border: 1px solid #2da44e; }
        .alert-warning { background: #fff8c5; border: 1px solid #d4a72c; }
        .alert-danger { background: #ffebe9; border: 1px solid #cf222e; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #8c959f; border-radius: 6px; box-sizing: border-box; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d0d7de; padding: 10px; text-align: left; font-size: 14px; }
        th { background: #f0f3f6; }
        .btn { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-primary { background: #0969da; color: #fff; }
        .btn-danger { background: #cf222e; color: #fff; }
        .btn-secondary { background: #e6edf3; color: #1f2328; }
        .btn-outline { background: #fff; color: #1f2328; border: 1px solid #8c959f; }
        .inline-form { display: inline; }
    </style>
</head>
<body>
<div class="container">
    <div class="header-bar">
        <h1>Donation Inventory &amp; Listings Module (HLI 2)</h1>
        <a href="/Group5/index.php" class="btn btn-outline">&larr; Back to Main Page</a>
    </div>

    <div class="alert alert-<?= e($weather['level']) ?>">
        <strong>Weather &amp; Outdoor Logistics Status:</strong> <?= e($weather['message']) ?>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-ok"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <strong>Validation Errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <div class="card">
        <h2><?= $formData['id'] !== '' ? 'Update Item #' . e($formData['id']) : 'Add New Donation Item' ?></h2>
        <form id="itemForm" method="post" action="" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($formData['id']) ?>">

            <div class="grid">
                <div>
                    <label for="item_name">Item Name *</label>
                    <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($formData['item_name']) ?>">
                </div>
                <div>
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <?php foreach (ALLOWED_CATEGORIES as $category): ?>
                            <option value="<?= e($category) ?>" <?= $formData['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="quantity">Quantity *</label>
                    <input type="number" id="quantity" name="quantity" min="0" step="1" required value="<?= e($formData['quantity']) ?>">
                </div>
                <div>
                    <label for="unit">Unit *</label>
                    <input type="text" id="unit" name="unit" maxlength="30" required value="<?= e($formData['unit']) ?>">
                </div>
                <div>
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <?php foreach (ALLOWED_STATUSES as $status): ?>
                            <option value="<?= e($status) ?>" <?= $formData['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="donor_name">Donor Name</label>
                    <input type="text" id="donor_name" name="donor_name" maxlength="120" value="<?= e($formData['donor_name']) ?>">
                </div>
                <div>
                    <label for="pickup_option">Drop-Off / Pickup Location</label>
                    <select id="pickup_option" onchange="toggleCustomLocation()">
                        <?php foreach ($dropoffHubs as $hub): ?>
                            <option value="<?= e($hub) ?>" <?= $currentLoc === $hub ? 'selected' : '' ?>>
                                <?= e($hub) ?> (Drop-Off)
                            </option>
                        <?php endforeach; ?>
                        <option value="CUSTOM" <?= $isCustomLoc ? 'selected' : '' ?>>
                            Request Pickup (Enter My Location)
                        </option>
                    </select>
                    <div id="custom_location_box" style="margin-top: 6px; <?= $isCustomLoc ? '' : 'display: none;' ?>">
                        <input type="text" id="custom_pickup_input" maxlength="140"
                               placeholder="Enter your pickup address / location..."
                               value="<?= e($customText) ?>">
                    </div>
                    <input type="hidden" name="pickup_location" id="pickup_location_final" value="<?= e($isHub || $isCustomLoc ? $currentLoc : $dropoffHubs[0]) ?>">
                </div>
            </div>
            <div style="margin-top: 12px;">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2"><?= e($formData['notes']) ?></textarea>
            </div>
            <div style="margin-top: 12px;">
                <button type="submit" class="btn btn-primary"><?= $formData['id'] !== '' ? 'Save Changes' : 'Add Item' ?></button>
                <?php if ($formData['id'] !== ''): ?>
                    <a href="index.php" class="btn btn-secondary">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>Donation Catalog</h2>
        <form method="get" action="" class="grid" style="margin-bottom: 12px;">
            <div>
                <label for="q">Keyword</label>
                <input type="text" id="q" name="q" placeholder="e.g. Rice, Masks, Donor" value="<?= e($filters['q']) ?>">
            </div>
            <div>
                <label for="category_filter">Category</label>
                <select id="category_filter" name="category">
                    <option value="">All Categories</option>
                    <?php foreach (ALLOWED_CATEGORIES as $category): ?>
                        <option value="<?= e($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="status_filter">Status</label>
                <select id="status_filter" name="status">
                    <option value="">All Statuses</option>
                    <?php foreach (ALLOWED_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; align-items:flex-end; gap:8px;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>

        <?php if ($items === []): ?>
            <div class="alert alert-warning">No donation records found matching the current search or filter criteria.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Donor / Location</th>
                    <?php if ($isAdmin): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int) $item['id'] ?></td>
                        <td>
                            <strong><?= e($item['item_name']) ?></strong>
                            <?php if (!empty($item['notes'])): ?>
                                <div style="font-size:12px; color:#57606a;"><?= e($item['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($item['category']) ?></td>
                        <td><?= (int) $item['quantity'] ?> <?= e($item['unit']) ?></td>
                        <td><?= e($item['status']) ?></td>
                        <td>
                            <?= e($item['donor_name'] ?? '-') ?><br>
                            <small><?= e($item['pickup_location'] ?? '-') ?></small>
                        </td>
                        <?php if ($isAdmin): ?>
                        <td>
                            <a href="?edit=<?= (int) $item['id'] ?>" class="btn btn-secondary">Edit</a>
                            <form method="post" action="" class="inline-form" data-confirm-delete="true">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdmin): ?>
<script>
function toggleCustomLocation() {
    const select = document.getElementById('pickup_option');
    const customBox = document.getElementById('custom_location_box');
    const customInput = document.getElementById('custom_pickup_input');
    const finalInput = document.getElementById('pickup_location_final');

    if (select.value === 'CUSTOM') {
        customBox.style.display = 'block';
        customInput.focus();
        const val = customInput.value.trim();
        finalInput.value = val ? 'Pickup: ' + val : '';
    } else {
        customBox.style.display = 'none';
        customInput.value = '';
        finalInput.value = select.value;
    }
}

document.getElementById('custom_pickup_input').addEventListener('input', function () {
    const finalInput = document.getElementById('pickup_location_final');
    const val = this.value.trim();
    finalInput.value = val ? 'Pickup: ' + val : '';
});
</script>
<?php endif; ?>
<script src="assets/validation.js"></script>
</body>
</html>
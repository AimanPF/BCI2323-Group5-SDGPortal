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
    'donation_type'   => 'Physical',
    'donor_name'      => '',
    'pickup_location' => $dropoffHubs[0],
    'notes'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $isEditSave = ($postAction === 'save' && !empty($_POST['id']));

    if (!$isLoggedIn) {
        $errors[] = 'Please log in to submit a donation.';
    } elseif (($postAction === 'delete' || $isEditSave) && !$isAdmin) {
        $errors[] = 'Access denied. Only administrators can edit or delete inventory items.';
    } else {
        handleDonationActions($conn, $formData, $errors);
    }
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
                'donation_type'   => (string) ($existing['donation_type'] ?? 'Physical'),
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
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .badge-physical { background: #e6edf3; color: #1f2328; }
        .badge-payment { background: #ddf4ff; color: #0969da; }
        .badge-pending { background: #fff8c5; color: #735c0f; }
        .badge-verified { background: #dafbe1; color: #1a7f37; }
        .badge-rejected { background: #ffebe9; color: #cf222e; }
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

    <?php if ($isLoggedIn): ?>
    <div class="card">
        <h2><?= $formData['id'] !== '' ? 'Update Item #' . e($formData['id']) : 'Add New Donation Item' ?></h2>
        <form id="itemForm" method="post" action="" enctype="multipart/form-data" novalidate>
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
                    <label for="donation_type">Donation Method *</label>
                    <select id="donation_type" name="donation_type" required onchange="togglePaymentBox()">
                        <option value="Physical" <?= $formData['donation_type'] === 'Physical' ? 'selected' : '' ?>>Physical Item (Drop-Off / Pickup)</option>
                        <option value="Payment" <?= $formData['donation_type'] === 'Payment' ? 'selected' : '' ?>>Payment / Sponsored Purchase (Staff Buys)</option>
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
                <div>
                    <label for="proof_file">Proof of Receipt / Payment (JPG, PNG, PDF)</label>
                    <input type="file" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf">
                </div>
            </div>

            <div id="payment_info_box" style="display: <?= $formData['donation_type'] === 'Payment' ? 'block' : 'none' ?>; background: #f0f9ff; border: 1px solid #0969da; border-radius: 6px; padding: 14px; margin-top: 12px;">
                <strong>Payment Details (Sponsored Purchase — Demo Mode)</strong>
                <p style="margin: 6px 0; font-size: 13px;">
                    Transfer via DuitNow QR or Online Banking (or proceed to the simulated Mock FPX page on submit) and upload your receipt/payment slip above so staff can verify and purchase the item.
                </p>
                <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                    <img src="/Group5/assets/duitnow_qr.png" alt="DuitNow QR Code"
                         style="width: 140px; height: 140px; object-fit: contain; border: 1px solid #d0d7de; border-radius: 6px; background: #fff; padding: 4px;">
                    <div style="font-size: 14px;">
                        <div><strong>Bank:</strong> Maybank (Demo Account)</div>
                        <div><strong>Account Name:</strong> SDG 2 AidPortal Group 5</div>
                        <div><strong>Account No:</strong> 1234 5678 9012</div>
                        <div style="color: #57606a; font-size: 12px; margin-top: 4px;">
                            *Reference: Item Name + Your Name
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 12px;">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2"><?= e($formData['notes']) ?></textarea>
            </div>
            <div style="margin-top: 12px;">
                <button type="submit" class="btn btn-primary"><?= $formData['id'] !== '' ? 'Save Changes' : 'Submit Donation' ?></button>
                <?php if ($formData['id'] !== ''): ?>
                    <a href="index.php" class="btn btn-secondary">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="alert alert-warning">
        Want to donate an item or sponsor a purchase?
        <a href="/Group5/login.php" style="font-weight: 600;">Log in here</a> to submit a donation with proof.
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
                    <th>Status / Verification</th>
                    <th>Donor / Location</th>
                    <?php if ($isAdmin): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item):
                    $dType = $item['donation_type'] ?? 'Physical';
                    $vStatus = $item['verification_status'] ?? 'Pending';
                    $vClass = strtolower($vStatus);
                ?>
                    <tr>
                        <td><?= (int) $item['id'] ?></td>
                        <td>
                            <strong><?= e($item['item_name']) ?></strong>
                            <span class="badge <?= $dType === 'Payment' ? 'badge-payment' : 'badge-physical' ?>"><?= e($dType) ?></span>
                            <?php if (!empty($item['notes'])): ?>
                                <div style="font-size:12px; color:#57606a;"><?= e($item['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($item['category']) ?></td>
                        <td><?= (int) $item['quantity'] ?> <?= e($item['unit']) ?></td>
                        <td>
                            <?= e($item['status']) ?><br>
                            <span class="badge badge-<?= e($vClass) ?>"><?= e($vStatus) ?></span>
                            <?php if ($isAdmin && !empty($item['proof_file'])): ?>
                                <div><a href="/Group5/<?= e($item['proof_file']) ?>" target="_blank" style="font-size:12px;">View Proof</a></div>
                            <?php endif; ?>
                        </td>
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

<?php if ($isLoggedIn): ?>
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

function togglePaymentBox() {
    const payBox = document.getElementById('payment_info_box');
    const select = document.getElementById('donation_type');
    payBox.style.display = (select.value === 'Payment') ? 'block' : 'none';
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
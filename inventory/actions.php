<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/repository.php';

function handleDonationActions(mysqli $conn, array &$formData, array &$errors): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token (CSRF check failed). Please refresh and try again.';
        return;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$deleteId || $deleteId <= 0) {
            $errors[] = 'Invalid item ID for deletion.';
            return;
        }

        deleteDonationItem($conn, $deleteId);
        $_SESSION['flash_success'] = 'Donation item deleted successfully.';

        $filters = sanitizeFilterInput($_GET);
        $queryString = http_build_query(array_filter($filters));
        header('Location: index.php' . ($queryString !== '' ? '?' . $queryString : ''));
        exit;
    }

    if ($action === 'save') {
        $formData = sanitizeItemInput($_POST);

        // Preserve donation_type (defaults to Physical if invalid)
        $donationType = (($_POST['donation_type'] ?? 'Physical') === 'Payment') ? 'Payment' : 'Physical';
        $formData['donation_type'] = $donationType;

        $errors = validateItemInput($formData);

        // Handle optional proof upload (JPG, PNG, PDF, max 2MB)
        $proofPath = null;
        if (!empty($_FILES['proof_file']['name']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
            $allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
            $ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
            $maxSize = 2 * 1024 * 1024;

            if (in_array($ext, $allowedExt, true) && $_FILES['proof_file']['size'] <= $maxSize) {
                $uploadDir = __DIR__ . '/../uploads/proofs/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = 'proof_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $uploadDir . $fileName)) {
                    $proofPath = 'uploads/proofs/' . $fileName;
                }
            } else {
                $errors[] = 'Proof file must be JPG, PNG, or PDF (max 2MB).';
            }
        }
        $formData['proof_file'] = $proofPath;

        if ($errors !== []) {
            return; // Keep valid user inputs in $formData
        }

        $editId = $formData['id'] !== '' ? (int) $formData['id'] : 0;

        if ($editId > 0) {
            updateDonationItem($conn, $editId, $formData);
            $_SESSION['flash_success'] = 'Donation item updated successfully.';
            header('Location: index.php');
            exit;
        } else {
            $isAdmin = (($_SESSION['role'] ?? '') === 'admin');
            $formData['verification_status'] = $isAdmin ? 'Verified' : 'Pending';

            $newItemId = createDonationItem($conn, $formData);

            if ($newItemId > 0 && $donationType === 'Payment' && $proofPath === null) {
                header('Location: /Group5/inventory/mock_payment.php?item_id=' . $newItemId);
                exit;
            }

            $_SESSION['flash_success'] = 'New donation item created successfully.';
            header('Location: index.php');
            exit;
        }
    }

    $errors[] = 'Unsupported action requested.';
}
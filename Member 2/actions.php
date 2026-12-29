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
        $errors = validateItemInput($formData);

        if ($errors !== []) {
            return; // Keep valid user inputs in $formData
        }

        $editId = $formData['id'] !== '' ? (int) $formData['id'] : 0;

        if ($editId > 0) {
            updateDonationItem($conn, $editId, $formData);
            $_SESSION['flash_success'] = 'Donation item updated successfully.';
        } else {
            createDonationItem($conn, $formData);
            $_SESSION['flash_success'] = 'New donation item created successfully.';
        }

        header('Location: index.php');
        exit;
    }

    $errors[] = 'Unsupported action requested.';
}
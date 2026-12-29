<?php
declare(strict_types=1);

const ALLOWED_CATEGORIES = ['Food', 'Hygiene', 'Clothing', 'Medical', 'Other'];
const ALLOWED_STATUSES   = ['Available', 'Reserved', 'Distributed'];

function ensureCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeItemInput(array $source): array
{
    $editId = filter_var($source['id'] ?? null, FILTER_VALIDATE_INT);

    return [
        'id'              => ($editId !== false && $editId > 0) ? (string) $editId : '',
        'item_name'       => trim((string) ($source['item_name'] ?? '')),
        'category'        => (string) ($source['category'] ?? 'Other'),
        'quantity'        => trim((string) ($source['quantity'] ?? '')),
        'unit'            => trim((string) ($source['unit'] ?? 'unit')),
        'status'          => (string) ($source['status'] ?? 'Available'),
        'donor_name'      => trim((string) ($source['donor_name'] ?? '')),
        'pickup_location' => trim((string) ($source['pickup_location'] ?? '')),
        'notes'           => trim((string) ($source['notes'] ?? '')),
    ];
}

function validateItemInput(array $data): array
{
    $errors = [];

    if ($data['item_name'] === '' || mb_strlen($data['item_name']) > 150) {
        $errors[] = 'Item name is required (maximum 150 characters).';
    }
    if (!in_array($data['category'], ALLOWED_CATEGORIES, true)) {
        $errors[] = 'Invalid item category.';
    }
    if (!ctype_digit($data['quantity']) || (int) $data['quantity'] < 0) {
        $errors[] = 'Quantity must be an integer of 0 or greater.';
    }
    if ($data['unit'] === '' || mb_strlen($data['unit']) > 30) {
        $errors[] = 'Unit is required (maximum 30 characters).';
    }
    if (!in_array($data['status'], ALLOWED_STATUSES, true)) {
        $errors[] = 'Invalid item status.';
    }
    if (mb_strlen($data['donor_name']) > 120) {
        $errors[] = 'Donor name must not exceed 120 characters.';
    }
    if (mb_strlen($data['pickup_location']) > 150) {
        $errors[] = 'Pickup location must not exceed 150 characters.';
    }

    return $errors;
}

function sanitizeFilterInput(array $source): array
{
    $category = (string) ($source['category'] ?? '');
    $status   = (string) ($source['status'] ?? '');

    return [
        'q'        => trim((string) ($source['q'] ?? '')),
        'category' => in_array($category, ALLOWED_CATEGORIES, true) ? $category : '',
        'status'   => in_array($status, ALLOWED_STATUSES, true) ? $status : '',
    ];
}
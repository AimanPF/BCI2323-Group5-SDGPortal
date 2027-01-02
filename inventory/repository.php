<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

function findDonationItemById(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT * FROM donation_items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function searchDonationItems(mysqli $conn, array $filters): array
{
    $whereClauses = [];
    $params = [];
    $types = '';

    if ($filters['q'] !== '') {
        $whereClauses[] = '(item_name LIKE ? OR donor_name LIKE ? OR pickup_location LIKE ? OR notes LIKE ?)';
        $pattern = '%' . $filters['q'] . '%';
        $params[] = $pattern;
        $params[] = $pattern;
        $params[] = $pattern;
        $params[] = $pattern;
        $types .= 'ssss';
    }

    if ($filters['category'] !== '') {
        $whereClauses[] = 'category = ?';
        $params[] = $filters['category'];
        $types .= 's';
    }

    if ($filters['status'] !== '') {
        $whereClauses[] = 'status = ?';
        $params[] = $filters['status'];
        $types .= 's';
    }

    $sql = 'SELECT * FROM donation_items';
    if ($whereClauses !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
    }
    $sql .= ' ORDER BY updated_at DESC, id DESC';

    $stmt = $conn->prepare($sql);
    if ($params !== []) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

function createDonationItem(mysqli $conn, array $data): int
{
    $qty = (int) $data['quantity'];
    $donor = $data['donor_name'] !== '' ? $data['donor_name'] : null;
    $location = $data['pickup_location'] !== '' ? $data['pickup_location'] : null;
    $notes = $data['notes'] !== '' ? $data['notes'] : null;
    $donationType = ($data['donation_type'] ?? 'Physical') === 'Payment' ? 'Payment' : 'Physical';
    $proofFile = $data['proof_file'] ?? null;
    $verificationStatus = $data['verification_status'] ?? 'Pending';

    $stmt = $conn->prepare(
        'INSERT INTO donation_items
         (item_name, category, quantity, unit, status, donation_type, proof_file, verification_status, donor_name, pickup_location, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssissssssss',
        $data['item_name'],
        $data['category'],
        $qty,
        $data['unit'],
        $data['status'],
        $donationType,
        $proofFile,
        $verificationStatus,
        $donor,
        $location,
        $notes
    );
    $stmt->execute();
    $insertId = (int) $conn->insert_id;
    $stmt->close();

    return $insertId;
}

function updateDonationItem(mysqli $conn, int $id, array $data): bool
{
    $qty = (int) $data['quantity'];
    $donor = $data['donor_name'] !== '' ? $data['donor_name'] : null;
    $location = $data['pickup_location'] !== '' ? $data['pickup_location'] : null;
    $notes = $data['notes'] !== '' ? $data['notes'] : null;
    $donationType = ($data['donation_type'] ?? 'Physical') === 'Payment' ? 'Payment' : 'Physical';
    $proofFile = $data['proof_file'] ?? null;

    if ($proofFile !== null) {
        $stmt = $conn->prepare(
            'UPDATE donation_items
             SET item_name = ?, category = ?, quantity = ?, unit = ?, status = ?,
                 donation_type = ?, proof_file = ?, donor_name = ?, pickup_location = ?, notes = ?
             WHERE id = ?'
        );
        $stmt->bind_param(
            'ssisssssssi',
            $data['item_name'],
            $data['category'],
            $qty,
            $data['unit'],
            $data['status'],
            $donationType,
            $proofFile,
            $donor,
            $location,
            $notes,
            $id
        );
    } else {
        $stmt = $conn->prepare(
            'UPDATE donation_items
             SET item_name = ?, category = ?, quantity = ?, unit = ?, status = ?,
                 donation_type = ?, donor_name = ?, pickup_location = ?, notes = ?
             WHERE id = ?'
        );
        $stmt->bind_param(
            'ssissssssi',
            $data['item_name'],
            $data['category'],
            $qty,
            $data['unit'],
            $data['status'],
            $donationType,
            $donor,
            $location,
            $notes,
            $id
        );
    }

    $stmt->execute();
    $affected = $stmt->affected_rows >= 0;
    $stmt->close();

    return $affected;
}

function deleteDonationItem(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('DELETE FROM donation_items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();

    return $deleted;
}
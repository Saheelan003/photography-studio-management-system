<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT reference_image FROM customers WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
    if ($row['reference_image'] && file_exists(__DIR__ . '/../uploads/customers/' . $row['reference_image'])) {
        unlink(__DIR__ . '/../uploads/customers/' . $row['reference_image']);
    }
    $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    $stmt->execute([$id]);
}

header('Location: index.php?msg=' . urlencode('Customer deleted.'));
exit;

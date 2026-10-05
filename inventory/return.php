<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0); // equipment id

$stmt = $pdo->prepare("
    SELECT id FROM equipment_allocations WHERE equipment_id = ? AND status = 'assigned' ORDER BY id DESC LIMIT 1
");
$stmt->execute([$id]);
$allocation = $stmt->fetch();

$pdo->beginTransaction();
if ($allocation) {
    $stmt = $pdo->prepare("UPDATE equipment_allocations SET status = 'returned', returned_date = NOW() WHERE id = ?");
    $stmt->execute([$allocation['id']]);
}
$stmt = $pdo->prepare("UPDATE equipment SET status = 'available' WHERE id = ?");
$stmt->execute([$id]);
$pdo->commit();

header('Location: index.php?msg=' . urlencode('Equipment marked as returned and available again.'));
exit;

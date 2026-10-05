<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);

$check = $pdo->prepare("SELECT COUNT(*) c FROM bookings WHERE package_id = ?");
$check->execute([$id]);
if ($check->fetch()['c'] > 0) {
    header('Location: index.php?msg=' . urlencode('Cannot delete: this package has existing bookings. Mark it inactive instead.'));
    exit;
}

$stmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
$stmt->execute([$id]);

header('Location: index.php?msg=' . urlencode('Package deleted.'));
exit;

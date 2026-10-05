<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT status FROM packages WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { die('Package not found.'); }

$new_status = $row['status'] === 'active' ? 'inactive' : 'active';
$stmt = $pdo->prepare("UPDATE packages SET status = ? WHERE id = ?");
$stmt->execute([$new_status, $id]);

header('Location: index.php?msg=' . urlencode("Package marked as $new_status."));
exit;

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php?msg=' . urlencode('Invalid equipment.'));
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM equipment WHERE id = ?');
    $stmt->execute([$id]);
    $message = $stmt->rowCount() ? 'Equipment deleted.' : 'Equipment not found.';
} catch (PDOException $e) {
    $message = 'Equipment could not be deleted.';
}

header('Location: index.php?msg=' . urlencode($message));
exit;

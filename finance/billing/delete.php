<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php?msg=' . urlencode('Invalid invoice.'));
    exit;
}

$stmt = $pdo->prepare('DELETE FROM invoices WHERE id = ?');
$stmt->execute([$id]);

header('Location: index.php?msg=' . urlencode($stmt->rowCount() ? 'Invoice deleted.' : 'Invoice not found.'));
exit;

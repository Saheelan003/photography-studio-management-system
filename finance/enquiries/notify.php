<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM enquiries WHERE id = ?");
$stmt->execute([$id]);
$enquiry = $stmt->fetch();
if (!$enquiry) { die('Enquiry not found.'); }

// In production this would send an SMS/email via a provider (e.g. Twilio, SMTP).
// For now we record the notification by updating the enquiry status.
$stmt = $pdo->prepare("UPDATE enquiries SET status = 'notified' WHERE id = ?");
$stmt->execute([$id]);

header('Location: index.php?msg=' . urlencode("Customer {$enquiry['customer_name']} notified about availability (token {$enquiry['token']})."));
exit;

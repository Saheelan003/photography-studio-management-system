<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
requireAdmin();
$pdo = getDB();

$booking_id = (int)($_GET['booking_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT b.id, p.price FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();
if (!$booking) { die('Booking not found.'); }

$check = $pdo->prepare("SELECT COUNT(*) c FROM invoices WHERE booking_id = ?");
$check->execute([$booking_id]);
if ($check->fetch()['c'] > 0) {
    header('Location: index.php?msg=' . urlencode('This booking already has an invoice.'));
    exit;
}

$invoice_number = 'INV-' . date('Ymd') . '-' . str_pad($booking_id, 4, '0', STR_PAD_LEFT);
$amount = $booking['price'];

$stmt = $pdo->prepare("INSERT INTO invoices (booking_id, invoice_number, amount, discount, total, payment_status)
                        VALUES (?, ?, ?, 0, ?, 'unpaid')");
$stmt->execute([$booking_id, $invoice_number, $amount, $amount]);

header('Location: index.php?msg=' . urlencode("Invoice $invoice_number generated."));
exit;

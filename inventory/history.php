<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
$pdo = getDB();

$page_title = 'Allocation History';
$active = 'inventory_history';
$nav_depth = 1;

$history = $pdo->query("
    SELECT a.*, e.name AS equipment_name, e.type, c.name AS customer_name, b.booking_date
    FROM equipment_allocations a
    JOIN equipment e ON e.id = a.equipment_id
    JOIN bookings b ON b.id = a.booking_id
    JOIN customers c ON c.id = b.customer_id
    ORDER BY a.assigned_date DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1>Equipment Allocation History</h1>

<?php $search_placeholder = 'Search history by equipment, customer, date, status...'; require __DIR__ . '/../includes/search.php'; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Equipment</th><th>Type</th><th>Booking Customer</th><th>Booking Date</th><th>Assigned On</th><th>Returned On</th><th>Status</th>
    </tr>
    <?php foreach ($history as $h): ?>
    <tr>
      <td><?= htmlspecialchars($h['equipment_name']) ?></td>
      <td><?= ucfirst($h['type']) ?></td>
      <td><?= htmlspecialchars($h['customer_name']) ?></td>
      <td><?= date('d M Y', strtotime($h['booking_date'])) ?></td>
      <td><?= date('d M Y h:i A', strtotime($h['assigned_date'])) ?></td>
      <td><?= $h['returned_date'] ? date('d M Y h:i A', strtotime($h['returned_date'])) : '<span style="color:#bbb;">Not yet</span>' ?></td>
      <td><span class="status-pill status-<?= $h['status'] ?>"><?= $h['status'] ?></span></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($history)): ?>
      <tr><td colspan="7" style="text-align:center;color:#999;">No allocation history yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

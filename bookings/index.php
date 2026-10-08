<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
$pdo = getDB();

$page_title = 'Bookings';
$active = 'bookings';
$nav_depth = 1;

$bookings = $pdo->query("
    SELECT b.*, c.name AS customer_name, c.phone AS customer_phone, p.name AS package_name
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    JOIN packages p ON p.id = b.package_id
    ORDER BY b.booking_date DESC, b.booking_time DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Bookings</h1>
  <div style="display:flex;gap:8px;align-items:center;">
    <a href="print_report.php" target="_blank" class="btn btn-secondary">🖨 Print Report</a>
    <?php if (isAdmin()): ?>
      <a href="add.php" class="btn btn-primary">+ New Booking</a>
    <?php endif; ?>
  </div>
</div>

<?php $search_placeholder = 'Search bookings by customer, package, location, photographer, status...'; require __DIR__ . '/../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Customer</th><th>Package</th><th>Date & Time</th><th>Location</th><th>Photographer</th><th>Status</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($bookings as $b): ?>
    <tr>
      <td><?= htmlspecialchars($b['customer_name']) ?><br><small style="color:#999;"><?= htmlspecialchars($b['customer_phone']) ?></small></td>
      <td><?= htmlspecialchars($b['package_name']) ?></td>
      <td><?= date('d M Y', strtotime($b['booking_date'])) ?> at <?= date('h:i A', strtotime($b['booking_time'])) ?></td>
      <td><?= htmlspecialchars($b['location']) ?></td>
      <td><?= $b['photographer_name'] ? htmlspecialchars($b['photographer_name']) : '<span style="color:#bbb;">Unassigned</span>' ?></td>
      <td><span class="status-pill status-<?= $b['status'] ?>"><?= $b['status'] ?></span></td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 100px 90px;">
        <a class="btn btn-secondary" href="edit.php?id=<?= $b['id'] ?>">Edit</a>
        <a class="btn btn-secondary" href="assign.php?id=<?= $b['id'] ?>">Assign</a>
        <?php if (!in_array($b['status'], ['completed','cancelled'])): ?>
          <a class="btn btn-success" href="complete.php?id=<?= $b['id'] ?>" onclick="return confirm('Mark this booking as completed?')">Complete</a>
          <a class="btn btn-danger" href="cancel.php?id=<?= $b['id'] ?>" onclick="return confirm('Cancel this booking?')">Cancel</a>
        <?php endif; ?>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($bookings)): ?>
      <tr><td colspan="7" style="text-align:center;color:#999;">No bookings yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

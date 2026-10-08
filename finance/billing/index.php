<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
$pdo = getDB();

$page_title = 'Billing';
$active = 'billing';
$nav_depth = 2;

$invoices = $pdo->query("
    SELECT i.*, b.booking_date, b.location, c.name AS customer_name, p.name AS package_name
    FROM invoices i
    JOIN bookings b ON b.id = i.booking_id
    JOIN customers c ON c.id = b.customer_id
    JOIN packages p ON p.id = b.package_id
    ORDER BY i.created_at DESC
")->fetchAll();

// Bookings that don't have an invoice yet, so Admin can generate one
$uninvoiced = $pdo->query("
    SELECT b.id, b.booking_date, c.name AS customer_name, p.name AS package_name, p.price
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    JOIN packages p ON p.id = b.package_id
    LEFT JOIN invoices i ON i.booking_id = b.id
    WHERE i.id IS NULL AND b.status != 'cancelled'
    ORDER BY b.booking_date DESC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Billing / Invoices</h1>
  <a href="print_report.php" target="_blank" class="btn btn-secondary">🖨 Print Report</a>
</div>

<?php $search_placeholder = 'Search invoices by number, customer, package, status...'; require __DIR__ . '/../../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<?php if (isAdmin() && !empty($uninvoiced)): ?>
<div class="card-box">
  <h2 style="margin-bottom:12px;font-size:1.1rem;">Bookings Awaiting Invoice</h2>
  <table>
    <tr><th>Customer</th><th>Package</th><th>Date</th><th>Package Price</th><th></th></tr>
    <?php foreach ($uninvoiced as $u): ?>
    <tr>
      <td><?= htmlspecialchars($u['customer_name']) ?></td>
      <td><?= htmlspecialchars($u['package_name']) ?></td>
      <td><?= date('d M Y', strtotime($u['booking_date'])) ?></td>
      <td>LKR <?= number_format($u['price'],2) ?></td>
      <td><a class="btn btn-primary" href="generate_invoice.php?booking_id=<?= $u['id'] ?>">Generate Invoice</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>

<div class="card-box">
  <h2 style="margin-bottom:12px;font-size:1.1rem;">Invoices</h2>
  <table>
    <tr>
      <th>Invoice #</th><th>Customer</th><th>Package</th><th>Amount</th><th>Discount</th><th>Total</th><th>Payment Status</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($invoices as $i): ?>
    <tr>
      <td><b><?= htmlspecialchars($i['invoice_number']) ?></b></td>
      <td><?= htmlspecialchars($i['customer_name']) ?></td>
      <td><?= htmlspecialchars($i['package_name']) ?></td>
      <td>LKR <?= number_format($i['amount'],2) ?></td>
      <td>LKR <?= number_format($i['discount'],2) ?></td>
      <td><b>LKR <?= number_format($i['total'],2) ?></b></td>
      <td><span class="status-pill status-<?= $i['payment_status'] ?>"><?= $i['payment_status'] ?></span></td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 100px 150px 90px;">
        <a class="btn btn-secondary" href="apply_discount.php?id=<?= $i['id'] ?>">Discount</a>
        <a class="btn btn-warning" href="update_payment.php?id=<?= $i['id'] ?>">Payment Status</a>
        <a class="btn btn-danger" href="delete.php?id=<?= $i['id'] ?>" onclick="return confirm('Delete this invoice? This action cannot be undone.')">Delete</a>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($invoices)): ?>
      <tr><td colspan="8" style="text-align:center;color:#999;">No invoices yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>

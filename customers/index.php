<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
$pdo = getDB();

$page_title = 'Customers';
$active = 'customers';
$nav_depth = 1;

$customers = $pdo->query("SELECT * FROM customers ORDER BY created_at DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Customers</h1>
  <div style="display:flex;gap:8px;align-items:center;">
    <a href="print_report.php" target="_blank" class="btn btn-secondary">🖨 Print Report</a>
    <?php if (isAdmin()): ?>
      <a href="add.php" class="btn btn-primary">+ Add Customer</a>
    <?php endif; ?>
  </div>
</div>

<?php $search_placeholder = 'Search customers by name, phone, email, address...'; require __DIR__ . '/../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Reference</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($customers as $c): ?>
    <tr>
      <td>
        <?php if ($c['reference_image']): ?>
          <img src="../uploads/customers/<?= htmlspecialchars($c['reference_image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:50%;">
        <?php else: ?>
          <span style="color:#bbb;">—</span>
        <?php endif; ?>
      </td>
      <td><?= htmlspecialchars($c['name']) ?></td>
      <td><?= htmlspecialchars($c['phone']) ?></td>
      <td><?= htmlspecialchars($c['email']) ?></td>
      <td><?= htmlspecialchars($c['address']) ?></td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 66px 80px;">
        <a class="btn btn-secondary" href="edit.php?id=<?= $c['id'] ?>">Edit</a>
        <a class="btn btn-danger" href="delete.php?id=<?= $c['id'] ?>"
           onclick="return confirm('Delete this customer permanently?')">Delete</a>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($customers)): ?>
      <tr><td colspan="6" style="text-align:center;color:#999;">No customers yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

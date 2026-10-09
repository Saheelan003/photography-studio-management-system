<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
$pdo = getDB();

$page_title = 'Equipment';
$active = 'inventory';
$nav_depth = 1;

$equipment = $pdo->query("SELECT * FROM equipment ORDER BY created_at DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Equipment Inventory</h1>
  <div style="display:flex;gap:8px;align-items:center;">
    <a href="print_report.php" target="_blank" class="btn btn-secondary">🖨 Print Report</a>
    <?php if (isAdmin()): ?>
      <a href="add.php" class="btn btn-primary">+ Add Equipment</a>
    <?php endif; ?>
  </div>
</div>

<?php $search_placeholder = 'Search equipment by name, type, status...'; require __DIR__ . '/../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Name</th>
<th>Type</th>
<th>Quantity</th>
<th>Status</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($equipment as $eq): ?>
    <tr>
      <td><?= htmlspecialchars($eq['name']) ?></td>
<td><?= ucfirst($eq['type']) ?></td>
<td><?= (int)($eq['quantity'] ?? 1) ?></td>
<td>
  <span class="status-pill status-<?= htmlspecialchars($eq['status']) ?>">
    <?= htmlspecialchars($eq['status']) ?>
  </span>
</td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 180px 110px 90px;">
        <?php if ($eq['status'] === 'available'): ?>
          <a class="btn btn-secondary" href="assign.php?id=<?= $eq['id'] ?>">Assign to Booking</a>
        <?php elseif ($eq['status'] === 'assigned'): ?>
          <a class="btn btn-success" href="return.php?id=<?= $eq['id'] ?>" onclick="return confirm('Mark this equipment as returned?')">Mark Returned</a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
        <a class="btn btn-warning" href="update_status.php?id=<?= $eq['id'] ?>">Set Status</a>
        <a class="btn btn-danger" href="delete.php?id=<?= $eq['id'] ?>" onclick="return confirm('Delete this equipment? This action cannot be undone.')">Delete</a>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($equipment)): ?>
      <tr><td colspan="4" style="text-align:center;color:#999;">No equipment yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

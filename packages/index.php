<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
$pdo = getDB();

$page_title = 'Photoshoot Packages';
$active = 'packages';
$nav_depth = 1;

$packages = $pdo->query("SELECT * FROM packages ORDER BY created_at DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Photoshoot Packages</h1>
  <div style="display:flex;gap:8px;align-items:center;">
    <a href="print_report.php" target="_blank" class="btn btn-secondary">🖨 Print Report</a>
    <?php if (isAdmin()): ?>
      <a href="add.php" class="btn btn-primary">+ Add New Package</a>
    <?php endif; ?>
  </div>
</div>

<?php $search_placeholder = 'Search packages by name, price, duration, status...'; require __DIR__ . '/../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Name</th><th>Price (LKR)</th><th>Duration</th><th>Status</th><th>Created</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($packages as $p): ?>
    <tr>
      <td><?= htmlspecialchars($p['name']) ?></td>
      <td><?= number_format($p['price'], 2) ?></td>
      <td><?= htmlspecialchars($p['duration']) ?></td>
      <td><span class="status-pill status-<?= $p['status'] ?>"><?= $p['status'] ?></span></td>
      <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 66px 110px 80px;">
        <a class="btn btn-secondary" href="edit.php?id=<?= $p['id'] ?>">Edit</a>
        <a class="btn btn-warning" href="toggle_status.php?id=<?= $p['id'] ?>"
           onclick="return confirm('Mark this package as <?= $p['status']==='active' ? 'inactive' : 'active' ?>?')">
          <?= $p['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
        </a>
        <a class="btn btn-danger" href="delete.php?id=<?= $p['id'] ?>"
           onclick="return confirm('Delete this package permanently? This cannot be undone.')">Delete</a>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($packages)): ?>
      <tr><td colspan="6" style="text-align:center;color:#999;">No packages yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

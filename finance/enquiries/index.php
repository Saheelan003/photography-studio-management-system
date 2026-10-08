<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
$pdo = getDB();

$page_title = 'Enquiries';
$active = 'enquiries';
$nav_depth = 2;

$enquiries = $pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="top-actions">
  <h1 style="margin:0;">Customer Enquiries</h1>
  <?php if (isAdmin()): ?>
    <a href="add.php" class="btn btn-primary">+ Record Enquiry</a>
  <?php endif; ?>
</div>

<?php $search_placeholder = 'Search enquiries by token, customer, contact, message, status...'; require __DIR__ . '/../../includes/search.php'; ?>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Editing is restricted to Admin accounts.</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card-box">
  <table>
    <tr>
      <th>Token</th><th>Customer</th><th>Contact</th><th>Message</th><th>Status</th>
      <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($enquiries as $e): ?>
    <tr>
      <td><b><?= htmlspecialchars($e['token']) ?></b></td>
      <td><?= htmlspecialchars($e['customer_name']) ?></td>
      <td><?= htmlspecialchars($e['phone']) ?><br><small style="color:#999;"><?= htmlspecialchars($e['email']) ?></small></td>
      <td><?= htmlspecialchars(mb_strimwidth($e['message'] ?? '', 0, 60, '...')) ?></td>
      <td><span class="status-pill status-<?= $e['status'] ?>"><?= str_replace('_',' ',$e['status']) ?></span></td>
      <?php if (isAdmin()): ?>
      <td class="actions-cell"><div class="actions-inner" style="grid-template-columns: 130px 90px 80px;">
        <a class="btn btn-secondary" href="update_status.php?id=<?= $e['id'] ?>">Update Status</a>
        <a class="btn btn-warning" href="notify.php?id=<?= $e['id'] ?>" onclick="return confirm('Notify this customer about availability?')">Notify</a>
        <a class="btn btn-danger" href="delete.php?id=<?= $e['id'] ?>" onclick="return confirm('Delete this enquiry?')">Delete</a>
      </div></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($enquiries)): ?>
      <tr><td colspan="6" style="text-align:center;color:#999;">No enquiries yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>

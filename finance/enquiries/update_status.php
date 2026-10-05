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

$statuses = ['new', 'availability_pending', 'notified', 'converted', 'closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    if (in_array($status, $statuses)) {
        $stmt = $pdo->prepare("UPDATE enquiries SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        header('Location: index.php?msg=' . urlencode('Enquiry status updated.'));
        exit;
    }
}

$page_title = 'Update Enquiry Status';
$active = 'enquiries';
$nav_depth = 2;
require __DIR__ . '/../../includes/header.php';
?>

<h1>Update Enquiry Status</h1>

<div class="card-box" style="max-width:500px;">
  <p style="margin-bottom:14px;"><b>Token:</b> <?= htmlspecialchars($enquiry['token']) ?> &nbsp;|&nbsp; <b>Customer:</b> <?= htmlspecialchars($enquiry['customer_name']) ?></p>

  <form method="post">
    <label>Status</label>
    <select name="status" required>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= $s ?>" <?= $s===$enquiry['status']?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Update Status</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>

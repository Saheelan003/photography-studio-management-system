<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM equipment WHERE id = ?");
$stmt->execute([$id]);
$equipment = $stmt->fetch();
if (!$equipment) { die('Equipment not found.'); }

$statuses = ['available', 'assigned', 'maintenance'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    if (in_array($status, $statuses)) {
        $stmt = $pdo->prepare("UPDATE equipment SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        header('Location: index.php?msg=' . urlencode('Equipment status updated.'));
        exit;
    }
}

$page_title = 'Update Equipment Status';
$active = 'inventory';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Update Equipment Availability Status</h1>

<div class="card-box" style="max-width:450px;">
  <p style="margin-bottom:14px;"><b>Equipment:</b> <?= htmlspecialchars($equipment['name']) ?></p>

  <form method="post">
    <label>Status</label>
    <select name="status" required>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= $s ?>" <?= $s===$equipment['status']?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Update Status</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

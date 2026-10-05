<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$types = ['camera','lens','light','tripod','audio','other'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';

    if ($name === '') $errors[] = 'Equipment name is required.';
    if (!in_array($type, $types)) $errors[] = 'Please select a valid type.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO equipment (name, type, status) VALUES (?, ?, 'available')");
        $stmt->execute([$name, $type]);
        header('Location: index.php?msg=' . urlencode('Equipment added successfully.'));
        exit;
    }
}

$page_title = 'Add Equipment';
$active = 'inventory';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Add Equipment</h1>

<div class="card-box" style="max-width:500px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <label>Equipment Name</label>
    <input type="text" name="name" placeholder="e.g. Canon EOS R5" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>

    <label>Type</label>
    <select name="type" required>
      <option value="">-- Select type --</option>
      <?php foreach ($types as $t): ?>
        <option value="<?= $t ?>"><?= ucfirst($t) ?></option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Save Equipment</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/validation.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$id]);
$package = $stmt->fetch();
if (!$package) { die('Package not found.'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = $_POST['price'] ?? '';
    $duration = trim($_POST['duration'] ?? '');

    if ($name === '') $errors[] = 'Package name is required.';
    elseif ($name !== $package['name'] && !is_letters_spaces($name)) $errors[] = 'Package name can contain letters and spaces only (no numbers or symbols).';
    if (!is_numeric($price) || $price <= 0) $errors[] = 'Price must be a number greater than 0.';
    if ($duration === '') $errors[] = 'Duration is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE packages SET name=?, price=?, duration=? WHERE id=?");
        $stmt->execute([$name, $price, $duration, $id]);
        header('Location: index.php?msg=' . urlencode('Package updated successfully.'));
        exit;
    }
    $package = array_merge($package, $_POST);
}

$page_title = 'Edit Package';
$active = 'packages';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Update Package Details</h1>

<div class="card-box" style="max-width:500px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <label>Package Name</label>
    <input type="text" name="name" value="<?= htmlspecialchars($package['name']) ?>" required>

    <label>Price (LKR)</label>
    <input type="number" step="0.01" min="0.01" name="price" value="<?= htmlspecialchars($package['price']) ?>" required>

    <label>Duration</label>
    <input type="text" name="duration" value="<?= htmlspecialchars($package['duration']) ?>" required>

    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

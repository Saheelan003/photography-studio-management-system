<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/validation.php';
requireAdmin(); // server-side block, not just UI hiding
$pdo = getDB();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = $_POST['price'] ?? '';
    $duration = trim($_POST['duration'] ?? '');

    if ($name === '') $errors[] = 'Package name is required.';
    elseif (!is_letters_spaces($name)) $errors[] = 'Package name can contain letters and spaces only (no numbers or symbols).';
    if (!is_numeric($price) || $price <= 0) $errors[] = 'Price must be a number greater than 0.';
    if ($duration === '') $errors[] = 'Duration is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO packages (name, price, duration, status) VALUES (?, ?, ?, 'active')");
        $stmt->execute([$name, $price, $duration]);
        header('Location: index.php?msg=' . urlencode('Package added successfully.'));
        exit;
    }
}

$page_title = 'Add Package';
$active = 'packages';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Add New Photoshoot Package</h1>

<div class="card-box" style="max-width:500px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <label>Package Name</label>
    <input type="text" name="name" data-allow="letters" title="Letters and spaces only" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
    <small style="color:#888;display:block;margin:-6px 0 10px;">Letters and spaces only.</small>

    <label>Price (LKR)</label>
    <input type="number" step="0.01" min="0.01" name="price" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>

    <label>Duration</label>
    <input type="text" name="duration" placeholder="e.g. 2 hours, Full day" value="<?= htmlspecialchars($_POST['duration'] ?? '') ?>" required>

    <button type="submit" class="btn btn-primary">Save Package</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/input_filters.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

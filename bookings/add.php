<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$customers = $pdo->query("SELECT id, name, phone FROM customers ORDER BY name")->fetchAll();
$packages = $pdo->query("SELECT id, name, price FROM packages WHERE status = 'active' ORDER BY name")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $package_id = (int)($_POST['package_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $location = trim($_POST['location'] ?? '');

    if (!$customer_id) $errors[] = 'Please select a customer.';
    if (!$package_id) $errors[] = 'Please select a package.';
    if (!$booking_date) $errors[] = 'Date is required.';
    if (!$booking_time) $errors[] = 'Time is required.';
    if (!$location) $errors[] = 'Location is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, package_id, booking_date, booking_time, location, status)
                                VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$customer_id, $package_id, $booking_date, $booking_time, $location]);
        header('Location: index.php?msg=' . urlencode('Booking created successfully.'));
        exit;
    }
}

$page_title = 'New Booking';
$active = 'bookings';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Create New Booking</h1>

<div class="card-box" style="max-width:600px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <?php if (empty($customers) || empty($packages)): ?>
    <div class="alert alert-info">Add at least one customer and one active package before creating a booking.</div>
  <?php endif; ?>

  <form method="post">
    <label>Customer</label>
    <select name="customer_id" required>
      <option value="">-- Select customer --</option>
      <?php foreach ($customers as $c): ?>
        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)</option>
      <?php endforeach; ?>
    </select>

    <label>Package</label>
    <select name="package_id" required>
      <option value="">-- Select package --</option>
      <?php foreach ($packages as $p): ?>
        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> - LKR <?= number_format($p['price'],2) ?></option>
      <?php endforeach; ?>
    </select>

    <div class="form-grid">
      <div>
        <label>Date</label>
        <input type="date" name="booking_date" required>
      </div>
      <div>
        <label>Time</label>
        <input type="time" name="booking_time" required>
      </div>
    </div>

    <label>Location</label>
    <input type="text" name="location" placeholder="Studio / venue address" required>

    <button type="submit" class="btn btn-primary">Create Booking</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

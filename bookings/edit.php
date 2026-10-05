<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) { die('Booking not found.'); }

$customers = $pdo->query("SELECT id, name, phone FROM customers ORDER BY name")->fetchAll();
$packages = $pdo->query("SELECT id, name, price FROM packages ORDER BY name")->fetchAll();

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
        // Detect if this is actually a reschedule (date/time changed) to set status accordingly
        $is_reschedule = ($booking_date !== $booking['booking_date'] || $booking_time !== substr($booking['booking_time'],0,5));
        $new_status = $booking['status'];
        if ($is_reschedule && !in_array($booking['status'], ['completed','cancelled'])) {
            $new_status = 'rescheduled';
        }

        $stmt = $pdo->prepare("UPDATE bookings SET customer_id=?, package_id=?, booking_date=?, booking_time=?, location=?, status=? WHERE id=?");
        $stmt->execute([$customer_id, $package_id, $booking_date, $booking_time, $location, $new_status, $id]);
        header('Location: index.php?msg=' . urlencode('Booking updated successfully.'));
        exit;
    }
    $booking = array_merge($booking, $_POST);
}

$page_title = 'Edit Booking';
$active = 'bookings';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Reschedule / Update Booking</h1>

<div class="card-box" style="max-width:600px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <label>Customer</label>
    <select name="customer_id" required>
      <?php foreach ($customers as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id']==$booking['customer_id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone']) ?>)</option>
      <?php endforeach; ?>
    </select>

    <label>Package</label>
    <select name="package_id" required>
      <?php foreach ($packages as $p): ?>
        <option value="<?= $p['id'] ?>" <?= $p['id']==$booking['package_id']?'selected':'' ?>><?= htmlspecialchars($p['name']) ?> - LKR <?= number_format($p['price'],2) ?></option>
      <?php endforeach; ?>
    </select>

    <div class="form-grid">
      <div>
        <label>Date</label>
        <input type="date" name="booking_date" value="<?= htmlspecialchars($booking['booking_date']) ?>" required>
      </div>
      <div>
        <label>Time</label>
        <input type="time" name="booking_time" value="<?= htmlspecialchars(substr($booking['booking_time'],0,5)) ?>" required>
      </div>
    </div>

    <label>Location</label>
    <input type="text" name="location" value="<?= htmlspecialchars($booking['location']) ?>" required>

    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

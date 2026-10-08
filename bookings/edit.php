<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    die('Booking not found.');
}

$customers = $pdo->query(
    "SELECT id, name, phone FROM customers ORDER BY name"
)->fetchAll();

$packages = $pdo->query(
    "SELECT id, name, price FROM packages ORDER BY name"
)->fetchAll();

$errors = [];

$allowed_statuses = [
    'pending',
    'confirmed',
    'rescheduled',
    'cancelled',
    'completed'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $package_id = (int)($_POST['package_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $status = $_POST['status'] ?? $booking['status'];

    if (!$customer_id) {
        $errors[] = 'Please select a customer.';
    }

    if (!$package_id) {
        $errors[] = 'Please select a package.';
    }

    if (!$booking_date) {
        $errors[] = 'Date is required.';
    }

    if (!$booking_time) {
        $errors[] = 'Time is required.';
    }

    if (!$location) {
        $errors[] = 'Location is required.';
    }

    if (!in_array($status, $allowed_statuses, true)) {
        $errors[] = 'Invalid booking status.';
    }

    if (empty($errors)) {

        /*
         * Keep the existing reschedule behavior:
         * If the date/time changes and the admin did not explicitly
         * change the status, mark the booking as rescheduled.
         */
        $is_reschedule = (
            $booking_date !== $booking['booking_date'] ||
            $booking_time !== substr($booking['booking_time'], 0, 5)
        );

        if (
            $is_reschedule &&
            $status === $booking['status'] &&
            !in_array($status, ['completed', 'cancelled'], true)
        ) {
            $status = 'rescheduled';
        }

        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET customer_id=?,
                 package_id=?,
                 booking_date=?,
                 booking_time=?,
                 location=?,
                 status=?
             WHERE id=?"
        );

        $stmt->execute([
            $customer_id,
            $package_id,
            $booking_date,
            $booking_time,
            $location,
            $status,
            $id
        ]);

        header(
            'Location: index.php?msg=' .
            urlencode('Booking updated successfully.')
        );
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
    <div class="alert alert-warning">
      <?= htmlspecialchars($e) ?>
    </div>
  <?php endforeach; ?>

  <form method="post">

    <label>Customer</label>

    <select name="customer_id" required>
      <?php foreach ($customers as $c): ?>
        <option
          value="<?= $c['id'] ?>"
          <?= $c['id'] == $booking['customer_id'] ? 'selected' : '' ?>
        >
          <?= htmlspecialchars($c['name']) ?>
          (<?= htmlspecialchars($c['phone']) ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <label>Package</label>

    <select name="package_id" required>
      <?php foreach ($packages as $p): ?>
        <option
          value="<?= $p['id'] ?>"
          <?= $p['id'] == $booking['package_id'] ? 'selected' : '' ?>
        >
          <?= htmlspecialchars($p['name']) ?>
          - LKR <?= number_format($p['price'], 2) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <div class="form-grid">

      <div>
        <label>Date</label>

        <input
          type="date"
          name="booking_date"
          value="<?= htmlspecialchars($booking['booking_date']) ?>"
          required
        >
      </div>

      <div>
        <label>Time</label>

        <input
          type="time"
          name="booking_time"
          value="<?= htmlspecialchars(substr($booking['booking_time'], 0, 5)) ?>"
          required
        >
      </div>

    </div>

    <label>Location</label>

    <input
      type="text"
      name="location"
      value="<?= htmlspecialchars($booking['location']) ?>"
      required
    >

    <label>Booking Status</label>

    <select name="status" required>

      <?php
      $statuses = [
          'pending' => 'Pending',
          'confirmed' => 'Confirmed',
          'rescheduled' => 'Rescheduled',
          'completed' => 'Completed',
          'cancelled' => 'Cancelled'
      ];
      ?>

      <?php foreach ($statuses as $value => $label): ?>

        <option
          value="<?= $value ?>"
          <?= $booking['status'] === $value ? 'selected' : '' ?>
        >
          <?= $label ?>
        </option>

      <?php endforeach; ?>

    </select>

    <button type="submit" class="btn btn-primary">
      Save Changes
    </button>

    <a href="index.php" class="btn btn-secondary">
      Cancel
    </a>

  </form>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

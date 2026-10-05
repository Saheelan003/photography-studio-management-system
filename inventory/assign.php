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

if ($equipment['status'] !== 'available') {
    header('Location: index.php?msg=' . urlencode('This item is not currently available for assignment.'));
    exit;
}

$bookings = $pdo->query("
    SELECT b.id, b.booking_date, b.booking_time, c.name AS customer_name
    FROM bookings b JOIN customers c ON c.id = b.customer_id
    WHERE b.status NOT IN ('cancelled','completed')
    ORDER BY b.booking_date
")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    if (!$booking_id) $errors[] = 'Please select a booking.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO equipment_allocations (equipment_id, booking_id, status) VALUES (?, ?, 'assigned')");
        $stmt->execute([$id, $booking_id]);
        $stmt = $pdo->prepare("UPDATE equipment SET status = 'assigned' WHERE id = ?");
        $stmt->execute([$id]);
        $pdo->commit();

        header('Location: index.php?msg=' . urlencode('Equipment assigned to booking.'));
        exit;
    }
}

$page_title = 'Assign Equipment';
$active = 'inventory';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Assign Equipment to Booking</h1>

<div class="card-box" style="max-width:550px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <p style="margin-bottom:14px;"><b>Equipment:</b> <?= htmlspecialchars($equipment['name']) ?> (<?= ucfirst($equipment['type']) ?>)</p>

  <?php if (empty($bookings)): ?>
    <div class="alert alert-info">No active bookings available to assign this equipment to.</div>
  <?php else: ?>
  <form method="post">
    <label>Booking</label>
    <select name="booking_id" required>
      <option value="">-- Select booking --</option>
      <?php foreach ($bookings as $b): ?>
        <option value="<?= $b['id'] ?>">
          <?= htmlspecialchars($b['customer_name']) ?> - <?= date('d M Y', strtotime($b['booking_date'])) ?> at <?= date('h:i A', strtotime($b['booking_time'])) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary">Assign</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

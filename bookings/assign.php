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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $photographer = trim($_POST['photographer_name'] ?? '');
    if ($photographer === '') $errors[] = 'Photographer name is required.';

    if (empty($errors)) {
        $new_status = $booking['status'] === 'pending' ? 'confirmed' : $booking['status'];
        $stmt = $pdo->prepare("UPDATE bookings SET photographer_name = ?, status = ? WHERE id = ?");
        $stmt->execute([$photographer, $new_status, $id]);
        header('Location: index.php?msg=' . urlencode('Photographer assigned successfully.'));
        exit;
    }
}

$page_title = 'Assign Photographer';
$active = 'bookings';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Assign Photographer</h1>

<div class="card-box" style="max-width:500px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <p style="margin-bottom:14px;color:#666;">
    Booking for a package on <?= date('d M Y', strtotime($booking['booking_date'])) ?> at <?= date('h:i A', strtotime($booking['booking_time'])) ?>.
  </p>

  <form method="post">
    <label>Photographer Name</label>
    <input type="text" name="photographer_name" value="<?= htmlspecialchars($booking['photographer_name']) ?>" required>

    <button type="submit" class="btn btn-primary">Assign</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

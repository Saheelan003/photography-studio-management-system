<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) { die('Invoice not found.'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $discount = $_POST['discount'] ?? '';
    if (!is_numeric($discount) || $discount < 0) {
        $errors[] = 'Discount must be a number 0 or greater.';
    } elseif ($discount > $invoice['amount']) {
        $errors[] = 'Discount cannot exceed the invoice amount.';
    }

    if (empty($errors)) {
        $total = $invoice['amount'] - $discount;
        $stmt = $pdo->prepare("UPDATE invoices SET discount = ?, total = ? WHERE id = ?");
        $stmt->execute([$discount, $total, $id]);
        header('Location: index.php?msg=' . urlencode('Discount applied.'));
        exit;
    }
}

$page_title = 'Apply Discount';
$active = 'billing';
$nav_depth = 2;
require __DIR__ . '/../../includes/header.php';
?>

<h1>Apply Discount</h1>

<div class="card-box" style="max-width:450px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <p style="margin-bottom:14px;"><b>Invoice:</b> <?= htmlspecialchars($invoice['invoice_number']) ?> &nbsp;|&nbsp; <b>Amount:</b> LKR <?= number_format($invoice['amount'],2) ?></p>

  <form method="post">
    <label>Discount Amount (LKR)</label>
    <input type="number" step="0.01" min="0" name="discount" value="<?= htmlspecialchars($invoice['discount']) ?>" required>

    <button type="submit" class="btn btn-primary">Apply Discount</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/role.php';
require_once __DIR__ . '/../../includes/validation.php';
requireAdmin();
$pdo = getDB();

function generateToken($pdo) {
    do {
        $token = 'ENQ-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $stmt = $pdo->prepare("SELECT COUNT(*) c FROM enquiries WHERE token = ?");
        $stmt->execute([$token]);
    } while ($stmt->fetch()['c'] > 0);
    return $token;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') $errors[] = 'Customer name is required.';
    elseif (!is_letters_spaces($name)) $errors[] = 'Customer name can contain letters and spaces only (no numbers or symbols).';
    if ($phone === '') $errors[] = 'Phone is required.';
    elseif (!is_digits_only($phone)) $errors[] = 'Phone can contain numbers 0-9 only.';

    if (empty($errors)) {
        $token = generateToken($pdo);
        $stmt = $pdo->prepare("INSERT INTO enquiries (token, customer_name, phone, email, message, status)
                                VALUES (?, ?, ?, ?, ?, 'new')");
        $stmt->execute([$token, $name, $phone, $email, $message]);
        header('Location: index.php?msg=' . urlencode("Enquiry recorded. Reference token: $token"));
        exit;
    }
}

$page_title = 'Record Enquiry';
$active = 'enquiries';
$nav_depth = 2;
require __DIR__ . '/../../includes/header.php';
?>

<h1>Record Customer Enquiry</h1>

<div class="card-box" style="max-width:550px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <label>Customer Name</label>
    <input type="text" name="customer_name" data-allow="letters" title="Letters and spaces only" value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" required>

    <label>Phone</label>
    <input type="text" name="phone" data-allow="digits" inputmode="numeric" title="Numbers 0-9 only" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <label>Enquiry Message</label>
    <textarea name="message" rows="4" placeholder="What is the customer asking about?"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>

    <button type="submit" class="btn btn-primary">Save Enquiry</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../../includes/input_filters.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

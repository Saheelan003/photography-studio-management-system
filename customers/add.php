<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/validation.php';
requireAdmin();
$pdo = getDB();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $image_name = null;

    if ($name === '') $errors[] = 'Name is required.';
    elseif (!is_letters_spaces($name)) $errors[] = 'Name can contain letters and spaces only (no numbers or symbols).';
    if ($phone === '') $errors[] = 'Phone is required.';
    elseif (!is_digits_only($phone)) $errors[] = 'Phone can contain numbers 0-9 only.';

    if (!empty($_FILES['reference_image']['name'])) {
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $ext = strtolower(pathinfo($_FILES['reference_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Reference image must be jpg, png, gif, or webp.';
        } else {
            $image_name = 'cust_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            $dest = __DIR__ . '/../uploads/customers/' . $image_name;
            if (!move_uploaded_file($_FILES['reference_image']['tmp_name'], $dest)) {
                $errors[] = 'Failed to upload the reference image.';
                $image_name = null;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email, address, reference_image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $email, $address, $image_name]);
        header('Location: index.php?msg=' . urlencode('Customer added successfully.'));
        exit;
    }
}

$page_title = 'Add Customer';
$active = 'customers';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Add Customer</h1>

<div class="card-box" style="max-width:550px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Full Name</label>
    <input type="text" name="name" data-allow="letters" title="Letters and spaces only" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>

    <label>Phone</label>
    <input type="text" name="phone" data-allow="digits" inputmode="numeric" title="Numbers 0-9 only" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <label>Address</label>
    <textarea name="address" rows="3"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>

    <label>Reference Image (optional)</label>
    <input type="file" name="reference_image" accept="image/*">

    <button type="submit" class="btn btn-primary">Save Customer</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/input_filters.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

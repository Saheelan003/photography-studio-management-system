<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/validation.php';
requireAdmin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) { die('Customer not found.'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $image_name = $customer['reference_image'];

    if ($name === '') $errors[] = 'Name is required.';
    elseif ($name !== $customer['name'] && !is_letters_spaces($name)) $errors[] = 'Name can contain letters and spaces only (no numbers or symbols).';
    if ($phone === '') $errors[] = 'Phone is required.';
    elseif ($phone !== $customer['phone'] && !is_digits_only($phone)) $errors[] = 'Phone can contain numbers 0-9 only.';

    if (!empty($_FILES['reference_image']['name'])) {
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $ext = strtolower(pathinfo($_FILES['reference_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Reference image must be jpg, png, gif, or webp.';
        } else {
            $new_image = 'cust_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            $dest = __DIR__ . '/../uploads/customers/' . $new_image;
            if (move_uploaded_file($_FILES['reference_image']['tmp_name'], $dest)) {
                // remove old image if present
                if ($image_name && file_exists(__DIR__ . '/../uploads/customers/' . $image_name)) {
                    unlink(__DIR__ . '/../uploads/customers/' . $image_name);
                }
                $image_name = $new_image;
            } else {
                $errors[] = 'Failed to upload the new reference image.';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE customers SET name=?, phone=?, email=?, address=?, reference_image=? WHERE id=?");
        $stmt->execute([$name, $phone, $email, $address, $image_name, $id]);
        header('Location: index.php?msg=' . urlencode('Customer updated successfully.'));
        exit;
    }
    $customer = array_merge($customer, $_POST);
}

$page_title = 'Edit Customer';
$active = 'customers';
$nav_depth = 1;
require __DIR__ . '/../includes/header.php';
?>

<h1>Update Customer Details</h1>

<div class="card-box" style="max-width:550px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <?php if ($customer['reference_image']): ?>
    <img src="../uploads/customers/<?= htmlspecialchars($customer['reference_image']) ?>" style="width:70px;height:70px;object-fit:cover;border-radius:50%;margin-bottom:14px;">
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Full Name</label>
    <input type="text" name="name" value="<?= htmlspecialchars($customer['name']) ?>" required>

    <label>Phone</label>
    <input type="text" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($customer['email']) ?>">

    <label>Address</label>
    <textarea name="address" rows="3"><?= htmlspecialchars($customer['address']) ?></textarea>

    <label>Replace Reference Image (optional)</label>
    <input type="file" name="reference_image" accept="image/*">

    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

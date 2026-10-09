
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/role.php';

requireAdmin();
$pdo = getDB();

$types = ['camera', 'lens', 'light', 'tripod', 'audio', 'other'];
$errors = [];

$name = '';
$type = '';
$quantity = '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? '';
    $quantity = $_POST['quantity'] ?? '1';

    if ($name === '') {
        $errors[] = 'Equipment name is required.';
    }

    if (!in_array($type, $types, true)) {
        $errors[] = 'Please select a valid type.';
    }

    $validQuantity = filter_var(
        $quantity,
        FILTER_VALIDATE_INT
    );

    if ($validQuantity === false || $validQuantity < 0) {
        $errors[] = 'Quantity must be a whole number of zero or more.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO equipment (name, type, status, quantity)
             VALUES (?, ?, 'available', ?)"
        );

        $stmt->execute([$name, $type, $validQuantity]);

        header(
            'Location: index.php?msg=' .
            urlencode('Equipment added successfully.')
        );
        exit;
    }
}

$page_title = 'Add Equipment';
$active = 'inventory';
$nav_depth = 1;

require __DIR__ . '/../includes/header.php';
?>

<h1>Add Equipment</h1>

<div class="card-box" style="max-width:500px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-warning">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endforeach; ?>

    <form method="post">
        <label>Equipment Name</label>
        <input
            type="text"
            name="name"
            placeholder="e.g. Canon EOS R5"
            value="<?= htmlspecialchars($name) ?>"
            required
        >

        <label>Type</label>
        <select name="type" required>
            <option value="">-- Select type --</option>

            <?php foreach ($types as $t): ?>
                <option
                    value="<?= htmlspecialchars($t) ?>"
                    <?= $type === $t ? 'selected' : '' ?>
                >
                    <?= ucfirst($t) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Quantity</label>
        <input
            type="number"
            name="quantity"
            min="0"
            step="1"
            value="<?= htmlspecialchars((string) $quantity) ?>"
            required
        >

        <button type="submit" class="btn btn-primary">
            Save Equipment
        </button>

        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

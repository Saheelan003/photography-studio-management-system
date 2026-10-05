<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/role.php';
$pdo = getDB();

$page_title = 'Dashboard';
$active = 'dashboard';
$nav_depth = 0;

$stats = [
    'packages'   => $pdo->query("SELECT COUNT(*) c FROM packages")->fetch()['c'],
    'customers'  => $pdo->query("SELECT COUNT(*) c FROM customers")->fetch()['c'],
    'bookings'   => $pdo->query("SELECT COUNT(*) c FROM bookings")->fetch()['c'],
    'enquiries'  => $pdo->query("SELECT COUNT(*) c FROM enquiries")->fetch()['c'],
    'equipment'  => $pdo->query("SELECT COUNT(*) c FROM equipment")->fetch()['c'],
];

$modules = [
    ['name' => 'Package Management',   'desc' => 'Create, update, activate/deactivate, and delete photoshoot packages.'],
    ['name' => 'Customer Management',  'desc' => 'Manage customer records and upload reference images.'],
    ['name' => 'Booking Management',   'desc' => 'Create, assign a photographer, reschedule, cancel, or complete bookings.'],
    ['name' => 'Finance Management',   'desc' => 'Track enquiries and handle billing / invoices.'],
    ['name' => 'Inventory Management', 'desc' => 'Track equipment and allocation history for every shoot.'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="dash-hero">
  <img src="../assets/Icons/Frame 1.png" alt="Light Studios logo" style="width:78px;height:78px;object-fit:contain;border-radius:50%;margin-bottom:12px;">
  <div class="title">light studios</div>
  <div class="slogan">Admin Dashboard &mdash; Manage Every Part of the Studio in One Place</div>
  <div class="dash-wave"></div>
</div>

<?php if (!isAdmin()): ?>
  <div class="viewer-note">You are viewing as <b>Viewer</b>. Switch to Admin (top right) to unlock editing.</div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat-card"><div class="num"><?= $stats['packages'] ?></div><div class="label">Packages</div></div>
  <div class="stat-card"><div class="num"><?= $stats['customers'] ?></div><div class="label">Customers</div></div>
  <div class="stat-card"><div class="num"><?= $stats['bookings'] ?></div><div class="label">Bookings</div></div>
  <div class="stat-card"><div class="num"><?= $stats['enquiries'] ?></div><div class="label">Enquiries</div></div>
  <div class="stat-card"><div class="num"><?= $stats['equipment'] ?></div><div class="label">Equipment Items</div></div>
</div>

<h1 style="font-size:1.4rem;margin-bottom:16px;">Modules</h1>
<div class="module-grid">
  <?php foreach ($modules as $m): ?>
  <div class="module-card">
    <div class="m-name"><?= htmlspecialchars($m['name']) ?></div>
    <div class="m-desc"><?= htmlspecialchars($m['desc']) ?></div>
    <div class="m-access">
      <span class="role-badge admin">ADMIN: FULL ACCESS</span>
      <span class="role-badge viewer">VIEWER: VIEW ONLY</span>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

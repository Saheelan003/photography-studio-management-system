<?php
// $page_title and $active should be set by the including page before this file is required.
if (!isset($page_title)) $page_title = 'Light Studios Admin';
if (!isset($active)) $active = '';

// Figure out relative path to root so this header works from any depth (e.g. finance/enquiries/)
$depth = isset($nav_depth) ? $nav_depth : 0;
$root = str_repeat('../', $depth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> - Light Studios Admin</title>
<link rel="stylesheet" href="<?= $root ?>public/assets/admin.css?v=<?= filemtime(__DIR__ . '/../public/assets/admin.css') ?>">
</head>
<body>

<header class="admin-header">
  <div>
    <div class="brand-wrap"><img class="company-logo" src="<?= $root ?>assets/Icons/Frame 1.png" alt="Light Studios logo"><div class="brand">light studios</div></div>
    <div style="font-size:0.8rem;color:#888;margin-top:2px;">Admin Backend</div>
  </div>
  <div class="role-switch">
    <span class="role-badge <?= currentRole() ?>"><?= strtoupper(currentRole()) ?></span>
    <span style="font-size:.85rem;color:#666;"><?= htmlspecialchars(currentUsername()) ?></span>
    <a href="<?= $root ?>logout.php" style="margin-left:10px;">Logout</a>
  </div>
</header>

<div class="layout">
  <div class="sidebar">
    <a href="<?= $root ?>index.php" class="<?= $active==='explore' ? 'active' : '' ?>">Explore</a>
    <a href="<?= $root ?>dashboard.php" class="<?= $active==='dashboard' ? 'active' : '' ?>">Dashboard</a>
    <a href="<?= $root ?>profile.html" class="<?= $active==='profile' ? 'active' : '' ?>">My Profile</a>

    <div class="group-title">Packages</div>
    <a href="<?= $root ?>packages/index.php" class="<?= $active==='packages' ? 'active' : '' ?>">Photoshoot Packages</a>

    <div class="group-title">Customers</div>
    <a href="<?= $root ?>customers/index.php" class="<?= $active==='customers' ? 'active' : '' ?>">All Customers</a>

    <div class="group-title">Bookings</div>
    <a href="<?= $root ?>bookings/index.php" class="<?= $active==='bookings' ? 'active' : '' ?>">All Bookings</a>

    <div class="group-title">Finance</div>
    <a href="<?= $root ?>finance/enquiries/index.php" class="<?= $active==='enquiries' ? 'active' : '' ?>">Enquiries</a>
    <a href="<?= $root ?>finance/billing/index.php" class="<?= $active==='billing' ? 'active' : '' ?>">Billing / Invoices</a>

    <div class="group-title">Inventory</div>
    <a href="<?= $root ?>inventory/index.php" class="<?= $active==='inventory' ? 'active' : '' ?>">Equipment</a>
    <a href="<?= $root ?>inventory/history.php" class="<?= $active==='inventory_history' ? 'active' : '' ?>">Allocation History</a>
  </div>

  <div class="content">

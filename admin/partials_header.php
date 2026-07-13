<?php
require_once __DIR__ . '/auth.php';
require_admin();

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$adminName = $_SESSION['admin_name'] ?? 'Admin';

$navItems = [
  ['file' => 'index.php', 'label' => 'Dashboard', 'icon' => '🏠'],
  ['file' => 'orders.php', 'label' => 'Pesanan', 'icon' => '🧾'],
  ['file' => 'packages.php', 'label' => 'Paket Menu', 'icon' => '🍱'],
  ['file' => 'wedding_options.php', 'label' => 'Menu Wedding', 'icon' => '💍'],
  ['file' => 'gallery.php', 'label' => 'Gallery', 'icon' => '🖼️'],
  ['file' => 'settings.php', 'label' => 'Invoice WhatsApp', 'icon' => '💬'],
];

$badgeOrders = 0;
$badgeVerify = 0;
if (isset($conn)) {
  $badgeOrdersRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='pending'"));
  $badgeVerifyRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE payment_status='menunggu_verifikasi'"));
  $badgeOrders = (int)($badgeOrdersRow['total'] ?? 0);
  $badgeVerify = (int)($badgeVerifyRow['total'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Nina FNB</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=4">
</head>
<body class="admin-body admin-v2">
<input type="checkbox" id="adminMenuToggle" class="admin-menu-checkbox">
<label for="adminMenuToggle" class="admin-backdrop" aria-label="Tutup menu"></label>
<aside class="admin-sidebar">
  <div class="sidebar-head">
    <a class="admin-brand" href="index.php">
      <span class="brand-mark">N</span>
      <span>Nina <b>Admin</b></span>
    </a>
    <label for="adminMenuToggle" class="sidebar-close" aria-label="Tutup menu">×</label>
  </div>

  <div class="admin-profile-card">
    <div class="avatar-circle"><?= strtoupper(substr(e($adminName), 0, 1)); ?></div>
    <div>
      <strong><?= e($adminName); ?></strong>
      <small>Administrator</small>
    </div>
  </div>

  <nav class="admin-nav">
    <?php foreach($navItems as $item): ?>
      <?php $active = $currentPage === $item['file']; ?>
      <a class="<?= $active ? 'active' : ''; ?>" href="<?= e($item['file']); ?>">
        <span class="nav-icon"><?= $item['icon']; ?></span>
        <span><?= e($item['label']); ?></span>
        <?php if($item['file']==='orders.php' && ($badgeOrders+$badgeVerify)>0): ?>
          <em><?= $badgeOrders + $badgeVerify; ?></em>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-bottom">
    <a href="../index.php" target="_blank">🌐 Lihat Website</a>
    <a href="logout.php">🚪 Logout</a>
  </div>
</aside>
<main class="admin-main">
  <div class="admin-topbar">
    <div class="topbar-left">
      <label for="adminMenuToggle" class="mobile-menu-btn">☰</label>
      <div>
        <strong>Dashboard Admin</strong>
        <span>Kelola katalog, order, pembayaran, dan invoice.</span>
      </div>
    </div>
    <div class="topbar-right">
      <?php if($badgeVerify > 0): ?>
        <a class="topbar-pill urgent" href="orders.php?payment_status=menunggu_verifikasi">Verifikasi Bayar: <?= $badgeVerify; ?></a>
      <?php endif; ?>
      <a class="topbar-pill" href="orders.php?order_status=pending">Order Baru: <?= $badgeOrders; ?></a>
    </div>
  </div>

<?php include_once __DIR__ . '/../config/app.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($site_name); ?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body>
<nav class="navbar">
  <a class="brand" href="index.php">Nina<span>FNB</span></a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="menu.php">Menu Paket</a>
    <a href="about.php">About Us</a>
    <a href="gallery.php">Gallery</a>
    <a href="status.php">Cek Status</a>
    <a href="cart.php" class="cart-link">Keranjang <?= !empty($_SESSION['cart']) ? '(' . count($_SESSION['cart']) . ')' : ''; ?></a>
  </div>
</nav>

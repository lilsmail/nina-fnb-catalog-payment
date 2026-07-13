<?php
include 'config/database.php';
$id = intval($_POST['package_id'] ?? 0);
$qty = intval($_POST['qty'] ?? 1);
$options = $_POST['options'] ?? [];
$q = mysqli_query($conn, "SELECT p.*, c.name AS category_name FROM packages p JOIN categories c ON p.category_id=c.id WHERE p.id=$id");
$p = mysqli_fetch_assoc($q);
if (!$p) { header('Location: menu.php'); exit; }
if ($qty < intval($p['min_order'])) { $qty = intval($p['min_order']); }
$key = $id . '_' . md5(json_encode($options));
$_SESSION['cart'][$key] = [
  'package_id'=>$p['id'],
  'name'=>$p['name'],
  'category'=>$p['category_name'],
  'price'=>intval($p['price']),
  'qty'=>$qty,
  'options'=>$options
];
header('Location: cart.php');
exit;
?>

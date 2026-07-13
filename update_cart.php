<?php
include 'config/database.php';
foreach(($_POST['qty'] ?? []) as $key=>$qty){
  if(isset($_SESSION['cart'][$key])){
    $qty=max(1,intval($qty));
    $_SESSION['cart'][$key]['qty']=$qty;
  }
}
header('Location: cart.php'); exit;
?>

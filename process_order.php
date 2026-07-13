<?php
include 'config/database.php';
include 'config/app.php';
include 'config/whatsapp.php';

if(empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }

$subtotal=0;
foreach($_SESSION['cart'] as $item){
  $subtotal += $item['price']*$item['qty'];
}
$total=$subtotal+$service_fee;
$order_code='NFNB'.date('ymdHis').rand(10,99);
$name=mysqli_real_escape_string($conn,$_POST['customer_name']);
$phone=mysqli_real_escape_string($conn,$_POST['phone']);
$email=mysqli_real_escape_string($conn,$_POST['email'] ?? '');
$event_date=!empty($_POST['event_date']) ? "'".mysqli_real_escape_string($conn,$_POST['event_date'])."'" : 'NULL';
$event_time=!empty($_POST['event_time']) ? "'".mysqli_real_escape_string($conn,$_POST['event_time'])."'" : 'NULL';
$address=mysqli_real_escape_string($conn,$_POST['address']);
$notes=mysqli_real_escape_string($conn,$_POST['notes'] ?? '');
$method=mysqli_real_escape_string($conn,$_POST['payment_method'] ?? 'transfer_bank');

$sql="INSERT INTO orders (order_code, customer_name, phone, email, event_date, event_time, address, notes, subtotal, service_fee, total, payment_method) VALUES ('$order_code','$name','$phone','$email',$event_date,$event_time,'$address','$notes',$subtotal,$service_fee,$total,'$method')";
mysqli_query($conn,$sql) or die(mysqli_error($conn));
$order_id=mysqli_insert_id($conn);

foreach($_SESSION['cart'] as $item){
  $pkg=intval($item['package_id']);
  $pkg_name=mysqli_real_escape_string($conn,$item['name']);
  $cat=mysqli_real_escape_string($conn,$item['category']);
  $price=intval($item['price']);
  $qty=intval($item['qty']);
  $opts=mysqli_real_escape_string($conn,json_encode($item['options'], JSON_UNESCAPED_UNICODE));
  $sub=$price*$qty;
  mysqli_query($conn,"INSERT INTO order_items (order_id, package_id, package_name, category_name, price, qty, selected_options, subtotal) VALUES ($order_id,$pkg,'$pkg_name','$cat',$price,$qty,'$opts',$sub)");
}

if (!empty($whatsapp_auto_send_invoice)) {
  send_invoice_to_whatsapp($conn, $order_id);
}

$_SESSION['cart']=[];
header('Location: payment.php?code='.$order_code);
exit;
?>

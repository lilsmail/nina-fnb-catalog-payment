<?php
include 'config/database.php';
$code=mysqli_real_escape_string($conn,$_POST['order_code'] ?? '');
if(empty($_FILES['payment_proof']['name'])) { header('Location: payment.php?code='.$code); exit; }
$allowed=['jpg','jpeg','png','webp','pdf'];
$ext=strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
if(!in_array($ext,$allowed)) die('Format file tidak didukung.');
$filename=$code.'_'.time().'.'.$ext;
$target='uploads/payments/'.$filename;
if(move_uploaded_file($_FILES['payment_proof']['tmp_name'],$target)){
  mysqli_query($conn,"UPDATE orders SET payment_proof='$target', payment_status='menunggu_verifikasi', rejection_reason=NULL, rejection_paid_amount=NULL, rejected_at=NULL WHERE order_code='$code'");
  header('Location: success.php?code='.$code); exit;
}
die('Upload gagal. Pastikan folder uploads/payments bisa ditulis.');
?>

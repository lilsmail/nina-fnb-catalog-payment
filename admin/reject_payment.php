<?php
require_once __DIR__ . '/auth.php';
require_admin();
include_once __DIR__ . '/../config/app.php';
include_once __DIR__ . '/../config/whatsapp.php';

$id = intval($_POST['order_id'] ?? 0);
$reason = trim($_POST['rejection_reason'] ?? '');
$sendWa = !empty($_POST['send_whatsapp']);
$manualRedirect = !empty($_POST['manual_redirect']);
$paidAmountRaw = preg_replace('/[^0-9]/', '', $_POST['rejection_paid_amount'] ?? '');
$paidAmount = $paidAmountRaw !== '' ? intval($paidAmountRaw) : null;

if ($id <= 0) {
    die('Order tidak valid.');
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id=$id"));
if (!$order) {
    die('Order tidak ditemukan.');
}

if ($reason === '') {
    $reason = 'Bukti pembayaran belum sesuai. Mohon upload ulang bukti pembayaran yang benar atau hubungi admin Nina FNB.';
}

$reasonEsc = mysqli_real_escape_string($conn, $reason);
$paidSql = $paidAmount !== null ? intval($paidAmount) : 'NULL';
mysqli_query($conn, "UPDATE orders SET payment_status='ditolak', rejection_reason='$reasonEsc', rejection_paid_amount=$paidSql, rejected_at=NOW(), order_status=IF(order_status='selesai', order_status, 'pending') WHERE id=$id");

$message = build_payment_rejected_message($conn, $id, $reason, $paidAmount);
$target = normalize_whatsapp_number($order['phone']);

if ($manualRedirect) {
    log_invoice_whatsapp($conn, $id, $target ?: $order['phone'], $message, 'manual', 'Notifikasi pembayaran ditolak dibuka lewat WhatsApp manual.');
    header('Location: ' . whatsapp_manual_link($order['phone'], $message));
    exit;
}

if ($sendWa) {
    $result = whatsapp_send_gateway($target, $message);
    log_invoice_whatsapp($conn, $id, $target ?: $order['phone'], $message, $result['status'], 'Notifikasi pembayaran ditolak: ' . $result['response']);
}

header('Location: order_detail.php?id=' . $id . '&rejected=1');
exit;
?>

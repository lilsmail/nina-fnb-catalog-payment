<?php
include 'auth.php';
require_admin();
include_once __DIR__ . '/../config/app.php';
include_once __DIR__ . '/../config/whatsapp.php';
$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    send_invoice_to_whatsapp($conn, $id);
}
header('Location: order_detail.php?id=' . $id . '&sent=1');
exit;
?>

<?php
require_once __DIR__ . '/helpers.php';

/*
  KONFIGURASI INVOICE WHATSAPP
  ----------------------------
  Website ini sudah menyiapkan invoice otomatis. Agar benar-benar terkirim tanpa klik manual,
  isi data gateway/API WhatsApp di bawah ini sesuai layanan yang kamu pakai.

  Jika belum punya gateway, biarkan $whatsapp_gateway_enabled = false.
  Admin tetap bisa klik tombol "Kirim Manual via WhatsApp" di dashboard order.
*/
$whatsapp_auto_send_invoice = true;
$whatsapp_gateway_enabled = false;

// Contoh generic API. Sesuaikan dengan layanan WhatsApp gateway yang kamu pakai.
$whatsapp_api_endpoint = '';
$whatsapp_api_token = '';
$whatsapp_request_mode = 'json'; // json atau form
$whatsapp_target_field = 'target';
$whatsapp_message_field = 'message';
$whatsapp_token_header = 'Authorization'; // contoh: Authorization atau kosongkan jika token dikirim di body

// Nilai di atas bisa diganti dari dashboard admin melalui file JSON lokal.
$settingsFile = __DIR__ . '/whatsapp_settings.json';
if (file_exists($settingsFile)) {
    $saved = json_decode(file_get_contents($settingsFile), true);
    if (is_array($saved)) {
        $whatsapp_auto_send_invoice = !empty($saved['auto_send']);
        $whatsapp_gateway_enabled = !empty($saved['enabled']);
        $whatsapp_api_endpoint = $saved['endpoint'] ?? $whatsapp_api_endpoint;
        $whatsapp_api_token = $saved['token'] ?? $whatsapp_api_token;
        $whatsapp_request_mode = $saved['mode'] ?? $whatsapp_request_mode;
        $whatsapp_target_field = $saved['target_field'] ?? $whatsapp_target_field;
        $whatsapp_message_field = $saved['message_field'] ?? $whatsapp_message_field;
        $whatsapp_token_header = $saved['token_header'] ?? $whatsapp_token_header;
    }
}

function normalize_whatsapp_number($phone) {
    $phone = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($phone === '') return '';
    if (strpos($phone, '0') === 0) {
        return '62' . substr($phone, 1);
    }
    if (strpos($phone, '8') === 0) {
        return '62' . $phone;
    }
    return $phone;
}

function get_order_for_invoice($conn, $order_id) {
    $order_id = intval($order_id);
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id"));
    if (!$order) return null;
    $items = [];
    $iq = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=$order_id ORDER BY id ASC");
    while ($item = mysqli_fetch_assoc($iq)) {
        $items[] = $item;
    }
    $order['items'] = $items;
    return $order;
}

function build_invoice_message($conn, $order_id) {
    global $site_name, $base_url, $bank_name, $bank_account, $bank_owner;
    $order = get_order_for_invoice($conn, $order_id);
    if (!$order) return '';

    $base = trim($base_url ?? '') !== '' ? rtrim($base_url, '/') . '/' : current_url_base();
    $invoiceUrl = $base . 'invoice.php?code=' . urlencode($order['order_code']);
    $paymentUrl = $base . 'payment.php?code=' . urlencode($order['order_code']);

    $msg = "Halo " . $order['customer_name'] . ",\n\n";
    $msg .= "Terima kasih sudah melakukan pemesanan di " . ($site_name ?? 'Nina FNB Catering') . ". Berikut invoice pesanan Anda:\n\n";
    $msg .= "*INVOICE " . $order['order_code'] . "*\n";
    $msg .= "Tanggal Order: " . date('d/m/Y H:i', strtotime($order['created_at'])) . "\n";
    if (!empty($order['event_date'])) {
        $msg .= "Tanggal Acara: " . date('d/m/Y', strtotime($order['event_date']));
        if (!empty($order['event_time'])) $msg .= " " . substr($order['event_time'], 0, 5);
        $msg .= "\n";
    }
    $msg .= "\n*Detail Pesanan:*\n";
    foreach ($order['items'] as $item) {
        $msg .= "- " . $item['package_name'] . " x" . $item['qty'] . " = " . rupiah($item['subtotal']) . "\n";
        $opts = json_decode($item['selected_options'], true);
        if (is_array($opts) && count($opts) > 0) {
            foreach ($opts as $group => $value) {
                $msg .= "  • " . $group . ": " . $value . "\n";
            }
        }
    }
    $msg .= "\nSubtotal: " . rupiah($order['subtotal']) . "\n";
    if ((int)$order['service_fee'] > 0) {
        $msg .= "Biaya layanan: " . rupiah($order['service_fee']) . "\n";
    }
    $msg .= "*Total: " . rupiah($order['total']) . "*\n";
    $msg .= "Metode Bayar: " . strtoupper(str_replace('_', ' ', $order['payment_method'])) . "\n";
    if ($order['payment_method'] === 'transfer_bank') {
        $msg .= "Rekening: " . $bank_name . " " . $bank_account . " a.n. " . $bank_owner . "\n";
    }
    $msg .= "\nLink invoice:\n" . $invoiceUrl . "\n";
    $msg .= "\nLink pembayaran/upload bukti:\n" . $paymentUrl . "\n";
    $msg .= "\nMohon lakukan pembayaran sesuai total invoice. Terima kasih.";

    return $msg;
}

function whatsapp_manual_link($phone, $message) {
    $target = normalize_whatsapp_number($phone);
    return 'https://wa.me/' . $target . '?text=' . rawurlencode($message);
}

function whatsapp_send_gateway($target, $message) {
    global $whatsapp_gateway_enabled, $whatsapp_api_endpoint, $whatsapp_api_token, $whatsapp_request_mode;
    global $whatsapp_target_field, $whatsapp_message_field, $whatsapp_token_header;

    if (!$whatsapp_gateway_enabled || trim((string)$whatsapp_api_endpoint) === '') {
        return ['success' => false, 'status' => 'manual', 'response' => 'Gateway WhatsApp belum dikonfigurasi.'];
    }

    if (!function_exists('curl_init')) {
        return ['success' => false, 'status' => 'error', 'response' => 'Ekstensi cURL PHP belum aktif.'];
    }

    $payload = [
        $whatsapp_target_field => $target,
        $whatsapp_message_field => $message
    ];

    $headers = [];
    if (trim((string)$whatsapp_api_token) !== '' && trim((string)$whatsapp_token_header) !== '') {
        $headers[] = $whatsapp_token_header . ': ' . $whatsapp_api_token;
    }

    $ch = curl_init($whatsapp_api_endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);

    if ($whatsapp_request_mode === 'form') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    } else {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $error) {
        return ['success' => false, 'status' => 'error', 'response' => $error ?: 'Gagal menghubungi gateway.'];
    }

    $ok = $httpCode >= 200 && $httpCode < 300;
    return [
        'success' => $ok,
        'status' => $ok ? 'sent' : 'failed',
        'response' => 'HTTP ' . $httpCode . ' - ' . $response
    ];
}

function log_invoice_whatsapp($conn, $order_id, $phone, $message, $status, $response) {
    $order_id = intval($order_id);
    $phoneEsc = mysqli_real_escape_string($conn, $phone);
    $messageEsc = mysqli_real_escape_string($conn, $message);
    $statusEsc = mysqli_real_escape_string($conn, $status);
    $responseEsc = mysqli_real_escape_string($conn, $response);

    mysqli_query($conn, "INSERT INTO invoice_logs (order_id, phone, message, status, gateway_response) VALUES ($order_id, '$phoneEsc', '$messageEsc', '$statusEsc', '$responseEsc')");

    if ($status === 'sent') {
        mysqli_query($conn, "UPDATE orders SET invoice_sent_at=NOW(), invoice_whatsapp_status='sent' WHERE id=$order_id");
    } else {
        mysqli_query($conn, "UPDATE orders SET invoice_whatsapp_status='$statusEsc' WHERE id=$order_id");
    }
}

function send_invoice_to_whatsapp($conn, $order_id) {
    $order = get_order_for_invoice($conn, $order_id);
    if (!$order) return ['success' => false, 'status' => 'not_found', 'message' => '', 'manual_link' => '#', 'response' => 'Order tidak ditemukan.'];

    $message = build_invoice_message($conn, $order_id);
    $target = normalize_whatsapp_number($order['phone']);
    $manualLink = whatsapp_manual_link($order['phone'], $message);

    if ($target === '') {
        log_invoice_whatsapp($conn, $order_id, $order['phone'], $message, 'failed', 'Nomor WhatsApp kosong/tidak valid.');
        return ['success' => false, 'status' => 'failed', 'message' => $message, 'manual_link' => $manualLink, 'response' => 'Nomor WhatsApp tidak valid.'];
    }

    $result = whatsapp_send_gateway($target, $message);
    log_invoice_whatsapp($conn, $order_id, $target, $message, $result['status'], $result['response']);
    $result['message'] = $message;
    $result['manual_link'] = $manualLink;
    return $result;
}

function build_payment_rejected_message($conn, $order_id, $reason = '', $paidAmount = null) {
    global $site_name, $base_url;
    $order = get_order_for_invoice($conn, $order_id);
    if (!$order) return '';

    $base = trim($base_url ?? '') !== '' ? rtrim($base_url, '/') . '/' : current_url_base();
    $statusUrl = $base . 'status.php?code=' . urlencode($order['order_code']);
    $paymentUrl = $base . 'payment.php?code=' . urlencode($order['order_code']);
    $reason = trim((string)$reason) !== '' ? $reason : ($order['rejection_reason'] ?? 'Bukti pembayaran belum sesuai.');

    if ($paidAmount === null && isset($order['rejection_paid_amount']) && $order['rejection_paid_amount'] !== '') {
        $paidAmount = intval($order['rejection_paid_amount']);
    }

    $proofUrl = '';
    if (!empty($order['payment_proof'])) {
        $proofUrl = $base . ltrim($order['payment_proof'], '/');
    }

    $msg = "Halo " . $order['customer_name'] . ",\n\n";
    $msg .= "Mohon maaf, pembayaran untuk pesanan *" . $order['order_code'] . "* di " . ($site_name ?? 'Nina FNB Catering') . " belum bisa kami verifikasi.\n\n";
    $msg .= "*Status Pembayaran: PEMBAYARAN DITOLAK*\n";
    $msg .= "Total tagihan: " . rupiah($order['total']) . "\n";

    if ($paidAmount !== null && $paidAmount > 0) {
        $selisih = intval($order['total']) - intval($paidAmount);
        $msg .= "Nominal yang terlihat/masuk pada bukti: " . rupiah($paidAmount) . "\n";
        if ($selisih > 0) {
            $msg .= "Kekurangan pembayaran: " . rupiah($selisih) . "\n";
        }
    }

    $msg .= "Alasan: " . $reason . "\n\n";

    if ($proofUrl !== '') {
        $msg .= "Bukti pembayaran yang kami terima/cek:\n" . $proofUrl . "\n\n";
    }

    $msg .= "Silakan upload ulang bukti pembayaran melalui link berikut:\n" . $paymentUrl . "\n\n";
    $msg .= "Cek status pesanan:\n" . $statusUrl . "\n\n";
    $msg .= "Jika merasa pembayaran sudah benar, silakan balas pesan ini agar admin Nina FNB bisa membantu pengecekan.";
    return $msg;
}

?>

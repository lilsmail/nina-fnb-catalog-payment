<?php
include 'partials_header.php';
include_once __DIR__ . '/../config/whatsapp.php';
$settingsFile = __DIR__ . '/../config/whatsapp_settings.json';
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'auto_send' => isset($_POST['auto_send']),
        'enabled' => isset($_POST['enabled']),
        'endpoint' => trim($_POST['endpoint'] ?? ''),
        'token' => trim($_POST['token'] ?? ''),
        'mode' => $_POST['mode'] ?? 'json',
        'target_field' => trim($_POST['target_field'] ?? 'target'),
        'message_field' => trim($_POST['message_field'] ?? 'message'),
        'token_header' => trim($_POST['token_header'] ?? 'Authorization')
    ];
    file_put_contents($settingsFile, json_encode($data, JSON_PRETTY_PRINT));
    $flash = 'Pengaturan WhatsApp berhasil disimpan.';
    $whatsapp_auto_send_invoice = $data['auto_send'];
    $whatsapp_gateway_enabled = $data['enabled'];
    $whatsapp_api_endpoint = $data['endpoint'];
    $whatsapp_api_token = $data['token'];
    $whatsapp_request_mode = $data['mode'];
    $whatsapp_target_field = $data['target_field'];
    $whatsapp_message_field = $data['message_field'];
    $whatsapp_token_header = $data['token_header'];
}
?>
<div class="admin-page-title"><h1>Invoice WhatsApp</h1><p>Atur pengiriman invoice otomatis ke WhatsApp customer.</p></div>
<?php if($flash): ?><div class="alert success"><?= e($flash); ?></div><?php endif; ?>

<section class="admin-card">
  <h2>Mode Pengiriman</h2>
  <div class="warning-box">
    <strong>Catatan:</strong> Kirim WhatsApp otomatis tanpa klik membutuhkan API/gateway WhatsApp. Kalau belum punya token gateway, matikan gateway dan pakai tombol <b>Kirim Manual via WhatsApp</b> pada detail pesanan.
  </div>
  <form method="POST" class="admin-form grid-form">
    <label class="checkbox-line full-field"><input type="checkbox" name="auto_send" <?= !empty($whatsapp_auto_send_invoice)?'checked':''; ?>> Kirim/siapkan invoice otomatis setelah customer checkout</label>
    <label class="checkbox-line full-field"><input type="checkbox" name="enabled" <?= !empty($whatsapp_gateway_enabled)?'checked':''; ?>> Aktifkan pengiriman via API Gateway</label>

    <div class="full-field"><label>Endpoint API Gateway</label><input type="text" name="endpoint" value="<?= e($whatsapp_api_endpoint); ?>" placeholder="https://alamat-api-gateway/send"></div>
    <div><label>Token API</label><input type="text" name="token" value="<?= e($whatsapp_api_token); ?>" placeholder="Token dari gateway"></div>
    <div><label>Header Token</label><input type="text" name="token_header" value="<?= e($whatsapp_token_header); ?>" placeholder="Authorization"></div>
    <div><label>Mode Request</label><select name="mode"><option value="json" <?= $whatsapp_request_mode==='json'?'selected':''; ?>>JSON</option><option value="form" <?= $whatsapp_request_mode==='form'?'selected':''; ?>>Form Data</option></select></div>
    <div><label>Field Nomor Tujuan</label><input type="text" name="target_field" value="<?= e($whatsapp_target_field); ?>"></div>
    <div><label>Field Pesan</label><input type="text" name="message_field" value="<?= e($whatsapp_message_field); ?>"></div>
    <div class="full-field"><button class="btn primary" type="submit">Simpan Pengaturan</button></div>
  </form>
</section>

<section class="admin-card">
  <h2>Cara Kerja</h2>
  <ol class="admin-help-list">
    <li>Customer checkout dan mengisi nomor WhatsApp.</li>
    <li>Sistem membuat invoice web otomatis.</li>
    <li>Jika gateway aktif dan konfigurasi benar, sistem mengirim pesan invoice ke WhatsApp customer.</li>
    <li>Jika gateway belum aktif, admin bisa buka detail pesanan lalu klik <b>Kirim Manual via WhatsApp</b>.</li>
  </ol>
</section>
<?php include 'partials_footer.php'; ?>

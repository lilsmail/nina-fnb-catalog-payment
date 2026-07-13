<?php
include 'config/database.php';
include 'config/app.php';
include 'config/helpers.php';
$code = mysqli_real_escape_string($conn, $_GET['code'] ?? '');
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_code='$code'"));
if (!$order) die('Invoice tidak ditemukan.');
$items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=" . intval($order['id']) . " ORDER BY id ASC");
include 'partials/header.php';
?>
<section class="page-title invoice-title">
  <h1>Invoice Pesanan</h1>
  <p>Kode invoice: <strong><?= e($order['order_code']); ?></strong></p>
</section>

<section class="container invoice-box">
  <div class="invoice-head">
    <div>
      <h2><?= e($site_name); ?></h2>
      <p>Invoice pemesanan katering</p>
    </div>
    <div class="invoice-status">
      <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span>
    </div>
  </div>

  <div class="invoice-info-grid">
    <div>
      <h3>Data Customer</h3>
      <p><strong>Nama:</strong> <?= e($order['customer_name']); ?></p>
      <p><strong>WhatsApp:</strong> <?= e($order['phone']); ?></p>
      <?php if(!empty($order['email'])): ?><p><strong>Email:</strong> <?= e($order['email']); ?></p><?php endif; ?>
      <p><strong>Alamat:</strong> <?= nl2br(e($order['address'])); ?></p>
    </div>
    <div>
      <h3>Detail Acara</h3>
      <p><strong>Tanggal order:</strong> <?= date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
      <?php if(!empty($order['event_date'])): ?><p><strong>Tanggal acara:</strong> <?= date('d/m/Y', strtotime($order['event_date'])); ?> <?= !empty($order['event_time']) ? substr($order['event_time'],0,5) : ''; ?></p><?php endif; ?>
      <p><strong>Metode bayar:</strong> <?= e(strtoupper(str_replace('_',' ', $order['payment_method']))); ?></p>
      <p><strong>Status order:</strong> <?= e(status_label($order['order_status'])); ?></p>
    </div>
  </div>

  <table class="cart-table invoice-table">
    <tr><th>Paket</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr>
    <?php while($item = mysqli_fetch_assoc($items)): ?>
      <tr>
        <td>
          <strong><?= e($item['package_name']); ?></strong><br>
          <small><?= e($item['category_name']); ?></small>
          <?php $opts=json_decode($item['selected_options'], true); if($opts): ?>
            <div class="selected-options">
            <?php foreach($opts as $g=>$v): ?>
              <span><?= e($g); ?>: <?= e($v); ?></span>
            <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </td>
        <td><?= rupiah($item['price']); ?></td>
        <td><?= (int)$item['qty']; ?></td>
        <td><?= rupiah($item['subtotal']); ?></td>
      </tr>
    <?php endwhile; ?>
    <tr><th colspan="3">Subtotal</th><th><?= rupiah($order['subtotal']); ?></th></tr>
    <?php if((int)$order['service_fee'] > 0): ?><tr><th colspan="3">Biaya layanan</th><th><?= rupiah($order['service_fee']); ?></th></tr><?php endif; ?>
    <tr><th colspan="3">Total</th><th><?= rupiah($order['total']); ?></th></tr>
  </table>

  <?php if($order['payment_status'] === 'ditolak'): ?>
    <div class="alert danger"><strong>Pembayaran ditolak.</strong><br><?php if(!empty($order['rejection_reason'])): ?>Alasan: <?= nl2br(e($order['rejection_reason'])); ?><?php else: ?>Silakan upload ulang bukti pembayaran.<?php endif; ?></div>
  <?php endif; ?>

  <div class="invoice-actions">
    <a class="btn primary" href="payment.php?code=<?= urlencode($order['order_code']); ?>">Bayar / Upload Bukti</a>
    <a class="btn secondary" href="status.php?code=<?= urlencode($order['order_code']); ?>">Cek Status</a>
    <button class="btn secondary" onclick="window.print()">Print Invoice</button>
  </div>
</section>
<?php include 'partials/footer.php'; ?>

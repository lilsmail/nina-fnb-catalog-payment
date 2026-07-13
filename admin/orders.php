<?php
include 'partials_header.php';

$q = trim($_GET['q'] ?? '');
$paymentStatus = trim($_GET['payment_status'] ?? '');
$orderStatus = trim($_GET['order_status'] ?? '');
$whereParts = [];

if ($q !== '') {
    $safeQ = mysqli_real_escape_string($conn, $q);
    $whereParts[] = "(order_code LIKE '%$safeQ%' OR customer_name LIKE '%$safeQ%' OR phone LIKE '%$safeQ%')";
}
if ($paymentStatus !== '') {
    $safePay = mysqli_real_escape_string($conn, $paymentStatus);
    $whereParts[] = "payment_status='$safePay'";
}
if ($orderStatus !== '') {
    $safeOrder = mysqli_real_escape_string($conn, $orderStatus);
    $whereParts[] = "order_status='$safeOrder'";
}
$where = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';
$orders = mysqli_query($conn, "SELECT * FROM orders $where ORDER BY id DESC");
$resultCount = mysqli_num_rows($orders);
?>
<div class="admin-page-title title-with-action">
  <div>
    <span class="eyebrow">Manajemen Order</span>
    <h1>Data Pesanan</h1>
    <p>Cari pesanan, filter status, verifikasi pembayaran, dan kirim invoice WhatsApp.</p>
  </div>
  <a class="btn secondary" target="_blank" href="../menu.php">Lihat Menu Customer</a>
</div>

<section class="admin-card filter-card">
  <form method="GET" class="admin-filter-form">
    <div class="filter-search">
      <label>Cari Pesanan</label>
      <input type="text" name="q" value="<?= e($q); ?>" placeholder="Kode order, nama customer, atau nomor WhatsApp">
    </div>
    <div>
      <label>Status Pembayaran</label>
      <select name="payment_status">
        <option value="">Semua</option>
        <?php foreach(['menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','dibatalkan'] as $s): ?>
          <option value="<?= $s; ?>" <?= $paymentStatus===$s?'selected':''; ?>><?= e(status_label($s)); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Status Order</label>
      <select name="order_status">
        <option value="">Semua</option>
        <?php foreach(['pending','diproses','dikirim','selesai','dibatalkan'] as $s): ?>
          <option value="<?= $s; ?>" <?= $orderStatus===$s?'selected':''; ?>><?= e(status_label($s)); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-buttons">
      <button class="btn primary" type="submit">Terapkan</button>
      <a class="btn secondary" href="orders.php">Reset</a>
    </div>
  </form>
</section>

<div class="tabs admin-filter quick-tabs">
  <a class="tab <?= $paymentStatus==='' && $orderStatus==='' && $q===''?'active':''; ?>" href="orders.php">Semua</a>
  <a class="tab <?= $orderStatus==='pending'?'active':''; ?>" href="orders.php?order_status=pending">Order Baru</a>
  <a class="tab <?= $paymentStatus==='menunggu_verifikasi'?'active':''; ?>" href="orders.php?payment_status=menunggu_verifikasi">Verifikasi Bayar</a>
  <a class="tab <?= $paymentStatus==='lunas'?'active':''; ?>" href="orders.php?payment_status=lunas">Lunas</a>
  <a class="tab <?= $paymentStatus==='ditolak'?'active':''; ?>" href="orders.php?payment_status=ditolak">Ditolak</a>
  <a class="tab <?= $orderStatus==='selesai'?'active':''; ?>" href="orders.php?order_status=selesai">Selesai</a>
</div>

<section class="admin-card">
  <div class="admin-card-head">
    <div>
      <h2>Daftar Pesanan</h2>
      <p class="muted">Ditemukan <?= (int)$resultCount; ?> pesanan.</p>
    </div>
  </div>
  <?php if($resultCount === 0): ?>
    <div class="empty-state"><strong>Pesanan tidak ditemukan.</strong><p>Coba reset filter atau gunakan kata kunci lain.</p></div>
  <?php else: ?>
    <div class="table-wrap">
    <table class="admin-table nice-table">
      <tr><th>Kode & Tanggal</th><th>Customer</th><th>Total</th><th>Pembayaran</th><th>Order</th><th>Invoice WA</th><th>Aksi</th></tr>
      <?php while($o = mysqli_fetch_assoc($orders)): ?>
        <tr>
          <td><strong><?= e($o['order_code']); ?></strong><br><small><?= date('d/m/Y H:i', strtotime($o['created_at'])); ?></small></td>
          <td><strong><?= e($o['customer_name']); ?></strong><br><small><?= e($o['phone']); ?></small></td>
          <td><strong><?= rupiah($o['total']); ?></strong><br><small><?= e(strtoupper(str_replace('_',' ', $o['payment_method']))); ?></small></td>
          <td><span class="status-badge <?= e(status_class($o['payment_status'])); ?>"><?= e(status_label($o['payment_status'])); ?></span></td>
          <td><span class="status-badge <?= e(status_class($o['order_status'])); ?>"><?= e(status_label($o['order_status'])); ?></span></td>
          <td><span class="status-badge <?= e(status_class($o['invoice_whatsapp_status'])); ?>"><?= e(status_label($o['invoice_whatsapp_status'])); ?></span></td>
          <td><a class="btn tiny" href="order_detail.php?id=<?= (int)$o['id']; ?>">Kelola</a></td>
        </tr>
      <?php endwhile; ?>
    </table>
    </div>
  <?php endif; ?>
</section>
<?php include 'partials_footer.php'; ?>

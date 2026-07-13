<?php
include 'partials_header.php';

function admin_scalar($sql, $field='total') {
    global $conn;
    $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    return $row[$field] ?? 0;
}

$totalOrders = admin_scalar("SELECT COUNT(*) AS total FROM orders");
$newOrders = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE order_status='pending'");
$verifyPayment = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE payment_status='menunggu_verifikasi'");
$waitingPayment = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE payment_status='menunggu_pembayaran'");
$paidOrders = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE payment_status='lunas'");
$rejectedPayment = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE payment_status='ditolak'");
$doneOrders = admin_scalar("SELECT COUNT(*) AS total FROM orders WHERE order_status='selesai'");
$revenue = admin_scalar("SELECT COALESCE(SUM(total),0) AS total FROM orders WHERE payment_status='lunas'");
$activePackages = admin_scalar("SELECT COUNT(*) AS total FROM packages WHERE is_active=1");
$activeGallery = admin_scalar("SELECT COUNT(*) AS total FROM gallery WHERE is_active=1");
$latest = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC LIMIT 8");
$todo = mysqli_query($conn, "SELECT * FROM orders WHERE payment_status='menunggu_verifikasi' OR payment_status='ditolak' OR order_status='pending' ORDER BY id DESC LIMIT 5");
$paymentBreakdown = mysqli_query($conn, "SELECT payment_status, COUNT(*) AS total FROM orders GROUP BY payment_status");
?>
<div class="admin-page-title title-with-action">
  <div>
    <span class="eyebrow">Ringkasan Hari Ini</span>
    <h1>Dashboard</h1>
    <p>Pusat kontrol Nina FNB untuk melihat order, pembayaran, paket, dan invoice WhatsApp.</p>
  </div>
  <div class="admin-actions-inline">
    <a href="orders.php" class="btn primary">Lihat Pesanan</a>
    <a href="packages.php" class="btn secondary">Tambah Paket</a>
  </div>
</div>

<div class="admin-stats stat-v2">
  <a href="orders.php" class="stat-card"><span class="stat-icon">🧾</span><small>Total Pesanan</small><strong><?= (int)$totalOrders; ?></strong><p>Semua order yang masuk</p></a>
  <a href="orders.php?order_status=pending" class="stat-card warning"><span class="stat-icon">🔔</span><small>Order Baru</small><strong><?= (int)$newOrders; ?></strong><p>Perlu dicek admin</p></a>
  <a href="orders.php?payment_status=menunggu_verifikasi" class="stat-card info"><span class="stat-icon">💳</span><small>Verifikasi Bayar</small><strong><?= (int)$verifyPayment; ?></strong><p>Bukti pembayaran masuk</p></a>
  <a href="orders.php?payment_status=lunas" class="stat-card success"><span class="stat-icon">💰</span><small>Omzet Lunas</small><strong><?= rupiah($revenue); ?></strong><p><?= (int)$paidOrders; ?> pesanan lunas</p></a>
</div>

<div class="dashboard-grid">
  <section class="admin-card dashboard-card large-card">
    <div class="admin-card-head">
      <div>
        <h2>Pesanan Terbaru</h2>
        <p class="muted">Klik detail untuk verifikasi pembayaran, update status, atau kirim invoice.</p>
      </div>
      <a href="orders.php" class="btn secondary">Lihat Semua</a>
    </div>
    <?php if(mysqli_num_rows($latest) === 0): ?>
      <div class="empty-state"><strong>Belum ada pesanan.</strong><p>Pesanan customer akan muncul di sini setelah checkout.</p></div>
    <?php else: ?>
      <div class="table-wrap">
      <table class="admin-table nice-table">
        <tr><th>Kode</th><th>Customer</th><th>Total</th><th>Pembayaran</th><th>Order</th><th>Aksi</th></tr>
        <?php while($o = mysqli_fetch_assoc($latest)): ?>
          <tr>
            <td><strong><?= e($o['order_code']); ?></strong><br><small><?= date('d/m/Y H:i', strtotime($o['created_at'])); ?></small></td>
            <td><strong><?= e($o['customer_name']); ?></strong><br><small><?= e($o['phone']); ?></small></td>
            <td><strong><?= rupiah($o['total']); ?></strong><br><small><?= e(strtoupper(str_replace('_',' ', $o['payment_method']))); ?></small></td>
            <td><span class="status-badge <?= e(status_class($o['payment_status'])); ?>"><?= e(status_label($o['payment_status'])); ?></span></td>
            <td><span class="status-badge <?= e(status_class($o['order_status'])); ?>"><?= e(status_label($o['order_status'])); ?></span></td>
            <td><a class="btn tiny" href="order_detail.php?id=<?= (int)$o['id']; ?>">Detail</a></td>
          </tr>
        <?php endwhile; ?>
      </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="side-stack">
    <section class="admin-card quick-card">
      <h2>Aksi Cepat</h2>
      <div class="quick-actions">
        <a href="orders.php?payment_status=menunggu_verifikasi">✅ Verifikasi Pembayaran</a>
        <a href="orders.php?payment_status=ditolak">⚠️ Pembayaran Ditolak</a>
        <a href="packages.php">🍱 Tambah/Edit Paket</a>
        <a href="gallery.php">🖼️ Upload Gallery</a>
        <a href="settings.php">💬 Setting WhatsApp</a>
      </div>
    </section>

    <section class="admin-card quick-card">
      <h2>Perlu Ditangani</h2>
      <?php if(mysqli_num_rows($todo) === 0): ?>
        <div class="mini-empty">Tidak ada tugas mendesak.</div>
      <?php else: ?>
        <div class="todo-list">
          <?php while($t = mysqli_fetch_assoc($todo)): ?>
            <a href="order_detail.php?id=<?= (int)$t['id']; ?>">
              <strong><?= e($t['order_code']); ?></strong>
              <span><?= e($t['customer_name']); ?> · <?= rupiah($t['total']); ?></span>
              <small><?= e(status_label($t['payment_status'])); ?> / <?= e(status_label($t['order_status'])); ?></small>
            </a>
          <?php endwhile; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="admin-card quick-card">
      <h2>Konten Website</h2>
      <div class="content-metrics">
        <div><strong><?= (int)$activePackages; ?></strong><span>Paket aktif</span></div>
        <div><strong><?= (int)$activeGallery; ?></strong><span>Foto gallery</span></div>
        <div><strong><?= (int)$doneOrders; ?></strong><span>Order selesai</span></div>
        <div><strong><?= (int)$waitingPayment; ?></strong><span>Menunggu bayar</span></div>
        <div><strong><?= (int)$rejectedPayment; ?></strong><span>Bayar ditolak</span></div>
      </div>
    </section>
  </aside>
</div>
<?php include 'partials_footer.php'; ?>

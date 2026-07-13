<?php
include 'partials_header.php';
include_once __DIR__ . '/../config/app.php';
include_once __DIR__ . '/../config/whatsapp.php';
$id = intval($_GET['id'] ?? 0);
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id=$id"));
if (!$order) die('Order tidak ditemukan.');

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status'] ?? $order['payment_status']);
    $order_status = mysqli_real_escape_string($conn, $_POST['order_status'] ?? $order['order_status']);
    if ($payment_status !== 'ditolak') {
        mysqli_query($conn, "UPDATE orders SET payment_status='$payment_status', order_status='$order_status', rejection_reason=NULL, rejection_paid_amount=NULL, rejected_at=NULL WHERE id=$id");
    } else {
        mysqli_query($conn, "UPDATE orders SET payment_status='$payment_status', order_status='$order_status' WHERE id=$id");
    }
    $flash = 'Status berhasil diperbarui.';
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id=$id"));
}

$items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=$id ORDER BY id ASC");
$message = build_invoice_message($conn, $id);
$manualLink = whatsapp_manual_link($order['phone'], $message);
$rejectMessage = build_payment_rejected_message($conn, $id, $order['rejection_reason'] ?? '');
$rejectManualLink = whatsapp_manual_link($order['phone'], $rejectMessage);
$logs = mysqli_query($conn, "SELECT * FROM invoice_logs WHERE order_id=$id ORDER BY id DESC LIMIT 5");
?>
<div class="admin-page-title title-with-action">
  <div>
    <a class="breadcrumb-link" href="orders.php">← Kembali ke Pesanan</a>
    <span class="eyebrow">Detail Pesanan</span>
    <h1><?= e($order['order_code']); ?></h1>
    <p>Dibuat pada <?= date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
  </div>
  <div class="status-group">
    <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span>
    <span class="status-badge <?= e(status_class($order['order_status'])); ?>"><?= e(status_label($order['order_status'])); ?></span>
  </div>
</div>

<?php if($flash): ?><div class="alert success"><?= e($flash); ?></div><?php endif; ?>
<?php if(isset($_GET['sent'])): ?><div class="alert success">Invoice diproses. Jika gateway belum aktif, gunakan tombol kirim manual.</div><?php endif; ?>
<?php if(isset($_GET['rejected'])): ?><div class="alert danger">Pembayaran ditandai sebagai ditolak. Customer bisa upload ulang bukti pembayaran melalui halaman status/pembayaran.</div><?php endif; ?>

<section class="admin-card order-action-card">
  <div>
    <h2>Invoice & Aksi Cepat</h2>
    <p class="muted">Gunakan tombol di bawah untuk melihat invoice atau mengirimkannya ke WhatsApp customer.</p>
  </div>
  <div class="admin-actions-inline">
    <a class="btn secondary" target="_blank" href="../invoice.php?code=<?= urlencode($order['order_code']); ?>">Lihat Invoice</a>
    <a class="btn primary" href="send_invoice.php?id=<?= (int)$order['id']; ?>">Kirim via Gateway</a>
    <a class="btn whatsapp-btn" target="_blank" href="<?= e($manualLink); ?>">Kirim Manual WA</a>
  </div>
</section>

<div class="admin-detail-grid detail-v2">
  <section class="admin-card customer-card">
    <h2>Data Customer</h2>
    <div class="info-list">
      <div><span>Nama</span><strong><?= e($order['customer_name']); ?></strong></div>
      <div><span>WhatsApp</span><strong><?= e($order['phone']); ?></strong></div>
      <div><span>Email</span><strong><?= e($order['email'] ?: '-'); ?></strong></div>
      <div><span>Alamat</span><p><?= nl2br(e($order['address'])); ?></p></div>
      <?php if(!empty($order['event_date'])): ?>
        <div><span>Tanggal Acara</span><strong><?= date('d/m/Y', strtotime($order['event_date'])); ?> <?= !empty($order['event_time']) ? substr($order['event_time'],0,5) : ''; ?></strong></div>
      <?php endif; ?>
      <?php if(!empty($order['notes'])): ?><div><span>Catatan</span><p><?= nl2br(e($order['notes'])); ?></p></div><?php endif; ?>
    </div>
  </section>

  <section class="admin-card status-editor-card">
    <h2>Update Status</h2>
    <form method="POST" class="admin-form compact">
      <label>Status Pembayaran</label>
      <select name="payment_status">
        <?php foreach(['menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','dibatalkan'] as $s): ?>
          <option value="<?= $s; ?>" <?= $order['payment_status']===$s?'selected':''; ?>><?= e(status_label($s)); ?></option>
        <?php endforeach; ?>
      </select>
      <label>Status Order</label>
      <select name="order_status">
        <?php foreach(['pending','diproses','dikirim','selesai','dibatalkan'] as $s): ?>
          <option value="<?= $s; ?>" <?= $order['order_status']===$s?'selected':''; ?>><?= e(status_label($s)); ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn primary full" type="submit">Simpan Perubahan</button>
    </form>
    <div class="status-help">
      <strong>Alur saran:</strong> Pending → Diproses → Dikirim/Selesai. Pembayaran: Menunggu → Verifikasi → Lunas.
    </div>
  </section>
</div>

<section class="admin-card reject-payment-card">
  <div class="admin-card-head">
    <div>
      <h2>Tolak Pembayaran</h2>
      <p class="muted">Gunakan jika bukti pembayaran tidak valid, nominal tidak sesuai, atau gambar tidak terbaca. Customer akan melihat alasan penolakan di halaman cek status.</p>
    </div>
    <?php if($order['payment_status'] === 'ditolak'): ?>
      <span class="status-badge danger">Sudah Ditolak</span>
    <?php endif; ?>
  </div>
  <?php if($order['payment_status'] === 'ditolak' && !empty($order['rejection_reason'])): ?>
    <div class="alert danger">
      <strong>Alasan saat ini:</strong><br><?= nl2br(e($order['rejection_reason'])); ?>
      <?php if(!empty($order['rejection_paid_amount'])): ?>
        <br><br><strong>Nominal pada bukti/yang masuk:</strong> <?= rupiah($order['rejection_paid_amount']); ?>
        <?php $diff = (int)$order['total'] - (int)$order['rejection_paid_amount']; if($diff > 0): ?>
          <br><strong>Kekurangan:</strong> <?= rupiah($diff); ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <form method="POST" action="reject_payment.php" class="admin-form reject-form">
    <input type="hidden" name="order_id" value="<?= (int)$order['id']; ?>">
    <label>Alasan penolakan</label>
    <textarea name="rejection_reason" placeholder="Contoh: Nominal transfer kurang dari total invoice / bukti pembayaran kurang jelas." required><?= e($order['rejection_reason'] ?? ''); ?></textarea>

    <label>Nominal yang terlihat/masuk pada bukti pembayaran <small>(opsional)</small></label>
    <input type="number" name="rejection_paid_amount" min="0" placeholder="Contoh: 100000" value="<?= e($order['rejection_paid_amount'] ?? ''); ?>">
    <p class="form-hint">Total invoice: <strong><?= rupiah($order['total']); ?></strong>. Jika diisi, pesan WhatsApp akan menampilkan kekurangan pembayaran secara otomatis.</p>

    <?php if(!empty($order['payment_proof'])): ?>
      <div class="proof-note">
        <strong>Bukti yang akan dikirim ulang ke customer:</strong>
        <a target="_blank" href="../<?= e($order['payment_proof']); ?>">Lihat bukti pembayaran</a>
        <small>Link bukti ini akan ikut masuk ke pesan WhatsApp penolakan.</small>
      </div>
    <?php endif; ?>

    <label class="checkbox-line"><input type="checkbox" name="send_whatsapp" value="1"> Kirim notifikasi via gateway WhatsApp jika gateway aktif</label>
    <div class="admin-actions-inline">
      <button class="btn danger-btn" type="submit" onclick="return confirm('Tolak pembayaran ini? Status customer akan berubah menjadi Pembayaran Ditolak.');">Tolak Pembayaran</button>
      <button class="btn whatsapp-btn" type="submit" name="manual_redirect" value="1" onclick="return confirm('Tolak pembayaran dan buka WhatsApp untuk kirim notifikasi ke customer?');">Tolak & Kirim WA Manual</button>
      <a class="btn secondary" target="_blank" href="<?= e($rejectManualLink); ?>">Preview WA Tersimpan</a>
    </div>
  </form>
</section>

<section class="admin-card">
  <div class="admin-card-head">
    <div>
      <h2>Item Pesanan</h2>
      <p class="muted">Rincian paket yang dipesan customer.</p>
    </div>
    <div class="total-chip">Total: <?= rupiah($order['total']); ?></div>
  </div>

  <div class="table-wrap">
  <table class="admin-table nice-table">
    <tr><th>Paket</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr>
    <?php while($it = mysqli_fetch_assoc($items)): ?>
      <tr>
        <td>
          <strong><?= e($it['package_name']); ?></strong><br><small><?= e($it['category_name']); ?></small>
          <?php $opts=json_decode($it['selected_options'], true); if($opts): ?>
            <div class="selected-options">
              <?php foreach($opts as $g=>$v): ?><span><?= e($g); ?>: <?= e($v); ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
        </td>
        <td><?= rupiah($it['price']); ?></td>
        <td><?= (int)$it['qty']; ?></td>
        <td><strong><?= rupiah($it['subtotal']); ?></strong></td>
      </tr>
    <?php endwhile; ?>
    <tr><th colspan="3">Total</th><th><?= rupiah($order['total']); ?></th></tr>
  </table>
  </div>
</section>

<div class="admin-detail-grid detail-v2">
  <section class="admin-card">
    <h2>Pembayaran</h2>
    <div class="payment-summary">
      <div><span>Metode</span><strong><?= e(strtoupper(str_replace('_',' ', $order['payment_method']))); ?></strong></div>
      <div><span>Total</span><strong><?= rupiah($order['total']); ?></strong></div>
      <div><span>Status</span><span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span></div>
    </div>
    <?php if(!empty($order['payment_proof'])): ?>
      <p><a class="btn secondary" target="_blank" href="../<?= e($order['payment_proof']); ?>">Buka Bukti Pembayaran</a></p>
    <?php else: ?>
      <div class="mini-empty">Belum ada bukti pembayaran.</div>
    <?php endif; ?>
  </section>

  <section class="admin-card">
    <h2>Log Invoice WhatsApp</h2>
    <?php if(mysqli_num_rows($logs) === 0): ?>
      <div class="mini-empty">Belum ada log pengiriman.</div>
    <?php endif; ?>
    <?php while($log = mysqli_fetch_assoc($logs)): ?>
      <div class="log-item">
        <strong><?= e(status_label($log['status'])); ?></strong>
        <small><?= date('d/m/Y H:i', strtotime($log['created_at'])); ?></small>
        <p><?= e(mb_strimwidth($log['gateway_response'], 0, 170, '...')); ?></p>
      </div>
    <?php endwhile; ?>
  </section>
</div>

<section class="admin-card">
  <details class="payload-detail">
    <summary>Preview pesan invoice WhatsApp</summary>
    <textarea readonly><?= e($message); ?></textarea>
  </details>
</section>
<?php include 'partials_footer.php'; ?>

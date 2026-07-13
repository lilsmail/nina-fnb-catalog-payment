<?php
include 'config/database.php';
include 'config/app.php';
include 'config/qris.php';
include 'config/helpers.php';

$code = mysqli_real_escape_string($conn, $_GET['code'] ?? '');
$q = mysqli_query($conn, "SELECT * FROM orders WHERE order_code='$code'");
$order = mysqli_fetch_assoc($q);
if (!$order) { die('Order tidak ditemukan.'); }

$items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=" . intval($order['id']));
$qris_payload = qris_build_dynamic_payload($qris_static_payload, intval($order['total']), $order['order_code']);
$is_qris_ready = trim($qris_static_payload) !== '';

include 'partials/header.php';
?>
<section class="page-title">
  <h1>Pembayaran Pesanan</h1>
  <p>Kode pesanan: <strong><?= htmlspecialchars($order['order_code']); ?></strong></p>
</section>

<section class="container payment-layout">
  <?php if($order['payment_status'] === 'ditolak'): ?>
    <div class="alert danger payment-rejected-alert">
      <strong>Pembayaran sebelumnya ditolak admin.</strong><br>
      <?php if(!empty($order['rejection_reason'])): ?>Alasan: <?= nl2br(e($order['rejection_reason'])); ?><?php else: ?>Silakan upload ulang bukti pembayaran yang benar.<?php endif; ?>
      <?php if(!empty($order['rejection_paid_amount'])): ?>
        <br><br>Total tagihan: <strong><?= rupiah($order['total']); ?></strong><br>
        Nominal pada bukti/yang masuk: <strong><?= rupiah($order['rejection_paid_amount']); ?></strong>
        <?php $diff = (int)$order['total'] - (int)$order['rejection_paid_amount']; if($diff > 0): ?>
          <br>Kekurangan pembayaran: <strong><?= rupiah($diff); ?></strong>
        <?php endif; ?>
      <?php endif; ?>
      <?php if(!empty($order['payment_proof'])): ?>
        <br><br><a class="btn secondary" target="_blank" href="<?= e($order['payment_proof']); ?>">Lihat Bukti yang Ditolak</a>
      <?php endif; ?>
    </div>
  <?php elseif($order['payment_status'] === 'lunas'): ?>
    <div class="alert success payment-rejected-alert">Pembayaran sudah diverifikasi lunas oleh admin.</div>
  <?php endif; ?>
  <div class="payment-card">
    <h2>Instruksi Pembayaran</h2>
    <p>Total yang harus dibayar:</p>
    <div class="pay-total">Rp <?= number_format($order['total'], 0, ',', '.'); ?></div>

    <?php if($order['payment_method'] === 'transfer_bank'): ?>
      <div class="bank-box">
        <p>Transfer sesuai total belanja ke:</p>
        <h3><?= htmlspecialchars($bank_name); ?> - <?= htmlspecialchars($bank_account); ?></h3>
        <p>a.n. <?= htmlspecialchars($bank_owner); ?></p>
        <p class="payment-note">Pastikan nominal transfer sama dengan total pesanan agar mudah diverifikasi.</p>
      </div>

    <?php elseif($order['payment_method'] === 'qris'): ?>
      <div class="bank-box qris-box">
        <p>Scan QRIS berikut. Nominal QR dibuat otomatis sesuai total belanja:</p>
        <div id="qris-dynamic" class="qris-dynamic"></div>
        <div class="qris-amount-label">Nominal QRIS: Rp <?= number_format($order['total'], 0, ',', '.'); ?></div>

        <?php if(!$is_qris_ready): ?>
          <div class="warning-box">
            <strong>Mode simulasi.</strong> Masukkan payload QRIS statis merchant Nina FNB di <code>config/app.php</code> pada variabel <code>$qris_static_payload</code> agar QRIS ini bisa digunakan untuk transaksi asli.
          </div>
        <?php endif; ?>

        <details class="payload-detail">
          <summary>Lihat payload QRIS</summary>
          <textarea readonly><?= htmlspecialchars($qris_payload); ?></textarea>
        </details>
      </div>

      <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var el = document.getElementById('qris-dynamic');
          if (typeof QRCode !== 'undefined' && el) {
            new QRCode(el, {
              text: <?= json_encode($qris_payload); ?>,
              width: 240,
              height: 240,
              correctLevel: QRCode.CorrectLevel.M
            });
          } else if (el) {
            el.innerHTML = '<div class="qris-placeholder">QRIS<br><small>Library QR belum termuat</small></div>';
          }
        });
      </script>

    <?php else: ?>
      <div class="bank-box">
        <p>Pembayaran akan dikonfirmasi manual oleh admin Nina FNB.</p>
        <p class="payment-note">Admin dapat menghubungi customer untuk DP atau pelunasan sesuai kesepakatan.</p>
      </div>
    <?php endif; ?>


    <?php if(!empty($order['payment_proof'])): ?>
      <div class="customer-proof-card payment-current-proof <?= $order['payment_status'] === 'ditolak' ? 'rejected' : ''; ?>">
        <div class="proof-card-head">
          <div>
            <span class="eyebrow">Bukti Tersimpan</span>
            <h3><?= $order['payment_status'] === 'ditolak' ? 'Bukti pembayaran yang ditolak' : 'Bukti pembayaran yang sudah Anda kirim'; ?></h3>
          </div>
          <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span>
        </div>
        <p>
          <?php if($order['payment_status'] === 'ditolak'): ?>
            Bukti di bawah ini adalah bukti yang ditolak admin. Cocokkan kembali nominal pembayaran, lalu upload bukti baru.
          <?php elseif($order['payment_status'] === 'menunggu_verifikasi'): ?>
            Bukti pembayaran Anda sudah masuk dan sedang menunggu verifikasi admin.
          <?php elseif($order['payment_status'] === 'lunas'): ?>
            Bukti pembayaran Anda sudah diverifikasi lunas oleh admin.
          <?php else: ?>
            Ini adalah bukti pembayaran terakhir yang tersimpan di sistem.
          <?php endif; ?>
        </p>

        <?php if(payment_proof_is_image($order['payment_proof'])): ?>
          <a href="<?= e($order['payment_proof']); ?>" target="_blank" class="proof-preview-link">
            <img src="<?= e($order['payment_proof']); ?>" alt="Bukti pembayaran <?= e($order['order_code']); ?>" class="payment-proof-preview">
          </a>
        <?php else: ?>
          <div class="pdf-proof-box">
            <strong>File bukti pembayaran</strong>
            <span><?= e(payment_proof_filename($order['payment_proof'])); ?></span>
            <small>Preview gambar hanya muncul untuk file JPG, PNG, WEBP, atau GIF. Untuk PDF, silakan buka file.</small>
          </div>
        <?php endif; ?>

        <div class="hero-actions proof-actions">
          <a class="btn secondary" target="_blank" href="<?= e($order['payment_proof']); ?>">Buka Bukti Ukuran Penuh</a>
          <a class="btn secondary" href="status.php?code=<?= urlencode($order['order_code']); ?>">Cek Status</a>
        </div>
      </div>
    <?php endif; ?>

    <form action="upload_payment.php" method="POST" enctype="multipart/form-data" class="upload-form">
      <input type="hidden" name="order_code" value="<?= htmlspecialchars($order['order_code']); ?>">
      <label>Upload bukti pembayaran</label>
      <input type="file" name="payment_proof" accept="image/*,.pdf" required>
      <button class="btn primary" type="submit">Kirim Bukti Pembayaran</button>
    </form>
  </div>

  <aside class="summary-box">
    <h2>Detail Pesanan</h2>
    <?php while($it = mysqli_fetch_assoc($items)): ?>
      <div class="summary-item">
        <span><?= htmlspecialchars($it['package_name']); ?> x<?= $it['qty']; ?></span>
        <b>Rp <?= number_format($it['subtotal'], 0, ',', '.'); ?></b>
      </div>
      <?php $opts = json_decode($it['selected_options'], true); if($opts): ?>
        <div class="selected-options small">
          <?php foreach($opts as $g => $v): ?>
            <span><?= htmlspecialchars($g); ?>: <?= htmlspecialchars($v); ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endwhile; ?>
    <hr>
    <div class="summary-total"><span>Total</span><b>Rp <?= number_format($order['total'], 0, ',', '.'); ?></b></div>
    <p>Status: <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span></p>
    <p><a href="status.php?code=<?= urlencode($order['order_code']); ?>" class="btn secondary full">Cek Status Pesanan</a></p>
  </aside>
</section>
<?php include 'partials/footer.php'; ?>

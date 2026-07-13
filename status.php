<?php
include 'config/database.php';
include 'config/app.php';
include 'config/helpers.php';

$code = trim($_GET['code'] ?? $_POST['order_code'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$order = null;
$items = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $code !== '') {
    $safeCode = mysqli_real_escape_string($conn, $code);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($safeCode === '' || $digits === '') {
            $error = 'Masukkan kode pesanan dan nomor WhatsApp.';
        }
    }

    if ($error === '') {
        $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE order_code='$safeCode' LIMIT 1"));
        if ($order && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $inputNorm = preg_replace('/[^0-9]/', '', $phone);
            $storedNorm = preg_replace('/[^0-9]/', '', $order['phone']);
            if (strpos($inputNorm, '0') === 0) $inputNorm = '62' . substr($inputNorm, 1);
            if (strpos($storedNorm, '0') === 0) $storedNorm = '62' . substr($storedNorm, 1);
            if ($inputNorm !== $storedNorm && substr($inputNorm, -8) !== substr($storedNorm, -8)) {
                $order = null;
            }
        }
        if ($order) {
            $items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id=" . intval($order['id']) . " ORDER BY id ASC");
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = 'Pesanan tidak ditemukan. Pastikan kode pesanan dan nomor WhatsApp benar.';
        }
    }
}

function step_active($order, $step) {
    if (!$order) return '';
    $payment = $order['payment_status'];
    $orderStatus = $order['order_status'];
    if ($step === 'dibuat') return 'done';
    if ($step === 'bayar') return in_array($payment, ['menunggu_verifikasi','lunas','ditolak'], true) ? 'done' : 'current';
    if ($step === 'verifikasi') {
        if ($payment === 'lunas') return 'done';
        if ($payment === 'ditolak') return 'rejected';
        if ($payment === 'menunggu_verifikasi') return 'current';
        return '';
    }
    if ($step === 'proses') return in_array($orderStatus, ['diproses','dikirim','selesai'], true) ? ($orderStatus === 'diproses' ? 'current' : 'done') : '';
    if ($step === 'selesai') return $orderStatus === 'selesai' ? 'done' : '';
    return '';
}

include 'partials/header.php';
?>
<section class="page-title">
  <h1>Cek Status Pesanan</h1>
  <p>Masukkan kode pesanan dan nomor WhatsApp untuk melihat status pembayaran/order.</p>
</section>

<section class="container status-page-layout">
  <div class="status-check-card">
    <h2>Cari Pesanan</h2>
    <?php if($error): ?><div class="alert danger"><?= e($error); ?></div><?php endif; ?>
    <form method="POST" class="checkout-form status-form">
      <label>Kode Pesanan</label>
      <input type="text" name="order_code" placeholder="Contoh: NFNB26071312345699" value="<?= e($code); ?>" required>
      <label>Nomor WhatsApp</label>
      <input type="text" name="phone" placeholder="Contoh: 081234567890" value="<?= e($phone); ?>" required>
      <button class="btn primary full" type="submit">Cek Status</button>
    </form>
    <p class="form-hint">Kode pesanan bisa dilihat di invoice, halaman pembayaran, atau pesan WhatsApp invoice.</p>
  </div>

  <?php if($order): ?>
  <div class="status-result-card">
    <div class="status-result-head">
      <div>
        <span class="eyebrow">Status Order</span>
        <h2><?= e($order['order_code']); ?></h2>
        <p>Dibuat: <?= date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
      </div>
      <div class="status-pills-stack">
        <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span>
        <span class="status-badge <?= e(status_class($order['order_status'])); ?>"><?= e(status_label($order['order_status'])); ?></span>
      </div>
    </div>

    <?php if($order['payment_status'] === 'ditolak'): ?>
      <div class="alert danger">
        <strong>Pembayaran ditolak admin.</strong><br>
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
    <?php elseif($order['payment_status'] === 'menunggu_verifikasi'): ?>
      <div class="alert info">Bukti pembayaran sudah diterima. Admin sedang melakukan verifikasi.</div>
    <?php elseif($order['payment_status'] === 'lunas'): ?>
      <div class="alert success">Pembayaran sudah lunas. Pesanan akan diproses sesuai jadwal.</div>
    <?php else: ?>
      <div class="alert warning">Pembayaran belum diterima. Silakan lakukan pembayaran dan upload bukti.</div>
    <?php endif; ?>


    <?php if(!empty($order['payment_proof'])): ?>
      <div class="customer-proof-card <?= $order['payment_status'] === 'ditolak' ? 'rejected' : ''; ?>">
        <div class="proof-card-head">
          <div>
            <span class="eyebrow">Bukti Pembayaran</span>
            <h3>Foto bukti yang Anda kirim</h3>
          </div>
          <span class="status-badge <?= e(status_class($order['payment_status'])); ?>"><?= e(status_label($order['payment_status'])); ?></span>
        </div>
        <p>
          Ini adalah bukti pembayaran terakhir yang tersimpan di sistem untuk pesanan ini.
          <?php if($order['payment_status'] === 'ditolak'): ?>Admin menolak pembayaran berdasarkan bukti ini, jadi silakan cek nominalnya lalu upload ulang bukti yang benar.<?php endif; ?>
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
          <?php if($order['payment_status'] === 'ditolak'): ?>
            <a class="btn primary" href="payment.php?code=<?= urlencode($order['order_code']); ?>">Upload Ulang Bukti</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="status-timeline">
      <div class="timeline-step <?= step_active($order, 'dibuat'); ?>"><span>1</span><div><strong>Pesanan Dibuat</strong><small>Order masuk ke sistem</small></div></div>
      <div class="timeline-step <?= step_active($order, 'bayar'); ?>"><span>2</span><div><strong>Pembayaran / Bukti</strong><small>Customer melakukan pembayaran</small></div></div>
      <div class="timeline-step <?= step_active($order, 'verifikasi'); ?>"><span>3</span><div><strong>Verifikasi Admin</strong><small>Validasi bukti pembayaran</small></div></div>
      <div class="timeline-step <?= step_active($order, 'proses'); ?>"><span>4</span><div><strong>Pesanan Diproses</strong><small>Tim menyiapkan pesanan</small></div></div>
      <div class="timeline-step <?= step_active($order, 'selesai'); ?>"><span>5</span><div><strong>Selesai</strong><small>Pesanan selesai/dikirim</small></div></div>
    </div>

    <div class="status-info-grid">
      <div><span>Nama</span><strong><?= e($order['customer_name']); ?></strong></div>
      <div><span>Total</span><strong><?= rupiah($order['total']); ?></strong></div>
      <div><span>Metode Bayar</span><strong><?= e(strtoupper(str_replace('_',' ', $order['payment_method']))); ?></strong></div>
      <div><span>Tanggal Acara</span><strong><?= !empty($order['event_date']) ? date('d/m/Y', strtotime($order['event_date'])) . (!empty($order['event_time']) ? ' ' . substr($order['event_time'], 0, 5) : '') : '-'; ?></strong></div>
    </div>

    <h3>Ringkasan Pesanan</h3>
    <div class="status-items">
      <?php while($it = mysqli_fetch_assoc($items)): ?>
        <div class="status-item-row">
          <div>
            <strong><?= e($it['package_name']); ?></strong>
            <small><?= e($it['category_name']); ?> × <?= (int)$it['qty']; ?></small>
          </div>
          <b><?= rupiah($it['subtotal']); ?></b>
        </div>
      <?php endwhile; ?>
    </div>

    <div class="hero-actions status-actions">
      <a class="btn primary" href="payment.php?code=<?= urlencode($order['order_code']); ?>"><?= $order['payment_status'] === 'ditolak' ? 'Upload Ulang Bukti' : 'Bayar / Upload Bukti'; ?></a>
      <a class="btn secondary" href="invoice.php?code=<?= urlencode($order['order_code']); ?>">Lihat Invoice</a>
      <a class="btn secondary" href="menu.php">Pesan Lagi</a>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php include 'partials/footer.php'; ?>

<?php include 'config/database.php'; include 'config/app.php'; include 'partials/header.php';
if(empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }
$subtotal=0; foreach($_SESSION['cart'] as $item){ $subtotal += $item['price']*$item['qty']; }
$total=$subtotal+$service_fee;
?>
<section class="page-title"><h1>Checkout Pembayaran Web</h1><p>Isi data pemesan, pilih metode pembayaran, lalu lanjutkan pembayaran di website.</p></section>
<section class="container checkout-layout">
  <form action="process_order.php" method="POST" class="checkout-form">
    <h2>Data Pemesan</h2>
    <label>Nama Lengkap</label><input type="text" name="customer_name" required>
    <label>No. WhatsApp</label><input type="text" name="phone" required>
    <label>Email</label><input type="email" name="email">
    <div class="two-col"><div><label>Tanggal Acara</label><input type="date" name="event_date"></div><div><label>Jam Acara</label><input type="time" name="event_time"></div></div>
    <label>Alamat Pengiriman / Lokasi Acara</label><textarea name="address" required></textarea>
    <label>Catatan Tambahan</label><textarea name="notes"></textarea>
    <h2>Metode Pembayaran</h2>
    <div class="payment-options">
      <label><input type="radio" name="payment_method" value="transfer_bank" checked> Transfer Bank</label>
      <label><input type="radio" name="payment_method" value="qris"> QRIS</label>
      <label><input type="radio" name="payment_method" value="cod"> Bayar di Tempat / DP Manual</label>
    </div>
    <button class="btn primary full" type="submit">Buat Pesanan</button>
  </form>
  <aside class="summary-box">
    <h2>Ringkasan</h2>
    <?php foreach($_SESSION['cart'] as $item): ?>
      <div class="summary-item"><span><?= htmlspecialchars($item['name']); ?> x<?= $item['qty']; ?></span><b>Rp <?= number_format($item['price']*$item['qty'],0,',','.'); ?></b></div>
    <?php endforeach; ?>
    <hr><div class="summary-item"><span>Subtotal</span><b>Rp <?= number_format($subtotal,0,',','.'); ?></b></div>
    <div class="summary-item"><span>Biaya layanan</span><b>Rp <?= number_format($service_fee,0,',','.'); ?></b></div>
    <div class="summary-total"><span>Total</span><b>Rp <?= number_format($total,0,',','.'); ?></b></div>
  </aside>
</section>
<?php include 'partials/footer.php'; ?>

<?php
include 'config/database.php';
include 'config/helpers.php';
$code = e($_GET['code'] ?? '');
include 'partials/header.php';
?>
<section class="container success-box">
  <h1>Pesanan Berhasil Dibuat</h1>
  <p>Kode pesanan Anda:</p>
  <div class="order-code"><?= $code; ?></div>
  <p>Bukti pembayaran sudah diterima dan menunggu verifikasi admin Nina FNB.</p>
  <p>Simpan kode pesanan ini untuk mengecek status pembayaran dan proses pesanan.</p>
  <div class="hero-actions" style="justify-content:center;">
    <a href="invoice.php?code=<?= urlencode($_GET['code'] ?? ''); ?>" class="btn secondary">Lihat Invoice</a>
    <a href="status.php?code=<?= urlencode($_GET['code'] ?? ''); ?>" class="btn secondary">Cek Status</a>
    <a href="menu.php" class="btn primary">Kembali ke Menu</a>
  </div>
</section>
<?php include 'partials/footer.php'; ?>

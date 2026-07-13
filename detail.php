<?php
include 'config/database.php';
include 'config/helpers.php';
ensure_wedding_option_order_columns($conn);
$id = intval($_GET['id'] ?? 0);
$q = mysqli_query($conn, "SELECT p.*, c.name AS category_name FROM packages p JOIN categories c ON p.category_id=c.id WHERE p.id=$id AND p.is_active=1");
$package = mysqli_fetch_assoc($q);
if (!$package) { die('Paket tidak ditemukan.'); }
$options = [];
if ($package['is_wedding']) {
    $opq = mysqli_query($conn, "SELECT * FROM wedding_options WHERE package_id=$id ORDER BY group_order ASC, option_group ASC, sort_order ASC, id ASC");
    while($op = mysqli_fetch_assoc($opq)) {
        $options[$op['option_group']][] = $op['option_name'];
    }
}
include 'partials/header.php';
?>
<section class="container detail-layout">
  <div class="detail-image"><img src="<?= htmlspecialchars($package['image']); ?>" alt="<?= htmlspecialchars($package['name']); ?>"></div>
  <div class="detail-info">
    <span class="category-pill"><?= htmlspecialchars($package['category_name']); ?></span>
    <h1><?= htmlspecialchars($package['name']); ?></h1>
    <p><?= htmlspecialchars($package['description']); ?></p>
    <div class="price big">Rp <?= number_format($package['price'],0,',','.'); ?> <small>/porsi</small></div>
    <p class="min-order">Minimal order <?= $package['min_order']; ?> porsi</p>
    <form action="add_to_cart.php" method="POST" class="order-form">
      <input type="hidden" name="package_id" value="<?= $package['id']; ?>">
      <label>Jumlah porsi</label>
      <input type="number" name="qty" min="<?= $package['min_order']; ?>" value="<?= $package['min_order']; ?>" required>
      <?php if($package['is_wedding']): ?>
        <div class="wedding-options">
          <h3>Pilih Isi Menu Wedding</h3>
          <?php foreach($options as $group => $items): ?>
            <label><?= htmlspecialchars($group); ?></label>
            <select name="options[<?= htmlspecialchars($group); ?>]" required>
              <option value="">-- Pilih <?= htmlspecialchars($group); ?> --</option>
              <?php foreach($items as $item): ?>
                <option value="<?= htmlspecialchars($item); ?>"><?= htmlspecialchars($item); ?></option>
              <?php endforeach; ?>
            </select>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <button class="btn primary full" type="submit">Masukkan ke Keranjang</button>
    </form>
  </div>
</section>
<?php include 'partials/footer.php'; ?>

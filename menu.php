<?php
include 'config/database.php';
include 'config/helpers.php';
include 'partials/header.php';
$active = $_GET['kategori'] ?? 'all';
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
$where = "WHERE p.is_active=1";
if ($active !== 'all') {
    $safe = mysqli_real_escape_string($conn, $active);
    $where .= " AND c.slug='$safe'";
}
$packages = mysqli_query($conn, "SELECT p.*, c.name AS category_name, c.slug FROM packages p JOIN categories c ON p.category_id=c.id $where ORDER BY c.id ASC, p.price ASC");
?>
<section class="page-title">
  <h1>Menu Paket Katering</h1>
  <p>Pilih kategori paket sesuai kebutuhan acara Anda.</p>
</section>
<section class="container">
  <div class="tabs">
    <a class="tab <?= $active==='all'?'active':''; ?>" href="menu.php">Semua</a>
    <?php while($cat = mysqli_fetch_assoc($categories)): ?>
      <a class="tab <?= $active===$cat['slug']?'active':''; ?>" href="menu.php?kategori=<?= e($cat['slug']); ?>"><?= e($cat['name']); ?></a>
    <?php endwhile; ?>
  </div>
  <div class="menu-grid">
    <?php if(mysqli_num_rows($packages) === 0): ?>
      <div class="empty"><p>Belum ada paket di kategori ini.</p></div>
    <?php endif; ?>
    <?php while($p = mysqli_fetch_assoc($packages)): ?>
      <article class="package-card">
        <img src="<?= e($p['image']); ?>" alt="<?= e($p['name']); ?>">
        <div class="package-body">
          <span class="category-pill"><?= e($p['category_name']); ?></span>
          <h3><?= e($p['name']); ?></h3>
          <p><?= e($p['description']); ?></p>
          <div class="price"><?= rupiah($p['price']); ?> <small>/porsi</small></div>
          <p class="min-order">Minimal order: <?= (int)$p['min_order']; ?> porsi</p>
          <a class="btn primary full" href="detail.php?id=<?= (int)$p['id']; ?>">Pilih Paket</a>
        </div>
      </article>
    <?php endwhile; ?>
  </div>
</section>
<?php include 'partials/footer.php'; ?>

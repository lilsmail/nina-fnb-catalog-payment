<?php
include 'config/database.php';
include 'config/helpers.php';
include 'partials/header.php';
$gallery = mysqli_query($conn, "SELECT * FROM gallery WHERE is_active=1 ORDER BY id DESC");
?>
<section class="page-title">
  <h1>Gallery Nina FNB</h1>
  <p>Dokumentasi tampilan menu, nasi box, dan setup katering untuk berbagai acara.</p>
</section>

<section class="container gallery-grid">
  <?php while($g = mysqli_fetch_assoc($gallery)): ?>
    <article class="gallery-item">
      <img src="<?= e($g['image']); ?>" alt="<?= e($g['title']); ?>">
      <div>
        <h3><?= e($g['title']); ?></h3>
        <p><?= e($g['description']); ?></p>
      </div>
    </article>
  <?php endwhile; ?>
</section>
<?php include 'partials/footer.php'; ?>

<?php
include 'partials_header.php';

function upload_gallery_image($old='') {
    if (empty($_FILES['image_file']['name'])) return $old;
    $allowed=['jpg','jpeg','png','webp'];
    $ext=strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
    if(!in_array($ext,$allowed)) return $old;
    $dir=__DIR__ . '/../uploads/gallery/';
    if(!is_dir($dir)) mkdir($dir,0777,true);
    $filename='gallery-' . time() . '-' . rand(100,999) . '.' . $ext;
    if(move_uploaded_file($_FILES['image_file']['tmp_name'], $dir.$filename)) return 'uploads/gallery/' . $filename;
    return $old;
}

function gallery_image_src($path) {
    if (preg_match('#^https?://#i', (string)$path)) return $path;
    return '../' . ltrim((string)$path, '/');
}

$flash='';
if(isset($_GET['delete'])){
    $id=intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM gallery WHERE id=$id");
    $flash='Gallery berhasil dihapus.';
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $id=intval($_POST['id'] ?? 0);
    $title=mysqli_real_escape_string($conn,$_POST['title']);
    $description=mysqli_real_escape_string($conn,$_POST['description']);
    $old=mysqli_real_escape_string($conn,$_POST['old_image'] ?? '');
    $url=trim($_POST['image_url'] ?? '');
    $image=$url !== '' ? $url : upload_gallery_image($old);
    $image=mysqli_real_escape_string($conn,$image);
    $active=isset($_POST['is_active']) ? 1 : 0;
    if($id>0){
        mysqli_query($conn,"UPDATE gallery SET title='$title', description='$description', image='$image', is_active=$active WHERE id=$id");
        $flash='Gallery berhasil diperbarui.';
    } else {
        mysqli_query($conn,"INSERT INTO gallery (title, description, image, is_active) VALUES ('$title','$description','$image',$active)");
        $flash='Gallery baru berhasil ditambahkan.';
    }
}
$edit=null;
if(isset($_GET['edit'])){
    $eid=intval($_GET['edit']);
    $edit=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM gallery WHERE id=$eid"));
}
$gallery=mysqli_query($conn,"SELECT * FROM gallery ORDER BY id DESC");
$previewImage = $edit && !empty($edit['image']) ? gallery_image_src($edit['image']) : '../assets/img/qris-placeholder.png';
?>
<div class="admin-page-title title-with-action">
  <div>
    <span class="eyebrow">Visual Website</span>
    <h1>Gallery</h1>
    <p>Kelola foto dokumentasi yang tampil di halaman Gallery customer.</p>
  </div>
  <a class="btn secondary" target="_blank" href="../gallery.php">Lihat Halaman Gallery</a>
</div>
<?php if($flash): ?><div class="alert success"><?= e($flash); ?></div><?php endif; ?>

<section class="admin-card soft-panel">
  <div class="admin-card-head">
    <div>
      <h2><?= $edit?'Edit Gallery':'Tambah Gallery'; ?></h2>
      <p class="muted">Tambahkan foto acara, nasi box, prasmanan, atau dokumentasi layanan Nina FNB.</p>
    </div>
    <?php if($edit): ?><a class="btn secondary" href="gallery.php">Batal Edit</a><?php endif; ?>
  </div>
  <div class="admin-form-layout">
    <form method="POST" enctype="multipart/form-data" class="admin-form grid-form">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0); ?>">
      <input type="hidden" name="old_image" value="<?= e($edit['image'] ?? ''); ?>">
      <div><label>Judul</label><input type="text" name="title" value="<?= e($edit['title'] ?? ''); ?>" placeholder="Contoh: Prasmanan Wedding" required></div>
      <div><label>Upload Gambar</label><input type="file" name="image_file" accept="image/*" data-preview-target="#galleryPreview"></div>
      <div class="full-field"><label>Atau URL Gambar</label><input type="text" name="image_url" value="<?= e($edit['image'] ?? ''); ?>" placeholder="uploads/gallery/foto.jpg atau https://..."></div>
      <div class="full-field"><label>Deskripsi</label><textarea name="description" placeholder="Ceritakan singkat foto ini untuk meyakinkan calon customer."><?= e($edit['description'] ?? ''); ?></textarea></div>
      <label class="checkbox-line"><input type="checkbox" name="is_active" <?= (!$edit || !empty($edit['is_active']))?'checked':''; ?>> Aktif ditampilkan</label>
      <div class="full-field"><button class="btn primary" type="submit">Simpan Gallery</button></div>
    </form>
    <aside class="preview-panel">
      <img id="galleryPreview" src="<?= e($previewImage); ?>" onerror="this.src='../assets/img/qris-placeholder.png'" alt="Preview gambar gallery">
      <small><strong>Tips:</strong> foto yang rapi akan membuat website terlihat lebih dipercaya. Pakai gambar asli acara Nina FNB kalau sudah tersedia.</small>
    </aside>
  </div>
</section>

<section class="admin-card">
  <div class="admin-card-head">
    <div>
      <h2>Daftar Gallery</h2>
      <p class="muted">Tampilan kartu agar admin lebih mudah melihat hasil upload.</p>
    </div>
  </div>
  <?php if(mysqli_num_rows($gallery) === 0): ?>
    <div class="empty-state"><strong>Belum ada foto gallery.</strong><p>Tambahkan foto pertama menggunakan form di atas.</p></div>
  <?php else: ?>
    <div class="gallery-admin-grid">
      <?php while($g=mysqli_fetch_assoc($gallery)): ?>
        <article class="gallery-admin-item">
          <img src="<?= e(gallery_image_src($g['image'])); ?>" onerror="this.src='../assets/img/qris-placeholder.png'" alt="<?= e($g['title']); ?>">
          <div>
            <h3><?= e($g['title']); ?></h3>
            <p><?= e(mb_strimwidth($g['description'], 0, 90, '...')); ?></p>
            <p><span class="status-badge <?= $g['is_active']?'success':'muted'; ?>"><?= $g['is_active']?'Aktif':'Nonaktif'; ?></span></p>
            <div class="admin-actions-inline">
              <a class="btn tiny" href="gallery.php?edit=<?= (int)$g['id']; ?>">Edit</a>
              <a class="btn tiny danger-btn" onclick="return confirm('Hapus gallery ini?')" href="gallery.php?delete=<?= (int)$g['id']; ?>">Hapus</a>
            </div>
          </div>
        </article>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>
</section>
<?php include 'partials_footer.php'; ?>

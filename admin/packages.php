<?php
include 'partials_header.php';

function upload_admin_image($field, $folder, $old = '') {
    if (empty($_FILES[$field]['name'])) return $old;
    $allowed = ['jpg','jpeg','png','webp'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return $old;
    $dir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $filename = $folder . '-' . time() . '-' . rand(100,999) . '.' . $ext;
    $dest = $dir . $filename;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        return 'uploads/' . $folder . '/' . $filename;
    }
    return $old;
}

function admin_image_src($path) {
    if (preg_match('#^https?://#i', (string)$path)) return $path;
    return '../' . ltrim((string)$path, '/');
}

$flash = '';
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM packages WHERE id=$id");
    $flash = 'Paket berhasil dihapus.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $category_id = intval($_POST['category_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = intval($_POST['price']);
    $min_order = intval($_POST['min_order']);
    $is_wedding = isset($_POST['is_wedding']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image_url = mysqli_real_escape_string($conn, trim($_POST['image_url'] ?? ''));
    $old_image = mysqli_real_escape_string($conn, $_POST['old_image'] ?? '');
    $image = $image_url !== '' ? $image_url : upload_admin_image('image_file', 'packages', $old_image);
    $image = mysqli_real_escape_string($conn, $image);

    if ($id > 0) {
        mysqli_query($conn, "UPDATE packages SET category_id=$category_id, name='$name', description='$description', price=$price, min_order=$min_order, image='$image', is_wedding=$is_wedding, is_active=$is_active WHERE id=$id");
        $flash = 'Paket berhasil diperbarui.';
    } else {
        mysqli_query($conn, "INSERT INTO packages (category_id, name, description, price, min_order, image, is_wedding, is_active) VALUES ($category_id, '$name', '$description', $price, $min_order, '$image', $is_wedding, $is_active)");
        $flash = 'Paket baru berhasil ditambahkan.';
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM packages WHERE id=$eid"));
}
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
$packages = mysqli_query($conn, "SELECT p.*, c.name AS category_name FROM packages p JOIN categories c ON p.category_id=c.id ORDER BY c.id ASC, p.id DESC");
$totalPackages = mysqli_num_rows($packages);
$previewImage = $edit && !empty($edit['image']) ? admin_image_src($edit['image']) : '../assets/img/qris-placeholder.png';
?>
<div class="admin-page-title title-with-action">
  <div>
    <span class="eyebrow">Katalog Website</span>
    <h1>Paket Menu</h1>
    <p>Tambah paket, upload gambar, atur harga, minimal order, dan aktif/nonaktifkan tampilan di website.</p>
  </div>
  <a class="btn secondary" target="_blank" href="../menu.php">Lihat Halaman Menu</a>
</div>
<?php if($flash): ?><div class="alert success"><?= e($flash); ?></div><?php endif; ?>

<section class="admin-card soft-panel">
  <div class="admin-card-head">
    <div>
      <h2><?= $edit ? 'Edit Paket' : 'Tambah Paket Baru'; ?></h2>
      <p class="muted">Gunakan gambar ukuran landscape agar kartu menu terlihat rapi.</p>
    </div>
    <?php if($edit): ?><a class="btn secondary" href="packages.php">Batal Edit</a><?php endif; ?>
  </div>

  <div class="admin-form-layout">
    <form method="POST" enctype="multipart/form-data" class="admin-form grid-form">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0); ?>">
      <input type="hidden" name="old_image" value="<?= e($edit['image'] ?? ''); ?>">
      <div>
        <label>Kategori</label>
        <select name="category_id" required>
          <?php mysqli_data_seek($categories, 0); while($c = mysqli_fetch_assoc($categories)): ?>
            <option value="<?= (int)$c['id']; ?>" <?= ($edit && $edit['category_id']==$c['id'])?'selected':''; ?>><?= e($c['name']); ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div>
        <label>Nama Paket</label>
        <input type="text" name="name" value="<?= e($edit['name'] ?? ''); ?>" placeholder="Contoh: Wedding Gold" required>
      </div>
      <div>
        <label>Harga / Porsi</label>
        <input type="number" name="price" value="<?= e($edit['price'] ?? ''); ?>" placeholder="65000" required>
      </div>
      <div>
        <label>Minimal Order</label>
        <input type="number" name="min_order" value="<?= e($edit['min_order'] ?? 1); ?>" required>
      </div>
      <div class="full-field">
        <label>Deskripsi</label>
        <textarea name="description" placeholder="Jelaskan isi paket, cocok untuk acara apa, dan keunggulannya." required><?= e($edit['description'] ?? ''); ?></textarea>
      </div>
      <div>
        <label>Upload Gambar</label>
        <input type="file" name="image_file" accept="image/*" data-preview-target="#packagePreview">
      </div>
      <div>
        <label>Atau URL Gambar</label>
        <input type="text" name="image_url" value="<?= e($edit['image'] ?? ''); ?>" placeholder="uploads/packages/gambar.jpg atau https://...">
      </div>
      <label class="checkbox-line"><input type="checkbox" name="is_wedding" <?= !empty($edit['is_wedding'])?'checked':''; ?>> Paket Wedding</label>
      <label class="checkbox-line"><input type="checkbox" name="is_active" <?= (!$edit || !empty($edit['is_active']))?'checked':''; ?>> Aktif ditampilkan</label>
      <div class="full-field"><button class="btn primary" type="submit">Simpan Paket</button></div>
    </form>

    <aside class="preview-panel">
      <img id="packagePreview" src="<?= e($previewImage); ?>" onerror="this.src='../assets/img/qris-placeholder.png'" alt="Preview gambar paket">
      <small><strong>Tips:</strong> pakai foto makanan yang terang, tidak blur, dan format .jpg/.png/.webp. Nama file sebaiknya tanpa spasi, contoh <b>wedding-gold.jpg</b>.</small>
    </aside>
  </div>
</section>

<section class="admin-card">
  <div class="admin-card-head">
    <div>
      <h2>Daftar Paket</h2>
      <p class="muted">Total <?= (int)$totalPackages; ?> paket di katalog.</p>
    </div>
  </div>
  <div class="table-wrap">
  <table class="admin-table nice-table">
    <tr><th>Gambar</th><th>Paket</th><th>Kategori</th><th>Harga</th><th>Min</th><th>Status</th><th>Aksi</th></tr>
    <?php while($p = mysqli_fetch_assoc($packages)): ?>
      <tr>
        <td><img class="admin-thumb" src="<?= e(admin_image_src($p['image'])); ?>" onerror="this.src='../assets/img/qris-placeholder.png'" alt=""></td>
        <td><strong><?= e($p['name']); ?></strong><br><small><?= e(mb_strimwidth($p['description'], 0, 90, '...')); ?></small></td>
        <td><?= e($p['category_name']); ?></td>
        <td><strong><?= rupiah($p['price']); ?></strong></td>
        <td><?= (int)$p['min_order']; ?> porsi</td>
        <td><span class="status-badge <?= $p['is_active'] ? 'success' : 'muted'; ?>"><?= $p['is_active'] ? 'Aktif' : 'Nonaktif'; ?></span></td>
        <td><div class="admin-actions-inline"><a class="btn tiny" href="packages.php?edit=<?= (int)$p['id']; ?>">Edit</a><a class="btn tiny danger-btn" onclick="return confirm('Hapus paket ini?')" href="packages.php?delete=<?= (int)$p['id']; ?>">Hapus</a></div></td>
      </tr>
    <?php endwhile; ?>
  </table>
  </div>
</section>
<?php include 'partials_footer.php'; ?>

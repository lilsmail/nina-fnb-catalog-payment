<?php
include 'partials_header.php';
ensure_wedding_option_order_columns($conn);

$flash = '';

$packageRows = [];
$packagesQ = mysqli_query($conn, "SELECT id, name FROM packages WHERE is_wedding=1 ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($packagesQ)) {
    $packageRows[] = $row;
}

$selectedPackageId = intval($_GET['package_id'] ?? ($_POST['package_id'] ?? 0));
if ($selectedPackageId <= 0 && !empty($packageRows)) {
    $selectedPackageId = intval($packageRows[0]['id']);
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM wedding_options WHERE id=$id");
    $flash = 'Pilihan menu berhasil dihapus.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    if ($action === 'save_order') {
        $ids = $_POST['option_ids'] ?? [];
        foreach ($ids as $rawId) {
            $id = intval($rawId);
            if ($id <= 0) { continue; }

            $group = mysqli_real_escape_string($conn, trim($_POST['option_group'][$id] ?? ''));
            $name = mysqli_real_escape_string($conn, trim($_POST['option_name'][$id] ?? ''));
            $groupOrder = intval($_POST['group_order'][$id] ?? 0);
            $sortOrder = intval($_POST['sort_order'][$id] ?? 0);

            if ($group === '' || $name === '') { continue; }

            mysqli_query($conn, "UPDATE wedding_options SET option_group='$group', option_name='$name', group_order=$groupOrder, sort_order=$sortOrder WHERE id=$id AND package_id=$selectedPackageId");
        }
        $flash = 'Susunan menu wedding berhasil diperbarui.';
    } else {
        $packageId = intval($_POST['package_id']);
        $group = mysqli_real_escape_string($conn, trim($_POST['option_group'] ?? ''));
        $name = mysqli_real_escape_string($conn, trim($_POST['option_name'] ?? ''));
        $groupOrderRaw = trim($_POST['group_order_new'] ?? '');
        $sortOrderRaw = trim($_POST['sort_order_new'] ?? '');

        if ($packageId > 0 && $group !== '' && $name !== '') {
            if ($groupOrderRaw === '') {
                $existingGroup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT group_order FROM wedding_options WHERE package_id=$packageId AND option_group='$group' ORDER BY group_order ASC LIMIT 1"));
                if ($existingGroup) {
                    $groupOrder = intval($existingGroup['group_order']);
                } else {
                    $maxGroup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(MAX(group_order),0) AS max_group_order FROM wedding_options WHERE package_id=$packageId"));
                    $groupOrder = intval($maxGroup['max_group_order'] ?? 0) + 10;
                }
            } else {
                $groupOrder = intval($groupOrderRaw);
            }

            if ($sortOrderRaw === '') {
                $maxSort = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(MAX(sort_order),0) AS max_sort_order FROM wedding_options WHERE package_id=$packageId AND option_group='$group'"));
                $sortOrder = intval($maxSort['max_sort_order'] ?? 0) + 10;
            } else {
                $sortOrder = intval($sortOrderRaw);
            }

            mysqli_query($conn, "INSERT INTO wedding_options (package_id, option_group, option_name, group_order, sort_order) VALUES ($packageId,'$group','$name',$groupOrder,$sortOrder)");
            $selectedPackageId = $packageId;
            $flash = 'Pilihan menu wedding berhasil ditambahkan.';
        } else {
            $flash = 'Data belum lengkap. Pilih paket, isi grup, dan nama menu.';
        }
    }
}

$selectedPackageName = '';
foreach ($packageRows as $p) {
    if ((int)$p['id'] === $selectedPackageId) {
        $selectedPackageName = $p['name'];
        break;
    }
}

$options = mysqli_query($conn, "SELECT wo.*, p.name AS package_name FROM wedding_options wo JOIN packages p ON wo.package_id=p.id WHERE wo.package_id=$selectedPackageId ORDER BY wo.group_order ASC, wo.option_group ASC, wo.sort_order ASC, wo.id ASC");
?>
<div class="admin-page-title">
  <h1>Susunan Menu Wedding</h1>
  <p>Atur urutan grup dan pilihan menu yang tampil di detail paket wedding pelanggan.</p>
</div>

<?php if($flash): ?><div class="alert success"><?= e($flash); ?></div><?php endif; ?>

<section class="admin-card">
  <div class="section-head">
    <div>
      <h2>Pilih Paket Wedding</h2>
      <p class="muted-text">Pilih paket dulu, lalu ubah susunan menu khusus paket tersebut.</p>
    </div>
  </div>
  <form method="GET" class="admin-form grid-form">
    <div>
      <label>Paket Wedding</label>
      <select name="package_id" onchange="this.form.submit()" required>
        <?php foreach($packageRows as $p): ?>
          <option value="<?= (int)$p['id']; ?>" <?= (int)$p['id'] === $selectedPackageId ? 'selected' : ''; ?>><?= e($p['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>&nbsp;</label>
      <button class="btn secondary full" type="submit">Tampilkan</button>
    </div>
  </form>
</section>

<section class="admin-card">
  <h2>Tambah Pilihan Menu</h2>
  <p class="muted-text">Kosongkan urutan jika ingin otomatis ditaruh di bagian paling bawah.</p>
  <form method="POST" class="admin-form grid-form">
    <input type="hidden" name="action" value="add">
    <div>
      <label>Paket Wedding</label>
      <select name="package_id" required>
        <?php foreach($packageRows as $p): ?>
          <option value="<?= (int)$p['id']; ?>" <?= (int)$p['id'] === $selectedPackageId ? 'selected' : ''; ?>><?= e($p['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Grup Pilihan</label>
      <input type="text" name="option_group" placeholder="Contoh: Menu Utama" required>
    </div>
    <div>
      <label>Nama Pilihan</label>
      <input type="text" name="option_name" placeholder="Contoh: Ayam Bakar Madu" required>
    </div>
    <div>
      <label>Urutan Grup</label>
      <input type="number" name="group_order_new" placeholder="10">
    </div>
    <div>
      <label>Urutan Menu</label>
      <input type="number" name="sort_order_new" placeholder="10">
    </div>
    <div>
      <label>&nbsp;</label>
      <button class="btn primary full" type="submit">Tambah</button>
    </div>
  </form>
</section>

<section class="admin-card">
  <div class="section-head">
    <div>
      <h2>Atur Susunan <?= e($selectedPackageName ?: 'Paket Wedding'); ?></h2>
      <p class="muted-text">Angka lebih kecil akan tampil lebih atas. Contoh: Nasi 10, Menu Utama 20, Sayur 30, Dessert 40, Minuman 50.</p>
    </div>
    <a class="btn secondary" target="_blank" href="../menu.php">Lihat Menu Customer</a>
  </div>

  <?php if(mysqli_num_rows($options) === 0): ?>
    <div class="empty-state">Belum ada pilihan menu untuk paket ini.</div>
  <?php else: ?>
    <form method="POST" class="admin-form">
      <input type="hidden" name="action" value="save_order">
      <input type="hidden" name="package_id" value="<?= (int)$selectedPackageId; ?>">
      <div class="table-responsive">
        <table class="admin-table">
          <tr>
            <th style="width:110px;">Urutan Grup</th>
            <th>Grup</th>
            <th style="width:110px;">Urutan Menu</th>
            <th>Nama Pilihan</th>
            <th style="width:110px;">Aksi</th>
          </tr>
          <?php while($o=mysqli_fetch_assoc($options)): ?>
            <?php $oid = (int)$o['id']; ?>
            <tr>
              <td>
                <input type="hidden" name="option_ids[]" value="<?= $oid; ?>">
                <input class="table-input small" type="number" name="group_order[<?= $oid; ?>]" value="<?= (int)$o['group_order']; ?>">
              </td>
              <td><input class="table-input" type="text" name="option_group[<?= $oid; ?>]" value="<?= e($o['option_group']); ?>" required></td>
              <td><input class="table-input small" type="number" name="sort_order[<?= $oid; ?>]" value="<?= (int)$o['sort_order']; ?>"></td>
              <td><input class="table-input" type="text" name="option_name[<?= $oid; ?>]" value="<?= e($o['option_name']); ?>" required></td>
              <td><a class="btn tiny danger-btn" onclick="return confirm('Hapus pilihan ini?')" href="wedding_options.php?package_id=<?= (int)$selectedPackageId; ?>&delete=<?= $oid; ?>">Hapus</a></td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>
      <div class="form-actions">
        <button class="btn primary" type="submit">Simpan Susunan</button>
      </div>
    </form>
  <?php endif; ?>
</section>
<?php include 'partials_footer.php'; ?>

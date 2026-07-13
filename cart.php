<?php include 'config/database.php'; include 'partials/header.php'; ?>
<section class="page-title"><h1>Keranjang Pesanan</h1><p>Periksa kembali paket yang dipilih sebelum checkout.</p></section>
<section class="container">
<?php if(empty($_SESSION['cart'])): ?>
  <div class="empty"><p>Keranjang masih kosong.</p><a href="menu.php" class="btn primary">Pilih Menu</a></div>
<?php else: ?>
<form action="update_cart.php" method="POST">
<table class="cart-table">
<tr><th>Paket</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th></th></tr>
<?php $total=0; foreach($_SESSION['cart'] as $key=>$item): $sub=$item['price']*$item['qty']; $total+=$sub; ?>
<tr>
<td>
  <strong><?= htmlspecialchars($item['name']); ?></strong><br><small><?= htmlspecialchars($item['category']); ?></small>
  <?php if(!empty($item['options'])): ?><div class="selected-options">
    <?php foreach($item['options'] as $g=>$v): ?><span><?= htmlspecialchars($g); ?>: <?= htmlspecialchars($v); ?></span><?php endforeach; ?>
  </div><?php endif; ?>
</td>
<td>Rp <?= number_format($item['price'],0,',','.'); ?></td>
<td><input class="qty-input" type="number" name="qty[<?= htmlspecialchars($key); ?>]" min="1" value="<?= $item['qty']; ?>"></td>
<td>Rp <?= number_format($sub,0,',','.'); ?></td>
<td><a class="hapus" href="remove_cart.php?key=<?= urlencode($key); ?>">Hapus</a></td>
</tr>
<?php endforeach; ?>
<tr><th colspan="3">Total</th><th colspan="2">Rp <?= number_format($total,0,',','.'); ?></th></tr>
</table>
<div class="cart-actions"><button class="btn secondary" type="submit">Update Keranjang</button><a class="btn primary" href="checkout.php">Checkout & Bayar di Web</a></div>
</form>
<?php endif; ?>
</section>
<?php include 'partials/footer.php'; ?>

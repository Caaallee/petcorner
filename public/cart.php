<?php
require __DIR__ . '/../inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $pid = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));
    $p = q('SELECT id, stock FROM products WHERE id = ? AND is_active = 1', [$pid])->fetch();

    if ($action === 'add') {
        if (!$p || $p['stock'] < 1) {
            flash('Produk tidak tersedia.', 'err');
        } else {
            $new = ($_SESSION['cart'][$pid] ?? 0) + $qty;
            $_SESSION['cart'][$pid] = min($new, (int) $p['stock']);
            flash($new > $p['stock'] ? 'Jumlah disesuaikan dengan stok yang tersedia.' : 'Produk ditambahkan ke keranjang.');
        }
    } elseif ($action === 'update') {
        if ($p && isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid] = min($qty, (int) $p['stock']);
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$pid]);
        flash('Item dihapus dari keranjang.');
    }
    redirect('cart.php');
}

$title = 'Keranjang';
$cart = cart_summary();
$remaining = max(0, FREE_SHIPPING_MIN - $cart['subtotal']);
require __DIR__ . '/../inc/header.php';
?>
<h1>Keranjang belanja</h1>

<?php if (!$cart['lines']): ?>
    <p class="empty">Keranjangmu masih kosong. <a href="<?= e(url('products.php')) ?>">Lihat produk</a></p>
<?php else: ?>
    <div class="two-col">
        <div>
            <?php foreach ($cart['lines'] as $l): ?>
                <div class="row-card">
                    <div class="mini" style="background:<?= e($l['color']) ?>"><?= e($l['icon']) ?></div>
                    <div class="grow">
                        <strong><?= e($l['name']) ?></strong><br>
                        <small class="muted"><?= e(rupiah($l['price'])) ?> · stok <?= (int) $l['stock'] ?></small>
                    </div>
                    <form method="post" class="qty-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                        <input type="number" name="qty" value="<?= (int) $l['qty'] ?>" min="1" max="<?= (int) $l['stock'] ?>">
                        <button class="btn btn-ghost btn-small" type="submit">Ubah</button>
                    </form>
                    <div class="price"><?= e(rupiah($l['line_total'])) ?></div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                        <button class="linkbtn danger" type="submit">Hapus</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <aside class="panel">
            <h3>Ringkasan</h3>
            <div class="sum"><span>Subtotal</span><span><?= e(rupiah($cart['subtotal'])) ?></span></div>
            <?php if ($remaining > 0): ?>
                <p class="hint">Tambah <?= e(rupiah($remaining)) ?> lagi untuk gratis ongkir.</p>
            <?php else: ?>
                <p class="hint good">🎉 Kamu mendapat gratis ongkir.</p>
            <?php endif; ?>
            <a class="btn block" href="<?= e(url('checkout.php')) ?>">Lanjut ke checkout</a>
        </aside>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

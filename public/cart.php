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
    $back = (string) ($_POST['back'] ?? '');
    if (preg_match('/\A(index|products|product|account)\.php(\?[A-Za-z0-9_=&%+.\-]*)?\z/', $back)) {
        redirect($back);
    }
    redirect('cart.php');
}

$title = 'Keranjang';
$cart = cart_summary();
$remaining = max(0, FREE_SHIPPING_MIN - $cart['subtotal']);
require __DIR__ . '/../inc/header.php';
?>
<?= checkout_steps(1) ?>
<h1>Keranjang belanja</h1>

<?php if (!$cart['lines']): ?>
    <div class="empty">
        <p class="empty-icon" aria-hidden="true">🛒</p>
        <p>Keranjangmu masih kosong.</p>
        <a class="btn" href="<?= e(url('products.php')) ?>">Lihat produk</a>
    </div>
<?php else: ?>
    <div class="two-col">
        <div>
            <?php foreach ($cart['lines'] as $l): ?>
                <div class="row-card cart-item">
                    <div class="mini"><?= product_image($l) ?></div>
                    <div class="cart-name">
                        <a href="<?= e(url('product.php?id=' . $l['id'])) ?>"><strong><?= e($l['name']) ?></strong></a><br>
                        <small class="muted"><?= e(rupiah($l['price'])) ?> · stok <?= (int) $l['stock'] ?></small>
                    </div>
                    <form method="post" class="qty-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                        <input type="number" name="qty" value="<?= (int) $l['qty'] ?>" min="1" max="<?= (int) $l['stock'] ?>" aria-label="Jumlah <?= e($l['name']) ?>">
                        <button class="btn btn-ghost btn-small" type="submit">Ubah</button>
                    </form>
                    <div class="price"><?= e(rupiah($l['line_total'])) ?></div>
                    <form method="post" class="cart-remove">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                        <button class="linkbtn danger" type="submit">Hapus</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <p><a href="<?= e(url('products.php')) ?>">← Lanjut belanja</a></p>
        </div>
        <aside class="panel summary">
            <h3>Ringkasan</h3>
            <div class="sum total"><span>Subtotal</span><span class="price"><?= e(rupiah($cart['subtotal'])) ?></span></div>
            <progress max="<?= (int) FREE_SHIPPING_MIN ?>" value="<?= (int) min($cart['subtotal'], FREE_SHIPPING_MIN) ?>" aria-label="Menuju gratis ongkir"></progress>
            <?php if ($remaining > 0): ?>
                <p class="hint">Tambah <?= e(rupiah($remaining)) ?> lagi untuk gratis ongkir.</p>
            <?php else: ?>
                <p class="hint good">🎉 Kamu mendapat gratis ongkir.</p>
            <?php endif; ?>
            <a class="btn btn-accent block" href="<?= e(url('checkout.php')) ?>">Lanjut ke checkout</a>
        </aside>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

<?php
require __DIR__ . '/../inc/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $o = q('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int) ($_POST['id'] ?? 0), $user['id']])->fetch();
    if ($o && ($_POST['action'] ?? '') === 'received' && $o['status'] === 'shipped') {
        q("UPDATE orders SET status = 'done' WHERE id = ?", [$o['id']]);
        flash('Terima kasih! Pesanan ditandai selesai. Kamu sekarang bisa menulis ulasan produk.');
    }
    redirect('orders.php');
}

$title = 'Pesanan';
$orders = q('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll();
require __DIR__ . '/../inc/header.php';
?>
<h1>Pesanan saya</h1>

<?php if (!$orders): ?>
    <p class="empty">Belum ada pesanan. <a href="<?= e(url('products.php')) ?>">Mulai belanja</a></p>
<?php endif; ?>

<?php foreach ($orders as $o):
    $items = q('SELECT * FROM order_items WHERE order_id = ?', [$o['id']])->fetchAll();
    $steps = array_keys(ORDER_FLOW);
    $pos = array_search($o['status'], $steps, true); ?>
    <div class="panel order">
        <div class="order-head">
            <div>
                <strong><?= e($o['code']) ?></strong><br>
                <small class="muted"><?= e(waktu($o['created_at'])) ?> WIB<?= $o['payment_method'] ? ' · ' . e($o['payment_method']) : '' ?></small>
            </div>
            <div class="right">
                <?php if ($o['status'] === 'cancelled'): ?>
                    <span class="status status-cancelled">Dibatalkan</span>
                <?php endif; ?>
                <br><strong><?= e(rupiah($o['total'])) ?></strong>
            </div>
        </div>

        <?php if ($o['status'] !== 'cancelled'): ?>
            <ol class="timeline">
                <?php foreach (ORDER_FLOW as $key => $label): $i = array_search($key, $steps, true); ?>
                    <li class="<?= $i < $pos ? 'done' : ($i === $pos ? 'current' : '') ?>"><?= e($label) ?></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php foreach ($items as $it): ?>
            <div class="sum">
                <span><a href="<?= e(url('product.php?id=' . $it['product_id'])) ?>"><?= e($it['name']) ?></a> × <?= (int) $it['qty'] ?></span>
                <span><?= e(rupiah($it['price'] * $it['qty'])) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="sum"><span>Ongkir <?= e($o['courier']) ?> ke <?= e($o['city']) ?></span><span><?= $o['shipping_cost'] ? e(rupiah($o['shipping_cost'])) : 'Gratis' ?></span></div>

        <p class="muted">Dikirim ke: <?= e($o['recipient']) ?> (<?= e($o['phone']) ?>), <?= e($o['address']) ?>, <?= e($o['city']) ?></p>
        <?php if ($o['tracking_no']): ?>
            <p><strong>No. resi:</strong> <code><?= e($o['tracking_no']) ?></code> (<?= e($o['courier']) ?>)</p>
        <?php endif; ?>

        <?php if ($o['status'] === 'pending'): ?>
            <a class="btn" href="<?= e(url('pay.php?code=' . urlencode($o['code']))) ?>">Bayar sekarang</a>
        <?php elseif ($o['status'] === 'shipped'): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                <button class="btn" name="action" value="received" type="submit">Pesanan sudah diterima</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

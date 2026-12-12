<?php
require __DIR__ . '/../inc/bootstrap.php';
$user = require_login();

$order = q('SELECT * FROM orders WHERE code = ? AND user_id = ?', [(string) ($_GET['code'] ?? ''), $user['id']])->fetch();
if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}
if ($order['status'] !== 'pending') {
    redirect('orders.php');
}

$methods = ['QRIS', 'GoPay', 'OVO', 'DANA', 'Transfer Bank BCA', 'Transfer Bank Mandiri'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'cancel') {
        cancel_order((int) $order['id']);
        flash('Pesanan dibatalkan dan stok dikembalikan.');
        redirect('orders.php');
    }

    $method = (string) ($_POST['method'] ?? '');
    if (!in_array($method, $methods, true)) {
        flash('Pilih metode pembayaran.', 'err');
        redirect('pay.php?code=' . urlencode($order['code']));
    }

    /*
     * PEMBAYARAN SIMULASI.
     * Pada aplikasi sungguhan, perubahan status menjadi "paid" dilakukan oleh webhook
     * payment gateway (Midtrans/Xendit), bukan oleh tombol di halaman ini.
     */
    q("UPDATE orders SET status = 'paid', payment_method = ?, paid_at = datetime('now')
       WHERE id = ? AND status = 'pending'", [$method, $order['id']]);
    flash('Pembayaran berhasil. Pesananmu akan segera dikemas.');
    redirect('orders.php');
}

$title = 'Pembayaran';
$items = q('SELECT * FROM order_items WHERE order_id = ?', [$order['id']])->fetchAll();
require __DIR__ . '/../inc/header.php';
?>
<?= checkout_steps(3) ?>
<h1>Pembayaran</h1>
<div class="two-col">
    <form method="post" class="panel">
        <?= csrf_field() ?>
        <h3>Pilih metode pembayaran</h3>
        <?php foreach ($methods as $i => $m): ?>
            <label class="license">
                <input type="radio" name="method" value="<?= e($m) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                <span><?= e($m) ?></span>
            </label>
        <?php endforeach; ?>
        <button class="btn btn-accent block" type="submit">Simulasikan pembayaran berhasil</button>
        <p class="hint">Ini simulasi. Tidak ada uang sungguhan yang diproses.</p>
        <button class="linkbtn danger cancel-order" type="submit" name="action" value="cancel"
                onclick="return confirm('Batalkan pesanan ini?')">Batalkan pesanan</button>
    </form>
    <aside class="panel summary">
        <h3>Pesanan <?= e($order['code']) ?></h3>
        <?php foreach ($items as $it): ?>
            <div class="sum"><span><?= e($it['name']) ?> × <?= (int) $it['qty'] ?></span><span><?= e(rupiah($it['price'] * $it['qty'])) ?></span></div>
        <?php endforeach; ?>
        <div class="sum"><span>Ongkir (<?= e($order['courier']) ?> ke <?= e($order['city']) ?>)</span><span><?= $order['shipping_cost'] ? e(rupiah($order['shipping_cost'])) : 'Gratis' ?></span></div>
        <div class="sum total"><span>Total</span><span><?= e(rupiah($order['total'])) ?></span></div>
    </aside>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

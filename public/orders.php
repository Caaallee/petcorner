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
// Tab saringan: hanya nilai dalam daftar ini yang dipakai
$tabs = [
    'semua' => ['Semua', ['pending', 'paid', 'packed', 'shipped', 'done', 'cancelled']],
    'bayar' => ['Belum dibayar', ['pending']],
    'proses' => ['Diproses', ['paid', 'packed']],
    'dikirim' => ['Dikirim', ['shipped']],
    'selesai' => ['Selesai', ['done']],
    'batal' => ['Dibatalkan', ['cancelled']],
];
$tab = (string) ($_GET['tab'] ?? 'semua');
if (!isset($tabs[$tab])) {
    $tab = 'semua';
}
$all = q('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll();
$inTab = fn(string $key): array => array_values(array_filter($all, fn($o) => in_array($o['status'], $tabs[$key][1], true)));
$orders = $inTab($tab);
require __DIR__ . '/../inc/header.php';
?>
<?= account_nav('orders') ?>
<div class="page-head">
    <h1>Pesanan saya</h1>
    <p class="muted">Lihat status, nomor resi, dan rincian belanjamu.</p>
</div>

<div class="chips status-tabs">
    <?php foreach ($tabs as $key => [$label]): ?>
        <a class="chip<?= $tab === $key ? ' active' : '' ?>" href="<?= e(url('orders.php?tab=' . $key)) ?>"><?= e($label) ?> <span class="count"><?= count($inTab($key)) ?></span></a>
    <?php endforeach; ?>
</div>

<?php if (!$orders): ?>
    <p class="empty"><?= $all ? 'Tidak ada pesanan di bagian ini.' : 'Belum ada pesanan.' ?> <a href="<?= e(url('products.php')) ?>">Mulai belanja</a></p>
<?php endif; ?>

<?php foreach ($orders as $o):
    // Gambar diambil dari tabel produk; nama dan harga tetap dari salinan saat checkout.
    $items = q('SELECT oi.*, p.color, p.icon, p.is_active FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$o['id']])->fetchAll();
    $steps = array_keys(ORDER_FLOW);
    $pos = array_search($o['status'], $steps, true); ?>
    <div class="panel order">
        <div class="order-head">
            <div>
                <strong><?= e($o['code']) ?></strong><br>
                <small class="muted"><?= e(waktu($o['created_at'])) ?> WIB<?= $o['payment_method'] ? ' · ' . e($o['payment_method']) : '' ?></small>
            </div>
            <div class="right">
                <span class="status status-<?= e($o['status']) ?>"><?= e(ORDER_FLOW[$o['status']] ?? 'Dibatalkan') ?></span>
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
            <div class="order-item">
                <div class="mini"><?= product_image(['id' => $it['product_id']] + $it) ?></div>
                <div class="grow">
                    <a href="<?= e(url('product.php?id=' . $it['product_id'])) ?>"><?= e($it['name']) ?></a><br>
                    <small class="muted"><?= (int) $it['qty'] ?> × <?= e(rupiah($it['price'])) ?></small>
                    <?php if ($o['status'] === 'done' && $it['is_active']): ?>
                        <br><a class="review-link" href="<?= e(url('product.php?id=' . $it['product_id'] . '#ulasan')) ?>">★ Tulis ulasan</a>
                    <?php endif; ?>
                </div>
                <strong><?= e(rupiah($it['price'] * $it['qty'])) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="sum"><span>Ongkir <?= e($o['courier']) ?> ke <?= e($o['city']) ?></span><span><?= $o['shipping_cost'] ? e(rupiah($o['shipping_cost'])) : 'Gratis' ?></span></div>
        <div class="sum total"><span>Total</span><span class="price"><?= e(rupiah($o['total'])) ?></span></div>

        <div class="ship-info">
            <p class="muted">Dikirim ke: <?= e($o['recipient']) ?> (<?= e($o['phone']) ?>), <?= e($o['address']) ?>, <?= e($o['city']) ?></p>
            <?php if ($o['tracking_no']): ?>
                <p><strong>No. resi:</strong> <code><?= e($o['tracking_no']) ?></code> (<?= e($o['courier']) ?>)</p>
            <?php endif; ?>
        </div>

        <?php if ($o['status'] === 'pending'): ?>
            <a class="btn btn-accent" href="<?= e(url('pay.php?code=' . urlencode($o['code']))) ?>">Bayar sekarang</a>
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

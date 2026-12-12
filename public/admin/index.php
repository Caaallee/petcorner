<?php
require __DIR__ . '/../../inc/bootstrap.php';
require_admin();
$title = 'Dashboard Admin';

$valid = "status IN ('paid','packed','shipped','done')";
$stats = [
    'Pendapatan' => rupiah(q("SELECT COALESCE(SUM(total),0) FROM orders WHERE $valid")->fetchColumn()),
    'Perlu dikemas' => (int) q("SELECT COUNT(*) FROM orders WHERE status='paid'")->fetchColumn(),
    'Dalam pengiriman' => (int) q("SELECT COUNT(*) FROM orders WHERE status='shipped'")->fetchColumn(),
    'Menunggu bayar' => (int) q("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'Produk aktif' => (int) q('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn(),
];
$lowStock = q('SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= ? ORDER BY stock, name', [LOW_STOCK])->fetchAll();
$best = q("SELECT oi.name, SUM(oi.qty) AS sold FROM order_items oi JOIN orders o ON o.id = oi.order_id
           WHERE o.$valid GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5")->fetchAll();
$max = max([1, ...array_map('intval', array_column($best, 'sold'))]);

require __DIR__ . '/../../inc/header.php';
?>
<h1>Dashboard admin</h1>
<div class="admin-nav">
    <a class="btn btn-ghost btn-small" href="<?= e(url('admin/products.php')) ?>">Kelola produk</a>
    <a class="btn btn-ghost btn-small" href="<?= e(url('admin/orders.php')) ?>">Kelola pesanan</a>
</div>

<div class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="stat"><small class="muted"><?= e($label) ?></small><strong><?= e($value) ?></strong></div>
    <?php endforeach; ?>
</div>

<div class="two-col">
    <section class="panel">
        <h3>⚠️ Stok menipis (≤ <?= LOW_STOCK ?>)</h3>
        <?php foreach ($lowStock as $s): ?>
            <div class="sum">
                <a href="<?= e(url('admin/product_form.php?id=' . $s['id'])) ?>"><?= e($s['name']) ?></a>
                <span class="<?= (int) $s['stock'] === 0 ? 'out' : 'low' ?>"><?= (int) $s['stock'] === 0 ? 'Habis' : 'Sisa ' . (int) $s['stock'] ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$lowStock): ?><p class="muted">Semua stok aman.</p><?php endif; ?>
    </section>
    <section class="panel">
        <h3>Produk terlaris</h3>
        <?php foreach ($best as $b): ?>
            <div class="bar-row">
                <span><?= e($b['name']) ?></span>
                <div class="bar"><i style="width:<?= round($b['sold'] / $max * 100) ?>%"></i></div>
                <b><?= (int) $b['sold'] ?></b>
            </div>
        <?php endforeach; ?>
        <?php if (!$best): ?><p class="muted">Belum ada penjualan.</p><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

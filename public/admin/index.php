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
    'Pelanggan' => (int) q("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
];
$lowStock = q('SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= ? ORDER BY stock, name', [LOW_STOCK])->fetchAll();
$best = q("SELECT oi.name, SUM(oi.qty) AS sold FROM order_items oi JOIN orders o ON o.id = oi.order_id
           WHERE o.$valid GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5")->fetchAll();
$max = max([1, ...array_map('intval', array_column($best, 'sold'))]);
$recent = q('SELECT o.id, o.code, o.total, o.status, o.created_at, u.name AS buyer
             FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 5')->fetchAll();
// Penjualan 7 hari terakhir menurut tanggal WIB (waktu di database disimpan sebagai UTC)
$perDay = q("SELECT date(paid_at, '+7 hours') AS day, SUM(total) FROM orders
             WHERE $valid AND paid_at IS NOT NULL GROUP BY day")->fetchAll(PDO::FETCH_KEY_PAIR);
$week = [];
for ($i = 6; $i >= 0; $i--) {
    $date = (new DateTime("-$i day"))->format('Y-m-d');
    $week[$date] = (int) ($perDay[$date] ?? 0);
}
$weekMax = max(1, ...array_values($week));

// Ikon dan tautan untuk tiap kartu angka
$cards = [
    'Pendapatan' => ['money', 'admin/orders.php'],
    'Perlu dikemas' => ['box', 'admin/orders.php?status=paid'],
    'Dalam pengiriman' => ['truck', 'admin/orders.php?status=shipped'],
    'Menunggu bayar' => ['clock', 'admin/orders.php?status=pending'],
    'Produk aktif' => ['tag', 'admin/products.php'],
    'Pelanggan' => ['users', 'admin/customers.php'],
];

require __DIR__ . '/../../inc/header.php';
?>
<?= admin_open('index') ?>
<div class="page-head">
    <h1>Dashboard admin</h1>
    <p class="muted">Ringkasan toko. Klik kartu untuk melihat rinciannya.</p>
</div>

<div class="stats">
    <?php foreach ($stats as $label => $value): [$iconName, $link] = $cards[$label]; ?>
        <a class="stat" href="<?= e(url($link)) ?>">
            <span class="stat-icon"><?= icon($iconName) ?></span>
            <small class="muted"><?= e($label) ?></small><strong><?= e($value) ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <h3>Penjualan 7 hari terakhir</h3>
    <?php if (!array_sum($week)): ?><p class="muted">Belum ada penjualan dalam 7 hari terakhir.</p><?php endif; ?>
    <div class="chart">
        <?php foreach ($week as $date => $total): ?>
            <div class="chart-col" title="<?= e(date('d-m-Y', strtotime($date)) . ': ' . rupiah($total)) ?>">
                <small><?= $total ? e(number_format($total / 1000, 0, ',', '.')) . ' rb' : '0' ?></small>
                <div class="chart-bar"><i style="height:<?= round($total / $weekMax * 100) ?>%"></i></div>
                <span><?= e(date('d/m', strtotime($date))) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="two-col">
    <section class="panel">
        <h3>Stok menipis (≤ <?= LOW_STOCK ?>)</h3>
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

<section>
    <div class="section-head">
        <h2>Pesanan terbaru</h2>
        <a href="<?= e(url('admin/orders.php')) ?>">Lihat semua →</a>
    </div>
    <div class="table-wrap">
    <table class="table-cards">
        <thead><tr><th>Kode</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $o): ?>
            <tr>
                <td data-label="Kode"><?= e($o['code']) ?><br><small class="muted"><?= e(waktu($o['created_at'])) ?> WIB</small></td>
                <td data-label="Pembeli"><?= e($o['buyer']) ?></td>
                <td data-label="Total"><?= e(rupiah($o['total'])) ?></td>
                <td data-label="Status"><span class="status status-<?= e($o['status']) ?>"><?= e(ORDER_FLOW[$o['status']] ?? 'Dibatalkan') ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="4" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?= admin_close() ?>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

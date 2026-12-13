<?php
require __DIR__ . '/../../inc/bootstrap.php';
require_admin();
$title = 'Pelanggan';

// Halaman ini hanya untuk melihat. Kata sandi tidak pernah diambil dari database.
$search = trim((string) ($_GET['q'] ?? ''));
$where = "u.role = 'user'";
$params = [];
if ($search !== '') {
    $where .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
    $params = ["%$search%", "%$search%"];
}
$paid = "o.status IN ('paid','packed','shipped','done')";
$customers = q("SELECT u.id, u.name, u.email, u.created_at,
                       COUNT(o.id) AS orders,
                       COALESCE(SUM(CASE WHEN $paid THEN o.total ELSE 0 END), 0) AS spent,
                       MAX(o.created_at) AS last_order,
                       (SELECT COUNT(*) FROM pets WHERE user_id = u.id) AS pets
                FROM users u LEFT JOIN orders o ON o.user_id = u.id
                WHERE $where GROUP BY u.id ORDER BY spent DESC, u.id DESC", $params)->fetchAll();

require __DIR__ . '/../../inc/header.php';
?>
<?= admin_open('customers') ?>
<div class="page-head">
    <h1>Pelanggan</h1>
    <p class="muted"><?= count($customers) ?> pelanggan<?= $search !== '' ? ' cocok dengan pencarian' : ' terdaftar' ?></p>
</div>
<form method="get" class="toolbar-search">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau email" aria-label="Cari pelanggan">
    <button class="btn btn-small" type="submit">Cari</button>
</form>
<div class="table-wrap">
<table class="table-cards">
    <thead><tr><th>Pelanggan</th><th>Bergabung</th><th>Hewan</th><th>Pesanan</th><th>Total belanja</th><th>Pesanan terakhir</th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
        <tr>
            <td class="cell-title">
                <div class="product-cell"><span class="avatar" aria-hidden="true"><?= e(initial($c['name'])) ?></span>
                    <div><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= e($c['email']) ?></small></div></div>
            </td>
            <td data-label="Bergabung"><?= e(waktu($c['created_at'], 'd-m-Y')) ?></td>
            <td data-label="Hewan"><?= (int) $c['pets'] ?></td>
            <td data-label="Pesanan"><?= (int) $c['orders'] ?></td>
            <td data-label="Total belanja"><?= e(rupiah($c['spent'])) ?></td>
            <td data-label="Pesanan terakhir"><?= $c['last_order'] ? e(waktu($c['last_order'], 'd-m-Y')) : '-' ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$customers): ?><tr><td colspan="6" class="empty">Tidak ada pelanggan.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="hint">Total belanja hanya menghitung pesanan yang sudah dibayar.</p>
<?= admin_close() ?>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

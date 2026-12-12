<?php
require __DIR__ . '/../../inc/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle') {
        q('UPDATE products SET is_active = 1 - is_active WHERE id = ?', [$id]);
        flash('Status produk diperbarui.');
    } elseif ($action === 'stock') {
        q('UPDATE products SET stock = ? WHERE id = ?', [max(0, (int) ($_POST['stock'] ?? 0)), $id]);
        flash('Stok diperbarui.');
    } elseif ($action === 'delete') {
        if (q('SELECT 1 FROM order_items WHERE product_id = ?', [$id])->fetch()) {
            q('UPDATE products SET is_active = 0 WHERE id = ?', [$id]);
            flash('Produk sudah pernah dipesan, jadi hanya dinonaktifkan (tidak dihapus).', 'err');
        } else {
            q('DELETE FROM products WHERE id = ?', [$id]);
            flash('Produk dihapus.');
        }
    }
    redirect('admin/products.php');
}

$title = 'Kelola Produk';
$products = q('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll();
require __DIR__ . '/../../inc/header.php';
?>
<h1>Kelola produk</h1>
<div class="admin-nav">
    <a class="btn btn-small" href="<?= e(url('admin/product_form.php')) ?>">+ Produk baru</a>
    <a class="btn btn-ghost btn-small" href="<?= e(url('admin/index.php')) ?>">Dashboard</a>
</div>
<div class="table-wrap">
<table>
    <thead><tr><th>Produk</th><th>Kategori</th><th>Untuk</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td><?= e($p['icon']) ?> <?= e($p['name']) ?></td>
            <td><?= e($p['category_name']) ?></td>
            <td><?= e($p['species']) ?> / <?= e($p['life_stage']) ?></td>
            <td><?= e(rupiah($p['price'])) ?></td>
            <td>
                <form method="post" class="inline stock-form">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <input type="number" name="stock" min="0" value="<?= (int) $p['stock'] ?>" class="<?= (int) $p['stock'] <= LOW_STOCK ? 'low-input' : '' ?>">
                    <button class="linkbtn" name="action" value="stock">Simpan</button>
                </form>
            </td>
            <td><?= $p['is_active'] ? '<span class="status status-paid">Aktif</span>' : '<span class="status status-cancelled">Nonaktif</span>' ?></td>
            <td class="actions">
                <a href="<?= e(url('admin/product_form.php?id=' . $p['id'])) ?>">Edit</a>
                <form method="post" class="inline">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button class="linkbtn" name="action" value="toggle"><?= $p['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    <button class="linkbtn danger" name="action" value="delete" onclick="return confirm('Hapus produk ini?')">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

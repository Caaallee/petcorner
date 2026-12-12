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
<?= admin_nav('products') ?>
<div class="toolbar">
    <span class="muted"><?= count($products) ?> produk</span>
    <a class="btn btn-small" href="<?= e(url('admin/product_form.php')) ?>">+ Produk baru</a>
</div>
<div class="table-wrap">
<table class="table-cards">
    <thead><tr><th>Produk</th><th>Kategori</th><th>Untuk</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td class="cell-title"><div class="product-cell"><div class="mini"><?= product_image($p) ?></div><strong><?= e($p['name']) ?></strong></div></td>
            <td data-label="Kategori"><?= e($p['category_name']) ?></td>
            <td data-label="Untuk"><?= e(SPECIES[$p['species']] ?? 'Semua hewan') ?><br><small class="muted"><?= e(STAGES[$p['life_stage']] ?? 'Semua usia') ?></small></td>
            <td data-label="Harga"><?= e(rupiah($p['price'])) ?></td>
            <td data-label="Stok">
                <form method="post" class="inline stock-form">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <input type="number" name="stock" min="0" value="<?= (int) $p['stock'] ?>" aria-label="Stok <?= e($p['name']) ?>" class="<?= (int) $p['stock'] <= LOW_STOCK ? 'low-input' : '' ?>">
                    <button class="linkbtn" name="action" value="stock">Simpan</button>
                </form>
            </td>
            <td data-label="Status"><?= $p['is_active'] ? '<span class="status status-paid">Aktif</span>' : '<span class="status status-cancelled">Nonaktif</span>' ?></td>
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

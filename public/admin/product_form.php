<?php
require __DIR__ . '/../../inc/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $id ? q('SELECT * FROM products WHERE id = ?', [$id])->fetch() : null;
if ($id && !$p) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}
$categories = q('SELECT * FROM categories ORDER BY id')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $consume = trim((string) ($_POST['consume_days'] ?? ''));
    $d = [
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'price' => (int) ($_POST['price'] ?? 0),
        'stock' => max(0, (int) ($_POST['stock'] ?? 0)),
        'species' => (string) ($_POST['species'] ?? 'semua'),
        'life_stage' => (string) ($_POST['life_stage'] ?? 'semua'),
        'consume_days' => $consume === '' ? null : max(1, (int) $consume),
        'icon' => trim((string) ($_POST['icon'] ?? '')) ?: '🐾',
        'color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_POST['color'] ?? '')) ? $_POST['color'] : '#5f7a61',
    ];

    $error = null;
    if ($d['name'] === '' || $d['description'] === '') {
        $error = 'Nama dan deskripsi wajib diisi.';
    } elseif ($d['price'] < 1000) {
        $error = 'Harga minimal Rp 1.000.';
    } elseif (!q('SELECT 1 FROM categories WHERE id = ?', [$d['category_id']])->fetch()) {
        $error = 'Pilih kategori.';
    } elseif (!isset(SPECIES[$d['species']]) && $d['species'] !== 'semua') {
        $error = 'Jenis hewan tidak valid.';
    } elseif (!isset(STAGES[$d['life_stage']]) && $d['life_stage'] !== 'semua') {
        $error = 'Tahap usia tidak valid.';
    }

    if ($error) {
        flash($error, 'err');
        $p = array_merge($p ?? [], $d);
    } else {
        $vals = array_values($d);
        if ($p) {
            q('UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, species=?, life_stage=?,
                                   consume_days=?, icon=?, color=? WHERE id=?', [...$vals, $p['id']]);
            flash('Produk diperbarui.');
        } else {
            q('INSERT INTO products (category_id, name, description, price, stock, species, life_stage, consume_days, icon, color)
               VALUES (?,?,?,?,?,?,?,?,?,?)', $vals);
            flash('Produk ditambahkan.');
        }
        redirect('admin/products.php');
    }
}

$title = $p && isset($p['id']) ? 'Edit Produk' : 'Produk Baru';
$v = fn(string $k, $default = '') => e($p[$k] ?? $default);
require __DIR__ . '/../../inc/header.php';
?>
<?= admin_open('products') ?>
<div class="page-head"><h1><?= e($title) ?></h1></div>
<?php if (!empty($p['id'])): ?>
    <div class="panel photo-info">
        <div class="mini"><?= product_image($p) ?></div>
        <p>Untuk memakai foto sendiri, simpan file <code><?= (int) $p['id'] ?>.jpg</code> di folder <code>public/assets/products/</code>.</p>
    </div>
<?php endif; ?>
<form method="post" class="panel form wide">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($p['id'] ?? 0) ?>">
    <label>Nama produk <input type="text" name="name" value="<?= $v('name') ?>" required></label>
    <label>Kategori
        <select name="category_id" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) ($p['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Deskripsi <textarea name="description" rows="4" required><?= $v('description') ?></textarea></label>
    <div class="row">
        <label>Harga (Rp) <input type="number" name="price" min="1000" step="500" value="<?= $v('price', 50000) ?>" required></label>
        <label>Stok <input type="number" name="stock" min="0" value="<?= $v('stock', 10) ?>" required></label>
    </div>
    <div class="row">
        <label>Untuk jenis hewan
            <select name="species">
                <option value="semua">Semua hewan</option>
                <?php foreach (SPECIES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($p['species'] ?? '') === $k ? 'selected' : '' ?>><?= e(species_name($k)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Untuk usia
            <select name="life_stage">
                <option value="semua">Semua usia</option>
                <?php foreach (STAGES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($p['life_stage'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
        </label>
    </div>
    <label>Lama habis per unit, dalam hari (kosongkan bila bukan barang habis-pakai)
        <input type="number" name="consume_days" min="1" value="<?= $v('consume_days') ?>" placeholder="contoh: 30">
        <small class="muted">Dipakai untuk pengingat beli ulang di halaman pembeli.</small>
    </label>
    <div class="row">
        <label>Ikon (emoji) <input type="text" name="icon" maxlength="4" value="<?= $v('icon', '🐾') ?>"></label>
        <label>Warna <input type="color" name="color" value="<?= $v('color', '#5f7a61') ?>"></label>
    </div>
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/products.php')) ?>">Batal</a>
</form>
<?= admin_close() ?>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

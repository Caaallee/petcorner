<?php
require __DIR__ . '/../inc/bootstrap.php';
$title = 'Produk';
$user = current_user();

$search = trim((string) ($_GET['q'] ?? ''));
$species = (string) ($_GET['species'] ?? '');
$cat = (int) ($_GET['cat'] ?? 0);
$sort = (string) ($_GET['sort'] ?? 'new');
$petId = (int) ($_GET['pet'] ?? 0);

$pets = $user ? q('SELECT * FROM pets WHERE user_id = ? ORDER BY id', [$user['id']])->fetchAll() : [];
$pet = null;
foreach ($pets as $pp) {
    if ((int) $pp['id'] === $petId) {
        $pet = $pp;
    }
}

$where = ['is_active = 1'];
$params = [];
if ($pet) {
    // Filter "untuk hewanku": jenis sama (atau semua hewan) dan tahap usia sama (atau semua)
    $where[] = "species IN (?, 'semua')";
    $params[] = $pet['species'];
    $where[] = "life_stage IN (?, 'semua')";
    $params[] = $pet['life_stage'];
} elseif (isset(SPECIES[$species])) {
    $where[] = "species IN (?, 'semua')";
    $params[] = $species;
}
if ($search !== '') {
    $where[] = '(name LIKE ? OR description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($cat > 0) {
    $where[] = 'category_id = ?';
    $params[] = $cat;
}
$order = match ($sort) {
    'cheap' => 'price ASC',
    'expensive' => 'price DESC',
    default => 'id DESC',
};
$products = q('SELECT * FROM products WHERE ' . implode(' AND ', $where) . " ORDER BY (stock = 0) ASC, $order", $params)->fetchAll();
$categories = q('SELECT * FROM categories ORDER BY id')->fetchAll();

require __DIR__ . '/../inc/header.php';
?>
<div class="page-head">
    <h1>Katalog produk</h1>
    <p class="muted">Temukan kebutuhan hewan peliharaanmu. Gunakan pencarian dan filter di bawah.</p>
</div>

<div class="chips category-tabs">
    <a class="chip<?= $cat === 0 ? ' active' : '' ?>" href="<?= e(url('products.php')) ?>">Semua</a>
    <?php foreach ($categories as $c): ?>
        <a class="chip<?= $cat === (int) $c['id'] ? ' active' : '' ?>" href="<?= e(url('products.php?cat=' . $c['id'])) ?>"><?= e($c['icon'] . ' ' . $c['name']) ?></a>
    <?php endforeach; ?>
</div>

<form method="get" class="filters">
    <input type="search" name="q" aria-label="Cari produk" value="<?= e($search) ?>" placeholder="Cari produk...">
    <select name="species" aria-label="Jenis hewan">
        <option value="">Semua hewan</option>
        <?php foreach (SPECIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $species === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="cat" aria-label="Kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($pets): ?>
        <select name="pet" aria-label="Untuk hewanku">
            <option value="0">Untuk hewanku (opsional)</option>
            <?php foreach ($pets as $pp): ?>
                <option value="<?= (int) $pp['id'] ?>" <?= $pet && (int) $pet['id'] === (int) $pp['id'] ? 'selected' : '' ?>>
                    <?= e($pp['name']) ?> (<?= e($pp['species']) ?>, <?= e($pp['life_stage']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <select name="sort" aria-label="Urutkan">
        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Terbaru</option>
        <option value="cheap" <?= $sort === 'cheap' ? 'selected' : '' ?>>Termurah</option>
        <option value="expensive" <?= $sort === 'expensive' ? 'selected' : '' ?>>Termahal</option>
    </select>
    <button class="btn" type="submit">Terapkan</button>
    <a class="filter-reset" href="<?= e(url('products.php')) ?>">Atur ulang</a>
</form>

<?php if ($pet): ?>
    <div class="alert alert-ok">Menampilkan produk yang cocok untuk <strong><?= e($pet['name']) ?></strong>
        (<?= e($pet['species']) ?> <?= e($pet['life_stage']) ?>). Filter jenis hewan diabaikan.</div>
<?php endif; ?>

<?php if (!$products): ?>
    <p class="empty">Tidak ada produk yang cocok dengan filtermu. <a href="<?= e(url('products.php')) ?>">Lihat semua produk</a></p>
<?php else: ?>
    <p class="muted"><?= count($products) ?> produk ditemukan</p>
    <div class="grid"><?php foreach ($products as $p) echo product_card($p); ?></div>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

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
<h1>Produk</h1>

<form method="get" class="filters">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari produk...">
    <select name="species">
        <option value="">Semua hewan</option>
        <?php foreach (SPECIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $species === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="cat">
        <option value="0">Semua kategori</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($pets): ?>
        <select name="pet">
            <option value="0">Untuk hewanku (opsional)</option>
            <?php foreach ($pets as $pp): ?>
                <option value="<?= (int) $pp['id'] ?>" <?= $pet && (int) $pet['id'] === (int) $pp['id'] ? 'selected' : '' ?>>
                    <?= e($pp['name']) ?> (<?= e($pp['species']) ?>, <?= e($pp['life_stage']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <select name="sort">
        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Terbaru</option>
        <option value="cheap" <?= $sort === 'cheap' ? 'selected' : '' ?>>Termurah</option>
        <option value="expensive" <?= $sort === 'expensive' ? 'selected' : '' ?>>Termahal</option>
    </select>
    <button class="btn" type="submit">Terapkan</button>
</form>

<?php if ($pet): ?>
    <div class="alert alert-ok">Menampilkan produk yang cocok untuk <strong><?= e($pet['name']) ?></strong>
        (<?= e($pet['species']) ?> <?= e($pet['life_stage']) ?>). Filter jenis hewan diabaikan.</div>
<?php endif; ?>

<?php if (!$products): ?>
    <p class="empty">Tidak ada produk yang cocok dengan filtermu.</p>
<?php else: ?>
    <p class="muted"><?= count($products) ?> produk ditemukan</p>
    <div class="grid"><?php foreach ($products as $p) echo product_card($p); ?></div>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

<?php
require __DIR__ . '/../inc/bootstrap.php';
$user = current_user();

$p = q('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
        WHERE p.id = ? AND p.is_active = 1', [(int) ($_GET['id'] ?? $_POST['product_id'] ?? 0)])->fetch();
if (!$p) {
    http_response_code(404);
    $title = 'Tidak ditemukan';
    require __DIR__ . '/../inc/header.php';
    echo '<p class="empty">Produk tidak ditemukan. <a href="' . e(url('products.php')) . '">Kembali ke daftar produk</a></p>';
    require __DIR__ . '/../inc/footer.php';
    exit;
}

// Hanya pembeli yang pesanannya sudah dibayar boleh menulis ulasan
$canReview = false;
if ($user) {
    $canReview = (bool) q("SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                           WHERE o.user_id = ? AND oi.product_id = ? AND o.status IN ('paid','packed','shipped','done') LIMIT 1",
        [$user['id'], $p['id']])->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = require_login();
    if (!$canReview) {
        flash('Ulasan hanya bisa ditulis oleh pembeli produk ini.', 'err');
    } else {
        $rating = (int) ($_POST['rating'] ?? 0);
        $comment = trim((string) ($_POST['comment'] ?? ''));
        if ($rating < 1 || $rating > 5 || $comment === '' || mb_strlen($comment) > 500) {
            flash('Isi bintang 1 sampai 5 dan komentar (maksimal 500 karakter).', 'err');
        } else {
            q('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?,?,?,?)
               ON CONFLICT(product_id, user_id) DO UPDATE SET rating = excluded.rating, comment = excluded.comment, created_at = datetime(\'now\')',
                [$p['id'], $user['id'], $rating, $comment]);
            flash('Terima kasih, ulasanmu tersimpan.');
        }
    }
    redirect('product.php?id=' . $p['id']);
}

$title = $p['name'];
$reviews = q('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.id DESC', [$p['id']])->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$forLabel = $p['species'] === 'semua' ? 'Semua hewan' : species_name($p['species']);
$stageLabel = $p['life_stage'] === 'semua' ? 'Semua usia' : (STAGES[$p['life_stage']] ?? $p['life_stage']);

// Produk lain dalam kategori yang sama
$related = q('SELECT * FROM products WHERE category_id = ? AND id <> ? AND is_active = 1 AND stock > 0 ORDER BY (species = ?) DESC, id LIMIT 4',
    [$p['category_id'], $p['id'], $p['species']])->fetchAll();

require __DIR__ . '/../inc/header.php';
?>
<div class="breadcrumb">
    <a href="<?= e(url()) ?>">Beranda</a> /
    <a href="<?= e(url('products.php')) ?>">Produk</a> /
    <a href="<?= e(url('products.php?cat=' . $p['category_id'])) ?>"><?= e($p['category_name']) ?></a> /
    <span><?= e($p['name']) ?></span>
</div>
<div class="detail">
    <div class="thumb big"><?= product_image($p) ?></div>
    <div class="detail-info">
        <span class="tag"><?= e($p['category_name']) ?></span>
        <h1><?= e($p['name']) ?></h1>
        <p class="rating"><?= $reviews ? '<span class="stars">' . stars($avg) . '</span> ' . number_format($avg, 1) . ' (' . count($reviews) . ' ulasan)' : '<span class="muted">Belum ada ulasan</span>' ?></p>
        <p class="price big-price"><?= e(rupiah($p['price'])) ?></p>

        <?php if ((int) $p['stock'] < 1): ?>
            <p class="avail out">Stok habis</p>
        <?php else: ?>
            <p class="avail <?= (int) $p['stock'] <= LOW_STOCK ? 'low' : 'in-stock' ?>">
                <?= (int) $p['stock'] <= LOW_STOCK ? 'Stok menipis, sisa ' . (int) $p['stock'] : 'Stok tersedia: ' . (int) $p['stock'] ?>
            </p>
            <form method="post" action="<?= e(url('cart.php')) ?>" class="qty-form buy-box">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <input type="number" name="qty" value="1" min="1" max="<?= (int) $p['stock'] ?>" aria-label="Jumlah">
                <button class="btn btn-accent" type="submit"><?= icon('cart') ?> Tambah ke keranjang</button>
            </form>
        <?php endif; ?>
        <ul class="assurance">
            <li><?= icon('truck') ?> Gratis ongkir untuk belanja mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?></li>
            <li><?= icon('box') ?> Dikirim lewat <?= e(implode(', ', COURIERS)) ?></li>
        </ul>

        <h2>Deskripsi</h2>
        <p><?= nl2br(e($p['description'])) ?></p>

        <h2>Informasi produk</h2>
        <dl class="specs">
            <div><dt>Kategori</dt><dd><?= e($p['category_name']) ?></dd></div>
            <div><dt>Untuk hewan</dt><dd><?= e($forLabel) ?></dd></div>
            <div><dt>Tahap usia</dt><dd><?= e($stageLabel) ?></dd></div>
            <?php if ($p['consume_days']): ?><div><dt>Perkiraan habis</dt><dd>± <?= (int) $p['consume_days'] ?> hari</dd></div><?php endif; ?>
        </dl>
    </div>
</div>

<section>
    <h2>Ulasan pembeli</h2>
    <?php if ($canReview): ?>
        <form method="post" class="panel form wide">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
            <label>Rating
                <select name="rating">
                    <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?> (<?= $i ?>)</option><?php endfor; ?>
                </select>
            </label>
            <label>Komentar <textarea name="comment" rows="3" maxlength="500" required></textarea></label>
            <button class="btn" type="submit">Kirim ulasan</button>
        </form>
    <?php endif; ?>
    <?php foreach ($reviews as $r): ?>
        <div class="panel">
            <strong><?= e($r['name']) ?></strong> <span class="stars"><?= stars((float) $r['rating']) ?></span>
            <small class="muted"><?= e(waktu($r['created_at'], 'd-m-Y')) ?></small>
            <p><?= nl2br(e($r['comment'])) ?></p>
        </div>
    <?php endforeach; ?>
    <?php if (!$reviews && !$canReview): ?><p class="muted">Ulasan bisa ditulis setelah kamu membeli produk ini.</p><?php endif; ?>
</section>
<?php if ($related): ?>
    <section>
        <h2>Produk terkait</h2>
        <div class="grid"><?php foreach ($related as $item) echo product_card($item); ?></div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>

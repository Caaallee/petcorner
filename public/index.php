<?php
require __DIR__ . '/../inc/bootstrap.php';
$title = 'Beranda';
$user = current_user();

// Urutkan berdasarkan jumlah terjual dari pesanan yang sudah dibayar
$ranked = q("SELECT p.*, COALESCE(s.sold, 0) AS sold FROM products p
             LEFT JOIN (SELECT oi.product_id, SUM(oi.qty) AS sold FROM order_items oi
                        JOIN orders o ON o.id = oi.order_id
                        WHERE o.status IN ('paid','packed','shipped','done')
                        GROUP BY oi.product_id) s ON s.product_id = p.id
             WHERE p.is_active = 1 AND p.stock > 0 ORDER BY sold DESC, p.id LIMIT 4")->fetchAll();
// Sebut "terlaris" hanya bila keempatnya memang sudah pernah terjual
$isBestSeller = count(array_filter($ranked, fn($p) => $p['sold'] > 0)) >= 4;
$others = $ranked ? implode(',', array_map(fn($p) => (int) $p['id'], $ranked)) : '0';
$newest = q("SELECT * FROM products WHERE is_active = 1 AND stock > 0 AND id NOT IN ($others) ORDER BY id DESC LIMIT 4")->fetchAll();
$reminders = $user ? reorder_reminders((int) $user['id']) : [];
// Kategori beserta jumlah produk aktif di dalamnya
$categories = q('SELECT c.*, COUNT(p.id) AS total FROM categories c
                 LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                 GROUP BY c.id ORDER BY c.id')->fetchAll();

require __DIR__ . '/../inc/header.php';
?>
<?php $heroPhoto = is_file(BASE_DIR . '/public/assets/hero.jpg') ? 'assets/hero.jpg' : 'assets/hero.svg'; ?>
<section class="hero">
    <div class="hero-text">
        <span class="eyebrow">Toko kebutuhan kucing &amp; anjing</span>
        <h1>Teman Setia<br><em>Anabulmu</em></h1>
        <p>Makanan bergizi, perawatan, mainan, dan aksesori pilihan untuk kucing, anjing, dan sahabat kecil lainnya.</p>
        <div class="hero-actions">
            <a class="btn btn-accent" href="<?= e(url('products.php')) ?>">Belanja sekarang</a>
            <a class="btn btn-ghost" href="<?= e(url($user ? 'account.php' : 'register.php')) ?>">Daftarkan hewanmu</a>
        </div>
    </div>
    <img class="hero-art" src="<?= e(url($heroPhoto)) ?>" alt="Seekor kucing dan anjing" width="520" height="420">
</section>

<ul class="perks">
    <li><a href="<?= e(url('products.php')) ?>"><?= icon('truck') ?><span><strong>Gratis ongkir</strong>Belanja mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?></span></a></li>
    <li><a href="<?= e(url('account.php')) ?>"><?= icon('heart') ?><span><strong>Sesuai hewanmu</strong>Rekomendasi jenis dan usia</span></a></li>
    <li><a href="<?= e(url('account.php#pengingat')) ?>"><?= icon('bell') ?><span><strong>Pengingat stok</strong>Tahu kapan beli lagi</span></a></li>
    <li><a href="<?= e(url('orders.php')) ?>"><?= icon('box') ?><span><strong>Lacak pesanan</strong>Status dan nomor resi</span></a></li>
</ul>

<?php foreach ($reminders as $r): ?>
    <div class="alert alert-warn">
        <strong><?= e($r['name']) ?></strong>
        <?= $r['days_left'] > 0 ? 'diperkirakan habis dalam ' . (int) $r['days_left'] . ' hari.' : 'diperkirakan sudah habis.' ?>
        <a href="<?= e(url('product.php?id=' . $r['id'])) ?>">Beli lagi</a>
    </div>
<?php endforeach; ?>

<section>
    <div class="section-head"><h2>Belanja per kategori</h2></div>
    <div class="categories">
        <?php foreach ($categories as $c): ?>
            <a class="category" href="<?= e(url('products.php?cat=' . $c['id'])) ?>">
                <span class="category-icon"><?= category_icon((int) $c['id']) ?></span>
                <span><strong><?= e($c['name']) ?></strong><small><?= (int) $c['total'] ?> produk</small></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="section-head">
        <h2><?= $isBestSeller ? 'Produk terlaris' : 'Produk unggulan' ?></h2>
        <a href="<?= e(url('products.php')) ?>">Lihat semua →</a>
    </div>
    <div class="grid">
        <?php foreach ($ranked as $p) echo product_card($p); ?>
    </div>
</section>

<section class="promo">
    <div>
        <span class="promo-label">Promo ongkir</span>
        <h2>Gratis ongkir ke semua kota tujuan</h2>
        <p>Cukup belanja <?= e(rupiah(FREE_SHIPPING_MIN)) ?> atau lebih. Potongan otomatis saat checkout, tanpa kode.</p>
    </div>
    <a class="btn btn-light" href="<?= e(url('products.php')) ?>">Mulai belanja</a>
</section>

<?php if ($newest): ?>
<section>
    <div class="section-head">
        <h2>Produk terbaru</h2>
        <a href="<?= e(url('products.php?sort=new')) ?>">Lihat semua →</a>
    </div>
    <div class="grid">
        <?php foreach ($newest as $p) echo product_card($p); ?>
    </div>
</section>
<?php endif; ?>

<section>
    <div class="section-head"><h2>Cari berdasarkan hewan</h2></div>
    <div class="species">
        <?php foreach (SPECIES as $key => $label): ?>
            <a href="<?= e(url('products.php?species=' . $key)) ?>"><span><?= icon($key) ?></span><?= e(species_name($key)) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section id="cara-belanja">
    <div class="section-head"><h2>Cara belanja</h2></div>
    <ol class="how">
        <li><strong>Pilih produk</strong><span>Cari berdasarkan kategori atau jenis hewan.</span></li>
        <li><strong>Masukkan keranjang</strong><span>Atur jumlahnya sesuai kebutuhan.</span></li>
        <li><strong>Checkout dan bayar</strong><span>Isi alamat, pilih kurir, lalu bayar (simulasi).</span></li>
        <li><strong>Terima pesanan</strong><span>Lacak statusnya di menu Pesanan.</span></li>
    </ol>
</section>
<?php require __DIR__ . '/../inc/footer.php'; ?>

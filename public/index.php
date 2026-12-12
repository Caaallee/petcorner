<?php
require __DIR__ . '/../inc/bootstrap.php';
$title = 'Beranda';
$user = current_user();

$popular = q('SELECT * FROM products WHERE is_active = 1 AND stock > 0 ORDER BY id LIMIT 8')->fetchAll();
$reminders = $user ? reorder_reminders((int) $user['id']) : [];
// Kategori beserta jumlah produk aktif di dalamnya
$categories = q('SELECT c.*, COUNT(p.id) AS total FROM categories c
                 LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                 GROUP BY c.id ORDER BY c.id')->fetchAll();

require __DIR__ . '/../inc/header.php';
?>
<section class="hero">
    <div class="hero-text">
        <span class="eyebrow">Gratis ongkir mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?></span>
        <h1>Semua kebutuhan sahabat berbulumu</h1>
        <p>Makanan, perawatan, mainan, dan aksesori. Daftarkan hewan peliharaanmu dan dapatkan rekomendasi produk yang cocok untuknya.</p>
        <div class="hero-actions">
            <a class="btn btn-accent" href="<?= e(url('products.php')) ?>">Belanja sekarang</a>
            <a class="btn btn-ghost" href="<?= e(url($user ? 'account.php' : 'register.php')) ?>">Daftarkan hewanmu</a>
        </div>
    </div>
    <img class="hero-art" src="<?= e(url('assets/hero.svg')) ?>" alt="Ilustrasi seekor kucing dan anjing" width="520" height="420">
</section>

<?php foreach ($reminders as $r): ?>
    <div class="alert alert-warn">
        ⏰ <strong><?= e($r['name']) ?></strong>
        <?= $r['days_left'] > 0 ? 'diperkirakan habis dalam ' . (int) $r['days_left'] . ' hari.' : 'diperkirakan sudah habis.' ?>
        <a href="<?= e(url('product.php?id=' . $r['id'])) ?>">Beli lagi</a>
    </div>
<?php endforeach; ?>

<section>
    <h2>Kategori</h2>
    <div class="categories">
        <?php foreach ($categories as $c): ?>
            <a class="category" href="<?= e(url('products.php?cat=' . $c['id'])) ?>">
                <span class="category-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                <strong><?= e($c['name']) ?></strong>
                <small><?= (int) $c['total'] ?> produk</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <h2>Belanja berdasarkan hewan</h2>
    <div class="chips">
        <?php foreach (SPECIES as $key => $label): ?>
            <a class="chip" href="<?= e(url('products.php?species=' . $key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="section-head">
        <h2>Produk pilihan</h2>
        <a href="<?= e(url('products.php')) ?>">Lihat semua →</a>
    </div>
    <div class="grid">
        <?php foreach ($popular as $p) echo product_card($p); ?>
    </div>
</section>

<section>
    <h2>Kenapa PetCorner?</h2>
    <div class="features">
        <div class="panel"><span class="feature-icon" aria-hidden="true">🎯</span><h3>Rekomendasi personal</h3><p>Tambahkan hewanmu di menu Hewanku dan lihat produk yang sesuai jenis dan usianya.</p></div>
        <div class="panel"><span class="feature-icon" aria-hidden="true">⏰</span><h3>Pengingat beli ulang</h3><p>Kami perkirakan kapan makanan atau pasir habis, supaya kamu tidak kehabisan stok.</p></div>
        <div class="panel"><span class="feature-icon" aria-hidden="true">📦</span><h3>Lacak pesanan</h3><p>Pantau status pesanan dari dibayar, dikemas, sampai dikirim lengkap dengan nomor resi.</p></div>
    </div>
</section>

<section>
    <h2>Cara belanja</h2>
    <ol class="how">
        <li><strong>Pilih produk</strong><span>Cari berdasarkan kategori atau jenis hewan.</span></li>
        <li><strong>Masukkan keranjang</strong><span>Atur jumlahnya sesuai kebutuhan.</span></li>
        <li><strong>Checkout dan bayar</strong><span>Isi alamat, pilih kurir, lalu bayar (simulasi).</span></li>
        <li><strong>Terima pesanan</strong><span>Lacak statusnya di menu Pesanan.</span></li>
    </ol>
</section>

<section class="cta">
    <div>
        <h2>Punya kucing atau anjing di rumah?</h2>
        <p>Simpan datanya, biar rekomendasi produknya lebih pas.</p>
    </div>
    <a class="btn btn-accent" href="<?= e(url($user ? 'account.php' : 'register.php')) ?>"><?= $user ? 'Buka Hewanku' : 'Buat akun gratis' ?></a>
</section>
<?php require __DIR__ . '/../inc/footer.php'; ?>

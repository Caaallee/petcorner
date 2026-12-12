<?php
require __DIR__ . '/../inc/bootstrap.php';
$title = 'Beranda';
$user = current_user();

$popular = q('SELECT * FROM products WHERE is_active = 1 AND stock > 0 ORDER BY id LIMIT 8')->fetchAll();
$reminders = $user ? reorder_reminders((int) $user['id']) : [];

require __DIR__ . '/../inc/header.php';
?>
<section class="hero">
    <h1>Semua kebutuhan sahabat berbulumu</h1>
    <p>Makanan, perawatan, mainan, dan aksesori. Daftarkan hewan peliharaanmu dan dapatkan rekomendasi produk yang cocok untuknya.</p>
    <p><a class="btn" href="<?= e(url('products.php')) ?>">Belanja sekarang</a></p>
    <p class="hint">Gratis ongkir untuk belanja mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?>.</p>
</section>

<?php foreach ($reminders as $r): ?>
    <div class="alert alert-warn">
        ⏰ <strong><?= e($r['name']) ?></strong>
        <?= $r['days_left'] > 0 ? 'diperkirakan habis dalam ' . (int) $r['days_left'] . ' hari.' : 'diperkirakan sudah habis.' ?>
        <a href="<?= e(url('product.php?id=' . $r['id'])) ?>">Beli lagi</a>
    </div>
<?php endforeach; ?>

<section>
    <h2>Belanja berdasarkan hewan</h2>
    <div class="chips">
        <?php foreach (SPECIES as $key => $label): ?>
            <a class="chip" href="<?= e(url('products.php?species=' . $key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <h2>Produk pilihan</h2>
    <div class="grid">
        <?php foreach ($popular as $p) echo product_card($p); ?>
    </div>
</section>

<section class="steps">
    <h2>Kenapa PetCorner?</h2>
    <div class="features">
        <div class="panel"><h3>🎯 Rekomendasi personal</h3><p>Tambahkan hewanmu di menu Hewanku dan lihat produk yang sesuai jenis dan usianya.</p></div>
        <div class="panel"><h3>⏰ Pengingat beli ulang</h3><p>Kami perkirakan kapan makanan atau pasir habis, supaya kamu tidak kehabisan stok.</p></div>
        <div class="panel"><h3>📦 Lacak pesanan</h3><p>Pantau status pesanan dari dibayar, dikemas, sampai dikirim lengkap dengan nomor resi.</p></div>
    </div>
</section>
<?php require __DIR__ . '/../inc/footer.php'; ?>

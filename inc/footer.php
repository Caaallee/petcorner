</main>
<?php if (!empty($isAdminPage)): ?>
<footer class="admin-footer">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Panel admin (toko fiktif untuk tugas kuliah)</footer>
</body>
</html>
<?php return; endif; ?>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-brand"><img src="<?= e(url('assets/logo.svg')) ?>" alt="" width="36" height="36"> <?= e(APP_NAME) ?></div>
                <p class="footer-slogan"><?= e(APP_SLOGAN) ?></p>
                <p>Makanan, perawatan, mainan, dan aksesori untuk hewan peliharaan kesayanganmu.</p>
            </div>
            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="<?= e(url('products.php')) ?>">Semua produk</a></li>
                    <?php foreach (q('SELECT id, name FROM categories ORDER BY id')->fetchAll() as $c): ?>
                        <li><a href="<?= e(url('products.php?cat=' . $c['id'])) ?>"><?= e($c['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h4>Layanan</h4>
                <ul>
                    <li><a href="<?= e(url('index.php#cara-belanja')) ?>">Cara belanja</a></li>
                    <li><a href="<?= e(url('orders.php')) ?>">Lacak pesanan</a></li>
                    <li><a href="<?= e(url('account.php')) ?>">Hewanku</a></li>
                    <li><a href="<?= e(url('cart.php')) ?>">Keranjang</a></li>
                </ul>
            </div>
            <div>
                <h4>Pengiriman &amp; pembayaran</h4>
                <ul>
                    <li>Gratis ongkir mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?></li>
                    <li><?= e(implode(', ', COURIERS)) ?></li>
                    <li>QRIS, dompet digital, transfer bank (simulasi)</li>
                </ul>
            </div>
        </div>
        <p class="footer-note">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Toko fiktif untuk tugas kuliah; seluruh produk dan transaksi hanya simulasi.</p>
    </div>
</footer>
</body>
</html>

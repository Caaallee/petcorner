</main>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-brand"><?= e(APP_NAME) ?></div>
                <p>Makanan, perawatan, mainan, dan aksesori untuk hewan peliharaan kesayanganmu.</p>
            </div>
            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="<?= e(url('products.php')) ?>">Semua produk</a></li>
                    <li><a href="<?= e(url('products.php?species=kucing')) ?>">Untuk kucing</a></li>
                    <li><a href="<?= e(url('products.php?species=anjing')) ?>">Untuk anjing</a></li>
                </ul>
            </div>
            <div>
                <h4>Akun</h4>
                <ul>
                    <li><a href="<?= e(url('account.php')) ?>">Hewanku</a></li>
                    <li><a href="<?= e(url('orders.php')) ?>">Pesanan saya</a></li>
                    <li><a href="<?= e(url('cart.php')) ?>">Keranjang</a></li>
                </ul>
            </div>
            <div>
                <h4>Info</h4>
                <ul>
                    <li>Gratis ongkir mulai <?= e(rupiah(FREE_SHIPPING_MIN)) ?></li>
                    <li>Kurir: <?= e(implode(', ', COURIERS)) ?></li>
                </ul>
            </div>
        </div>
        <p class="footer-note">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Toko fiktif untuk tugas kuliah; seluruh produk dan transaksi hanya simulasi.</p>
    </div>
</footer>
</body>
</html>

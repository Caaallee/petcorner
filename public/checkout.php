<?php
require __DIR__ . '/../inc/bootstrap.php';
if (!current_user()) {
    $_SESSION['after_login'] = 'checkout.php'; // kembali ke sini setelah masuk / daftar
}
$user = require_login();

$cart = cart_summary();
if (!$cart['lines']) {
    flash('Keranjang masih kosong.', 'err');
    redirect('products.php');
}
$cities = q('SELECT * FROM shipping_rates ORDER BY city')->fetchAll();
$form = ['recipient' => $user['name'], 'phone' => '', 'address' => '', 'city' => '', 'courier' => COURIERS[0]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($form as $k => $_) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $ship = shipping_cost($cart['subtotal'], $form['city']);

    $error = null;
    if ($form['recipient'] === '' || mb_strlen($form['recipient']) > 80) {
        $error = 'Nama penerima wajib diisi.';
    } elseif (!preg_match('/^[0-9+\- ]{8,16}$/', $form['phone'])) {
        $error = 'Nomor telepon tidak valid.';
    } elseif (mb_strlen($form['address']) < 10) {
        $error = 'Alamat lengkap minimal 10 karakter.';
    } elseif ($ship === null) {
        $error = 'Pilih kota tujuan.';
    } elseif (!in_array($form['courier'], COURIERS, true)) {
        $error = 'Pilih kurir.';
    }

    if (!$error) {
        $pdo = db();
        $code = 'PC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo->beginTransaction();
        try {
            // Kurangi stok secara atomik; gagal bila stok sudah diambil pembeli lain
            foreach ($cart['lines'] as $l) {
                $upd = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$l['qty'], $l['id'], $l['qty']]);
                if ($upd->rowCount() !== 1) {
                    throw new RuntimeException('Stok "' . $l['name'] . '" tidak mencukupi.');
                }
            }
            q('INSERT INTO orders (user_id, code, subtotal, shipping_cost, total, status, recipient, phone, address, city, courier)
               VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
                $user['id'], $code, $cart['subtotal'], $ship, $cart['subtotal'] + $ship, 'pending',
                $form['recipient'], $form['phone'], $form['address'], $form['city'], $form['courier'],
            ]);
            $orderId = (int) $pdo->lastInsertId();
            foreach ($cart['lines'] as $l) {
                q('INSERT INTO order_items (order_id, product_id, name, price, qty) VALUES (?,?,?,?,?)',
                    [$orderId, $l['id'], $l['name'], $l['price'], $l['qty']]);
            }
            $pdo->commit();
            unset($_SESSION['cart']);
            redirect('pay.php?code=' . urlencode($code));
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $error = $ex->getMessage() . ' Silakan periksa keranjang.';
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }
    flash($error, 'err');
}

$title = 'Checkout';
$ship = $form['city'] !== '' ? shipping_cost($cart['subtotal'], $form['city']) : null;
require __DIR__ . '/../inc/header.php';
?>
<?= checkout_steps(2) ?>
<div class="page-head"><h1>Checkout</h1><p class="muted">Periksa alamat dan pesananmu sebelum membayar.</p></div>
<form method="post" class="two-col" id="checkout">
    <?= csrf_field() ?>
    <div class="panel form">
        <h3 class="step-title"><span>1</span> Alamat pengiriman</h3>
        <label>Nama penerima <input type="text" name="recipient" autocomplete="name" value="<?= e($form['recipient']) ?>" required></label>
        <label>Nomor telepon <input type="tel" name="phone" autocomplete="tel" value="<?= e($form['phone']) ?>" placeholder="08xxxxxxxxxx" required></label>
        <label>Alamat lengkap <textarea name="address" autocomplete="street-address" rows="3" required><?= e($form['address']) ?></textarea></label>
        <label>Kota
            <select name="city" required id="city">
                <option value="">Pilih kota</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= e($c['city']) ?>" data-cost="<?= (int) $c['cost'] ?>" <?= $form['city'] === $c['city'] ? 'selected' : '' ?>>
                        <?= e($c['city']) ?> (<?= e(rupiah($c['cost'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <h3 class="step-title"><span>2</span> Pilih kurir</h3>
        <div class="choices">
            <?php foreach (COURIERS as $c): ?>
                <label class="license">
                    <input type="radio" name="courier" value="<?= e($c) ?>" <?= $form['courier'] === $c ? 'checked' : '' ?> required>
                    <span><?= e($c) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <aside class="panel summary">
        <h3>Ringkasan pesanan</h3>
        <?php foreach ($cart['lines'] as $l): ?>
            <div class="order-item">
                <div class="mini"><?= product_image($l) ?></div>
                <div class="grow"><?= e($l['name']) ?><br><small class="muted"><?= (int) $l['qty'] ?> × <?= e(rupiah($l['price'])) ?></small></div>
                <strong><?= e(rupiah($l['line_total'])) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="sum"><span>Subtotal</span><span id="subtotal" data-v="<?= (int) $cart['subtotal'] ?>"><?= e(rupiah($cart['subtotal'])) ?></span></div>
        <div class="sum"><span>Ongkir</span><span id="ship"><?= $ship === null ? 'Pilih kota' : ($ship === 0 ? 'Gratis' : e(rupiah($ship))) ?></span></div>
        <div class="sum total"><span>Total</span><span id="total"><?= e(rupiah($cart['subtotal'] + ($ship ?? 0))) ?></span></div>
        <button class="btn btn-accent block" type="submit">Buat pesanan</button>
        <p class="hint">Stok dikunci saat pesanan dibuat. Pesanan yang dibatalkan mengembalikan stok.</p>
    </aside>
</form>
<script>
// Hitung ulang ongkir di sisi browser (tampilan saja; nilai resmi dihitung di server).
(function () {
    var city = document.getElementById('city'), sub = +document.getElementById('subtotal').dataset.v,
        free = <?= (int) FREE_SHIPPING_MIN ?>;
    function fmt(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
    city.addEventListener('change', function () {
        var opt = city.options[city.selectedIndex], cost = opt.dataset.cost;
        if (!cost) {
            document.getElementById('ship').textContent = 'Pilih kota';
            document.getElementById('total').textContent = fmt(sub);
            return;
        }
        var c = sub >= free ? 0 : +cost;
        document.getElementById('ship').textContent = c === 0 ? 'Gratis' : fmt(c);
        document.getElementById('total').textContent = fmt(sub + c);
    });
})();
</script>
<?php require __DIR__ . '/../inc/footer.php'; ?>

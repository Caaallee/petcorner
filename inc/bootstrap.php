<?php
declare(strict_types=1);

// Cookie login tidak bisa dibaca JavaScript dan tidak ikut terkirim dari situs lain.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'PetCorner');
define('BASE_DIR', dirname(__DIR__));
define('DB_FILE', BASE_DIR . '/storage/app.sqlite');
define('FREE_SHIPPING_MIN', 250000);   // gratis ongkir untuk belanja >= nilai ini
define('LOW_STOCK', 5);                // batas stok menipis (admin)
define('REMINDER_DAYS', 7);            // tampilkan pengingat beli ulang bila sisa <= hari ini
define('SHOW_DEMO_ACCOUNTS', false); // true = tampilkan akun demo di halaman login (hanya untuk uji di komputer sendiri)

const SPECIES = ['kucing' => '🐱 Kucing', 'anjing' => '🐶 Anjing', 'ikan' => '🐠 Ikan', 'burung' => '🐦 Burung', 'kelinci' => '🐰 Kelinci'];
const STAGES = ['anak' => 'Anak', 'dewasa' => 'Dewasa', 'senior' => 'Senior'];
const ORDER_FLOW = ['pending' => 'Menunggu bayar', 'paid' => 'Dibayar', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'done' => 'Selesai'];
const COURIERS = ['JNE', 'J&T', 'SiCepat', 'Anteraja'];

// BASE_URL dihitung otomatis supaya jalan di `php -S` maupun XAMPP (htdocs/petcorner/public).
$__dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
define('BASE_URL', rtrim(preg_replace('#/admin$#', '', $__dir), '/'));

/* ---------- Helper umum ---------- */

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

/** Waktu di database disimpan dalam UTC; ubah ke WIB untuk ditampilkan. */
function waktu(?string $utc, string $format = 'd-m-Y H:i'): string
{
    if (!$utc) {
        return '';
    }
    $t = new DateTime($utc, new DateTimeZone('UTC'));
    return $t->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi tidak valid. Silakan muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    if (!is_dir(dirname(DB_FILE))) {
        mkdir(dirname(DB_FILE), 0775, true);
    }
    $fresh = !file_exists(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($fresh) {
        try {
            require_once __DIR__ . '/seed.php';
            seed_database($pdo);
        } catch (Throwable $ex) {
            $pdo = null;
            @unlink(DB_FILE);
            throw $ex;
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/* ---------- Autentikasi ---------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = q('SELECT id, name, email, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Silakan masuk terlebih dahulu.', 'err');
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Halaman ini khusus admin.');
    }
    return $user;
}

/* ---------- Keranjang (session: [id_produk => jumlah]) ---------- */

function cart_count(): int
{
    return (int) array_sum($_SESSION['cart'] ?? []);
}

function cart_summary(): array
{
    $lines = [];
    foreach ($_SESSION['cart'] ?? [] as $pid => $qty) {
        $p = q('SELECT * FROM products WHERE id = ? AND is_active = 1', [(int) $pid])->fetch();
        if (!$p || $p['stock'] < 1) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $qty = min((int) $qty, (int) $p['stock']);     // jangan melebihi stok
        $_SESSION['cart'][$pid] = $qty;
        $p['qty'] = $qty;
        $p['line_total'] = $qty * (int) $p['price'];
        $lines[] = $p;
    }
    return ['lines' => $lines, 'subtotal' => array_sum(array_column($lines, 'line_total'))];
}

function shipping_cost(int $subtotal, string $city): ?int
{
    $rate = q('SELECT cost FROM shipping_rates WHERE city = ?', [$city])->fetchColumn();
    if ($rate === false) {
        return null;
    }
    return $subtotal >= FREE_SHIPPING_MIN ? 0 : (int) $rate;
}

/** Batalkan pesanan dan kembalikan stok (hanya bila belum dikirim). */
function cancel_order(int $orderId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = q('SELECT status FROM orders WHERE id = ?', [$orderId])->fetch();
        if ($o && in_array($o['status'], ['pending', 'paid', 'packed'], true)) {
            foreach (q('SELECT product_id, qty FROM order_items WHERE order_id = ?', [$orderId])->fetchAll() as $it) {
                q('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['qty'], $it['product_id']]);
            }
            q("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/* ---------- Tampilan ---------- */

function stars(float $avg): string
{
    $full = (int) round($avg);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

/**
 * Gambar produk. Urutan pencarian di public/assets/products/:
 * foto milik sendiri (ID.webp/jpg/jpeg/png), lalu ilustrasi (ID.svg), lalu emoji.
 */
function product_image(array $p): string
{
    foreach (['webp', 'jpg', 'jpeg', 'png', 'svg'] as $ext) {
        $file = 'assets/products/' . (int) $p['id'] . '.' . $ext;
        if (is_file(BASE_DIR . '/public/' . $file)) {
            $src = url($file) . '?v=' . filemtime(BASE_DIR . '/public/' . $file);
            return '<img src="' . e($src) . '" alt="' . e($p['name']) . '" loading="lazy">';
        }
    }
    return '<span style="background:' . e($p['color']) . '22">' . e($p['icon']) . '</span>';
}

function category_name(int $id): string
{
    static $names = null;
    if ($names === null) {
        $names = q('SELECT id, name FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $names[$id] ?? '';
}

function product_card(array $p): string
{
    $stock = (int) $p['stock'];
    $label = $stock < 1
        ? '<em class="stock-label sold">Stok habis</em>'
        : ($stock <= LOW_STOCK ? '<em class="stock-label">Sisa ' . $stock . '</em>' : '');
    $for = $p['species'] === 'semua' ? 'Semua hewan' : (SPECIES[$p['species']] ?? $p['species']);
    return '<a class="card product' . ($stock < 1 ? ' is-sold' : '') . '" href="' . e(url('product.php?id=' . $p['id'])) . '">'
        . '<div class="thumb">' . product_image($p) . $label . '</div>'
        . '<div class="card-body"><small class="card-category">' . e(category_name((int) $p['category_id'])) . '</small>'
        . '<h3>' . e($p['name']) . '</h3>'
        . '<p class="card-desc">' . e($p['description']) . '</p>'
        . '<div class="card-foot"><span class="price">' . e(rupiah($p['price'])) . '</span><small class="muted">' . e($for) . '</small></div>'
        . '</div></a>';
}

/** Menu tab di halaman admin. $current: 'index', 'products', atau 'orders'. */
function admin_nav(string $current): string
{
    $html = '<nav class="admin-nav" aria-label="Menu admin">';
    foreach (['index' => '📊 Ringkasan', 'products' => '📦 Produk', 'orders' => '🧾 Pesanan'] as $page => $label) {
        $active = $page === $current ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="' . e(url('admin/' . $page . '.php')) . '"' . $active . '>' . $label . '</a>';
    }
    return $html . '</nav>';
}

/** Penunjuk tahap belanja: 1 = keranjang, 2 = checkout, 3 = bayar. */
function checkout_steps(int $current): string
{
    $html = '<ol class="progress-steps">';
    foreach (['Keranjang', 'Checkout', 'Bayar'] as $i => $label) {
        $class = $i + 1 < $current ? 'done' : ($i + 1 === $current ? 'current' : '');
        $html .= '<li class="' . $class . '"><span>' . ($i + 1) . '</span>' . $label . '</li>';
    }
    return $html . '</ol>';
}

/** Produk yang cocok untuk satu hewan (jenis sama atau "semua", tahap usia sama atau "semua"). */
function recommend_for_pet(array $pet, int $limit = 4): array
{
    return q("SELECT * FROM products
              WHERE is_active = 1 AND stock > 0
                AND species IN (?, 'semua') AND life_stage IN (?, 'semua')
              ORDER BY (species = ?) DESC, (life_stage = ?) DESC, consume_days IS NOT NULL DESC, id
              LIMIT $limit",
        [$pet['species'], $pet['life_stage'], $pet['species'], $pet['life_stage']])->fetchAll();
}

/** Produk habis-pakai yang kemungkinan segera habis, berdasarkan pesanan terakhir pengguna. */
function reorder_reminders(int $userId): array
{
    $rows = q("SELECT p.*, oi.qty, o.paid_at
               FROM order_items oi
               JOIN orders o ON o.id = oi.order_id
               JOIN products p ON p.id = oi.product_id
               WHERE o.user_id = ? AND o.status IN ('paid','packed','shipped','done')
                 AND p.consume_days IS NOT NULL AND p.is_active = 1
               ORDER BY o.paid_at DESC", [$userId])->fetchAll();
    $seen = [];
    $out = [];
    foreach ($rows as $r) {
        if (isset($seen[$r['id']])) {
            continue;                                   // hanya pesanan terbaru per produk
        }
        $seen[$r['id']] = true;
        $daysUsed = (int) floor((time() - strtotime($r['paid_at'] . ' UTC')) / 86400);
        $left = (int) $r['consume_days'] * (int) $r['qty'] - $daysUsed;
        if ($left <= REMINDER_DAYS) {
            $r['days_left'] = $left;
            $out[] = $r;
        }
    }
    return $out;
}

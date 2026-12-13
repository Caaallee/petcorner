<?php
declare(strict_types=1);

// Ubah menjadi true HANYA saat mencari kesalahan di komputer sendiri.
define('SHOW_ERRORS', false);
ini_set('display_errors', SHOW_ERRORS ? '1' : '0');
ini_set('log_errors', '1');
ob_start(); // halaman ditahan dulu, agar bisa diganti bila terjadi gangguan

// Error yang tidak tertangani: detailnya masuk log server, pengunjung hanya melihat pesan sopan.
set_exception_handler(function (Throwable $e): void {
    error_log('PetCorner: ' . $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Terjadi gangguan</title></head>'
        . '<body style="font-family:system-ui,sans-serif;background:#faf6ee;color:#2f3b33;text-align:center;padding:60px 20px">'
        . '<h1>Terjadi gangguan</h1><p>Maaf, halaman ini belum bisa ditampilkan. Silakan coba lagi beberapa saat.</p>';
    if (SHOW_ERRORS) {
        echo '<pre style="text-align:left;white-space:pre-wrap">' . htmlspecialchars((string) $e) . '</pre>';
    }
    echo '</body></html>';
});

// Semua isian formulir dan alamat harus berupa teks. Isian berbentuk daftar (mis. q[]=1) diabaikan.
$_GET = array_filter($_GET, 'is_string');
$_POST = array_filter($_POST, 'is_string');

// Cookie login tidak bisa dibaca JavaScript dan tidak ikut terkirim dari situs lain.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'PetCorner');
define('APP_SLOGAN', 'Teman Setia Anabulmu');
define('BASE_DIR', dirname(__DIR__));
define('DB_FILE', BASE_DIR . '/storage/app.sqlite');
define('FREE_SHIPPING_MIN', 250000);   // gratis ongkir untuk belanja >= nilai ini
define('LOW_STOCK', 5);                // batas stok menipis (admin)
define('LOGIN_MAX_ATTEMPTS', 5);      // batas percobaan login
define('LOGIN_LOCK_MINUTES', 15);     // lama menunggu setelah batas tercapai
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

require __DIR__ . '/icons.php';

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

/** Halaman setelah masuk: kembali ke checkout bila tadi diminta login dari sana. */
function after_login_page(): string
{
    $back = ($_SESSION['after_login'] ?? '') === 'checkout.php' && !empty($_SESSION['cart']);
    unset($_SESSION['after_login']);
    return $back ? 'checkout.php' : '';
}

/* ---------- Pembatas percobaan login ---------- */

/**
 * Catatan percobaan disimpan di storage/login_attempts.json, per gabungan email dan alamat IP.
 * $reset = true dipakai setelah login berhasil.
 * Mengembalikan 0 bila boleh mencoba, atau sisa menit yang harus ditunggu.
 */
function login_throttle(string $email, bool $reset = false): int
{
    $file = fopen(BASE_DIR . '/storage/login_attempts.json', 'c+');
    if (!$file) {
        error_log('PetCorner: storage/login_attempts.json tidak bisa ditulis.');
        return 0;
    }
    flock($file, LOCK_EX); // cegah dua permintaan menulis bersamaan

    $lock = LOGIN_LOCK_MINUTES * 60;
    $data = json_decode((string) stream_get_contents($file), true) ?: [];
    $data = array_filter($data, fn(array $d): bool => $d['last'] > time() - $lock); // buang yang kedaluwarsa
    $key = hash('sha256', $email . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $wait = 0;

    if ($reset) {
        unset($data[$key]);
    } elseif (($data[$key]['count'] ?? 0) >= LOGIN_MAX_ATTEMPTS) {
        $wait = (int) ceil(($data[$key]['last'] + $lock - time()) / 60);
    } else {
        $data[$key] = ['count' => ($data[$key]['count'] ?? 0) + 1, 'last' => time()];
    }

    ftruncate($file, 0);
    rewind($file);
    fwrite($file, json_encode($data));
    fclose($file);
    return $wait;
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
    $for = $p['species'] === 'semua' ? 'Semua hewan' : species_name($p['species']);
    $link = e(url('product.php?id=' . $p['id']));
    $button = $stock < 1
        ? '<button class="btn-cart" type="button" disabled>Stok habis</button>'
        : '<form method="post" action="' . e(url('cart.php')) . '" class="card-cart">' . csrf_field()
            . '<input type="hidden" name="action" value="add">'
            . '<input type="hidden" name="product_id" value="' . (int) $p['id'] . '">'
            . '<input type="hidden" name="back" value="' . e(current_page()) . '">'
            . '<button class="btn-cart" type="submit" aria-label="' . e('Tambah ' . $p['name'] . ' ke keranjang') . '">' . icon('cart') . ' Keranjang</button></form>';
    return '<article class="card product' . ($stock < 1 ? ' is-sold' : '') . '">'
        . '<a class="card-link" href="' . $link . '">'
        . '<div class="thumb">' . product_image($p) . $label . '</div>'
        . '<div class="card-body"><small class="card-category">' . e(category_name((int) $p['category_id'])) . '</small>'
        . '<h3>' . e($p['name']) . '</h3>'
        . '<p class="card-desc">' . e($p['description']) . '</p>'
        . '<div class="card-foot"><span class="price">' . e(rupiah($p['price'])) . '</span><small class="muted">' . e($for) . '</small></div>'
        . '</div></a>' . $button . '</article>';
}

/** Halaman yang sedang dibuka (beserta filternya), agar bisa kembali setelah menambah ke keranjang. */
function current_page(): string
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return basename($_SERVER['SCRIPT_NAME']) . ($query !== '' ? '?' . $query : '');
}

/** Menu tab di halaman akun pembeli. $current: 'profile', 'account', atau 'orders'. */
function account_nav(string $current): string
{
    $html = '<nav class="admin-nav account-nav" aria-label="Menu akun">';
    foreach (['profile' => 'Profil', 'account' => 'Hewanku', 'orders' => 'Pesanan'] as $page => $label) {
        $active = $page === $current ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="' . e(url($page . '.php')) . '"' . $active . '>' . $label . '</a>';
    }
    return $html . '</nav>';
}

/** Huruf pertama nama, untuk lingkaran avatar. */
function initial(string $name): string
{
    return mb_strtoupper(mb_substr(trim($name), 0, 1));
}

/** Pembuka halaman admin: menu samping + area isi. Tutup dengan admin_close(). */
function admin_open(string $current): string
{
    $waiting = (int) q("SELECT COUNT(*) FROM orders WHERE status = 'paid'")->fetchColumn();
    $menu = ['index' => ['grid', 'Ringkasan'], 'products' => ['box', 'Produk'],
             'orders' => ['list', 'Pesanan'], 'customers' => ['users', 'Pelanggan']];
    $html = '<div class="admin-layout"><aside class="admin-side"><p class="admin-title">Panel admin</p>'
        . '<nav class="admin-nav" aria-label="Menu admin">';
    foreach ($menu as $page => [$iconName, $label]) {
        $active = $page === $current ? ' class="active" aria-current="page"' : '';
        $badge = $page === 'orders' && $waiting ? ' <span class="badge" title="Perlu dikemas">' . $waiting . '</span>' : '';
        $html .= '<a href="' . e(url('admin/' . $page . '.php')) . '"' . $active . '>' . icon($iconName) . ' ' . $label . $badge . '</a>';
    }
    return $html . '<a href="' . e(url()) . '">' . icon('home') . ' Lihat toko</a></nav></aside><div class="admin-content">';
}

function admin_close(): string
{
    return '</div></div>';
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

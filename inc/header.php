<?php
/** @var string $title */
$user = current_user();
$title = $title ?? APP_NAME;
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

// Halaman yang sedang dibuka, untuk menandai menu aktif.
$isAdminPage = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), '/admin/');
$page = $isAdminPage ? 'admin' : basename($_SERVER['SCRIPT_NAME'], '.php');
$active = fn(string ...$names): string => in_array($page, $names, true) ? ' class="active" aria-current="page"' : '';
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="PetCorner: makanan, perawatan, mainan, dan aksesori untuk hewan peliharaanmu.">
    <meta name="theme-color" content="#5f7a61">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/logo.svg')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>?v=3">
    <script>document.documentElement.className = 'js';</script>
    <script src="<?= e(url('assets/app.js')) ?>" defer></script>
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e(url()) ?>">
            <img src="<?= e(url('assets/logo.svg')) ?>" alt="" width="38" height="38">
            <span><?= e(APP_NAME) ?><small>Teman belanja hewan kesayangan</small></span>
        </a>
        <button type="button" class="menu-toggle" aria-controls="site-nav" aria-expanded="false">
            ☰ Menu<?php if (cart_count()): ?> <span class="badge"><?= cart_count() ?></span><?php endif; ?>
        </button>
        <nav class="site-nav" id="site-nav">
            <a href="<?= e(url()) ?>"<?= $active('index') ?>>Beranda</a>
            <a href="<?= e(url('products.php')) ?>"<?= $active('products', 'product') ?>>Produk</a>
            <a href="<?= e(url('cart.php')) ?>"<?= $active('cart', 'checkout', 'pay') ?>>Keranjang<?php if (cart_count()): ?> <span class="badge"><?= cart_count() ?></span><?php endif; ?></a>
            <?php if ($user): ?>
                <a href="<?= e(url('account.php')) ?>"<?= $active('account') ?>>Hewanku</a>
                <a href="<?= e(url('orders.php')) ?>"<?= $active('orders') ?>>Pesanan</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>"<?= $active('admin') ?>>Admin</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="linkbtn" type="submit">Keluar (<?= e(explode(' ', $user['name'])[0]) ?>)</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>"<?= $active('login') ?>>Masuk</a>
                <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php foreach ($flashes as [$type, $msg]): ?>
    <div class="alert <?= $type === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($msg) ?></div>
<?php endforeach; ?>

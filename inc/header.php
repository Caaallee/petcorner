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
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>?v=13">
    <script>document.documentElement.className = 'js';</script>
    <script src="<?= e(url('assets/app.js')) ?>" defer></script>
</head>
<body<?= $isAdminPage ? ' class="is-admin"' : '' ?>>
<header class="topbar">
    <div class="container topbar-main">
        <a class="brand" href="<?= e(url()) ?>">
            <img src="<?= e(url('assets/logo.svg')) ?>" alt="" width="42" height="42">
            <span><span class="wordmark">Pet<b>Corner</b></span><small><?= e(APP_SLOGAN) ?></small></span>
        </a>
        <form class="header-search" action="<?= e(url('products.php')) ?>" method="get" role="search">
            <input type="search" name="q" value="<?= e($page === 'products' ? ($_GET['q'] ?? '') : '') ?>" placeholder="Cari makanan, mainan, aksesori…" aria-label="Cari di toko">
            <button type="submit" aria-label="Cari"><?= icon('search') ?></button>
        </form>
        <div class="header-actions">
            <a class="cart-link<?= in_array($page, ['cart', 'checkout', 'pay'], true) ? ' active' : '' ?>" href="<?= e(url('cart.php')) ?>">
                <?= icon('cart') ?><span class="label">Keranjang</span><?php if (cart_count()): ?> <span class="badge"><?= cart_count() ?></span><?php endif; ?>
            </a>
            <button type="button" class="menu-toggle" aria-controls="site-nav" aria-expanded="false" aria-label="Menu"><?= icon('menu') ?></button>
        </div>
    </div>
    <div class="nav-row">
        <?php $sp = $page === 'products' ? ($_GET['species'] ?? '') : ''; ?>
        <nav class="container site-nav" id="site-nav">
            <a href="<?= e(url()) ?>"<?= $active('index') ?>>Beranda</a>
            <a href="<?= e(url('products.php')) ?>"<?= $sp === '' ? $active('products', 'product') : '' ?>>Semua Produk</a>
            <a href="<?= e(url('products.php?species=kucing')) ?>"<?= $sp === 'kucing' ? ' class="active"' : '' ?>>Kucing</a>
            <a href="<?= e(url('products.php?species=anjing')) ?>"<?= $sp === 'anjing' ? ' class="active"' : '' ?>>Anjing</a>
            <?php if ($user): ?>
                <a href="<?= e(url('account.php')) ?>"<?= $active('account') ?>>Hewanku</a>
                <a href="<?= e(url('orders.php')) ?>"<?= $active('orders') ?>>Pesanan</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>"<?= $active('admin') ?>>Admin</a>
                <?php endif; ?>
                <a class="nav-end<?= $page === 'profile' ? ' active' : '' ?>" href="<?= e(url('profile.php')) ?>">Halo, <?= e(explode(' ', $user['name'])[0]) ?></a>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="linkbtn" type="submit">Keluar</button>
                </form>
            <?php else: ?>
                <a class="nav-end<?= $page === 'login' ? ' active' : '' ?>" href="<?= e(url('login.php')) ?>">Masuk</a>
                <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php foreach ($flashes as [$type, $msg]): ?>
    <div class="alert <?= $type === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($msg) ?></div>
<?php endforeach; ?>

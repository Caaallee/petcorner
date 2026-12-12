<?php
/** @var string $title */
$user = current_user();
$title = $title ?? APP_NAME;
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e(url()) ?>">🐾 <?= e(APP_NAME) ?></a>
        <nav>
            <a href="<?= e(url('products.php')) ?>">Produk</a>
            <a href="<?= e(url('cart.php')) ?>">Keranjang<?php if (cart_count()): ?> <span class="badge"><?= cart_count() ?></span><?php endif; ?></a>
            <?php if ($user): ?>
                <a href="<?= e(url('account.php')) ?>">Hewanku</a>
                <a href="<?= e(url('orders.php')) ?>">Pesanan</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>">Admin</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="linkbtn" type="submit">Keluar (<?= e(explode(' ', $user['name'])[0]) ?>)</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Masuk</a>
                <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php foreach ($flashes as [$type, $msg]): ?>
    <div class="alert <?= $type === 'err' ? 'alert-err' : 'alert-ok' ?>"><?= e($msg) ?></div>
<?php endforeach; ?>

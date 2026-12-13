<?php
require __DIR__ . '/../inc/bootstrap.php';
if (current_user()) {
    redirect('');
}

$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $wait = login_throttle($email); // setiap percobaan dihitung sebelum kata sandi diperiksa
    $user = $wait ? false : q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password'])) {
        login_throttle($email, true);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        flash('Selamat datang, ' . $user['name'] . '!');
        $next = after_login_page();
        redirect($user['role'] === 'admin' ? 'admin/index.php' : $next);
    }
    flash($wait ? "Terlalu banyak percobaan. Coba lagi dalam $wait menit." : 'Email atau kata sandi salah.', 'err');
}

$title = 'Masuk';
require __DIR__ . '/../inc/header.php';
?>
<div class="auth">
    <div class="auth-side">
        <img src="<?= e(url('assets/hero.svg')) ?>" alt="" width="520" height="420">
        <h2>Senang bertemu lagi!</h2>
        <ul class="auth-points">
            <li><?= icon('box') ?> Pantau status pesananmu</li>
            <li><?= icon('bell') ?> Lihat pengingat beli ulang</li>
            <li><?= icon('heart') ?> Rekomendasi sesuai hewanmu</li>
        </ul>
    </div>
    <form method="post" class="panel form">
        <img class="auth-logo" src="<?= e(url('assets/logo.svg')) ?>" alt="" width="48" height="48">
        <h1>Masuk</h1>
        <p class="muted">Selamat datang kembali.</p>
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" autocomplete="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Kata sandi <input type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn block" type="submit">Masuk</button>
        <p class="hint">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a></p>
        <?php if (SHOW_DEMO_ACCOUNTS): ?>
        <p class="hint">Akun demo: <code>user@petcorner.test</code> / <code>user123</code><br>
        Admin: <code>admin@petcorner.test</code> / <code>admin123</code></p>
        <?php endif; ?>
    </form>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

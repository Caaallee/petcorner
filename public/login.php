<?php
require __DIR__ . '/../inc/bootstrap.php';
if (current_user()) {
    redirect('');
}

$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $user = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        flash('Selamat datang, ' . $user['name'] . '!');
        redirect($user['role'] === 'admin' ? 'admin/index.php' : '');
    }
    flash('Email atau kata sandi salah.', 'err');
}

$title = 'Masuk';
require __DIR__ . '/../inc/header.php';
?>
<div class="auth">
    <h1>Masuk</h1>
    <form method="post" class="panel form">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Kata sandi <input type="password" name="password" required></label>
        <button class="btn block" type="submit">Masuk</button>
        <p class="hint">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a></p>
        <?php if (SHOW_DEMO_ACCOUNTS): ?>
        <p class="hint">Akun demo: <code>user@petcorner.test</code> / <code>user123</code><br>
        Admin: <code>admin@petcorner.test</code> / <code>admin123</code></p>
        <?php endif; ?>
    </form>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

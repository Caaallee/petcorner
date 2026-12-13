<?php
require __DIR__ . '/../inc/bootstrap.php';
if (current_user()) {
    redirect('');
}

$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass = (string) ($_POST['password'] ?? '');

    $error = null;
    if ($name === '' || mb_strlen($name) > 80) {
        $error = 'Nama wajib diisi (maksimal 80 karakter).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $error = 'Email sudah terdaftar.';
    }

    if ($error) {
        flash($error, 'err');
    } else {
        q('INSERT INTO users (name, email, password) VALUES (?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('Akun berhasil dibuat. Yuk tambahkan hewan peliharaanmu di menu Hewanku.');
        redirect(after_login_page());
    }
}

$title = 'Daftar';
require __DIR__ . '/../inc/header.php';
?>
<div class="auth">
    <div class="auth-side">
        <img src="<?= e(url('assets/hero.svg')) ?>" alt="" width="520" height="420">
        <h2>Gabung dengan PetCorner</h2>
        <ul class="auth-points">
            <li><?= icon('heart') ?> Simpan data hewan peliharaan</li>
            <li><?= icon('box') ?> Belanja dan lacak pesanan</li>
            <li><?= icon('bell') ?> Dapat pengingat beli ulang</li>
        </ul>
    </div>
    <form method="post" class="panel form">
        <img class="auth-logo" src="<?= e(url('assets/logo.svg')) ?>" alt="" width="48" height="48">
        <h1>Buat akun</h1>
        <p class="muted">Gratis, cukup nama, email, dan kata sandi.</p>
        <?= csrf_field() ?>
        <label>Nama <input type="text" name="name" autocomplete="name" value="<?= e($name) ?>" required></label>
        <label>Email <input type="email" name="email" autocomplete="email" value="<?= e($email) ?>" required></label>
        <label>Kata sandi <input type="password" name="password" autocomplete="new-password" minlength="6" required></label>
        <p class="hint">Minimal 6 karakter.</p>
        <button class="btn block" type="submit">Daftar</button>
        <p class="hint">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
    </form>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

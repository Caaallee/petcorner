<?php
require __DIR__ . '/../inc/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    // Semua perubahan hanya berlaku untuk akun yang sedang login (ID diambil dari session, bukan dari formulir)
    if ($action === 'name') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) {
            flash('Nama wajib diisi (maksimal 80 karakter).', 'err');
        } else {
            q('UPDATE users SET name = ? WHERE id = ?', [$name, $user['id']]);
            flash('Nama berhasil diubah.');
        }
    } elseif ($action === 'password') {
        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $repeat = (string) ($_POST['repeat_password'] ?? '');
        $key = 'ubah-sandi|' . $user['email'];
        $wait = login_throttle($key); // batasi tebakan kata sandi lama
        $hash = (string) q('SELECT password FROM users WHERE id = ?', [$user['id']])->fetchColumn();

        if ($wait) {
            flash("Terlalu banyak percobaan. Coba lagi dalam $wait menit.", 'err');
        } elseif (!password_verify($old, $hash)) {
            flash('Kata sandi lama salah.', 'err');
        } elseif (strlen($new) < 6) {
            flash('Kata sandi baru minimal 6 karakter.', 'err');
        } elseif ($new !== $repeat) {
            flash('Ulangan kata sandi baru tidak sama.', 'err');
        } else {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            login_throttle($key, true);
            session_regenerate_id(true);
            flash('Kata sandi berhasil diganti.');
        }
    }
    redirect('profile.php');
}

$title = 'Profil';
$joined = (string) q('SELECT created_at FROM users WHERE id = ?', [$user['id']])->fetchColumn();
$count = fn(string $table): int => (int) q("SELECT COUNT(*) FROM $table WHERE user_id = ?", [$user['id']])->fetchColumn();
require __DIR__ . '/../inc/header.php';
?>
<?= account_nav('profile') ?>
<div class="profile-head">
    <span class="avatar big" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
    <div>
        <h1><?= e($user['name']) ?></h1>
        <p class="muted"><?= e($user['email']) ?> · bergabung <?= e(waktu($joined, 'd-m-Y')) ?></p>
    </div>
</div>

<div class="summary-cards">
    <a href="<?= e(url('orders.php')) ?>"><strong><?= $count('orders') ?></strong><span>Pesanan</span></a>
    <a href="<?= e(url('account.php')) ?>"><strong><?= $count('pets') ?></strong><span>Hewan peliharaan</span></a>
    <div><strong><?= $count('reviews') ?></strong><span>Ulasan ditulis</span></div>
</div>

<div class="profile-forms">
    <form method="post" class="panel form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="name">
        <h2>Data diri</h2>
        <label>Nama <input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="80" autocomplete="name" required></label>
        <label>Email <input type="email" value="<?= e($user['email']) ?>" disabled></label>
        <p class="hint">Email dipakai untuk masuk dan tidak bisa diubah.</p>
        <button class="btn" type="submit">Simpan perubahan</button>
    </form>

    <form method="post" class="panel form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2>Ganti kata sandi</h2>
        <label>Kata sandi lama <input type="password" name="old_password" autocomplete="current-password" required></label>
        <label>Kata sandi baru <input type="password" name="new_password" autocomplete="new-password" minlength="6" required></label>
        <label>Ulangi kata sandi baru <input type="password" name="repeat_password" autocomplete="new-password" minlength="6" required></label>
        <button class="btn" type="submit">Ganti kata sandi</button>
    </form>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

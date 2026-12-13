<?php
require __DIR__ . '/../inc/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_pet') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $species = (string) ($_POST['species'] ?? '');
        $stage = (string) ($_POST['life_stage'] ?? '');
        if ($name === '' || mb_strlen($name) > 40 || !isset(SPECIES[$species]) || !isset(STAGES[$stage])) {
            flash('Isi nama (maksimal 40 karakter), jenis, dan usia hewan dengan benar.', 'err');
        } elseif ((int) q('SELECT COUNT(*) FROM pets WHERE user_id = ?', [$user['id']])->fetchColumn() >= 10) {
            flash('Maksimal 10 hewan peliharaan.', 'err');
        } else {
            q('INSERT INTO pets (user_id, name, species, life_stage) VALUES (?,?,?,?)', [$user['id'], $name, $species, $stage]);
            flash("$name berhasil ditambahkan.");
        }
    } elseif ($action === 'delete_pet') {
        q('DELETE FROM pets WHERE id = ? AND user_id = ?', [(int) ($_POST['id'] ?? 0), $user['id']]);
        flash('Hewan dihapus.');
    }
    redirect('account.php');
}

$title = 'Hewanku';
$pets = q('SELECT * FROM pets WHERE user_id = ? ORDER BY id', [$user['id']])->fetchAll();
$reminders = reorder_reminders((int) $user['id']);
require __DIR__ . '/../inc/header.php';
?>
<div class="page-head">
    <h1>Hewanku</h1>
    <p class="muted">Simpan data hewan peliharaanmu untuk mendapat rekomendasi produk yang cocok.</p>
</div>

<?php if ($reminders): ?>
    <section>
        <h2 id="pengingat">⏰ Pengingat beli ulang</h2>
        <?php foreach ($reminders as $r): ?>
            <div class="row-card">
                <div class="mini"><?= product_image($r) ?></div>
                <div class="grow">
                    <strong><?= e($r['name']) ?></strong><br>
                    <small class="muted"><?= $r['days_left'] > 0 ? 'Perkiraan habis dalam ' . (int) $r['days_left'] . ' hari' : 'Perkiraan sudah habis' ?></small>
                </div>
                <a class="btn btn-small" href="<?= e(url('product.php?id=' . $r['id'])) ?>">Beli lagi</a>
            </div>
        <?php endforeach; ?>
        <p class="hint">Perkiraan dihitung dari tanggal pembayaran, jumlah yang dibeli, dan lama pemakaian produk.</p>
    </section>
<?php endif; ?>

<div class="two-col pet-layout<?= $pets ? '' : ' no-pets' ?>">
    <section>
        <?php if (!$pets): ?>
            <p class="empty">Belum ada hewan peliharaan. Isi formulir <strong>Tambah hewan</strong> untuk mendapat rekomendasi produk.</p>
        <?php endif; ?>
        <?php foreach ($pets as $pet): $recs = recommend_for_pet($pet); ?>
            <div class="panel">
                <div class="order-head">
                    <div class="pet-head">
                        <?php [$emoji, $jenis] = explode(' ', SPECIES[$pet['species']], 2); ?>
                        <span class="pet-avatar" aria-hidden="true"><?= e($emoji) ?></span>
                        <div>
                            <h3><?= e($pet['name']) ?></h3>
                            <span class="tag"><?= e($jenis) ?></span><span class="tag"><?= e(STAGES[$pet['life_stage']]) ?></span>
                        </div>
                    </div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $pet['id'] ?>">
                        <button class="linkbtn danger" name="action" value="delete_pet" onclick="return confirm('Hapus hewan ini?')">Hapus</button>
                    </form>
                </div>
                <strong>Rekomendasi untuk <?= e($pet['name']) ?></strong>
                <div class="grid small">
                    <?php foreach ($recs as $p) echo product_card($p); ?>
                </div>
                <p><a href="<?= e(url('products.php?pet=' . $pet['id'])) ?>">Lihat semua produk untuk <?= e($pet['name']) ?> →</a></p>
            </div>
        <?php endforeach; ?>
    </section>

    <aside>
        <form method="post" class="panel form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_pet">
            <h3>Tambah hewan</h3>
            <label>Nama <input type="text" name="name" maxlength="40" required></label>
            <label>Jenis
                <select name="species"><?php foreach (SPECIES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
            </label>
            <label>Usia
                <select name="life_stage"><?php foreach (STAGES as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === 'dewasa' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            </label>
            <button class="btn block" type="submit">Simpan</button>
        </form>
    </aside>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>

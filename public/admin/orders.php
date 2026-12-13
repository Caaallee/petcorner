<?php
require __DIR__ . '/../../inc/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $o = q('SELECT * FROM orders WHERE id = ?', [(int) ($_POST['id'] ?? 0)])->fetch();
    $action = (string) ($_POST['action'] ?? '');

    if (!$o) {
        flash('Pesanan tidak ditemukan.', 'err');
    } elseif ($action === 'cancel') {
        if (in_array($o['status'], ['pending', 'paid', 'packed'], true)) {
            cancel_order((int) $o['id']);
            flash('Pesanan dibatalkan dan stok dikembalikan.');
        } else {
            flash('Pesanan ini sudah tidak bisa dibatalkan.', 'err');
        }
    } elseif ($action === 'advance') {
        // Alur satu arah: paid -> packed -> shipped -> done
        $next = ['paid' => 'packed', 'packed' => 'shipped', 'shipped' => 'done'][$o['status']] ?? null;
        $tracking = trim((string) ($_POST['tracking_no'] ?? ''));
        if (!$next) {
            flash('Status pesanan ini tidak bisa dimajukan.', 'err');
        } elseif ($next === 'shipped' && $tracking === '') {
            flash('Isi nomor resi sebelum menandai pesanan dikirim.', 'err');
        } else {
            q('UPDATE orders SET status = ?, tracking_no = COALESCE(NULLIF(?, \'\'), tracking_no) WHERE id = ?', [$next, $tracking, $o['id']]);
            flash('Status diperbarui menjadi: ' . ORDER_FLOW[$next] . '.');
        }
    }
    redirect('admin/orders.php' . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
}

$title = 'Kelola Pesanan';
$status = (string) ($_GET['status'] ?? '');
$allowed = [...array_keys(ORDER_FLOW), 'cancelled'];
$where = in_array($status, $allowed, true) ? 'WHERE o.status = ?' : '';
$orders = q("SELECT o.*, u.name AS buyer,
                    (SELECT GROUP_CONCAT(name || ' ×' || qty, ', ') FROM order_items WHERE order_id = o.id) AS items
             FROM orders o JOIN users u ON u.id = o.user_id $where ORDER BY o.id DESC",
            $where ? [$status] : [])->fetchAll();
$nextLabel = ['paid' => 'Tandai dikemas', 'packed' => 'Tandai dikirim', 'shipped' => 'Tandai selesai'];

// Jumlah pesanan per status, untuk ditampilkan di tab filter
$counts = q('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$tabs = ['' => 'Semua'] + ORDER_FLOW + ['cancelled' => 'Dibatalkan'];

require __DIR__ . '/../../inc/header.php';
?>
<?= admin_open('orders') ?>
<div class="page-head"><h1>Kelola pesanan</h1><p class="muted">Proses pesanan sesuai urutan: dibayar, dikemas, dikirim, selesai.</p></div>
<div class="chips status-tabs">
    <?php foreach ($tabs as $k => $l): ?>
        <a class="chip<?= $status === $k ? ' active' : '' ?>" href="<?= e(url('admin/orders.php' . ($k !== '' ? '?status=' . $k : ''))) ?>">
            <?= e($l) ?> <span class="count"><?= (int) ($k === '' ? array_sum($counts) : ($counts[$k] ?? 0)) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
<table class="table-cards">
    <thead><tr><th>Kode</th><th>Pembeli &amp; tujuan</th><th>Item</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td data-label="Kode"><?= e($o['code']) ?><br><small class="muted"><?= e(waktu($o['created_at'])) ?> WIB</small></td>
            <td data-label="Pembeli"><?= e($o['buyer']) ?><br><small class="muted"><?= e($o['recipient']) ?>, <?= e($o['city']) ?> · <?= e($o['courier']) ?></small></td>
            <td data-label="Item"><?= e($o['items']) ?></td>
            <td data-label="Total"><?= e(rupiah($o['total'])) ?></td>
            <td data-label="Status">
                <span class="status status-<?= e($o['status']) ?>"><?= e(ORDER_FLOW[$o['status']] ?? 'Dibatalkan') ?></span>
                <?php if ($o['tracking_no']): ?><br><small>Resi: <?= e($o['tracking_no']) ?></small><?php endif; ?>
            </td>
            <td class="cell-actions">
                <?php if (isset($nextLabel[$o['status']])): ?>
                    <form method="post" class="ship-form">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                        <?php if ($o['status'] === 'packed'): ?>
                            <input type="text" name="tracking_no" placeholder="No. resi" required>
                        <?php endif; ?>
                        <button class="btn btn-small" name="action" value="advance"><?= e($nextLabel[$o['status']]) ?></button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($o['status'], ['pending', 'paid', 'packed'], true)): ?>
                    <form method="post" class="inline">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                        <button class="linkbtn danger" name="action" value="cancel" onclick="return confirm('Batalkan pesanan ini?')">Batalkan</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="6" class="empty">Tidak ada pesanan.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?= admin_close() ?>
<?php require __DIR__ . '/../../inc/footer.php'; ?>

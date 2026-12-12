<?php
declare(strict_types=1);

/**
 * Membuat tabel dan mengisi data contoh.
 * Dipanggil otomatis oleh db() ketika file storage/app.sqlite belum ada.
 * Untuk reset data: hapus storage/app.sqlite lalu muat ulang halaman.
 */
function seed_database(PDO $pdo): void
{
    $pdo->exec(file_get_contents(BASE_DIR . '/database/schema.sql'));
    $pdo->beginTransaction();

    // Akun demo
    $u = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)');
    $u->execute(['Admin PetCorner', 'admin@petcorner.test', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $u->execute(['Sari Pecinta Hewan', 'user@petcorner.test', password_hash('user123', PASSWORD_DEFAULT), 'user']);

    // Hewan peliharaan akun demo
    $pet = $pdo->prepare('INSERT INTO pets (user_id, name, species, life_stage) VALUES (2,?,?,?)');
    $pet->execute(['Mochi', 'kucing', 'dewasa']);
    $pet->execute(['Bruno', 'anjing', 'anak']);

    // Kategori
    $c = $pdo->prepare('INSERT INTO categories (name, icon) VALUES (?,?)');
    foreach ([['Makanan', '🍖'], ['Perawatan & Kebersihan', '🧼'], ['Mainan', '🎾'], ['Aksesori & Kandang', '🏠']] as $row) {
        $c->execute($row);
    }

    // Ongkos kirim per kota
    $s = $pdo->prepare('INSERT INTO shipping_rates (city, cost) VALUES (?,?)');
    foreach ([['Jakarta', 12000], ['Bandung', 15000], ['Yogyakarta', 20000], ['Semarang', 20000],
              ['Surabaya', 22000], ['Denpasar', 30000], ['Medan', 35000], ['Makassar', 38000]] as $row) {
        $s->execute($row);
    }

    // Produk (nama merek fiktif)
    // [kategori, nama, deskripsi, harga, stok, jenis hewan, tahap usia, lama habis (hari), ikon, warna]
    $products = [
        [1, 'Meowvelous Kitten 1 kg', 'Makanan kering anak kucing dengan DHA untuk perkembangan otak dan kadar protein tinggi untuk masa pertumbuhan.', 68000, 40, 'kucing', 'anak', 25, '🐱', '#f59e0b'],
        [1, 'Meowvelous Adult Salmon 1 kg', 'Makanan kering kucing dewasa rasa salmon. Mendukung kesehatan bulu dan saluran kemih.', 72000, 35, 'kucing', 'dewasa', 25, '🐟', '#f97316'],
        [1, 'Meowvelous Senior Care 1 kg', 'Formula rendah fosfor dan mudah dicerna untuk kucing usia 7 tahun ke atas.', 79000, 20, 'kucing', 'senior', 25, '🐈', '#fb7185'],
        [1, 'Woofies Puppy Chicken 1,5 kg', 'Makanan anak anjing dengan kalsium dan DHA. Butiran kecil yang mudah dikunyah.', 95000, 30, 'anjing', 'anak', 20, '🐶', '#0ea5e9'],
        [1, 'Woofies Adult Beef 3 kg', 'Makanan anjing dewasa rasa daging sapi dengan glukosamin untuk kesehatan sendi.', 185000, 25, 'anjing', 'dewasa', 30, '🥩', '#ef4444'],
        [1, 'AquaFlake Pakan Ikan Hias 100 g', 'Pakan serpihan bernutrisi untuk ikan hias air tawar. Membantu warna sisik lebih cerah.', 22000, 60, 'ikan', 'semua', 45, '🐠', '#06b6d4'],
        [1, 'Kicau Mix Biji Burung 500 g', 'Campuran millet, canary seed, dan biji-bijian untuk burung kicau kecil.', 25000, 50, 'burung', 'semua', 14, '🐦', '#84cc16'],
        [1, 'Timothy Hay Kelinci 500 g', 'Rumput timothy kering untuk serat harian kelinci dan membantu menjaga kesehatan gigi.', 38000, 30, 'kelinci', 'semua', 14, '🌾', '#a3a380'],
        [2, 'Pasir Kucing Gumpal Lavender 5 L', 'Pasir gumpal dengan daya serap tinggi dan aroma lavender. Debu rendah.', 55000, 45, 'kucing', 'semua', 21, '🧺', '#a78bfa'],
        [2, 'Shampoo Anti Kutu Hewan 250 ml', 'Shampoo lembut untuk kucing dan anjing, membantu mengatasi kutu dan menjaga kelembapan kulit.', 48000, 28, 'semua', 'semua', null, '🧴', '#14b8a6'],
        [3, 'Bola Lonceng Kucing (3 pcs)', 'Tiga bola warna-warni berlonceng untuk melatih insting berburu kucing.', 18000, 80, 'kucing', 'semua', null, '🔔', '#f43f5e'],
        [3, 'Tulang Karet Anjing Anti Gigit', 'Mainan karet tahan gigitan untuk anjing yang sedang tumbuh gigi atau gemar mengunyah.', 35000, 4, 'anjing', 'semua', null, '🦴', '#fb923c'],
        [4, 'Tali Tuntun & Harness Anjing M', 'Set harness dan tali tuntun reflektif, ukuran M untuk anjing 8 sampai 15 kg.', 89000, 15, 'anjing', 'semua', null, '🦮', '#22c55e'],
        [4, 'Filter Akuarium Mini 5 W', 'Filter internal senyap untuk akuarium 30 sampai 60 liter.', 65000, 12, 'ikan', 'semua', null, '💧', '#3b82f6'],
        [4, 'Kandang Burung Kawat 40 cm', 'Kandang kawat anti karat dengan dua tempat bertengger dan tempat makan.', 145000, 0, 'burung', 'semua', null, '🏠', '#eab308'],
    ];
    $p = $pdo->prepare(
        'INSERT INTO products (category_id, name, description, price, stock, species, life_stage, consume_days, icon, color)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    foreach ($products as $row) {
        $p->execute($row);
    }

    // Pesanan contoh: dibayar 20 hari lalu, makanan kucing dewasa (habis ~25 hari) -> muncul pengingat beli ulang
    $paidAt = gmdate('Y-m-d H:i:s', time() - 20 * 86400);
    $pdo->prepare(
        "INSERT INTO orders (user_id, code, subtotal, shipping_cost, total, status, payment_method, recipient, phone, address, city, courier, tracking_no, created_at, paid_at)
         VALUES (2, 'PC-DEMO0001', 72000, 12000, 84000, 'done', 'QRIS', 'Sari Pecinta Hewan', '081234567890', 'Jl. Melati No. 7', 'Jakarta', 'JNE', 'JNE0001234567', ?, ?)"
    )->execute([$paidAt, $paidAt]);
    $pdo->exec("INSERT INTO order_items (order_id, product_id, name, price, qty) VALUES (1, 2, 'Meowvelous Adult Salmon 1 kg', 72000, 1)");
    $pdo->exec('UPDATE products SET stock = stock - 1 WHERE id = 2');

    $pdo->commit();
}

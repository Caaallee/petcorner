# PetCorner: Toko Perlengkapan Hewan Peliharaan

Riwayat pengembangan tampilan ada di `PERUBAHAN.md`.

Proyek starter untuk tugas kuliah: toko web fiktif yang menjual makanan, perawatan, mainan, dan aksesori hewan. Fitur pembedanya adalah **profil hewan peliharaan** dengan **rekomendasi produk** dan **pengingat beli ulang**. Dibuat dengan **PHP native + SQLite**, jadi tidak perlu install database apa pun.

> Seluruh produk, harga, dan pembayaran di proyek ini hanya simulasi.

## Cara menjalankan

Syarat: **PHP 8.1 atau lebih baru** dengan ekstensi `pdo_sqlite` (sudah aktif di sebagian besar instalasi, termasuk XAMPP terbaru).

**Opsi 1: server bawaan PHP (paling mudah)**

```bash
cd petcorner
php -S localhost:8000 -t public
```

Buka http://localhost:8000

**Opsi 2: XAMPP**

1. Salin folder `petcorner` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dari XAMPP Control Panel.
3. Buka http://localhost/petcorner/public/

Database dibuat otomatis saat pertama kali dibuka (`storage/app.sqlite`). Untuk mengulang dari awal, hapus file itu lalu muat ulang halaman.

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pembeli | user@petcorner.test | user123 |
| Admin | admin@petcorner.test | admin123 |

Akun pembeli sudah punya dua hewan (kucing Mochi dan anjing Bruno) dan satu pesanan lama, sehingga pengingat beli ulang langsung tampil di beranda.

Akun demo tidak ditampilkan di halaman login. Untuk menampilkannya saat uji di komputer sendiri, ubah `SHOW_DEMO_ACCOUNTS` menjadi `true` di `inc/bootstrap.php`.

## Identitas merek

| Unsur | Isi |
|---|---|
| Nama | PetCorner |
| Slogan | **Teman Setia Anabulmu** |
| Logo | Anabul mengintip dari sebuah sudut (*corner*), `public/assets/logo.svg` |
| Warna | Sage `#5F7A61` (identitas), sage gelap `#46604A` (tombol), putih, cream `#F6F1E7`, charcoal `#262B29`, terracotta `#B45A36` (hanya promo dan angka keranjang) |
| Huruf | Plus Jakarta Sans, disimpan di proyek (lisensi SIL OFL) |
| Ikon | Ikon garis satu gaya (`inc/icons.php`) |
| Gaya | Ramah, bersih, tidak ramai |

Gambar produk saat ini adalah **ilustrasi sementara**. Daftar foto yang perlu diganti ada di `public/assets/products/CARA-GANTI-FOTO.txt`.

## Fitur

**Pembeli**
- Katalog dengan pencarian, filter jenis hewan, kategori, dan pengurutan
- **Hewanku**: simpan data hewan (jenis dan usia), lihat rekomendasi produk per hewan
- Filter "Untuk hewanku" di halaman produk (jenis dan tahap usia yang cocok)
- **Pengingat beli ulang** untuk barang habis-pakai (makanan, pasir), dihitung dari tanggal bayar, jumlah, dan lama pemakaian
- Keranjang dengan batas sesuai stok
- Checkout dengan alamat, pilihan kota, dan kurir; ongkir per kota; **gratis ongkir** mulai Rp 250.000
- Pembayaran simulasi, lalu pelacakan status: Dibayar, Dikemas, Dikirim (dengan nomor resi), Selesai
- Ulasan dan rating (hanya untuk pembeli yang pesanannya sudah dibayar)
- **Profil**: ubah nama dan ganti kata sandi
- Tombol tambah ke keranjang langsung dari kartu produk

**Admin**
- Dashboard dengan menu samping: pendapatan, grafik penjualan 7 hari, peringatan **stok menipis**, produk terlaris
- Daftar pelanggan (hanya lihat, tanpa kata sandi) dan pencarian produk
- CRUD produk (termasuk jenis hewan, usia, lama habis, stok)
- Kelola pesanan: majukan status, wajib isi nomor resi saat dikirim, batalkan pesanan (stok dikembalikan otomatis)

## Struktur folder

```
petcorner/
├── database/schema.sql     Rancangan tabel
├── inc/                    Logika aplikasi (di luar folder publik)
│   ├── bootstrap.php       Koneksi DB, session, helper, keranjang, rekomendasi, pengingat
│   ├── seed.php            Data contoh
│   ├── icons.php           Ikon
│   └── header.php / footer.php
├── public/                 Folder yang diakses browser
│   ├── index.php, products.php, product.php
│   ├── cart.php, checkout.php, pay.php, orders.php, account.php
│   ├── login.php, register.php, logout.php, profile.php
│   ├── admin/              Halaman admin
│   └── assets/
│       ├── style.css       Seluruh tampilan (warna di bagian :root)
│       ├── app.js          Menu HP, tombol − / +, lihat kata sandi
│       ├── fonts/          Huruf Plus Jakarta Sans
│       ├── logo.svg, hero.svg
│       └── products/       Gambar produk (lihat CARA-GANTI-FOTO.txt)
└── storage/app.sqlite      Dibuat otomatis
```

## Rancangan database

| Tabel | Isi |
|---|---|
| `users` | Akun pembeli dan admin (kata sandi di-hash) |
| `pets` | Hewan milik pengguna: nama, jenis, tahap usia |
| `categories` | Kategori produk |
| `products` | Produk, stok, jenis hewan, tahap usia, `consume_days` (lama habis) |
| `shipping_rates` | Ongkos kirim per kota |
| `orders` | Pesanan: alamat, kurir, ongkir, status, nomor resi |
| `order_items` | Item per pesanan (nama dan harga disalin saat checkout) |
| `reviews` | Rating dan komentar (satu per pembeli per produk) |

Relasi utama: `users 1—N pets`, `users 1—N orders 1—N order_items N—1 products`, `products 1—N reviews`.

## Alur pesanan dan stok

```
Keranjang → Checkout (stok dikurangi, status "pending") → Bayar ("paid")
→ Admin: Dikemas ("packed") → Dikirim + resi ("shipped") → Pembeli konfirmasi ("done")
Batal (sebelum dikirim) → status "cancelled" dan stok dikembalikan
```

Pengurangan stok memakai `UPDATE ... WHERE stock >= jumlah` di dalam transaksi, sehingga dua pembeli tidak bisa mengambil stok terakhir yang sama.

## Cara kerja rekomendasi dan pengingat

- **Rekomendasi** (`recommend_for_pet()` di `inc/bootstrap.php`): produk dengan jenis hewan yang sama (atau "semua") dan tahap usia yang sama (atau "semua"), dengan prioritas pada yang paling spesifik.
- **Pengingat** (`reorder_reminders()`): sisa hari = `consume_days × jumlah dibeli − hari sejak dibayar`. Pengingat tampil bila sisa ≤ 7 hari.

## Keamanan yang sudah diterapkan

- Prepared statement (PDO) di semua query, anti SQL injection
- Output di-escape dengan `htmlspecialchars`, anti XSS
- Token CSRF di semua form POST
- Kata sandi memakai `password_hash`
- Login dibatasi 5 percobaan gagal, lalu menunggu 15 menit (per email dan alamat IP). Untuk membukanya saat uji, hapus `storage/login_attempts.json`
- Pesan error teknis tidak ditampilkan ke pengunjung. Detailnya ada di log server (XAMPP: `C:\xampp\apache\logs\error.log`). Untuk mencari kesalahan di komputer sendiri, ubah `SHOW_ERRORS` di `inc/bootstrap.php`
- Isian berbentuk daftar pada alamat atau formulir diabaikan
- Ongkir dan total dihitung ulang di server, bukan dipercaya dari browser
- Pesanan hanya bisa dilihat dan dibayar oleh pemiliknya

## Publikasi online

**Syarat hosting:** PHP 8.1 atau lebih baru, ekstensi `pdo_sqlite`, server Apache (agar file `.htaccess` berlaku), dan HTTPS. Layanan situs statis tidak bisa menjalankan PHP.

1. Di komputer, buat salinan folder proyek khusus untuk diunggah.
2. Di salinan itu, ganti `admin123` dan `user123` di `inc/seed.php` dengan kata sandi yang kuat.
3. Pastikan `SHOW_DEMO_ACCOUNTS` bernilai `false`.
4. Jangan sertakan folder `.git` dan file `storage/app.sqlite`. Database baru dibuat otomatis di server.
5. Unggah seluruh isi salinan, termasuk file `.htaccess` (file berawalan titik sering tersembunyi).
6. Bila hosting mengizinkan, arahkan domain ke folder `public`. Bila tidak, alamat toko berakhiran `/public/`.
7. Pastikan folder `storage` boleh ditulisi oleh server.
8. Uji: alamat `.../storage/app.sqlite` dan `.../inc/bootstrap.php` harus ditolak (ganti `...` dengan alamat folder proyek). Lalu coba daftar, belanja, dan login admin.
9. Cadangkan `storage/app.sqlite` di server secara berkala.

Toko ini fiktif dan pembayarannya simulasi. Jangan meminta uang atau data asli dari pengunjung.

## Ide pengembangan (untuk nilai tambah)

1. **Payment gateway sungguhan** (Midtrans/Xendit mode sandbox): ganti tombol simulasi di `pay.php` dengan transaksi dan endpoint webhook.
2. Integrasi cek ongkir via API (RajaOngkir) menggantikan tabel `shipping_rates`.
3. Upload foto produk lewat halaman admin (saat ini foto ditaruh manual di `public/assets/products/`).
4. Kupon diskon dan program poin.
5. Notifikasi pengingat beli ulang lewat email atau WhatsApp.
6. Ganti SQLite dengan MySQL: ubah DSN di `inc/bootstrap.php` dan sesuaikan `database/schema.sql` (`AUTOINCREMENT` menjadi `AUTO_INCREMENT`, `datetime('now')` menjadi `CURRENT_TIMESTAMP`; query `ON CONFLICT` di `product.php` menjadi `ON DUPLICATE KEY UPDATE`).

## Catatan

Ganti nama toko, warna, dan data produk sesuai konsepmu sendiri (nama toko ada di `APP_NAME` pada `inc/bootstrap.php`, warna di variabel CSS pada `public/assets/style.css`). Pastikan kamu memahami setiap bagian kode sebelum dikumpulkan, karena dosen biasanya meminta penjelasan saat presentasi.

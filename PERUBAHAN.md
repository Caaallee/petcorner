# Catatan perubahan PetCorner

Struktur database tidak diubah.

## Tahap 1: keamanan dan jam
| File | Perubahan | Alasan |
|---|---|---|
| `storage/.htaccess`, `inc/.htaccess`, `database/.htaccess` (baru) | Menolak akses lewat browser | Agar database dan kode internal tidak bisa diunduh |
| `inc/bootstrap.php` | Fungsi `waktu()`, zona waktu Asia/Jakarta, pengaturan `SHOW_DEMO_ACCOUNTS` | Jam tampil dalam WIB; akun demo disembunyikan |
| `inc/seed.php` | Pesanan contoh disimpan dalam UTC | Sama dengan data pesanan lain |
| `public/login.php` | Akun demo hanya tampil bila `SHOW_DEMO_ACCOUNTS` bernilai `true` | Keamanan saat online |
| `public/orders.php`, `public/product.php`, `public/admin/orders.php` | Memakai `waktu()` | Jam benar |

## Tahap 2: tema, navbar, footer
| File | Perubahan |
|---|---|
| `public/assets/style.css` | Tema sage-cream, tombol, kartu, tata letak tablet dan HP |
| `inc/header.php` | Logo, menu aktif, tombol menu untuk tablet dan HP |
| `inc/footer.php` | Footer baru |
| `public/assets/app.js`, `public/assets/logo.svg` (baru) | Buka/tutup menu; logo |

## Tahap 3: beranda
| File | Perubahan |
|---|---|
| `public/index.php` | Banner, kartu kategori (jumlah produk dihitung dari database), cara belanja, ajakan daftar |
| `public/assets/hero.svg` (baru) | Ilustrasi kucing dan anjing, dibuat khusus untuk proyek ini |
| `public/assets/style.css` | Gaya untuk bagian-bagian beranda, termasuk tampilan HP |

## Tahap 4: katalog, detail produk, gambar
| File | Perubahan |
|---|---|
| `inc/bootstrap.php` | `product_image()` dan `category_name()` (baru); kartu produk dengan gambar, kategori, deskripsi singkat, label stok |
| `public/products.php` | Judul, tab kategori, tombol Atur ulang |
| `public/product.php` | Jejak navigasi, tabel informasi produk, produk terkait |
| `public/assets/products/` (baru) | 15 ilustrasi produk dan petunjuk mengganti dengan foto sendiri |
| `public/assets/style.css` | Gaya kartu, katalog, dan detail |

## Tahap 5: halaman pembeli
| File | Perubahan |
|---|---|
| `public/login.php`, `public/register.php` | Kartu dua kolom dengan ilustrasi; isian otomatis browser |
| `public/account.php` | Kartu hewan dengan ikon dan label; gambar pada pengingat |
| `public/orders.php` | Label status, gambar produk, dan total per pesanan. Query item kini ikut membaca ikon produk |
| `public/assets/style.css` | Gaya untuk halaman-halaman tersebut |

## Tahap 6: keranjang, checkout, pembayaran
| File | Perubahan |
|---|---|
| `inc/bootstrap.php` | `checkout_steps()` (baru): penunjuk tahap Keranjang, Checkout, Bayar |
| `public/cart.php` | Gambar produk, bar menuju gratis ongkir, tautan lanjut belanja |
| `public/checkout.php` | Ringkasan bergambar; total ikut kembali ke subtotal bila pilihan kota dikosongkan |
| `public/pay.php` | Penunjuk tahap dan tombol bayar yang lebih menonjol |
| `public/assets/style.css` | Gaya untuk halaman-halaman tersebut |

## Tahap 7: admin
| File | Perubahan |
|---|---|
| `inc/bootstrap.php` | `admin_nav()` (baru): tab Ringkasan, Produk, Pesanan |
| `public/admin/index.php` | Kartu angka yang bisa diklik; daftar 5 pesanan terbaru |
| `public/admin/products.php` | Gambar produk; jenis hewan dan usia ditulis lengkap |
| `public/admin/orders.php` | Tab status dengan jumlah pesanan |
| `public/admin/product_form.php` | Petunjuk mengganti foto; warna bawaan mengikuti tema |
| `public/assets/style.css` | Di HP, tabel admin menjadi kartu |

## Tahap 8: penutup
| File | Perubahan |
|---|---|
| `.htaccess` (baru, di folder utama) | Menolak akses ke folder `.git`, file `.md`, dan `.sqlite` |
| `inc/bootstrap.php` | Cookie login dibuat lebih aman |
| `README.md` | Struktur folder terbaru dan panduan publikasi online |

## Perbaikan keamanan
| File | Masalah | Perbaikan |
|---|---|---|
| `inc/bootstrap.php` | Pesan error teknis bisa terlihat pengunjung | Halaman "Terjadi gangguan"; detail masuk log |
| `inc/bootstrap.php` | Alamat seperti `?q[]=1` memunculkan peringatan | Isian berbentuk daftar diabaikan |
| `inc/bootstrap.php`, `public/login.php` | Login bisa ditebak tanpa batas | Maksimal 5 percobaan, lalu tunggu 15 menit |
| `.gitignore` | - | `storage/login_attempts.json` tidak diunggah |

## Redesign 1: identitas merek dan beranda
| File | Perubahan |
|---|---|
| `public/assets/logo.svg` | Logo baru: anabul mengintip dari sudut |
| `inc/icons.php` (baru) | Ikon garis satu gaya, pengganti emoji di navbar dan beranda |
| `public/assets/fonts/` (baru) | Huruf Plus Jakarta Sans (lisensi OFL disertakan) |
| `inc/bootstrap.php` | Slogan `APP_SLOGAN` |
| `inc/header.php`, `inc/footer.php` | Kolom pencarian, menu dua baris, footer lebih informatif |
| `public/index.php` | Banner, keunggulan, kategori, produk terlaris/unggulan, promo gratis ongkir |
| `public/assets/style.css` | Palet sage, putih, cream, charcoal |

## Redesign 2: katalog dan detail produk
| File | Perubahan |
|---|---|
| `inc/bootstrap.php` | Kartu produk punya tombol "Keranjang" |
| `public/cart.php` | Setelah menambah dari kartu, tetap di halaman asal (tujuan dibatasi ke halaman toko) |
| `public/products.php` | Judul sesuai filter, panel filter di samping (dilipat di HP) |
| `public/product.php` | Kotak beli, status stok, info pengiriman |
| `public/assets/products/*.svg` | Ilustrasi sementara dengan latar dan cahaya seragam |
| `public/assets/style.css`, `app.js` | Tampilan pendukung |

## Redesign 3: halaman pembeli
| File | Perubahan |
|---|---|
| `public/profile.php` (baru) | Ubah nama dan ganti kata sandi (wajib sandi lama, dibatasi 5 percobaan). Database tidak berubah |
| `public/login.php`, `public/register.php` | Logo, poin keunggulan, tombol lihat kata sandi |
| `public/account.php` | Menu akun, ikon hewan |
| `public/orders.php` | Tab status pesanan, tautan tulis ulasan |
| `public/product.php` | Ringkasan bintang, kartu ulasan, ulasan lama bisa diubah |
| `inc/header.php`, `inc/bootstrap.php`, `style.css`, `app.js` | Pendukung tampilan |

Catatan: setelah ganti kata sandi, perangkat lain yang sudah login belum otomatis keluar.

## Redesign 4: keranjang, checkout, pembayaran
| File | Perubahan |
|---|---|
| `public/cart.php` | Tombol − / +, info gratis ongkir lebih jelas |
| `public/checkout.php` | Dua langkah (alamat, kurir), kurir berupa pilihan kartu |
| `public/pay.php` | Total besar, metode dikelompokkan |
| `public/login.php`, `register.php`, `inc/bootstrap.php` | Setelah masuk/daftar dari checkout, kembali ke checkout |

## Redesign 5: dashboard admin
| File | Perubahan |
|---|---|
| `public/admin/customers.php` (baru) | Daftar pelanggan (hanya lihat, tanpa kata sandi), bisa dicari |
| `public/admin/index.php` | Enam kartu angka, grafik penjualan 7 hari |
| `public/admin/products.php` | Pencarian produk |
| `public/admin/orders.php`, `product_form.php` | Tata letak baru |
| `inc/bootstrap.php`, `header.php`, `footer.php`, `icons.php`, `style.css` | Menu samping admin |

## Redesign 6: pemeriksaan akhir
| File | Perubahan |
|---|---|
| `public/assets/style.css` | Tombol beli dan header rapi di HP sangat kecil (320 px); tabel admin menjadi kartu sampai lebar 900 px |
| `inc/header.php` | Versi CSS dinaikkan |

## Sebelum dipublikasikan
Ikuti bagian **Publikasi online** di `README.md`.

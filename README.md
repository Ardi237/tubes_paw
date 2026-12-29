# Yunus Fotocopy

Aplikasi web berbasis Laravel untuk mengelola penjualan barang dan jasa fotokopi, pesanan titip, pembelian, persediaan, dan keuangan. Aplikasi menyediakan akses untuk pemilik dan karyawan.

## Fitur

- Kasir untuk penjualan langsung dan pesanan titip berdasarkan nomor WhatsApp.
- Pembayaran tunai dan QRIS, termasuk pencatatan pembayaran pesanan titip saat pengambilan.
- Pengelolaan produk, varian jasa, supplier, pembelian, dan stok.
- Pencatatan keuangan, laporan, ekspor, invoice, dan struk.

## Kebutuhan

- PHP 8.2 atau lebih baru
- MySQL
- Composer

## Instalasi

1. Jalankan `composer install`.
2. Salin `.env.example` menjadi `.env` dan atur koneksi MySQL pada variabel `DB_*`.
3. Atur `SEED_OWNER_PASSWORD` dan `SEED_KARYAWAN_PASSWORD` pada `.env`.
4. Jalankan perintah berikut:

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Akun awal memiliki username `owner` dan `karyawan`, dengan password sesuai variabel seeder pada `.env`.

Untuk mengisi contoh katalog fotokopi pada database pengujian atau demo, jalankan:

```powershell
php artisan db:seed --class=PhotocopyDemoCatalogSeeder
```

Katalog contoh memakai harga ilustratif. Stok awal barang adalah nol dan dapat ditambah melalui alur pembelian.

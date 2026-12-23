# Tubes PAW — Yunus Fotocopy

Project Laravel 12 untuk tugas besar PAW2. Repository ini memakai pembagian modul per anggota. Setiap anggota bebas menentukan detail implementasi controller, Form Request, Blade, dan pengujian pada modulnya, tetapi fondasi, kontrak integrasi, dan alur Git di bawah harus dipatuhi.

Baseline, keputusan scope, ownership, dan Definition of Done resmi tersedia di [docs/SCOPE_V1.md](docs/SCOPE_V1.md).

## Kebutuhan lokal

- Laragon dengan PHP 8.2 atau lebih baru dan MySQL aktif.
- Composer.
- Node.js dan npm.
- Git.

## Menyiapkan project pertama kali

Cara yang paling aman adalah melakukan clone langsung di folder web Laragon.

```powershell
cd C:\laragon\www
git clone https://github.com/Ardi237/tubes_paw.git
cd tubes_paw
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Jika project sudah diunduh di lokasi lain, pindahkan folder lengkapnya ke `C:\laragon\www\tubes_paw`, lalu jalankan perintah instalasi mulai dari `composer install`.

### Database dan `.env`

1. Jalankan Apache/Nginx dan MySQL dari Laragon.
2. Buat database kosong bernama `tubes_paw` melalui HeidiSQL, phpMyAdmin, atau terminal MySQL.
3. Ubah bagian database pada `.env` menjadi:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tubes_paw
DB_USERNAME=root
DB_PASSWORD=
```

4. Jalankan migration:

```powershell
php artisan migrate
```

Jangan mengirim `.env` ke GitHub. File tersebut berisi konfigurasi komputer masing-masing dan sudah dilindungi oleh `.gitignore`.

### Menjalankan aplikasi

Gunakan terminal terpisah untuk Vite:

```powershell
npm run dev
```

Project dapat dibuka melalui alamat Laragon, misalnya `http://tubes_paw.test`. Jika virtual host Laragon belum aktif, gunakan:

```powershell
php artisan serve
```

## Mengambil perubahan terbaru

Sebelum mulai mengerjakan fitur baru, perbarui `main` terlebih dahulu.

```powershell
git switch main
git pull --ff-only origin main
```

Jangan mengembangkan fitur langsung di `main`.

## Branch anggota

| Anggota | Branch | Fokus integrasi |
| --- | --- | --- |
| Ardi Okdianto | `feature/sales-engine-ardi` | Sales/POS, posting stok keluar dan pemasukan keuangan |
| Zahra Putrifara Zakiya | `feature/auth-ui-zahra` | Authentication, role, layout, dan komponen bersama |
| Alfon Naufal Lainthang | `feature/catalog-purchase-alfon` | Produk, supplier, dan input pembelian |
| Muzdalifah Rahmadaniah | `feature/finance-muzdalifah` | Akun, kategori transaksi, pemasukan, pengeluaran, dan saldo |
| Syah Radity | `feature/inventory-report-syah` | Inventory, dashboard, laporan, dan ekspor |

Masuk ke branch masing-masing setelah `main` terbaru sudah ditarik:

```powershell
git switch nama-branch
```

Jika branch belum tersedia secara lokal:

```powershell
git switch --track origin/nama-branch
```

## Fondasi yang wajib dijaga

- Satu modul memiliki satu pemilik utama.
- Controller mengatur alur request; logic yang mengubah beberapa tabel berada di service.
- Modul anggota lain tidak mengubah stok atau saldo secara langsung.
- Perubahan struktur database dibuat dengan migration baru. Jangan mengubah migration yang sudah dipakai bersama dan jangan menjalankan `migrate:fresh` pada database berisi data penting.
- Route, Form Request, nama relasi, dan kontrak service yang digunakan lintas modul harus dikomunikasikan sebelum diubah.
- Tabel pembelian, metode pembayaran, dan pengeluaran berulang harus disepakati terlebih dahulu sebelum fitur terkait diintegrasikan.
- Detail halaman, susunan method, dan pendekatan implementasi internal tetap menjadi keputusan pemilik modul selama kontrak integrasi dan kriteria selesai dipenuhi.

## Menyimpan pekerjaan fitur

Periksa perubahan dan stage hanya file yang memang termasuk fitur tersebut.

```powershell
git status
git add app\Http\Controllers\NamaController.php
git add resources\views\nama-modul
git add routes\nama-modul.php
```

Contoh commit:

```powershell
git commit -m "feat(products): add product create flow"
```

Gunakan awalan yang mudah dibaca:

- `feat`: fitur baru.
- `fix`: perbaikan bug.
- `refactor`: perubahan struktur tanpa mengubah hasil fitur.
- `test`: penambahan atau perbaikan pengujian.
- `docs`: dokumentasi.
- `chore`: konfigurasi atau pekerjaan pemeliharaan.

Kirim commit ke branch sendiri:

```powershell
git push -u origin nama-branch
```

Push berikutnya pada branch yang sama cukup menggunakan `git push`.

## Pemeriksaan sebelum push

- `php artisan migrate` berhasil pada database lokal.
- Halaman fitur dapat dibuka dan keadaan data kosong tidak menyebabkan error.
- Input wajib, format salah, dan hak akses sudah divalidasi.
- Perubahan stok, saldo, atau transaksi diuji untuk kondisi berhasil dan gagal.
- `php artisan test` berhasil atau kegagalan yang belum terkait fitur sudah dicatat.
- `git status` tidak memuat `.env`, `vendor`, `node_modules`, database lokal, atau file sementara.
- Anggota dapat menjelaskan route, controller, validasi, Blade, serta relasi yang dibuat.

## Integrasi oleh Ardi

Anggota tidak menggabungkan branch sendiri ke `main`. Setelah branch selesai:

1. Push commit terakhir ke branch masing-masing.
2. Kirim nama branch, ringkasan fitur, migration yang ditambahkan, cara menguji, dan screenshot kepada Ardi.
3. Ardi meninjau kontrak service, relasi, migration, dan konflik file bersama.
4. Perbaikan dapat dilakukan oleh anggota di branch yang sama atau oleh Ardi saat integrasi disepakati.
5. Ardi menjalankan pengujian lintas modul sebelum merge ke `main`.

Urutan integrasi yang disarankan adalah fondasi authentication/layout, master produk dan keuangan, transaction engine, lalu dashboard serta laporan. Urutan ini hanya menjaga dependency; implementasi di dalam modul tetap fleksibel.

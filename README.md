# Tubes PAW — Yusuf Fotocopy

Project Laravel 12 untuk tugas besar PAW2. Setiap anggota mengerjakan modulnya di branch sendiri. Cara menyusun controller, service, Blade, dan pengujian di dalam modul bebas selama data dan integrasi antarmodul tetap aman.

## Menyiapkan project pertama kali

```powershell
cd C:\laragon\www
git clone https://github.com/Ardi237/tubes_paw.git
cd tubes_paw
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Nyalakan MySQL dari Laragon, buat database `tubes_paw`, lalu isi `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tubes_paw
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan project:

```powershell
php artisan migrate
npm run dev
php artisan serve
```

Jangan masukkan `.env`, `vendor`, `node_modules`, database lokal, cache, atau log ke commit.

## Papan pembagian kerja

Folder `team_board` berisi papan Streamlit sederhana tanpa login dan database. Papan tersebut menampilkan tugas, branch, dan perintah Git setiap anggota.

```powershell
cd C:\laragon\www\tubes_paw\team_board
py -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m streamlit run app.py
```

## Pembagian utama

| Anggota | Branch | Fokus |
| --- | --- | --- |
| Ardi Okdianto | `feature/transaction-engine-ardi` | Penjualan, transaction engine, dan integrasi |
| Zahra Putrifara Zakiya | `feature/ui-team-board-zahra` | UI bersama dan papan kerja Streamlit |
| Alfon Naufal Lainthang | `feature/catalog-purchase-alfon` | Produk, pemasok, dan pembelian |
| Muzdalifah Rahmadaniah | `feature/finance-muzdalifah` | Keuangan dan saldo |
| Syah Radity | `feature/inventory-report-syah` | Persediaan, dashboard, dan laporan |

Project tidak mewajibkan fitur autentikasi pada tahap ini.

## Cara mulai bekerja

Ambil `main` terbaru terlebih dahulu:

```powershell
git switch main
git pull origin main
```

Jika branch belum pernah dibuka di komputer:

```powershell
git switch --track origin/nama-branch
git merge main
```

Jika branch sudah tersedia secara lokal:

```powershell
git switch nama-branch
git pull origin nama-branch
git merge main
```

Perintah `git merge main` memasukkan perubahan terbaru dari `main` ke branch fitur. Jika muncul conflict, jangan menebak; kirim daftar file conflict kepada Ardi. Setelah itu, anggota bebas mengerjakan modulnya. Jangan mengembangkan fitur langsung di `main`.

## Cara mengirim fitur

```powershell
git status
git add <file-yang-diubah>
git commit -m "feat(modul): ringkasan perubahan"
git push -u origin nama-branch
```

Push berikutnya cukup menggunakan `git push`.

Sebelum menyerahkan fitur, pastikan migration berjalan, halaman dapat dibuka, validasi dasar tersedia, dan `php artisan test` tidak gagal karena perubahan tersebut. Kirim nama branch, ringkasan fitur, migration baru, cara menguji, dan screenshot kepada Ardi. Ardi yang meninjau serta menggabungkan branch ke `main`.

## Batas yang perlu dijaga

- Migration lama yang sudah dipakai bersama tidak diubah; buat migration baru.
- Controller tidak mengubah stok atau saldo milik modul lain secara langsung.
- Nama route, relasi, foreign key, dan kontrak service yang dipakai bersama dibicarakan sebelum diubah.
- Susunan method, komponen internal, urutan membuat halaman, dan gaya implementasi tetap bebas.

# Baseline dan Scope Pengembangan V1

Dokumen ini menjadi sumber tunggal untuk scope pengembangan aplikasi Yunus Fotocopy.
Fitur yang tidak tercantum sebagai target V1 tidak boleh masuk ke pengerjaan aktif tanpa
persetujuan tim.

## 1. Baseline resmi

- Branch resmi: `main`
- Commit baseline: `f1330f8`
- Automated test: 40 test, 199 assertions, 0 gagal
- Migration: seluruh migration berstatus `Ran`, tidak ada migration tertunda
- Composer: lock file valid, audit dependency tidak menemukan advisory
- Database lokal terverifikasi:
  - 1 pembelian berstatus `posted`
  - 1 `purchase_movement`
  - 1 `product_movement` bersumber dari pembelian
  - saldo Kas Utama Rp10.000.000

Branch fitur baru wajib dibuat dari `main` pada atau setelah commit baseline tersebut.

```bash
git switch main
git fetch origin
git pull --ff-only origin main
git switch -c feature/nama-fitur-nama-anggota
```

Anggota yang masih memiliki pekerjaan pada branch lama tidak boleh menjalankan merge atau
force-push sendiri. Branch tersebut harus diaudit sebelum diintegrasikan oleh Ardi.

## 2. Arti status dan keputusan

Status implementasi:

- **Selesai**: database, backend, UI, validasi, dan test tersedia.
- **Sebagian**: baru sebagian lapisan atau alur yang tersedia.
- **Belum**: belum tersedia secara end-to-end.
- **Dikeluarkan**: sengaja tidak masuk target V1.

Keputusan scope:

- **V1 Wajib**: harus selesai sebelum demo final.
- **V1 Terbatas**: masuk V1 dengan batasan bisnis yang tertulis.
- **Setelah Core**: dikerjakan hanya setelah seluruh fitur wajib stabil.
- **Backlog**: tidak dijanjikan pada V1 dan tidak boleh menghambat demo.

## 3. Penanggung jawab awal

| Area | Penanggung jawab utama | Tanggung jawab |
| --- | --- | --- |
| Auth, role, dan UI bersama | Zahra | Login, pembatasan akses, konsistensi antarmuka |
| Produk, jasa, supplier | Alfon | CRUD katalog, varian jasa, relasi supplier |
| Integrasi dan transaction engine | Ardi | Pembelian, penjualan, stok, atomisitas, integrasi akhir |
| Keuangan | Muzdalifah | Akun, kategori, transaksi, saldo, UI finance |
| Inventory dan laporan | Syah | Kartu stok, filter, statistik, laporan, ekspor |

Pemilik area tetap wajib berkoordinasi dengan Ardi apabila perubahan menyentuh lebih dari satu
domain atau membutuhkan migration baru.

## 4. Matriks kebutuhan fungsional

| KF | Ringkasan | Status saat baseline | Scope V1 | Pemilik | Target penerimaan |
| --- | --- | --- | --- | --- | --- |
| KF-01 | Login dan pembagian role | Selesai | V1 Wajib | Zahra | Owner dan karyawan hanya dapat membuka halaman sesuai role |
| KF-02 | Dashboard ringkasan | Selesai | V1 Wajib | Zahra, Ardi | Dashboard memakai data transaksi nyata dan tidak menghitung draft |
| KF-03 | Tambah produk barang/jasa | Selesai | V1 Wajib | Alfon | Produk valid tersimpan bersama detail barang atau jasa |
| KF-04 | Daftar dan detail produk | Selesai | V1 Wajib | Alfon | Owner dapat melihat tipe, harga, status, dan detail produk |
| KF-05 | Ubah produk | Selesai | V1 Wajib | Alfon | Perubahan tervalidasi dan tidak merusak tipe produk |
| KF-06 | Hapus/nonaktifkan produk | Selesai | V1 Terbatas | Alfon | Produk yang sudah dipakai dinonaktifkan, bukan merusak histori |
| KF-07 | Tambah supplier | Selesai | V1 Wajib | Alfon | Supplier valid dapat dibuat dan dipakai pada mapping barang |
| KF-08 | Daftar dan detail supplier | Selesai | V1 Wajib | Alfon | Data supplier dan barang terkait dapat dilihat owner |
| KF-09 | Ubah supplier | Selesai | V1 Wajib | Alfon | Perubahan supplier tervalidasi |
| KF-10 | Hapus/nonaktifkan supplier | Selesai | V1 Terbatas | Alfon | Supplier berhistori transaksi dinonaktifkan |
| KF-11 | Tambah kategori pengeluaran | Sebagian | V1 Wajib | Muzdalifah | Owner dapat membuat kategori melalui UI dan tipe transaksi harus sesuai |
| KF-12 | Lihat kategori pengeluaran | Sebagian | V1 Wajib | Muzdalifah | Owner dapat melihat kategori aktif dan tipe transaksinya |
| KF-13 | Ubah kategori pengeluaran | Sebagian | Setelah Core | Muzdalifah | Hanya master data yang dapat diubah tanpa mengubah histori transaksi |
| KF-14 | Hapus kategori pengeluaran | Sebagian | V1 Terbatas | Muzdalifah | Kategori berhistori dinonaktifkan, bukan dihapus permanen |
| KF-15 | Catat penjualan barang/jasa | Belum | V1 Wajib | Ardi | Draft dapat berisi barang, jasa, atau keduanya dan total dihitung server |
| KF-16 | Hitung total dan invoice | Belum | V1 Wajib | Ardi | Total konsisten sampai dua desimal dan invoice berasal dari transaksi posted |
| KF-17 | Metode dan konfirmasi pembayaran | Belum | V1 Wajib | Ardi, Muzdalifah | Akun pembayaran aktif dipilih dan pembayaran tercatat sekali |
| KF-18 | Stok masuk dan stok keluar | Sebagian | V1 Wajib | Ardi | Pembelian menambah stok, penjualan barang mengurangi stok, jasa tidak mengubah stok |
| KF-19 | Status dan movement persediaan | Selesai | V1 Wajib | Syah, Ardi | Kartu stok menunjukkan stok sebelum, masuk, keluar, dan sesudah |
| KF-20 | Tambah pembelian | Selesai | V1 Wajib | Ardi | Draft pembelian dapat dibuat secara atomik |
| KF-21 | Riwayat pembelian | Selesai | V1 Wajib | Ardi | Owner dapat melihat supplier, jumlah, harga, tanggal, status, dan transaksi terkait |
| KF-22 | Ubah pembelian | Belum | V1 Terbatas | Ardi | Hanya pembelian `draft` yang dapat diubah; `posted` tidak dapat diubah |
| KF-23 | Histori harga supplier | Sebagian | Setelah Core | Alfon, Ardi | Histori berasal dari detail pembelian posted dan dapat difilter per barang/supplier |
| KF-24 | Harga modal referensi | Sebagian | V1 Terbatas | Ardi | Harga modal dihitung otomatis sebagai average cost; tidak ada edit langsung |
| KF-25 | Tambah pemasukan/pengeluaran | Sebagian | V1 Wajib | Muzdalifah | Owner dapat mencatat transaksi melalui UI dengan tepat satu sisi uang |
| KF-26 | Daftar/detail transaksi keuangan | Sebagian | V1 Wajib | Muzdalifah | Owner dapat melihat header, detail, akun, saldo sebelum, dan saldo sesudah |
| KF-27 | Ubah transaksi keuangan | Belum | Setelah Core | Muzdalifah, Ardi | Koreksi dilakukan melalui reversal, bukan mengubah transaksi posted |
| KF-28 | Hapus transaksi keuangan | Belum | Dikeluarkan | Muzdalifah | Transaksi posted tidak dihapus; audit trail harus tetap tersedia |
| KF-29 | Tambah pengeluaran berulang | Belum | Backlog | Muzdalifah | Tidak diklaim pada V1 |
| KF-30 | Lihat pengeluaran berulang | Belum | Backlog | Muzdalifah | Tidak diklaim pada V1 |
| KF-31 | Ubah pengeluaran berulang | Belum | Backlog | Muzdalifah | Tidak diklaim pada V1 |
| KF-32 | Hapus pengeluaran berulang | Belum | Backlog | Muzdalifah | Tidak diklaim pada V1 |
| KF-33 | Hitung dan rekonsiliasi saldo | Sebagian | V1 Terbatas | Muzdalifah, Ardi | Saldo sistem dihitung dari detail transaksi; input saldo fisik ditunda |
| KF-34 | Statistik penjualan per periode | Sebagian | V1 Wajib | Syah | Hanya penjualan posted dihitung dan filter periode tervalidasi |
| KF-35 | Estimasi batas aman stok | Belum | Backlog | Syah | V1 memakai `minimum_stock`; prediksi histori tidak diklaim |
| KF-36 | Laporan dan ekspor | Sebagian | V1 Terbatas | Syah | Laporan penjualan, persediaan, pembelian, dan keuangan tersedia; CSV wajib, PDF opsional |
| KF-37 | Pencarian, filter, dan urut | Sebagian | V1 Wajib | Seluruh pemilik area | Diterapkan pada daftar utama yang digunakan saat demo |
| KF-38 | Validasi dan pesan kesalahan | Selesai | V1 Wajib | Seluruh pemilik area | Input invalid ditolak tanpa data parsial dan pesan dapat dipahami pengguna |

## 5. Aturan bisnis yang dibekukan

1. Nominal uang disimpan dan dihitung dengan presisi dua desimal.
2. Pembelian dan penjualan dimulai sebagai `draft`.
3. Hanya draft yang boleh diubah atau dibatalkan tanpa reversal.
4. Posting harus atomik: satu kegagalan membatalkan seluruh pencatatan.
5. Pembelian posted menambah stok dan mencatat pengeluaran keuangan.
6. Penjualan barang posted mengurangi stok dan mencatat pemasukan keuangan.
7. Penjualan jasa tidak mengubah stok.
8. Posting ulang tidak boleh menggandakan stok, movement, transaksi, atau saldo.
9. Stok dan saldo tidak boleh menjadi negatif.
10. Transaksi keuangan posted tidak diedit atau dihapus langsung.
11. Produk, supplier, akun, dan kategori yang sudah memiliki histori dinonaktifkan.
12. Dashboard dan laporan hanya menghitung transaksi posted.

## 6. Definition of Done

Fitur hanya dapat diberi status **Selesai** jika seluruh poin berikut terpenuhi:

- [ ] Schema dan relasi database tersedia
- [ ] Model dan cast sesuai schema
- [ ] Validasi input tersedia
- [ ] Role dan authorization diterapkan
- [ ] Proses bisnis berada di service yang sesuai
- [ ] Operasi lintas tabel memakai database transaction
- [ ] Controller dan route tersedia
- [ ] Blade/UI dapat digunakan oleh aktor yang ditentukan
- [ ] Kondisi gagal tidak meninggalkan data parsial
- [ ] Feature test untuk sukses dan gagal tersedia
- [ ] Alur dapat didemokan tanpa query manual
- [ ] Bukti untuk laporan sudah ditentukan

## 7. Urutan implementasi setelah scope freeze

Rancangan schema, lifecycle, stok, pembayaran, dan batas akses penjualan dibekukan di
[SALES_DESIGN.md](SALES_DESIGN.md).

1. Audit schema penjualan.
2. Tetapkan state machine dan aturan posting penjualan.
3. Lengkapi migration baru tanpa mengubah migration lama.
4. Lengkapi model dan relasi sales.
5. Buat draft penjualan.
6. Buat posting engine penjualan.
7. Integrasikan stok keluar dan keuangan masuk.
8. Tambahkan test atomik, stok kurang, dan double-post.
9. Buat UI penjualan dan invoice.
10. Sambungkan dashboard dan laporan.
11. Kerjakan UI finance yang masih kurang.
12. Hardening, demo end-to-end, kemudian sinkronkan laporan.

## 8. Checkpoint scope freeze

- [x] KF-01 sampai KF-38 memiliki status
- [x] KF-01 sampai KF-38 memiliki keputusan scope
- [x] Fitur berisiko memiliki batasan bisnis
- [x] Fitur opsional dipisahkan dari core
- [x] Penanggung jawab awal ditentukan berdasarkan area kontribusi
- [x] Target penerimaan awal tercatat
- [ ] Scope V1 disosialisasikan kepada seluruh anggota
- [ ] Seluruh anggota mengonfirmasi tanggung jawabnya

Perubahan terhadap scope ini harus dicatat melalui commit dokumentasi terpisah dan tidak boleh
disisipkan diam-diam bersama perubahan kode fitur.

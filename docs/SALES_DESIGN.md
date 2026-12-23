# Rancangan Penjualan V1

Dokumen ini membekukan rancangan database dan aturan bisnis penjualan sebelum controller,
Blade, dan posting engine dibuat.

## Lifecycle

```text
draft -> submitted -> posted
  |
  +-> cancelled
```

- Hanya `draft` yang dapat diubah atau dibatalkan.
- `submitted` diposting secara sinkron dalam database transaction.
- Kegagalan posting mengembalikan seluruh perubahan, termasuk status, stok, dan saldo.
- `posted` tidak dapat diedit, dihapus, atau dibatalkan langsung.
- Posting ulang harus idempotent dan mengembalikan hasil yang sudah ada.

## Detail barang dan jasa

- Satu penjualan dapat berisi barang, jasa, atau keduanya.
- Satu `sales_detail` harus memiliki tepat satu subtype: `sales_goods` atau
  `sales_services`.
- Barang aktif wajib memiliki stok cukup ketika posting.
- Jasa tidak memengaruhi stok.
- Item yang sama hanya boleh muncul satu kali dalam satu draft.
- `sales_goods.unit_cost` diisi dari average cost ketika posting.

## Perhitungan uang

```text
gross = quantity * unit_price
subtotal = gross - discount_amount
total_amount = jumlah seluruh subtotal
```

- Server menghitung seluruh nominal menggunakan integer sen.
- Nominal dari browser tidak dipercaya.
- Harga dan diskon maksimal dua desimal.
- Diskon tidak boleh negatif atau lebih besar dari gross.
- Total dihitung ulang saat posting dan harus sama dengan total header.

## Pembayaran

- V1 hanya mendukung penjualan langsung lunas, tanpa piutang.
- Akun pembayaran aktif mewakili metode pembayaran, misalnya kas atau bank.
- Posting mencatat `money_in` melalui `FinancePostingService`.
- Master keuangan yang digunakan adalah tipe `IN` dan kategori `SALE`.
- Invoice hanya tersedia untuk penjualan posted.

## Stok dan movement

- Draft tidak mereservasi atau mengurangi stok.
- Goods dikunci berdasarkan urutan `goods_id` ketika posting.
- Stok yang tidak cukup membatalkan seluruh transaksi.
- Setiap detail barang menghasilkan satu `product_movements` dengan sumber `SALE` dan
  satu `sale_movements`.
- Detail jasa tidak menghasilkan movement stok.

## Batas akses

- Owner dapat menggunakan seluruh alur penjualan.
- Karyawan dapat membuat, melihat, submit, dan mencetak invoice penjualan.
- Karyawan dapat memilih akun pembayaran tanpa melihat saldo keuangan keseluruhan.
- Halaman finance tetap khusus owner.

## Komponen Tahap 5

```text
SaleController
SaleService
StoreSaleRequest
UpdateSaleRequest
Blade sales index/create/show/edit
```

- `SaleService` membuat, mengganti detail, dan membatalkan draft dalam database transaction.
- Harga barang dan jasa dibaca ulang dari database; harga dari browser tidak digunakan.
- Form mendukung barang dan jasa dalam satu draft.
- Draft belum mengubah stok, movement, transaksi, maupun saldo akun.
- Owner dan karyawan dapat mengakses modul penjualan.

## Komponen Tahap 6

```text
SalePostingService
SaleSubmitted
PostSubmittedSale
FinancePostingService
```

`PurchasePostingService` menjadi referensi pola locking, atomisitas, dan idempotensi
untuk posting penjualan.

Implementasi Tahap 6 menggunakan event sinkron. Perubahan status menjadi `submitted`,
pengurangan stok, movement, transaksi keuangan, saldo akun, dan status `posted` berada
dalam satu database transaction. Jika listener gagal, perubahan status awal ikut
di-rollback sehingga penjualan kembali menjadi `draft`.

Urutan lock:

```text
sales
  -> sales_detail
  -> sales_goods / sales_services
  -> goods (urut goods_id)
  -> account_balance
```

Urutan tetap pada barang mengurangi risiko deadlock ketika beberapa penjualan diposting
bersamaan. Lock pada baris sale serta pemeriksaan `status` dan `transaction_id` mencegah
posting ganda.

## Verifikasi Tahap 4

- [x] Migration berjalan pada SQLite dan MySQL.
- [x] Dua migration sales dapat di-rollback pada database SQLite sementara.
- [x] Dua migration sales dapat dipasang kembali setelah rollback.
- [x] `transaction_id` kembali wajib setelah rollback dan nullable setelah re-apply.
- [x] `sales_goods.unit_cost` kembali wajib setelah rollback dan nullable setelah re-apply.
- [x] Unique `sale_movements.sales_detail_id` hilang dan kembali sesuai lifecycle migration.
- [x] Relasi domain barang, jasa, movement, user, account, dan transaction diuji dengan eager loading.
- [x] Fixture relasi tidak menghasilkan foreign-key orphan.

## Verifikasi Tahap 5

- [x] Draft barang, jasa, dan kombinasi keduanya dapat dibuat.
- [x] Total dihitung server menggunakan integer sen.
- [x] Kesalahan pada salah satu detail me-rollback seluruh draft.
- [x] Draft dapat diubah secara atomik dan detail lama diganti dengan aman.
- [x] Draft dapat dibatalkan tanpa menghapus detail riwayat.
- [x] Penjualan non-draft tidak dapat diubah atau dibatalkan.
- [x] Draft tidak mengubah stok atau data keuangan.
- [x] Route, controller, menu, dan Blade tersedia untuk owner dan karyawan.
- [x] Seluruh 54 test proyek lulus dengan 292 assertion.

## Verifikasi Tahap 6

- [x] Penjualan campuran barang dan jasa dapat diposting.
- [x] Stok barang berkurang dan jasa tidak mengubah stok.
- [x] `product_movements` dan `sale_movements` tercatat untuk detail barang.
- [x] `sales_goods.unit_cost` dibekukan dari average cost saat posting.
- [x] Transaksi `IN/SALE`, `money_in`, dan saldo akun diperbarui.
- [x] Status bergerak dari `draft` ke `submitted` lalu `posted`.
- [x] Stok kurang mengembalikan seluruh perubahan.
- [x] Kegagalan finance setelah movement mengembalikan seluruh perubahan.
- [x] Subtotal yang tidak konsisten ditolak tanpa efek samping.
- [x] Double-post dan redelivery event tidak menggandakan transaksi atau movement.
- [x] Row lock diterapkan dalam urutan tetap untuk keamanan transaksi bersamaan.
- [x] Dashboard dan laporan hanya menghitung penjualan berstatus `posted`.
- [ ] Uji beban dua proses MySQL paralel dijalankan pada tahap pengujian integrasi akhir.
- [x] Seluruh 61 test proyek lulus dengan 358 assertion.

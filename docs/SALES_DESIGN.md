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

## Komponen tahap berikutnya

```text
SaleController
SaleService
SalePostingService
SaleSubmitted
PostSubmittedSale
FinancePostingService
```

`PurchasePostingService` menjadi referensi pola locking, atomisitas, dan idempotensi.

## Verifikasi Tahap 4

- [x] Migration berjalan pada SQLite dan MySQL.
- [x] Dua migration sales dapat di-rollback pada database SQLite sementara.
- [x] Dua migration sales dapat dipasang kembali setelah rollback.
- [x] `transaction_id` kembali wajib setelah rollback dan nullable setelah re-apply.
- [x] `sales_goods.unit_cost` kembali wajib setelah rollback dan nullable setelah re-apply.
- [x] Unique `sale_movements.sales_detail_id` hilang dan kembali sesuai lifecycle migration.
- [x] Relasi domain barang, jasa, movement, user, account, dan transaction diuji dengan eager loading.
- [x] Fixture relasi tidak menghasilkan foreign-key orphan.

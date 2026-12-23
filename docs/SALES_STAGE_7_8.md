# Rancangan dan Verifikasi Penjualan Tahap 7–8

Dokumen ini menjadi checklist penerimaan transaction engine dan UI penjualan. Fokusnya
adalah membuktikan perilaku yang sudah dibuat, bukan menambah scope bisnis baru.

## Tahap 7 — Test transaction engine

| No. | Skenario | Bukti test | Status |
| --- | --- | --- | --- |
| 1 | Penjualan barang berhasil | `test_goods_only_sale_posts_stock_and_provides_invoice` | Selesai |
| 2 | Penjualan jasa berhasil | `test_service_only_sale_posts_finance_without_changing_stock` | Selesai |
| 3 | Penjualan campuran berhasil | `test_posting_mixed_sale_updates_stock_movements_finance_and_status` | Selesai |
| 4 | Stok barang berkurang | Assertion stok dan movement pada test barang/campuran | Selesai |
| 5 | Jasa tidak mengurangi stok | Test jasa memastikan movement tetap kosong | Selesai |
| 6 | Stok kurang ditolak | `test_insufficient_stock_rolls_back_submission_and_every_posting_table` | Selesai |
| 7 | Saldo bertambah | Assertion `money_in` dan `account_balance` | Selesai |
| 8 | Finance gagal menyebabkan rollback | `test_finance_failure_after_stock_movement_rolls_back_everything` | Selesai |
| 9 | Item kedua gagal me-rollback item pertama | `test_second_item_failure_rolls_back_first_item_movement` | Selesai |
| 10 | Double-submit tidak menggandakan transaksi | `test_posted_sale_cannot_be_posted_twice` | Selesai |
| 11 | Produk nonaktif ditolak | `test_inactive_product_is_rejected_during_posting` | Selesai |
| 12 | Akun pembayaran nonaktif ditolak | `test_inactive_payment_account_is_rejected_before_submission` | Selesai |
| 13 | Harga lebih dari dua desimal ditolak | Test harga produk dan varian pada web flow | Selesai |
| 14 | Akses owner dan karyawan sesuai | Test route, menu, Form Request, dan middleware role | Selesai |

Harga tidak dikirim oleh form penjualan. Harga dibaca dari katalog oleh server. Karena
itu aturan dua desimal diterapkan pada harga produk dan varian jasa, sedangkan form
penjualan hanya menerima jumlah dan diskon.

## Tahap 8 — Integrasi UI

Alur halaman:

```text
Daftar penjualan
    -> Buat draft barang/jasa
    -> Detail draft
    -> Pilih akun penerimaan
    -> Ajukan dan posting
    -> Detail posted
    -> Invoice dan cetak
```

Komponen minimum:

- Daftar, form, edit draft, dan detail penjualan.
- Pemilih barang atau jasa dalam satu baris input.
- Estimasi total langsung di browser; total resmi tetap dihitung server.
- Pilihan akun penerimaan tanpa membuka halaman keuangan untuk karyawan.
- Status `draft`, `submitted`, `posted`, dan `cancelled` pada detail.
- Pesan validasi stok dalam bahasa Indonesia.
- Invoice hanya untuk penjualan `posted`.
- Tombol cetak memakai dialog cetak browser dan stylesheet khusus print.
- Layout form, detail, menu, dan invoice menyesuaikan layar kecil.

## Checkpoint

- [x] Seluruh sales test terfokus lulus.
- [x] Harga katalog maksimal dua desimal.
- [x] Invoice draft ditolak.
- [x] Invoice posted dapat dibuka dan dicetak.
- [x] Tidak ada teks `Rp NaN` pada form awal.
- [x] Tombol yang tidak dapat digunakan memiliki alasan yang terlihat.
- [x] Owner dan karyawan melihat menu sesuai hak akses.
- [x] Draft dan transaksi batal tidak masuk omzet laporan.
- [x] Verifikasi visual browser desktop dan viewport 360 × 800 px tanpa horizontal overflow.
- [x] Full regression: 69 test lulus dengan 414 assertion.
- [x] Test transaction engine pembelian tetap lulus tanpa regression.

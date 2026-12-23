# Implementasi Tahap 9–10

## Tahap 9 — Dashboard dan laporan

Seluruh angka operasional menggunakan service laporan yang sama:

```text
ReportFilterRequest
├── SalesReportService
├── StockReportService
└── FinanceReportService
```

Service tersebut dipakai oleh dashboard, halaman laporan, dan ekspor CSV. Filter yang
tersedia meliputi periode, pencarian, sumber movement, akun, tipe transaksi, dan kategori.

Konsistensi yang diuji:

```text
penjualan posted = money_in transaksi sales
stock_after = stock_before + stock_in - stock_out
movement berikutnya.stock_before = movement sebelumnya.stock_after
dashboard = laporan = CSV untuk filter yang sama
```

Fitur selesai:

- Dashboard owner dan persediaan menggunakan penjualan `posted`.
- Laporan penjualan memiliki filter tanggal, pencarian, ringkasan, detail, dan CSV.
- Kartu stok menampilkan referensi pembelian/penjualan, filter, pencarian, dan CSV.
- Laporan keuangan memiliki filter tanggal, pencarian, tipe, kategori, akun, dan CSV.
- Nominal uang pada CSV selalu memakai dua angka desimal.

## Tahap 10 — Keuangan lanjutan

Migration baru:

```text
2026_12_23_180000_add_audit_fields_to_transactions_table
2026_12_23_180001_add_is_system_to_transaction_categories_table
2026_12_23_180002_create_transaction_reversals_table
```

Aturan ledger:

- Transaksi dan detail posted tidak dapat diedit atau dihapus melalui Eloquent.
- Sumber transaksi dicatat sebagai `manual`, `sale`, `purchase`, atau `reversal`.
- User pencatat disimpan pada `created_by_user_id`.
- Reversal membuat transaksi lawan; transaksi asli tidak berubah.
- Satu transaksi hanya dapat direversal sekali.
- Hanya transaksi manual yang dapat direversal dari modul keuangan.
- Transaksi sales/purchase harus dibatalkan melalui modul domainnya.

UI owner:

- Form pemasukan/pengeluaran manual.
- Detail transaksi dan audit saldo sebelum/sesudah.
- Reversal dengan alasan.
- Pengelolaan kategori manual.
- Rekonsiliasi saldo read-only.

Kategori `PURCHASE`, `SALE`, `REVERSAL_IN`, dan `REVERSAL_OUT` adalah kategori sistem.
Kategori sistem tidak dapat diubah atau dinonaktifkan. Kategori manual yang sudah dipakai
tidak dapat diubah, tetapi dapat dinonaktifkan.

Rekonsiliasi memeriksa:

```text
balance_after = balance_before + money_in - money_out
balance_before berikutnya = balance_after sebelumnya
account_balance.current_balance = balance_after terakhir
```

Rekonsiliasi tidak memperbaiki data secara otomatis.

## Verifikasi

- [x] Dashboard, laporan, dan CSV memakai query yang sama.
- [x] Filter tanggal dan pencarian diuji.
- [x] Kartu stok menampilkan PURCHASE dan SALE.
- [x] Pemasukan dan pengeluaran manual diuji.
- [x] Saldo tidak cukup me-rollback seluruh transaksi.
- [x] Transaksi posted dan detail bersifat immutable.
- [x] Reversal dan double-reversal diuji.
- [x] Kategori sistem dan kategori terpakai dilindungi.
- [x] Rekonsiliasi mendeteksi saldo yang dirusak tanpa memperbaikinya.
- [x] Migration dan seeder berhasil pada MySQL lokal.
- [x] MySQL lokal menunjukkan Kas Utama konsisten.
- [x] Full regression: 80 test lulus dengan 496 assertion.

## Ditunda

- PDF laporan.
- Pengeluaran berulang.
- Retur penjualan dan pembelian untuk reversal transaksi domain.

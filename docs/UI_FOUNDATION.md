# Fondasi tampilan

Semua halaman Laravel memakai `public/css/app.css`. Nilai bersama ada di `:root`: warna permukaan, teks, batas, aksi, jarak, radius, dan ukuran teks. Gunakan variabel tersebut saat menambah tampilan, supaya warna dan jarak tetap konsisten.

## Komponen yang tersedia

- Tombol: `.btn` untuk aksi utama, `.btn btn-secondary` untuk aksi pendamping, `.btn btn-danger` untuk aksi berisiko. `.btn-sm` tersedia untuk ruang sempit.
- Field: bungkus label dan input dalam `.form-group`. Input langsung di dalam form kartu juga mengikuti gaya yang sama. `.field-control` bisa dipakai untuk input di luar kedua pola itu. Tambahkan `.is-invalid` dan pesan `.form-error` ketika validasi gagal.
- Tabel: gunakan `.table-responsive` di luar `<table class="data-table">`. Tabel biasa di dalam `.card` memakai gaya sel yang sama.
- Status: gunakan `<x-ui.status :value="$model->status" />` untuk `draft`, `submitted`, `posted`, `cancelled`, dan `reversed`. `active` dan `inactive` juga didukung. Status yang tidak dikenal tampil netral.
- Pesan: `.alert alert-success` dan `.alert alert-danger`.

Halaman daftar penjualan, pembelian, produk, dan supplier memakai `<x-ui.list-header>`, `<x-ui.list-summary>`, `.list-filters`, `.list-table`, serta pagination `pagination.list`. Tampilkan aksi utama di judul halaman, filter di atas hasil, dan pesan kosong tanpa tabel. Pagination memakai URL dari paginator agar pencarian, filter, dan urutan tetap terbawa.

Form transaksi memakai `.transaction-form`, `.form-section`, `.form-grid`, `.form-item-row`, `.form-summary`, dan `.form-actions`. Halaman detail memakai `.detail-card`, `.detail-meta`, `.detail-section`, dan `.detail-total`. Label field harus terhubung ke input; baris dinamis harus memberi nama dan `id` unik pada setiap item.

Dashboard membedakan angka **periode** dan **kondisi saat ini**. Gunakan `<x-ui.metric-card>` di dalam `.dashboard-metrics` atau `.report-metrics` untuk angka ringkasan. Laporan memakai `.report-filter-panel` untuk filter dan `.report-panel` untuk hasil; tampilkan jumlah hasil, keadaan kosong, dan pagination di dalam panel yang sama. Ekspor CSV tetap memakai parameter filter yang sedang aktif.

Untuk aksi yang perlu persetujuan pengguna, tambahkan `data-confirm-title`, `data-confirm-message`, dan `data-confirm-action` pada `<form>`. Gunakan `data-confirm-tone="danger"` untuk pembatalan, reversal, atau penonaktifan. Dialog bersama berada di `partials/confirm-dialog.blade.php` dan dijalankan oleh `public/js/confirm-dialog.js`; tombol Batal dan Esc menutupnya tanpa mengirim form.

Ukuran dasar teks tetap 15 px pada layar kecil. Fokus keyboard ditandai garis biru pada tautan, tombol, dan field. Gunakan label yang terhubung ke `id` field agar formulir tetap mudah dipakai.

## Navigasi

Menu utama di `resources/views/partials/sidebar.blade.php` dibagi menurut pekerjaan: Ringkasan, Operasional, Data Master, serta Keuangan & Laporan. Link owner hanya tampil untuk owner; route tetap dilindungi middleware. Pada layar kecil, tombol **Menu** membuka dan menutup kelompok menu. Layout utama ada di `resources/views/layouts/app.blade.php`, termasuk tautan **Lewati navigasi** untuk pengguna keyboard.

Pada layar kecil, tombol **Menu** dapat dibuka dengan Enter dan ditutup dengan Esc; fokus kembali ke tombol Menu. Esc pada dialog konfirmasi tetap menutup dialog. Tabel lebar memakai `.table-responsive` agar halaman 360 px tidak melebar keluar layar.

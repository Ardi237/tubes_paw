@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
    <div class="page-header">
        <div>
            <h1>Kartu Stok Barang</h1>
            <p>Riwayat seluruh pergerakan stok masuk dan keluar.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
    </div>

    <div class="card">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Dari tanggal</label>
                <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
            </div>
            <div class="form-group">
                <label for="end_date">Sampai tanggal</label>
                <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
            </div>
            <div class="form-group">
                <label for="search">Pencarian</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Kode, barang, referensi">
            </div>
            <div class="form-group">
                <label for="source_type">Sumber</label>
                <select id="source_type" name="source_type">
                    <option value="">Semua sumber</option>
                    @foreach(['PURCHASE' => 'Pembelian', 'SALE' => 'Penjualan', 'ADJUSTMENT' => 'Penyesuaian'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['source_type'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('inventory.stock-export', array_filter($filters)) }}">Ekspor CSV</a>
        </form>
    </div>

    <div class="card table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Nama Barang</th>
                    <th>Sumber</th>
                    <th>Referensi</th>
                    <th>Stok Sebelum</th>
                    <th>Stok Masuk</th>
                    <th>Stok Keluar</th>
                    <th>Stok Sesudah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $item)
                    <tr>
                        <td>{{ $item->created_at }}</td>
                        <td>{{ $item->product_name ?? '-' }}</td>
                        <td>{{ $item->source_type }}</td>
                        <td>{{ $item->sales_number ?? $item->purchase_number ?? '-' }}</td>
                        <td>{{ $item->stock_before }}</td>
                        <td>{{ $item->stock_in }}</td>
                        <td>{{ $item->stock_out }}</td>
                        <td>{{ $item->stock_after }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Belum ada riwayat pergerakan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $movements->links() }}
@endsection

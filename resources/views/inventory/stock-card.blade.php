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

    <div class="card report-filter-panel">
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
            <div class="report-filter-actions">
                <button type="submit" class="btn">Tampilkan</button>
                <a class="btn btn-secondary" href="{{ route('inventory.stock-card') }}">Reset</a>
                <a class="btn btn-secondary" href="{{ route('inventory.stock-export', array_filter($filters)) }}">Ekspor CSV</a>
            </div>
        </form>
    </div>

    <div class="card report-panel">
        <div class="report-panel-header"><h2>Pergerakan Stok</h2><p>Barang masuk dan keluar sesuai filter yang dipilih.</p></div>
        <x-ui.list-summary :paginator="$movements" name="pergerakan" />
        @if($movements->isEmpty())
            <div class="list-empty">Belum ada riwayat pergerakan stok.</div>
        @else
        <div class="table-responsive"><table class="data-table">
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
                @foreach ($movements as $item)
                    <tr>
                        <td>{{ $item->created_at }}</td>
                        <td>{{ $item->product_name ?? '-' }}</td>
                        <td>{{ $item->source_type }}</td>
                        <td>{{ $item->sales_number ?? $item->purchase_number ?? '-' }}</td>
                        <td class="cell-number">{{ $item->stock_before }}</td>
                        <td class="cell-number">{{ $item->stock_in }}</td>
                        <td class="cell-number">{{ $item->stock_out }}</td>
                        <td class="cell-number">{{ $item->stock_after }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @endif
        @if($movements->hasPages())
            <div class="list-pagination">{{ $movements->onEachSide(1)->links('pagination.list') }}</div>
        @endif
    </div>
@endsection

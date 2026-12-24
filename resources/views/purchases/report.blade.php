@extends('layouts.app')

@section('title', 'Laporan Pembelian')

@section('content')
<div class="page-header">
    <div>
        <h1>Laporan Pembelian</h1>
        <p>Rekap pembelian yang sudah diposting.</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Kembali ke Pembelian</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('purchases.report') }}" class="filter-form">
        <div class="form-group">
            <label for="start_date">Dari tanggal</label>
            <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
        </div>
        <div class="form-group">
            <label for="end_date">Sampai tanggal</label>
            <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
        </div>
        <div class="form-group">
            <label for="search">Nomor pembelian</label>
            <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nomor pembelian">
        </div>
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id">
                <option value="">Semua supplier</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->supplier_id }}" @selected($filters['supplier_id'] === (int) $supplier->supplier_id)>{{ $supplier->supplier_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="sort">Urutkan</label>
            <select id="sort" name="sort">
                <option value="date_desc" @selected($filters['sort'] === 'date_desc')>Tanggal terbaru</option>
                <option value="date_asc" @selected($filters['sort'] === 'date_asc')>Tanggal terlama</option>
                <option value="total_desc" @selected($filters['sort'] === 'total_desc')>Total tertinggi</option>
                <option value="total_asc" @selected($filters['sort'] === 'total_asc')>Total terendah</option>
            </select>
        </div>
        <button type="submit" class="btn">Tampilkan</button>
        <a href="{{ route('purchases.report') }}" class="btn btn-secondary">Reset</a>
        <a href="{{ route('purchases.report-export', array_filter($filters, fn ($value) => $value !== null && $value !== '')) }}" class="btn btn-secondary">Ekspor CSV</a>
    </form>

    <div class="stats-grid">
        <div>
            <small>Jumlah pembelian posted</small>
            <div class="metric-value">{{ $summary->purchase_count }}</div>
        </div>
        <div>
            <small>Total pembelian</small>
            <div class="metric-value">Rp {{ number_format((float) $summary->total_purchases, 2, ',', '.') }}</div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nomor Pembelian</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Jumlah Jenis Barang</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $item)
                    <tr>
                        <td>{{ $item->purchase_number }}</td>
                        <td>{{ $item->purchase_date }}</td>
                        <td>{{ $item->supplier_name }}</td>
                        <td>{{ $item->goods_count }}</td>
                        <td>Rp {{ number_format((float) $item->total_amount, 2, ',', '.') }}</td>
                        <td><a class="text-link" href="{{ route('purchases.show', $item->purchase_id) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Belum ada pembelian posted yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $reports->links() }}
@endsection

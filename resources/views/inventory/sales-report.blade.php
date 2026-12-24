@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="page-header">
    <div><h1>Laporan Penjualan</h1><p>Rekap transaksi penjualan posted berdasarkan periode.</p></div>
    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('inventory.product-sales-report', ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}">Statistik per Produk</a>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
    </div>
</div>

<div class="card report-filter-panel">
    <form method="GET" action="{{ route('inventory.sales-report') }}" class="filter-form">
        <div class="form-group"><label for="start_date">Dari tanggal</label><input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}"></div>
        <div class="form-group"><label for="end_date">Sampai tanggal</label><input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}"></div>
        <div class="form-group"><label for="search">Pencarian</label><input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor, petugas, keterangan"></div>
        <div class="report-filter-actions">
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('inventory.sales-report') }}">Reset</a>
            <a class="btn btn-secondary" href="{{ route('inventory.sales-export', array_filter($filters)) }}">Ekspor CSV</a>
        </div>
    </form>
</div>

<div class="report-metrics">
    <x-ui.metric-card label="Jumlah Transaksi" note="Penjualan posted">{{ number_format((int) $summary->transaction_count, 0, ',', '.') }}</x-ui.metric-card>
    <x-ui.metric-card label="Total Penjualan">Rp {{ number_format((float) $summary->total_sales, 0, ',', '.') }}</x-ui.metric-card>
</div>

<div class="card report-panel">
    <div class="report-panel-header"><h2>Daftar Penjualan</h2><p>Hasil sesuai periode dan pencarian di atas.</p></div>
    <x-ui.list-summary :paginator="$reports" name="penjualan" />
    @if($reports->isEmpty())
        <div class="list-empty">Belum ada data penjualan posted yang cocok dengan filter.</div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th scope="col">Nomor Penjualan</th><th scope="col">Tanggal</th><th scope="col">Petugas</th><th scope="col">Jumlah Item</th><th scope="col">Total Penjualan</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @foreach($reports as $item)
                        <tr>
                            <td>{{ $item->sales_number }}</td>
                            <td>{{ $item->sales_date }}</td>
                            <td>{{ $item->username }}</td>
                            <td class="cell-number">{{ $item->total_items }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $item->total_amount, 0, ',', '.') }}</td>
                            <td><a class="text-link" href="{{ route('sales.show', $item->sales_id) }}">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if($reports->hasPages())
        <div class="list-pagination">{{ $reports->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

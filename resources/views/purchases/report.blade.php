@extends('layouts.app')

@section('title', 'Laporan Pembelian')

@section('content')
<div class="page-header">
    <div><h1>Laporan Pembelian</h1><p>Rekap pembelian yang sudah diposting.</p></div>
    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Kembali ke Pembelian</a>
</div>

<div class="card report-filter-panel">
    <form method="GET" action="{{ route('purchases.report') }}" class="filter-form">
        <div class="form-group"><label for="start_date">Dari tanggal</label><input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}"></div>
        <div class="form-group"><label for="end_date">Sampai tanggal</label><input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}"></div>
        <div class="form-group"><label for="search">Nomor pembelian</label><input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nomor pembelian"></div>
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id">
                <option value="">Semua supplier</option>
                @foreach($suppliers as $supplier)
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
        <div class="report-filter-actions">
            <button type="submit" class="btn">Tampilkan</button>
            <a href="{{ route('purchases.report') }}" class="btn btn-secondary">Reset</a>
            <a href="{{ route('purchases.report-export', array_filter($filters, fn ($value) => $value !== null && $value !== '') ) }}" class="btn btn-secondary">Ekspor CSV</a>
        </div>
    </form>
</div>

<div class="report-metrics">
    <x-ui.metric-card label="Jumlah Pembelian" note="Pembelian posted">{{ number_format((int) $summary->purchase_count, 0, ',', '.') }}</x-ui.metric-card>
    <x-ui.metric-card label="Total Pembelian">Rp {{ number_format((float) $summary->total_purchases, 2, ',', '.') }}</x-ui.metric-card>
</div>

<div class="card report-panel">
    <div class="report-panel-header"><h2>Daftar Pembelian</h2><p>Hasil sesuai filter yang dipilih.</p></div>
    <x-ui.list-summary :paginator="$reports" name="pembelian" />
    @if($reports->isEmpty())
        <div class="list-empty">Belum ada pembelian posted yang cocok dengan filter.</div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th scope="col">Nomor Pembelian</th><th scope="col">Tanggal</th><th scope="col">Supplier</th><th scope="col">Jenis Barang</th><th scope="col">Total</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @foreach($reports as $item)
                        <tr>
                            <td>{{ $item->purchase_number }}</td>
                            <td>{{ $item->purchase_date }}</td>
                            <td>{{ $item->supplier_name }}</td>
                            <td class="cell-number">{{ $item->goods_count }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $item->total_amount, 2, ',', '.') }}</td>
                            <td><a class="text-link" href="{{ route('purchases.show', $item->purchase_id) }}">Detail</a></td>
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

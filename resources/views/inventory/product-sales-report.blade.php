@extends('layouts.app')

@section('title', 'Statistik Penjualan per Produk')

@section('content')
<div class="page-header">
    <div><h1>Statistik Penjualan per Produk</h1><p>Unit, frekuensi, dan omzet dari penjualan posted.</p></div>
    <a class="btn btn-secondary" href="{{ route('inventory.sales-report', ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}">Kembali ke Laporan Penjualan</a>
</div>

<div class="card report-filter-panel">
    <form method="GET" action="{{ route('inventory.product-sales-report') }}" class="filter-form">
        <div class="form-group"><label for="start_date">Dari tanggal</label><input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}"></div>
        <div class="form-group"><label for="end_date">Sampai tanggal</label><input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}"></div>
        <div class="form-group">
            <label for="product_type">Jenis produk</label>
            <select id="product_type" name="product_type">
                <option value="">Semua jenis</option>
                <option value="goods" @selected($filters['product_type'] === 'goods')>Barang</option>
                <option value="service" @selected($filters['product_type'] === 'service')>Jasa</option>
            </select>
        </div>
        <div class="form-group">
            <label for="sort">Urutkan</label>
            <select id="sort" name="sort">
                <option value="revenue_desc" @selected($filters['sort'] === 'revenue_desc')>Omzet tertinggi</option>
                <option value="revenue_asc" @selected($filters['sort'] === 'revenue_asc')>Omzet terendah</option>
                <option value="frequency_desc" @selected($filters['sort'] === 'frequency_desc')>Paling sering terjual</option>
                <option value="units_desc" @selected($filters['sort'] === 'units_desc')>Unit terbanyak</option>
                <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A–Z</option>
            </select>
        </div>
        <div class="report-filter-actions">
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('inventory.product-sales-report') }}">Reset</a>
        </div>
    </form>
    <p class="report-note">Unit mengikuti satuan produk. Frekuensi menghitung transaksi berbeda; omzet memakai subtotal setelah diskon.</p>
</div>

<div class="card report-panel">
    <div class="report-panel-header"><h2>Penjualan per Produk</h2><p>Barang dan jasa yang terjual dalam periode terpilih.</p></div>
    <x-ui.list-summary :paginator="$products" name="produk" />
    @if($products->isEmpty())
        <div class="list-empty">Belum ada penjualan posted yang cocok dengan filter.</div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th scope="col">Kode</th><th scope="col">Produk</th><th scope="col">Jenis</th><th scope="col">Unit Terjual</th><th scope="col">Frekuensi Transaksi</th><th scope="col">Omzet Setelah Diskon</th></tr></thead>
                <tbody>
                    @foreach($products as $item)
                        <tr>
                            <td>{{ $item->product_code }}</td>
                            <td>
                                @if(auth()->user()->hak_akses === 'owner')
                                    <a class="text-link" href="{{ route('products.show', $item->product_id) }}">{{ $item->product_name }}</a>
                                @else
                                    {{ $item->product_name }}
                                @endif
                            </td>
                            <td>{{ $item->product_type === 'goods' ? 'Barang' : 'Jasa' }}</td>
                            <td class="cell-number">{{ number_format((int) $item->units_sold, 0, ',', '.') }}</td>
                            <td class="cell-number">{{ number_format((int) $item->sales_frequency, 0, ',', '.') }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $item->revenue, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if($products->hasPages())
        <div class="list-pagination">{{ $products->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

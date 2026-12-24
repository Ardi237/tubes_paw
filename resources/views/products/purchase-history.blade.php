@extends('layouts.app')

@section('title', 'Histori Harga Beli')

@section('content')
<div class="page-header">
    <div>
        <h1>Histori Harga Beli</h1>
        <p>Perbandingan harga dari pembelian yang sudah diposting.</p>
    </div>
    <a href="{{ $filters['product_id'] ? route('products.show', $filters['product_id']) : route('products.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<div class="card report-filter-panel">
    <form method="GET" action="{{ route('products.purchase-history') }}" class="filter-form">
        <div class="form-group">
            <label for="product_id">Barang</label>
            <select id="product_id" name="product_id">
                <option value="">Semua barang</option>
                @foreach($products as $product)
                    <option value="{{ $product->product_id }}" @selected($filters['product_id'] === (int) $product->product_id)>
                        {{ $product->product_code }} — {{ $product->product_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id">
                <option value="">Semua supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->supplier_id }}" @selected($filters['supplier_id'] === (int) $supplier->supplier_id)>
                        {{ $supplier->supplier_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="start_date">Dari tanggal</label>
            <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
        </div>
        <div class="form-group">
            <label for="end_date">Sampai tanggal</label>
            <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
        </div>
        <div class="form-group">
            <label for="sort">Urutkan</label>
            <select id="sort" name="sort">
                <option value="date_desc" @selected($filters['sort'] === 'date_desc')>Tanggal terbaru</option>
                <option value="date_asc" @selected($filters['sort'] === 'date_asc')>Tanggal terlama</option>
                <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Harga beli tertinggi</option>
                <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Harga beli terendah</option>
            </select>
        </div>
        <div class="report-filter-actions">
            <button type="submit" class="btn">Tampilkan</button>
            <a href="{{ route('products.purchase-history') }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <p class="report-note">Harga beli adalah harga per satuan pembelian supplier. Harga per satuan dasar = harga beli ÷ konversi, ditampilkan hingga 4 angka desimal. Contoh: 1 rim = 500 lembar, maka satuan dasar adalah lembar.</p>
</div>

<div class="card report-panel">
    <div class="report-panel-header"><h2>Riwayat Harga Beli</h2><p>Hanya pembelian posted yang ditampilkan.</p></div>
    <x-ui.list-summary :paginator="$history" name="pembelian" />
    @if($history->isEmpty())
        <div class="list-empty">Belum ada pembelian posted yang cocok dengan filter.</div>
    @else
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nomor Pembelian</th>
                    <th>Barang</th>
                    <th>Supplier</th>
                    <th>Jumlah Dibeli</th>
                    <th>Konversi</th>
                    <th>Jumlah Satuan Dasar</th>
                    <th>Harga Beli / Satuan Supplier</th>
                    <th>Harga / Satuan Dasar</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($history as $item)
                    <tr>
                        <td>{{ $item->purchase_date }}</td>
                        <td><a class="text-link" href="{{ route('purchases.show', $item->purchase_id) }}">{{ $item->purchase_number }}</a></td>
                        <td><a class="text-link" href="{{ route('products.show', $item->product_id) }}">{{ $item->product_name }}</a></td>
                        <td><a class="text-link" href="{{ route('suppliers.show', $item->supplier_id) }}">{{ $item->supplier_name }}</a></td>
                        <td class="cell-number">{{ $item->quantity }}</td>
                        <td class="cell-number">{{ $item->conversion_quantity }}</td>
                        <td class="cell-number">{{ $item->quantity * $item->conversion_quantity }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $item->purchase_price, 2, ',', '.') }}</td>
                        <td class="cell-number">
                            @if($item->conversion_quantity > 0)
                                Rp {{ number_format((float) $item->purchase_price / $item->conversion_quantity, 4, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="cell-number">Rp {{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if($history->hasPages())
        <div class="list-pagination">{{ $history->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

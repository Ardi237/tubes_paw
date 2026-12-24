@extends('layouts.app')

@section('title', 'Detail Produk')

@section('content')
<div class="page-header">
    <div>
        <h1>Detail Produk</h1>
        <p>{{ $product->product_name }}</p>
    </div>
    <div class="actions">
        <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
        <a href="{{ route('products.edit', $product) }}" class="btn">Edit Produk</a>
    </div>
</div>

<div class="card">
    <h2>Informasi Produk</h2>
    <div class="table-responsive">
        <table class="data-table">
            <tbody>
                <tr><th>Kode</th><td>{{ $product->product_code }}</td></tr>
                <tr><th>Nama</th><td>{{ $product->product_name }}</td></tr>
                <tr><th>Jenis</th><td>{{ $product->product_type === 'goods' ? 'Barang' : 'Jasa' }}</td></tr>
                <tr><th>Harga Jual</th><td>Rp {{ number_format((float) $product->selling_price, 2, ',', '.') }}</td></tr>
                <tr><th>Status</th><td><span class="status-badge {{ $product->is_active ? 'status-active' : 'status-inactive' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
                <tr><th>Deskripsi</th><td>{{ $product->description ?: '-' }}</td></tr>
            </tbody>
        </table>
    </div>
</div>

@if($product->product_type === 'goods')
    <div class="card">
        <div class="page-header">
            <h2>Stok Barang</h2>
            <a href="{{ route('products.purchase-history', ['product_id' => $product->product_id]) }}" class="btn btn-secondary">Histori Harga Beli</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Stok Saat Ini</th><th>Stok Minimum</th><th>Harga Modal Rata-rata</th><th>Status Barang</th></tr></thead>
                <tbody>
                    @forelse($product->goods as $good)
                        <tr>
                            <td>{{ $good->stock_quantity }}</td>
                            <td>{{ $good->minimum_stock }}</td>
                            <td>Rp {{ number_format((float) $good->average_cost, 2, ',', '.') }}</td>
                            <td>{{ $good->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Detail barang belum tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Supplier Terhubung</h2>
        <p>Harga berikut adalah harga mapping saat ini, bukan histori harga pembelian.</p>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Supplier</th><th>Kode Supplier</th><th>Harga Beli</th><th>Konversi</th><th>Minimum Order</th><th>Status Mapping</th></tr></thead>
                <tbody>
                    @forelse($product->goods->flatMap->goodsSuppliers as $mapping)
                        <tr>
                            <td>
                                @if($mapping->supplier)
                                    <a class="text-link" href="{{ route('suppliers.show', $mapping->supplier) }}">{{ $mapping->supplier->supplier_name }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $mapping->supplier_product_code ?: '-' }}</td>
                            <td>Rp {{ number_format((float) $mapping->purchase_price, 2, ',', '.') }}</td>
                            <td>{{ $mapping->conversion_quantity }}</td>
                            <td>{{ $mapping->minimum_order_quantity }}</td>
                            <td>{{ $mapping->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada supplier yang terhubung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card">
        <h2>Varian Jasa</h2>
        <p>Satuan: {{ $product->service?->unit_name ?: '-' }}</p>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Varian</th><th>Harga Jual</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($product->service?->serviceVariants ?? [] as $variant)
                        <tr>
                            <td>{{ $variant->variant_name }}</td>
                            <td>Rp {{ number_format((float) $variant->selling_price, 2, ',', '.') }}</td>
                            <td>{{ $variant->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Belum ada varian jasa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

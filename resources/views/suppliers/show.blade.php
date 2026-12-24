@extends('layouts.app')

@section('title', 'Detail Supplier')

@section('content')
<div class="page-header">
    <div>
        <h1>Detail Supplier</h1>
        <p>{{ $supplier->supplier_name }}</p>
    </div>
    <div class="actions">
        <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Kembali</a>
        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn">Edit Supplier</a>
    </div>
</div>

<div class="card">
    <h2>Informasi Supplier</h2>
    <div class="table-responsive">
        <table class="data-table">
            <tbody>
                <tr><th>Kode</th><td>{{ $supplier->supplier_code }}</td></tr>
                <tr><th>Nama</th><td>{{ $supplier->supplier_name }}</td></tr>
                <tr><th>Kontak</th><td>{{ $supplier->contact_person ?: '-' }}</td></tr>
                <tr><th>Telepon</th><td>{{ $supplier->phone ?: '-' }}</td></tr>
                <tr><th>Email</th><td>{{ $supplier->email ?: '-' }}</td></tr>
                <tr><th>Alamat</th><td>{{ $supplier->address ?: '-' }}</td></tr>
                <tr><th>Status</th><td><span class="status-badge {{ $supplier->is_active ? 'status-active' : 'status-inactive' }}">{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Barang Terhubung</h2>
    <p>Harga beli yang tampil adalah harga mapping saat ini.</p>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Barang</th><th>Kode dari Supplier</th><th>Harga Beli</th><th>Konversi</th><th>Minimum Order</th><th>Status Mapping</th></tr></thead>
            <tbody>
                @forelse($supplier->goodsSuppliers as $mapping)
                    <tr>
                        <td>
                            @if($mapping->good?->product)
                                <a class="text-link" href="{{ route('products.show', $mapping->good->product) }}">{{ $mapping->good->product->product_name }}</a>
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
                    <tr><td colspan="6" class="empty-state">Belum ada barang yang terhubung.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="page-header">
        <div>
            <h2>Riwayat Pembelian Terbaru</h2>
            <p>Menampilkan lima pembelian terbaru, termasuk draft dan pembelian yang dibatalkan.</p>
        </div>
        <a href="{{ route('purchases.index', ['supplier_id' => $supplier->supplier_id]) }}" class="btn btn-secondary">Lihat Semua Pembelian</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($recentPurchases as $purchase)
                    <tr>
                        <td>{{ $purchase->purchase_number }}</td>
                        <td>{{ $purchase->purchase_date->format('d-m-Y H:i') }}</td>
                        <td>Rp {{ number_format((float) $purchase->total_amount, 2, ',', '.') }}</td>
                        <td>{{ ucfirst($purchase->status) }}</td>
                        <td><a class="text-link" href="{{ route('purchases.show', $purchase) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Belum ada pembelian dari supplier ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

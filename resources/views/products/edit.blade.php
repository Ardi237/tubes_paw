@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
<div class="page-header">
    <div><h1>Edit Produk</h1><p>Perbarui informasi {{ $product->product_type === 'goods' ? 'barang' : 'jasa' }} ini.</p></div>
    <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('products.update', $product->product_id) }}" class="card transaction-form">
    @csrf
    @method('PUT')
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Produk</h2></div></div>
        <div class="form-grid">
            <div class="form-group">
                <label for="product_code">Kode Produk</label>
                <input id="product_code" type="text" name="product_code" value="{{ old('product_code', $product->product_code) }}" maxlength="20" required>
            </div>
            <div class="form-group">
                <label for="product_name">Nama Produk</label>
                <input id="product_name" type="text" name="product_name" value="{{ old('product_name', $product->product_name) }}" required>
            </div>
            <div class="form-group">
                <label for="product_type_display">Jenis Produk</label>
                <input id="product_type_display" type="text" value="{{ $product->product_type === 'goods' ? 'Barang' : 'Jasa' }}" disabled>
            </div>
            <div class="form-group">
                <label for="selling_price">Harga Jual</label>
                <input id="selling_price" type="number" name="selling_price" min="0" step="0.01" value="{{ old('selling_price', $product->selling_price) }}" required>
            </div>
            @if($product->product_type === 'goods')
                <div class="form-group">
                    <label for="minimum_stock">Stok Minimum</label>
                    <input id="minimum_stock" type="number" name="minimum_stock" min="0" value="{{ old('minimum_stock', $product->goods->first()?->minimum_stock ?? 0) }}">
                    <small class="form-hint">Stok sekarang: {{ $product->goods->first()?->stock_quantity ?? 0 }}</small>
                </div>
            @else
                <div class="form-group">
                    <label for="unit_name">Satuan Jasa</label>
                    <input id="unit_name" type="text" name="unit_name" maxlength="30" value="{{ old('unit_name', $product->service->unit_name ?? '') }}" required>
                </div>
            @endif
            <div class="form-group form-field-wide">
                <label for="product_description">Deskripsi</label>
                <textarea id="product_description" name="description">{{ old('description', $product->description) }}</textarea>
            </div>
            <label class="checkbox-field form-field-wide">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
                Produk aktif
            </label>
        </div>
    </section>
    <div class="form-actions">
        <button type="submit" class="btn">Simpan Perubahan</button>
        <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>

@if($product->product_type === 'service' && $product->service)
<div class="card transaction-form">
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Daftar Varian Jasa</h2></div></div>
        <div class="form-row-list">
            @foreach($product->service->serviceVariants as $variant)
                <div class="form-item-row">
                    <form method="POST" action="{{ route('products.variants.update', [$product->product_id, $variant->service_variant_id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="variant_name_{{ $variant->service_variant_id }}">Nama Varian</label>
                                <input id="variant_name_{{ $variant->service_variant_id }}" type="text" name="variant_name" value="{{ $variant->variant_name }}" required>
                            </div>
                            <div class="form-group">
                                <label for="variant_price_{{ $variant->service_variant_id }}">Harga Varian</label>
                                <input id="variant_price_{{ $variant->service_variant_id }}" type="number" name="selling_price" min="0" step="0.01" value="{{ $variant->selling_price }}" required>
                            </div>
                            <label class="checkbox-field form-field-wide">
                                <input type="checkbox" name="is_active" value="1" @checked($variant->is_active)>
                                Aktif
                            </label>
                        </div>
                        <div class="form-actions"><button class="btn" type="submit">Perbarui Varian</button></div>
                    </form>
                    @if($variant->is_active)
                        <form method="POST" action="{{ route('products.variants.destroy', [$product->product_id, $variant->service_variant_id]) }}" class="inline-form" data-confirm-title="Nonaktifkan varian jasa?" data-confirm-message="{{ $variant->variant_name }} tidak dapat dipilih untuk penjualan baru. Riwayatnya tetap tersimpan." data-confirm-action="Ya, nonaktifkan" data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" type="submit">Nonaktifkan</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Tambah Varian Baru</h2></div></div>
        <form method="POST" action="{{ route('products.variants.store', $product->product_id) }}">
            @csrf
            <div class="form-grid">
                <div class="form-group"><label for="new_variant_name">Nama Varian</label><input id="new_variant_name" type="text" name="variant_name" required></div>
                <div class="form-group"><label for="new_variant_price">Harga Varian</label><input id="new_variant_price" type="number" name="selling_price" min="0" step="0.01" required></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn">Tambah Varian</button></div>
        </form>
    </section>
</div>
@endif
@endsection

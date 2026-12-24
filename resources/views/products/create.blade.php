@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
<div class="page-header">
    <div><h1>Tambah Produk Baru</h1><p>Isi informasi barang atau jasa yang akan dijual.</p></div>
    <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('products.store') }}" class="card transaction-form">
    @csrf
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Produk</h2></div></div>
        <div class="form-grid">
            <div class="form-group">
                <label for="product_code">Kode Produk</label>
                <input id="product_code" type="text" name="product_code" value="{{ old('product_code') }}" maxlength="20" required>
            </div>
            <div class="form-group">
                <label for="product_name">Nama Produk</label>
                <input id="product_name" type="text" name="product_name" value="{{ old('product_name') }}" required>
            </div>
            <div class="form-group">
                <label for="product_type">Jenis Produk</label>
                <select id="product_type" name="product_type" required>
                    <option value="">Pilih jenis</option>
                    <option value="goods" @selected(old('product_type') === 'goods')>Barang</option>
                    <option value="service" @selected(old('product_type') === 'service')>Jasa</option>
                </select>
            </div>
            <div class="form-group">
                <label for="selling_price">Harga Jual</label>
                <input id="selling_price" type="number" name="selling_price" min="0" step="0.01" value="{{ old('selling_price', 0) }}" required>
            </div>
            <div id="goods_field" class="form-group" style="display:none;">
                <label for="minimum_stock">Stok Minimum</label>
                <input id="minimum_stock" type="number" name="minimum_stock" min="0" value="{{ old('minimum_stock', 0) }}">
                <small class="form-hint">Stok awal produk otomatis dimulai dari nol.</small>
            </div>
            <div id="service_field" class="form-group" style="display:none;">
                <label for="unit_name">Satuan Jasa</label>
                <input id="unit_name" type="text" name="unit_name" maxlength="30" value="{{ old('unit_name') }}" placeholder="Contoh: lembar, halaman, paket">
            </div>
            <div class="form-group form-field-wide">
                <label for="product_description">Deskripsi</label>
                <textarea id="product_description" name="description">{{ old('description') }}</textarea>
            </div>
            <label class="checkbox-field form-field-wide">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', 1))>
                Produk aktif
            </label>
        </div>
    </section>
    <div class="form-actions">
        <button type="submit" class="btn">Simpan Produk</button>
        <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>

@push('scripts')
<script>
    const productType = document.getElementById('product_type');
    const goodsField = document.getElementById('goods_field');
    const serviceField = document.getElementById('service_field');

    function toggleProductFields() {
        goodsField.style.display = productType.value === 'goods' ? 'block' : 'none';
        serviceField.style.display = productType.value === 'service' ? 'block' : 'none';
    }

    productType.addEventListener('change', toggleProductFields);
    toggleProductFields();
</script>
@endpush
@endsection

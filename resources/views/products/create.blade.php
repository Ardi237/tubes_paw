
@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')

<div class="card">

    <h2>Tambah Produk Baru</h2>

    <form method="POST" action="{{ route('products.store') }}">

        @csrf

        <label>Kode Produk</label>
        <input type="text"
               name="product_code"
               value="{{ old('product_code') }}"
               maxlength="20"
               required>

        <label>Nama Produk</label>
        <input type="text"
               name="product_name"
               value="{{ old('product_name') }}"
               required>

        <label>Jenis Produk</label>
        <select name="product_type" id="product_type" required>
            <option value="">Pilih jenis</option>
            <option value="goods" @selected(old('product_type') === 'goods')>
                Barang
            </option>
            <option value="service" @selected(old('product_type') === 'service')>
                Jasa
            </option>
        </select>

        <label>Deskripsi</label>
        <textarea name="description">{{ old('description') }}</textarea>

        <label>Harga Jual</label>
        <input type="number"
               name="selling_price"
               min="0"
               step="0.01"
               value="{{ old('selling_price', 0) }}"
               required>

        <div id="goods_field" style="display:none;">
            <label>Stok Minimum</label>
            <input type="number"
                   name="minimum_stock"
                   min="0"
                   value="{{ old('minimum_stock', 0) }}">
            <p>Stok awal produk otomatis dimulai dari nol.</p>
        </div>

        <div id="service_field" style="display:none;">
            <label>Satuan Jasa</label>
            <input type="text"
                   name="unit_name"
                   maxlength="30"
                   value="{{ old('unit_name') }}"
                   placeholder="Contoh: lembar, halaman, paket">
        </div>

        <label>
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   checked
                   style="width:auto;">
            Produk aktif
        </label>

        <br><br>

        <button type="submit" class="btn">
            Simpan Produk
        </button>

        <a href="{{ route('products.index') }}" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

<script>
    const productType = document.getElementById('product_type');
    const goodsField = document.getElementById('goods_field');
    const serviceField = document.getElementById('service_field');

    function toggleProductFields() {
        goodsField.style.display =
            productType.value === 'goods' ? 'block' : 'none';

        serviceField.style.display =
            productType.value === 'service' ? 'block' : 'none';
    }

    productType.addEventListener('change', toggleProductFields);
    toggleProductFields();
</script>

@endsection

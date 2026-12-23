
@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')

<div class="card">

    <h2>Edit Produk</h2>

    <form method="POST"
          action="{{ route('products.update', $product->product_id) }}">

        @csrf
        @method('PUT')

        <label>Kode Produk</label>
        <input type="text"
               name="product_code"
               value="{{ old('product_code', $product->product_code) }}"
               maxlength="20"
               required>

        <label>Nama Produk</label>
        <input type="text"
               name="product_name"
               value="{{ old('product_name', $product->product_name) }}"
               required>

        <label>Jenis Produk</label>
        <input type="text"
               value="{{ $product->product_type === 'goods' ? 'Barang' : 'Jasa' }}"
               disabled>

        <label>Deskripsi</label>
        <textarea name="description">{{ old('description', $product->description) }}</textarea>

        <label>Harga Jual</label>
        <input type="number"
               name="selling_price"
               min="0"
               step="0.01"
               value="{{ old('selling_price', $product->selling_price) }}"
               required>

        @if($product->product_type === 'goods')

            <label>Stok Minimum</label>
            <input type="number"
                   name="minimum_stock"
                   min="0"
                   value="{{ old('minimum_stock', $product->goods->first()?->minimum_stock ?? 0) }}">

            <p>
                Stok sekarang:
                {{ $product->goods->first()?->stock_quantity ?? 0 }}
            </p>

        @else

            <label>Satuan Jasa</label>
            <input type="text"
                   name="unit_name"
                   maxlength="30"
                   value="{{ old('unit_name', $product->service->unit_name ?? '') }}"
                   required>

        @endif

        <label>
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   style="width:auto;"
                   @checked($product->is_active)>
            Produk aktif
        </label>

        <br><br>

        <button type="submit" class="btn">
            Simpan Perubahan
        </button>

        <a href="{{ route('products.index') }}" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

@if($product->product_type === 'service' && $product->service)

<div class="card">

    <h2>Daftar Varian Jasa</h2>

    @foreach($product->service->serviceVariants as $variant)

        <form method="POST"
              action="{{ route('products.variants.update', [$product->product_id, $variant->service_variant_id]) }}"
              style="margin-bottom:20px;">

            @csrf
            @method('PUT')

            <label>Nama Varian</label>
            <input type="text"
                   name="variant_name"
                   value="{{ $variant->variant_name }}"
                   required>

            <label>Harga Varian</label>
            <input type="number"
                   name="selling_price"
                   min="0"
                   step="0.01"
                   value="{{ $variant->selling_price }}"
                   required>

            <label>
                <input type="checkbox"
                       name="is_active"
                       value="1"
                       style="width:auto;"
                       @checked($variant->is_active)>
                Aktif
            </label>

            <br><br>

            <button class="btn" type="submit">Perbarui Varian</button>
        </form>

        @if($variant->is_active)
            <form method="POST"
                  action="{{ route('products.variants.destroy', [$product->product_id, $variant->service_variant_id]) }}"
                  class="inline-form"
                  onsubmit="return confirm('Nonaktifkan varian ini?')">
                @csrf
                @method('DELETE')

                <button class="btn btn-danger" type="submit">
                    Nonaktifkan
                </button>
            </form>
        @endif

    @endforeach

    <hr>

    <h3>Tambah Varian Baru</h3>

    <form method="POST"
          action="{{ route('products.variants.store', $product->product_id) }}">

        @csrf

        <label>Nama Varian</label>
        <input type="text" name="variant_name" required>

        <label>Harga Varian</label>
        <input type="number"
               name="selling_price"
               min="0"
               step="0.01"
               required>

        <br><br>

        <button type="submit" class="btn">Tambah Varian</button>

    </form>

</div>

@endif

@endsection

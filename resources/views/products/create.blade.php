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
                <input id="product_name" type="text" name="product_name" value="{{ old('product_name') }}" maxlength="100" required>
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
            <div id="similar_products" class="form-group form-field-wide" aria-live="polite" hidden>
                <span>Produk yang mungkin serupa</span>
                <ul id="similar_products_list"></ul>
                <small class="form-hint">Periksa produk yang sudah tersedia sebelum menambah produk baru.</small>
            </div>
            <div id="goods_link_field" class="form-group form-field-wide" style="display:none;">
                <label for="goods_id">Data Barang</label>
                <select id="goods_id" name="goods_id">
                    <option value="">Buat barang baru</option>
                    @foreach($availableGoods as $good)
                        @php($supplierName = $good->goodsSuppliers->first(fn ($mapping) => filled($mapping->supplier_product_name))?->supplier_product_name)
                        <option value="{{ $good->goods_id }}" data-minimum-stock="{{ $good->minimum_stock }}" data-stock="{{ $good->stock_quantity }}" data-cost="{{ $good->average_cost }}" @selected((string) old('goods_id') === (string) $good->goods_id)>
                            Barang #{{ $good->goods_id }}{{ $supplierName ? ' — '.$supplierName : '' }} · Stok {{ $good->stock_quantity }}
                        </option>
                    @endforeach
                </select>
                <small id="goods_link_hint" class="form-hint">
                    @if($availableGoods->isEmpty())
                        Semua barang yang tersedia sudah terhubung ke produk. Pilihan ini membuat barang baru.
                    @else
                        Pilih barang yang belum terhubung ke produk, atau buat barang baru.
                    @endif
                </small>
            </div>
            <div id="goods_field" class="form-group" style="display:none;">
                <label for="minimum_stock">Stok Minimum</label>
                <input id="minimum_stock" type="number" name="minimum_stock" min="0" value="{{ old('minimum_stock', 0) }}">
                <small id="stock_hint" class="form-hint">Stok barang baru dimulai dari nol.</small>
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
    const goodsLinkField = document.getElementById('goods_link_field');
    const goodsSelect = document.getElementById('goods_id');
    const minimumStock = document.getElementById('minimum_stock');
    const unitName = document.getElementById('unit_name');
    const stockHint = document.getElementById('stock_hint');
    const nameInput = document.getElementById('product_name');
    const codeInput = document.getElementById('product_code');
    const similarProducts = document.getElementById('similar_products');
    const similarProductsList = document.getElementById('similar_products_list');
    let suggestionTimer;
    let suggestionRequest;
    let suggestionVersion = 0;

    function toggleProductFields() {
        goodsField.style.display = productType.value === 'goods' ? 'block' : 'none';
        serviceField.style.display = productType.value === 'service' ? 'block' : 'none';
        goodsLinkField.style.display = productType.value === 'goods' ? 'block' : 'none';
        goodsSelect.disabled = productType.value !== 'goods';
        minimumStock.disabled = productType.value !== 'goods';
        minimumStock.required = productType.value === 'goods';
        unitName.disabled = productType.value !== 'service';
        unitName.required = productType.value === 'service';
    }

    function updateStockHint() {
        const option = goodsSelect.selectedOptions[0];
        stockHint.textContent = goodsSelect.value
            ? `Stok ${option.dataset.stock} dan harga modal Rp ${Number(option.dataset.cost).toLocaleString('id-ID')} tetap dipertahankan.`
            : 'Stok barang baru dimulai dari nol.';
    }

    function scheduleSuggestions() {
        clearTimeout(suggestionTimer);
        suggestionRequest?.abort();
        const version = ++suggestionVersion;
        similarProducts.hidden = true;
        similarProductsList.replaceChildren();
        const term = nameInput.value.trim() || codeInput.value.trim();
        if (term.length < 2) return;

        suggestionTimer = setTimeout(async () => {
            suggestionRequest = new AbortController();
            const params = new URLSearchParams({ q: term });
            if (productType.value) params.set('type', productType.value);

            try {
                const response = await fetch(@json(route('products.suggestions')) + '?' + params, {
                    headers: { Accept: 'application/json' },
                    signal: suggestionRequest.signal,
                });
                if (!response.ok || version !== suggestionVersion) return;
                const products = await response.json();
                if (version !== suggestionVersion) return;
                for (const product of products) {
                    const item = document.createElement('li');
                    const link = document.createElement('a');
                    link.className = 'text-link';
                    link.href = product.url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.textContent = `${product.code} — ${product.name}${product.active ? '' : ' (nonaktif)'}`;
                    item.append(link);
                    similarProductsList.append(item);
                }
                similarProducts.hidden = products.length === 0;
            } catch (error) {
                similarProducts.hidden = true;
            }
        }, 300);
    }

    goodsSelect.addEventListener('change', () => {
        minimumStock.value = goodsSelect.value ? goodsSelect.selectedOptions[0].dataset.minimumStock : 0;
        updateStockHint();
    });
    productType.addEventListener('change', () => {
        toggleProductFields();
        scheduleSuggestions();
    });
    nameInput.addEventListener('input', scheduleSuggestions);
    codeInput.addEventListener('input', scheduleSuggestions);
    toggleProductFields();
    updateStockHint();
    scheduleSuggestions();
</script>
@endpush
@endsection

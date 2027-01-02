@php($selectedMapping = $goodsSuppliers->firstWhere('goods_supplier_id', $row['goods_supplier_id'] ?? null))
<div class="purchase-row form-item-row">
    <div class="form-grid">
        <div class="form-group">
            <label for="purchase-supplier-{{ $index }}">Supplier</label>
            <select id="purchase-supplier-{{ $index }}" class="supplier-select">
                <option value="">Semua supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->supplier_id }}" @selected($selectedMapping?->supplier_id == $supplier->supplier_id)>{{ $supplier->supplier_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="purchase-search-{{ $index }}">Cari Barang</label>
            <input id="purchase-search-{{ $index }}" type="search" class="item-search" placeholder="Nama atau kode barang" autocomplete="off">
        </div>
        <div class="form-group form-field-wide">
            <label for="purchase-item-{{ $index }}">Barang dan Supplier</label>
            <select id="purchase-item-{{ $index }}" class="mapping-select" name="details[{{ $index }}][goods_supplier_id]" required>
                <option value="">Pilih barang</option>
                @foreach($goodsSuppliers as $mapping)
                    <option value="{{ $mapping->goods_supplier_id }}" data-supplier-id="{{ $mapping->supplier_id }}"
                            data-supplier-name="{{ $mapping->supplier->supplier_name }}" data-price="{{ $mapping->purchase_price }}"
                            data-minimum="{{ $mapping->minimum_order_quantity }}" data-conversion="{{ $mapping->conversion_quantity }}"
                            data-purchase-unit="{{ $mapping->purchase_unit_name ?? 'satuan supplier' }}" data-stock-unit="{{ $mapping->stock_unit_name ?? 'satuan stok' }}"
                            data-search="{{ $mapping->good->product->product_code.' '.$mapping->good->product->product_name.' '.$mapping->supplier_product_code }}"
                            @selected(($row['goods_supplier_id'] ?? '') == $mapping->goods_supplier_id)>
                        {{ $mapping->good->product->product_name }} — {{ $mapping->supplier->supplier_name }} — Rp {{ number_format((float) $mapping->purchase_price, 2, ',', '.') }} / {{ $mapping->purchase_unit_name ?? 'satuan supplier' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="purchase-quantity-{{ $index }}">Jumlah Pembelian</label>
            <input id="purchase-quantity-{{ $index }}" type="number" class="quantity-input" name="details[{{ $index }}][quantity]" min="1" max="1000000" step="1" value="{{ $row['quantity'] ?? 1 }}" required>
        </div>
        <div class="form-group">
            <label for="purchase-price-{{ $index }}">Harga per Satuan Supplier</label>
            <input id="purchase-price-{{ $index }}" type="number" class="price-input" name="details[{{ $index }}][purchase_price]" min="0" max="9999999999999.99" step="0.01" value="{{ $row['purchase_price'] ?? '' }}" placeholder="Harga dari supplier">
        </div>
    </div>
    <p class="conversion-hint form-hint"></p>
    <div class="form-actions"><strong class="subtotal">Rp 0,00</strong><button type="button" class="btn btn-danger remove-row">Hapus Barang</button></div>
</div>

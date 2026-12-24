
@php
    $detailRows = old('details');
    $detailRows = is_array($detailRows) && count($detailRows) > 0
        ? array_values($detailRows)
        : [['goods_supplier_id' => '', 'quantity' => 1, 'purchase_price' => '']];
@endphp

@extends('layouts.app')

@section('title', 'Input Pembelian')

@section('content')

<div class="page-header">
    <div>
        <h1>Input Pembelian Barang</h1>
        <p>Pembelian disimpan sebagai draft. Stok dan saldo berubah setelah posting.</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('purchases.store') }}" class="card transaction-form">

        @csrf

        <section class="form-section">
            <div class="form-section-heading"><div><h2>Informasi Pembelian</h2><p>Pilih supplier dan tanggal pembelian.</p></div></div>
            <div class="form-grid">
        <div class="form-group">
        <label for="supplier_id">Supplier</label>

        <select name="supplier_id" id="supplier_id" required>

            <option value="">Pilih Supplier</option>

            @foreach($suppliers as $supplier)

                <option value="{{ $supplier->supplier_id }}" @selected(old('supplier_id') == $supplier->supplier_id)>
                    {{ $supplier->supplier_name }}
                </option>

            @endforeach

        </select>
        </div>

        <div class="form-group">
        <label for="purchase_date">Tanggal Pembelian</label>

        <input id="purchase_date" type="datetime-local"
               name="purchase_date"
               value="{{ old('purchase_date', now()->format('Y-m-d\TH:i')) }}"
               required>
        </div>

        <div class="form-group form-field-wide">
        <label for="purchase_notes">Catatan</label>

        <textarea id="purchase_notes" name="notes"
                  placeholder="Catatan pembelian (opsional)">{{ old('notes') }}</textarea>
        </div>
            </div>
        </section>

        <section class="form-section">
            <div class="form-section-heading">
                <div><h2>Detail Barang</h2><p>Pilih barang yang terhubung dengan supplier di atas.</p></div>
                <button type="button" id="add_item" class="btn btn-secondary">Tambah Barang</button>
            </div>

        <div id="purchase_items" class="form-row-list">

            @foreach($detailRows as $index => $row)
            <div class="purchase-row form-item-row">

                <div class="form-group purchase-item-field">
                <label for="purchase-item-{{ $index }}">Barang Supplier</label>

                <select id="purchase-item-{{ $index }}" name="details[{{ $index }}][goods_supplier_id]"
                        class="mapping-select"
                        required>

                    <option value="">Pilih barang</option>

                    @foreach($goodsSuppliers as $mapping)

                        <option
                            value="{{ $mapping->goods_supplier_id }}"
                            data-supplier-id="{{ $mapping->supplier_id }}"
                            data-price="{{ $mapping->purchase_price }}"
                            data-minimum="{{ $mapping->minimum_order_quantity }}"
                            @selected(($row['goods_supplier_id'] ?? '') == $mapping->goods_supplier_id)
                        >
                            {{ $mapping->good->product->product_name }}
                            -
                            {{ $mapping->supplier->supplier_name }}
                            (Rp {{ number_format((float) $mapping->purchase_price, 0, ',', '.') }})
                        </option>

                    @endforeach

                </select>
                </div>

                <div class="form-group">
                <label for="purchase-quantity-{{ $index }}">Jumlah Pembelian</label>

                <input id="purchase-quantity-{{ $index }}" type="number"
                       name="details[{{ $index }}][quantity]"
                       class="quantity-input"
                       min="1"
                       value="{{ $row['quantity'] ?? 1 }}"
                       required>
                </div>

                <div class="form-group">
                <label for="purchase-price-{{ $index }}">Harga Beli per Satuan Supplier</label>

                <input id="purchase-price-{{ $index }}" type="number"
                       name="details[{{ $index }}][purchase_price]"
                       class="price-input"
                       min="0"
                       step="0.01"
                       value="{{ $row['purchase_price'] ?? '' }}"
                       placeholder="Kosongkan untuk memakai harga supplier">
                </div>

                <button type="button"
                        class="btn btn-secondary remove-row">
                    Hapus Barang
                </button>

                <p class="row-subtotal">
                    Subtotal:
                    <strong class="subtotal">Rp 0</strong>
                </p>

            </div>
            @endforeach

        </div>

        </section>

        <div class="form-summary">
            <small>Total Pembelian:</small>
            <strong id="grand_total">Rp 0</strong>
            <small>Total resmi dihitung ulang saat draft disimpan.</small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Simpan Draft Pembelian</button>
            <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Batal</a>
        </div>
</form>

@push('scripts')
<script>
    const purchaseItems = document.getElementById('purchase_items');
    const supplierSelect = document.getElementById('supplier_id');
    const addButton = document.getElementById('add_item');

    let rowIndex = {{ count($detailRows) }};

    function filterSupplierOptions() {

        const supplierId = supplierSelect.value;

        document.querySelectorAll('.mapping-select').forEach(select => {

            Array.from(select.options).forEach(option => {

                if (!option.value) return;

                option.hidden =
                    option.dataset.supplierId !== supplierId;

                option.disabled = option.hidden;

                if (option.hidden && option.selected) {
                    select.value = '';
                }
            });
        });

    }

    function calculateTotal() {

        let grandTotal = 0;

        document.querySelectorAll('.purchase-row').forEach(row => {

            const quantity =
                Number(row.querySelector('.quantity-input').value) || 0;

            const priceInput = row.querySelector('.price-input');

            const select = row.querySelector('.mapping-select');

            const selectedOption = select.selectedOptions[0];

            const defaultPrice = selectedOption?.value
                ? Number(selectedOption.dataset.price || 0)
                : 0;

            const enteredPrice = Number(priceInput.value);

            const price = priceInput.value === ''
                ? defaultPrice
                : (Number.isFinite(enteredPrice) ? enteredPrice : 0);

            const rawSubtotal = quantity * price;
            const subtotal = Number.isFinite(rawSubtotal) ? rawSubtotal : 0;

            row.querySelector('.subtotal').textContent =
                'Rp ' + subtotal.toLocaleString('id-ID');

            grandTotal += subtotal;
        });

        document.getElementById('grand_total').textContent =
            'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    function addRow() {

        const firstRow = document.querySelector('.purchase-row');

        const newRow = firstRow.cloneNode(true);

        newRow.querySelectorAll('input').forEach(input => {
            input.value = input.classList.contains('quantity-input') ? 1 : '';
        });

        newRow.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace(
                /details\[\d+\]/,
                'details[' + rowIndex + ']'
            );
        });

        newRow.querySelectorAll('[id]').forEach(field => {
            field.id = field.id.replace(/-\d+$/, '-' + rowIndex);
        });
        newRow.querySelectorAll('label[for]').forEach(label => {
            label.htmlFor = label.htmlFor.replace(/-\d+$/, '-' + rowIndex);
        });

        newRow.querySelector('.mapping-select').value = '';
        newRow.querySelector('.subtotal').textContent = 'Rp 0';

        purchaseItems.appendChild(newRow);

        rowIndex++;

        filterSupplierOptions();
        calculateTotal();
    }

    addButton.addEventListener('click', addRow);

    supplierSelect.addEventListener('change', filterSupplierOptions);

    purchaseItems.addEventListener('input', calculateTotal);

    purchaseItems.addEventListener('change', event => {

        if (event.target.matches('.mapping-select')) {
            calculateTotal();
        }

    });

    purchaseItems.addEventListener('click', event => {

        if (event.target.matches('.remove-row')) {

            const rows = document.querySelectorAll('.purchase-row');

            if (rows.length > 1) {
                event.target.closest('.purchase-row').remove();
                calculateTotal();
            }

        }

    });

    filterSupplierOptions();
    calculateTotal();
</script>
@endpush

@endsection

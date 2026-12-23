
@extends('layouts.app')

@section('title', 'Input Pembelian')

@section('content')

<div class="card">

    <h2>Input Pembelian Barang</h2>

    <form method="POST" action="{{ route('purchases.store') }}">

        @csrf

        <label>Supplier</label>

        <select name="supplier_id" id="supplier_id" required>

            <option value="">Pilih Supplier</option>

            @foreach($suppliers as $supplier)

                <option value="{{ $supplier->supplier_id }}">
                    {{ $supplier->supplier_name }}
                </option>

            @endforeach

        </select>

        <label>Tanggal Pembelian</label>

        <input type="datetime-local"
               name="purchase_date"
               value="{{ old('purchase_date', now()->format('Y-m-d\TH:i')) }}"
               required>

        <label>Catatan</label>

        <textarea name="notes"
                  placeholder="Catatan pembelian (opsional)"></textarea>

        <hr>

        <h3>Detail Barang</h3>

        <div id="purchase_items">

            <div class="purchase-row card">

                <label>Pilih Barang Supplier</label>

                <select name="details[0][goods_supplier_id]"
                        class="mapping-select"
                        required>

                    <option value="">Pilih barang</option>

                    @foreach($goodsSuppliers as $mapping)

                        <option
                            value="{{ $mapping->goods_supplier_id }}"
                            data-supplier-id="{{ $mapping->supplier_id }}"
                            data-price="{{ $mapping->purchase_price }}"
                            data-minimum="{{ $mapping->minimum_order_quantity }}"
                        >
                            {{ $mapping->good->product->product_name }}
                            -
                            {{ $mapping->supplier->supplier_name }}
                            (Rp {{ number_format((float) $mapping->purchase_price, 0, ',', '.') }})
                        </option>

                    @endforeach

                </select>

                <label>Jumlah Pembelian</label>

                <input type="number"
                       name="details[0][quantity]"
                       class="quantity-input"
                       min="1"
                       value="1"
                       required>

                <label>Harga Beli per Satuan Supplier</label>

                <input type="number"
                       name="details[0][purchase_price]"
                       class="price-input"
                       min="0"
                       step="0.01"
                       placeholder="Kosongkan untuk memakai harga supplier">

                <p>
                    Subtotal:
                    <strong class="subtotal">Rp 0</strong>
                </p>

                <button type="button"
                        class="btn btn-danger remove-row">
                    Hapus Barang
                </button>

            </div>

        </div>

        <button type="button" id="add_item" class="btn btn-secondary">
            + Tambah Barang
        </button>

        <hr>

        <h3>Total Pembelian: <span id="grand_total">Rp 0</span></h3>

        <br>

        <button type="submit" class="btn">
            Simpan Draft Pembelian
        </button>

        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

<script>
    const purchaseItems = document.getElementById('purchase_items');
    const supplierSelect = document.getElementById('supplier_id');
    const addButton = document.getElementById('add_item');

    let rowIndex = 1;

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
            input.name = input.name.replace(
                /details\[\d+\]/,
                'details[' + rowIndex + ']'
            );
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

@endsection

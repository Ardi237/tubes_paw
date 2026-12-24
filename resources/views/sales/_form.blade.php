@php
    $detailRows = old('details');

    if ($detailRows === null && isset($sale)) {
        $detailRows = $sale->details->map(function ($detail) {
            $isGood = $detail->saleGood !== null;

            return [
                'item_type' => $isGood ? 'goods' : 'service',
                'item_id' => $isGood
                    ? $detail->saleGood->goods_id
                    : $detail->saleService->service_variant_id,
                'quantity' => $detail->quantity,
                'discount_amount' => $detail->discount_amount,
            ];
        })->all();
    }

    $detailRows = is_array($detailRows) && count($detailRows) > 0 ? array_values($detailRows) : [[
        'item_type' => '',
        'item_id' => '',
        'quantity' => 1,
        'discount_amount' => 0,
    ]];
@endphp

<form method="POST" action="{{ $formAction }}" class="card transaction-form" data-sale-form>
    @csrf
    @if($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <section class="form-section">
        <div class="form-section-heading">
            <div><h2>Informasi Penjualan</h2><p>Isi tanggal dan keterangan sebelum menambahkan item.</p></div>
        </div>
    <div class="form-grid">
    <div class="form-group">
        <label for="sales_date">Tanggal Penjualan</label>
        <input
            id="sales_date"
            type="datetime-local"
            name="sales_date"
            value="{{ old('sales_date', isset($sale) ? $sale->sales_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
            required
        >
    </div>

    <div class="form-group form-field-wide">
        <label for="description">Keterangan</label>
        <textarea id="description" name="description" placeholder="Opsional">{{ old('description', $sale->description ?? '') }}</textarea>
    </div>
    </div>
    </section>

    <section class="form-section">
    <div class="form-section-heading">
        <div>
            <h2>Item Penjualan</h2>
            <p>Harga diambil otomatis dari data produk. Satu item tidak boleh dipilih dua kali.</p>
        </div>
        <button
            type="button"
            class="btn btn-secondary"
            data-add-row
            @disabled($goods->isEmpty() && $serviceVariants->isEmpty())
        >
            + Tambah Item
        </button>
    </div>

    <div class="form-row-list" data-sale-rows>
        @foreach($detailRows as $index => $row)
            @php($selectedKey = ($row['item_type'] ?? '').':'.($row['item_id'] ?? ''))
            <div class="sale-row form-item-row" data-sale-row>
                <div class="form-group sale-item-field">
                    <label for="sale-item-{{ $index }}">Barang atau Jasa</label>
                    <select id="sale-item-{{ $index }}" data-item-selector required>
                        <option value="">Pilih item</option>
                        <optgroup label="Barang">
                            @foreach($goods as $good)
                                <option
                                    value="goods:{{ $good->goods_id }}"
                                    data-type="goods"
                                    data-id="{{ $good->goods_id }}"
                                    data-price="{{ $good->product->selling_price }}"
                                    @selected($selectedKey === 'goods:'.$good->goods_id)
                                >
                                    {{ $good->product->product_name }} (stok {{ $good->stock_quantity }})
                                </option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Jasa">
                            @foreach($serviceVariants as $variant)
                                <option
                                    value="service:{{ $variant->service_variant_id }}"
                                    data-type="service"
                                    data-id="{{ $variant->service_variant_id }}"
                                    data-price="{{ $variant->selling_price }}"
                                    @selected($selectedKey === 'service:'.$variant->service_variant_id)
                                >
                                    {{ $variant->service->product->product_name }} — {{ $variant->variant_name }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                    <input type="hidden" name="details[{{ $index }}][item_type]" value="{{ $row['item_type'] ?? '' }}" data-item-type>
                    <input type="hidden" name="details[{{ $index }}][item_id]" value="{{ $row['item_id'] ?? '' }}" data-item-id>
                    <small class="form-hint" data-item-price>Harga: -</small>
                </div>

                <div class="form-group">
                    <label for="sale-quantity-{{ $index }}">Jumlah</label>
                    <input id="sale-quantity-{{ $index }}" type="number" name="details[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" min="1" max="1000000" required data-quantity>
                </div>

                <div class="form-group">
                    <label for="sale-discount-{{ $index }}">Diskon</label>
                    <input id="sale-discount-{{ $index }}" type="number" name="details[{{ $index }}][discount_amount]" value="{{ $row['discount_amount'] ?? 0 }}" min="0" step="0.01" data-discount>
                </div>

                <button type="button" class="btn btn-secondary sale-remove" data-remove-row>Hapus</button>
            </div>
        @endforeach
    </div>

    @if($goods->isEmpty() && $serviceVariants->isEmpty())
        <p class="text-danger">Belum ada barang atau jasa aktif yang dapat dijual.</p>
    @endif
    </section>

    <div class="form-summary">
        <small>Perkiraan total</small>
        <strong data-sale-total>Rp 0,00</strong>
        <small>Total resmi dihitung ulang oleh server saat draft disimpan.</small>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary" @disabled($goods->isEmpty() && $serviceVariants->isEmpty())>
            {{ $submitLabel }}
        </button>
        <a href="{{ isset($sale) ? route('sales.show', $sale) : route('sales.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>

<template data-sale-row-template>
    <div class="sale-row form-item-row" data-sale-row>
        <div class="form-group sale-item-field">
            <label for="sale-item-__INDEX__">Barang atau Jasa</label>
            <select id="sale-item-__INDEX__" data-item-selector required>
                <option value="">Pilih item</option>
                <optgroup label="Barang">
                    @foreach($goods as $good)
                        <option value="goods:{{ $good->goods_id }}" data-type="goods" data-id="{{ $good->goods_id }}" data-price="{{ $good->product->selling_price }}">
                            {{ $good->product->product_name }} (stok {{ $good->stock_quantity }})
                        </option>
                    @endforeach
                </optgroup>
                <optgroup label="Jasa">
                    @foreach($serviceVariants as $variant)
                        <option value="service:{{ $variant->service_variant_id }}" data-type="service" data-id="{{ $variant->service_variant_id }}" data-price="{{ $variant->selling_price }}">
                            {{ $variant->service->product->product_name }} — {{ $variant->variant_name }}
                        </option>
                    @endforeach
                </optgroup>
            </select>
            <input type="hidden" name="details[__INDEX__][item_type]" data-item-type>
            <input type="hidden" name="details[__INDEX__][item_id]" data-item-id>
            <small class="form-hint" data-item-price>Harga: -</small>
        </div>
        <div class="form-group">
            <label for="sale-quantity-__INDEX__">Jumlah</label>
            <input id="sale-quantity-__INDEX__" type="number" name="details[__INDEX__][quantity]" value="1" min="1" max="1000000" required data-quantity>
        </div>
        <div class="form-group">
            <label for="sale-discount-__INDEX__">Diskon</label>
            <input id="sale-discount-__INDEX__" type="number" name="details[__INDEX__][discount_amount]" value="0" min="0" step="0.01" data-discount>
        </div>
        <button type="button" class="btn btn-secondary sale-remove" data-remove-row>Hapus</button>
    </div>
</template>

@push('scripts')
<script>
    (() => {
        const form = document.querySelector('[data-sale-form]');
        const rows = form.querySelector('[data-sale-rows]');
        const template = document.querySelector('[data-sale-row-template]');
        const totalOutput = form.querySelector('[data-sale-total]');
        let nextIndex = {{ count($detailRows) }};

        const money = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 2,
        });

        function syncRow(row) {
            const selector = row.querySelector('[data-item-selector]');
            const option = selector.selectedOptions[0];
            const price = Number(option?.dataset.price || 0);

            row.querySelector('[data-item-type]').value = option?.dataset.type || '';
            row.querySelector('[data-item-id]').value = option?.dataset.id || '';
            row.querySelector('[data-item-price]').textContent = option?.dataset.price
                ? `Harga: ${money.format(price)}`
                : 'Harga: -';
        }

        function calculateTotal() {
            let total = 0;

            rows.querySelectorAll('[data-sale-row]').forEach((row) => {
                syncRow(row);
                const option = row.querySelector('[data-item-selector]').selectedOptions[0];
                const price = Number(option?.dataset.price || 0);
                const quantity = Number(row.querySelector('[data-quantity]').value || 0);
                const discount = Number(row.querySelector('[data-discount]').value || 0);
                total += Math.max(0, (price * quantity) - discount);
            });

            totalOutput.textContent = money.format(total);
        }

        form.addEventListener('input', calculateTotal);
        form.addEventListener('change', calculateTotal);
        form.addEventListener('submit', () => {
            rows.querySelectorAll('[data-sale-row]').forEach(syncRow);
        });

        form.querySelector('[data-add-row]').addEventListener('click', () => {
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
            calculateTotal();
        });

        rows.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-row]');

            if (! removeButton) {
                return;
            }

            if (rows.querySelectorAll('[data-sale-row]').length === 1) {
                window.alert('Penjualan harus memiliki minimal satu item.');
                return;
            }

            removeButton.closest('[data-sale-row]').remove();
            calculateTotal();
        });

        calculateTotal();
    })();
</script>
@endpush

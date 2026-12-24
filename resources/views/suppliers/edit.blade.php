@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
<div class="page-header">
    <div><h1>Edit Supplier</h1><p>Perbarui identitas dan daftar barang pemasok.</p></div>
    <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('suppliers.update', $supplier->supplier_id) }}" class="card transaction-form">
    @csrf
    @method('PUT')
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Supplier</h2></div></div>
        <div class="form-grid">
            <div class="form-group"><label for="supplier_code">Kode Supplier</label><input id="supplier_code" type="text" name="supplier_code" value="{{ old('supplier_code', $supplier->supplier_code) }}" required></div>
            <div class="form-group"><label for="supplier_name">Nama Supplier</label><input id="supplier_name" type="text" name="supplier_name" value="{{ old('supplier_name', $supplier->supplier_name) }}" required></div>
            <div class="form-group"><label for="contact_person">Nama Kontak</label><input id="contact_person" type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}"></div>
            <div class="form-group"><label for="phone">Nomor Telepon</label><input id="phone" type="tel" name="phone" value="{{ old('phone', $supplier->phone) }}"></div>
            <div class="form-group"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $supplier->email) }}"></div>
            <div class="form-group form-field-wide"><label for="address">Alamat</label><textarea id="address" name="address">{{ old('address', $supplier->address) }}</textarea></div>
            <label class="checkbox-field form-field-wide"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active))>Supplier aktif</label>
        </div>
    </section>
    <div class="form-actions"><button type="submit" class="btn">Simpan Perubahan</button><a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Batal</a></div>
</form>

@if($supplier->is_active)
<div class="card transaction-form">
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Hubungkan Barang dengan Supplier</h2></div></div>
        <form method="POST" action="{{ route('suppliers.goods.store', $supplier->supplier_id) }}">
            @csrf
            <div class="form-grid">
                <div class="form-group form-field-wide">
                    <label for="goods_id">Pilih Barang</label>
                    <select id="goods_id" name="goods_id" required>
                        <option value="">Pilih Barang</option>
                        @foreach($goods as $good)
                            <option value="{{ $good->goods_id }}" @selected(old('goods_id') == $good->goods_id)>{{ $good->product->product_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group"><label for="supplier_product_code">Kode Barang dari Supplier</label><input id="supplier_product_code" type="text" name="supplier_product_code" value="{{ old('supplier_product_code') }}"></div>
                <div class="form-group"><label for="supplier_product_name">Nama Barang dari Supplier</label><input id="supplier_product_name" type="text" name="supplier_product_name" value="{{ old('supplier_product_name') }}"></div>
                <div class="form-group"><label for="conversion_quantity">Jumlah Konversi</label><input id="conversion_quantity" type="number" name="conversion_quantity" min="1" value="{{ old('conversion_quantity', 1) }}" required><small class="form-hint">Contoh: 1 rim berisi 500 lembar, maka konversinya 500.</small></div>
                <div class="form-group"><label for="purchase_price">Harga Beli</label><input id="purchase_price" type="number" name="purchase_price" min="0" step="0.01" value="{{ old('purchase_price') }}" required></div>
                <div class="form-group"><label for="minimum_order_quantity">Minimum Pemesanan</label><input id="minimum_order_quantity" type="number" name="minimum_order_quantity" min="1" value="{{ old('minimum_order_quantity', 1) }}" required></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn">Hubungkan Barang</button></div>
        </form>
    </section>
</div>
@endif

<div class="card detail-card">
    <div class="detail-section"><h2>Barang yang Disediakan Supplier</h2></div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Nama Barang</th><th>Kode Supplier</th><th>Harga Beli</th><th>Konversi</th><th>Minimum Order</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($supplier->goodsSuppliers as $item)
                    <tr>
                        <td>{{ $item->good->product->product_name ?? '-' }}</td>
                        <td>{{ $item->supplier_product_code ?? '-' }}</td>
                        <td>Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}</td>
                        <td>{{ $item->conversion_quantity }}</td>
                        <td>{{ $item->minimum_order_quantity }}</td>
                        <td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>
                            @if($item->is_active && $supplier->is_active)
                                <form method="POST" action="{{ route('suppliers.goods.destroy', [$supplier->supplier_id, $item->goods_supplier_id]) }}" data-confirm-title="Lepaskan barang dari supplier?" data-confirm-message="{{ $item->good->product->product_name ?? 'Barang ini' }} tidak dapat dibeli lagi melalui supplier ini. Riwayatnya tetap tersimpan." data-confirm-action="Ya, lepaskan barang" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada barang yang dihubungkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

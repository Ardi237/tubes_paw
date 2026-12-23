
@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')

<div class="card">

    <h2>Edit Supplier</h2>

    <form method="POST"
          action="{{ route('suppliers.update', $supplier->supplier_id) }}">

        @csrf
        @method('PUT')

        <label>Kode Supplier</label>
        <input type="text"
               name="supplier_code"
               value="{{ old('supplier_code', $supplier->supplier_code) }}"
               required>

        <label>Nama Supplier</label>
        <input type="text"
               name="supplier_name"
               value="{{ old('supplier_name', $supplier->supplier_name) }}"
               required>

        <label>Nama Kontak</label>
        <input type="text"
               name="contact_person"
               value="{{ old('contact_person', $supplier->contact_person) }}">

        <label>Nomor Telepon</label>
        <input type="text"
               name="phone"
               value="{{ old('phone', $supplier->phone) }}">

        <label>Email</label>
        <input type="email"
               name="email"
               value="{{ old('email', $supplier->email) }}">

        <label>Alamat</label>
        <textarea name="address">{{ old('address', $supplier->address) }}</textarea>

        <label>
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   style="width:auto;"
                   @checked($supplier->is_active)>
            Supplier aktif
        </label>

        <br><br>

        <button type="submit" class="btn">Simpan Perubahan</button>

        <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

@if($supplier->is_active)

<div class="card">

    <h2>Hubungkan Barang dengan Supplier</h2>

    <form method="POST"
          action="{{ route('suppliers.goods.store', $supplier->supplier_id) }}">

        @csrf

        <label>Pilih Barang</label>

        <select name="goods_id" required>

            <option value="">Pilih Barang</option>

            @foreach($goods as $good)

                <option value="{{ $good->goods_id }}">
                    {{ $good->product->product_name }}
                </option>

            @endforeach

        </select>

        <label>Kode Barang dari Supplier</label>
        <input type="text" name="supplier_product_code">

        <label>Nama Barang dari Supplier</label>
        <input type="text" name="supplier_product_name">

        <label>Jumlah Konversi</label>
        <input type="number"
               name="conversion_quantity"
               min="1"
               value="1"
               required>

        <small>
            Contoh: 1 rim berisi 500 lembar, maka konversinya 500.
        </small>

        <label>Harga Beli</label>
        <input type="number"
               name="purchase_price"
               min="0"
               step="0.01"
               required>

        <label>Minimum Pemesanan</label>
        <input type="number"
               name="minimum_order_quantity"
               min="1"
               value="1"
               required>

        <br><br>

        <button type="submit" class="btn">
            Hubungkan Barang
        </button>

    </form>

</div>

@endif

<div class="card">

    <h2>Barang yang Disediakan Supplier</h2>

    <table>

        <thead>
            <tr>
                <th>Nama Barang</th>
                <th>Kode Supplier</th>
                <th>Harga Beli</th>
                <th>Konversi</th>
                <th>Minimum Order</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse($supplier->goodsSuppliers as $item)

                <tr>

                    <td>
                        {{ $item->good->product->product_name ?? '-' }}
                    </td>

                    <td>{{ $item->supplier_product_code ?? '-' }}</td>

                    <td>
                        Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}
                    </td>

                    <td>{{ $item->conversion_quantity }}</td>

                    <td>{{ $item->minimum_order_quantity }}</td>

                    <td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>

                    <td>
                        @if($item->is_active && $supplier->is_active)

                            <form method="POST"
                                  action="{{ route('suppliers.goods.destroy', [$supplier->supplier_id, $item->goods_supplier_id]) }}"
                                  onsubmit="return confirm('Lepaskan barang dari supplier ini?')">

                                @csrf
                                @method('DELETE')

                                <button class="btn btn-danger">
                                    Nonaktifkan
                                </button>

                            </form>

                        @endif
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="7">Belum ada barang yang dihubungkan.</td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection

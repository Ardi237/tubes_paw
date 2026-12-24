
@extends('layouts.app')

@section('title', 'Data Produk')

@section('content')

<div class="card">

    <h2>Manajemen Produk</h2>
    <p>Kelola produk barang dan jasa Yusuf Fotocopy.</p>

    <a href="{{ route('products.create') }}" class="btn">
        + Tambah Produk
    </a>

    <form method="GET" action="{{ route('products.index') }}">
        <label>Cari produk</label>
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Nama atau kode produk">

        <label>Jenis produk</label>
        <select name="type">
            <option value="">Semua jenis</option>
            <option value="goods" @selected($type === 'goods')>
                Barang
            </option>
            <option value="service" @selected($type === 'service')>
                Jasa
            </option>
        </select>

        <label for="sort">Urutkan</label>
        <select id="sort" name="sort">
            <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
            <option value="name_desc" @selected($sort === 'name_desc')>Nama Z–A</option>
            <option value="price_desc" @selected($sort === 'price_desc')>Harga jual tertinggi</option>
            <option value="price_asc" @selected($sort === 'price_asc')>Harga jual terendah</option>
        </select>

        <br><br>
        <button class="btn" type="submit">Cari</button>
        <a href="{{ route('products.index') }}" class="btn btn-secondary">
            Reset
        </a>
    </form>

    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Produk</th>
                <th>Jenis</th>
                <th>Harga Jual</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse($products as $product)
                <tr>
                    <td>{{ $products->firstItem() + $loop->index }}</td>

                    <td>{{ $product->product_code }}</td>

                    <td>{{ $product->product_name }}</td>

                    <td>
                        {{ $product->product_type === 'goods' ? 'Barang' : 'Jasa' }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}
                    </td>

                    <td>
                        @if($product->product_type === 'goods')
                            {{ $product->goods->first()?->stock_quantity ?? 0 }}
                        @else
                            -
                        @endif
                    </td>

                    <td>
                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                    </td>

                    <td>
                        <div class="actions">

                            <a href="{{ route('products.show', $product->product_id) }}"
                               class="btn btn-secondary">
                                Detail
                            </a>

                            <a href="{{ route('products.edit', $product->product_id) }}"
                               class="btn">
                                Edit
                            </a>

                            @if($product->is_active)
                                <form method="POST"
                                      action="{{ route('products.destroy', $product->product_id) }}"
                                      onsubmit="return confirm('Nonaktifkan produk ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-danger" type="submit">
                                        Nonaktifkan
                                    </button>

                                </form>
                            @endif

                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="8">Belum ada data produk.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <br>

    {{ $products->links() }}

</div>

@endsection

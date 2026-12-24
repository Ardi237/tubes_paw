@extends('layouts.app')

@section('title', 'Produk')

@section('content')
<x-ui.list-header title="Produk" description="Kelola barang dan jasa Yunus Fotocopy.">
    <a href="{{ route('products.create') }}" class="btn">Tambah Produk</a>
</x-ui.list-header>

<div class="card list-panel">
    <form method="GET" action="{{ route('products.index') }}" class="list-filters">
        <div class="form-group filter-search">
            <label for="product-search">Cari produk</label>
            <input id="product-search" type="search" name="search" value="{{ $search }}" placeholder="Nama atau kode produk">
        </div>
        <div class="form-group">
            <label for="product-type">Jenis produk</label>
            <select id="product-type" name="type">
                <option value="">Semua jenis</option>
                <option value="goods" @selected($type === 'goods')>Barang</option>
                <option value="service" @selected($type === 'service')>Jasa</option>
            </select>
        </div>
        <div class="form-group">
            <label for="product-sort">Urutkan</label>
            <select id="product-sort" name="sort">
                <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
                <option value="name_desc" @selected($sort === 'name_desc')>Nama Z–A</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Harga jual tertinggi</option>
                <option value="price_asc" @selected($sort === 'price_asc')>Harga jual terendah</option>
            </select>
        </div>
        <div class="list-filter-actions">
            <button class="btn" type="submit">Tampilkan</button>
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <x-ui.list-summary :paginator="$products" name="produk" />
    @if($products->isEmpty())
        <div class="list-empty">Belum ada produk yang sesuai pilihan.</div>
    @else
    <div class="table-responsive">
        <table class="data-table list-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Kode</th>
                    <th scope="col">Nama Produk</th>
                    <th scope="col">Jenis</th>
                    <th scope="col">Harga Jual</th>
                    <th scope="col">Stok</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>{{ $products->firstItem() + $loop->index }}</td>
                        <td>{{ $product->product_code }}</td>
                        <td><strong>{{ $product->product_name }}</strong></td>
                        <td>{{ $product->product_type === 'goods' ? 'Barang' : 'Jasa' }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}</td>
                        <td class="cell-number">
                            @if($product->product_type === 'goods')
                                {{ $product->goods->first()?->stock_quantity ?? 0 }}
                            @else
                                —
                            @endif
                        </td>
                        <td><x-ui.status :value="$product->is_active ? 'active' : 'inactive'" :label="$product->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                        <td>
                            <div class="actions list-row-actions">
                                <a href="{{ route('products.show', $product->product_id) }}" class="btn btn-secondary btn-sm">Detail</a>
                                <a href="{{ route('products.edit', $product->product_id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                @if($product->is_active)
                                    <form method="POST" action="{{ route('products.destroy', $product->product_id) }}" data-confirm-title="Nonaktifkan produk?" data-confirm-message="{{ $product->product_name }} tidak dapat dipilih untuk transaksi baru. Riwayatnya tetap tersimpan." data-confirm-action="Ya, nonaktifkan" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if($products->hasPages())
        <div class="list-pagination">{{ $products->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

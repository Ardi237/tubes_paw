@extends('layouts.app')

@section('title', 'Stok Minimum')

@section('content')
    <div class="page-header">
        <div>
            <h1>Daftar Stok Minimum</h1>
            <p>Produk aktif yang stoknya sudah mencapai atau melewati batas minimum.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
    </div>

    <div class="card table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Stok Saat Ini</th>
                    <th>Minimum Stok</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($goods as $item)
                    <tr>
                        <td>{{ $item->product_code }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->stock_quantity }}</td>
                        <td>{{ $item->minimum_stock }}</td>
                        <td class="text-danger">Stok Rendah</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Tidak ada produk dengan stok rendah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $goods->links() }}
@endsection

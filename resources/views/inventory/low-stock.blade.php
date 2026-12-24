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

    <div class="card report-panel">
        <div class="report-panel-header"><h2>Barang Perlu Diperiksa</h2><p>Stok saat ini tidak melebihi batas minimum.</p></div>
        <x-ui.list-summary :paginator="$goods" name="barang" />
        @if($goods->isEmpty())
            <div class="list-empty">Tidak ada produk dengan stok rendah.</div>
        @else
        <div class="table-responsive"><table class="data-table">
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
                @foreach ($goods as $item)
                    <tr>
                        <td>{{ $item->product_code }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="cell-number">{{ $item->stock_quantity }}</td>
                        <td class="cell-number">{{ $item->minimum_stock }}</td>
                        <td class="text-danger">Stok Rendah</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @endif
        @if($goods->hasPages())
            <div class="list-pagination">{{ $goods->onEachSide(1)->links('pagination.list') }}</div>
        @endif
    </div>
@endsection

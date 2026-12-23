@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
    <div class="page-header">
        <div>
            <h1>Kartu Stok Barang</h1>
            <p>Riwayat seluruh pergerakan stok masuk dan keluar.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
    </div>

    <div class="card table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Nama Barang</th>
                    <th>Sumber</th>
                    <th>Stok Sebelum</th>
                    <th>Stok Masuk</th>
                    <th>Stok Keluar</th>
                    <th>Stok Sesudah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $item)
                    <tr>
                        <td>{{ $item->created_at }}</td>
                        <td>{{ $item->product_name ?? '-' }}</td>
                        <td>{{ $item->source_type }}</td>
                        <td>{{ $item->stock_before }}</td>
                        <td>{{ $item->stock_in }}</td>
                        <td>{{ $item->stock_out }}</td>
                        <td>{{ $item->stock_after }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Belum ada riwayat pergerakan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $movements->links() }}
@endsection

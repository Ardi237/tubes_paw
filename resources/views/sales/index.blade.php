@extends('layouts.app')

@section('title', 'Penjualan')

@section('content')
<x-ui.list-header title="Penjualan" description="Buat dan pantau penjualan barang maupun jasa.">
    <a href="{{ route('sales.titip.index') }}" class="btn btn-secondary">Cari Pesanan Titip</a>
    <a href="{{ route('sales.create') }}" class="btn">Buat Penjualan</a>
</x-ui.list-header>

<div class="card list-panel">
    <x-ui.list-summary :paginator="$sales" name="penjualan" />
    @if($sales->isEmpty())
        <div class="list-empty">Belum ada penjualan.</div>
    @else
    <div class="table-responsive">
        <table class="data-table list-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Nomor Penjualan</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Petugas</th>
                    <th scope="col">Item</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>{{ $sales->firstItem() + $loop->index }}</td>
                        <td>{{ $sale->sales_number }}</td>
                        <td>{{ $sale->sales_date->format('d-m-Y H:i') }}</td>
                        <td>{{ $sale->user->username }}</td>
                        <td>{{ $sale->details_count }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}</td>
                        <td>
                            <x-ui.status :value="$sale->status" />
                        </td>
                        <td>
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary btn-sm">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($sales->hasPages())
        <div class="list-pagination">{{ $sales->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

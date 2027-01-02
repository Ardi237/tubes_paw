@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
<x-ui.list-header title="Pembelian" description="Catat dan pantau pembelian barang dari supplier.">
    <a href="{{ route('purchases.report', array_filter(['supplier_id' => $selectedSupplier?->supplier_id, 'sort' => $sort])) }}" class="btn btn-secondary">Laporan Pembelian</a>
    <a href="{{ route('purchases.create') }}" class="btn">Input Pembelian</a>
</x-ui.list-header>

@if($selectedSupplier)
    <div class="list-context">
        Menampilkan pembelian dari <a class="text-link" href="{{ route('suppliers.show', $selectedSupplier) }}">{{ $selectedSupplier->supplier_name }}</a>.
        <a class="text-link" href="{{ route('purchases.index') }}">Lihat semua pembelian</a>
    </div>
@endif

<div class="card list-panel">
    <form method="GET" action="{{ route('purchases.index') }}" class="list-filters">
        @if($selectedSupplier)
            <input type="hidden" name="supplier_id" value="{{ $selectedSupplier->supplier_id }}">
        @endif
        <div class="form-group">
            <label for="sort">Urutkan</label>
            <select id="sort" name="sort">
                <option value="date_desc" @selected($sort === 'date_desc')>Tanggal terbaru</option>
                <option value="date_asc" @selected($sort === 'date_asc')>Tanggal terlama</option>
                <option value="total_desc" @selected($sort === 'total_desc')>Total tertinggi</option>
                <option value="total_asc" @selected($sort === 'total_asc')>Total terendah</option>
            </select>
        </div>
        <div class="list-filter-actions">
            <button class="btn btn-secondary" type="submit">Terapkan</button>
        </div>
    </form>

    <x-ui.list-summary :paginator="$purchases" name="pembelian" />
    @if($purchases->isEmpty())
        <div class="list-empty">Belum ada pembelian pada pilihan ini.</div>
    @else
    <div class="table-responsive">
        <table class="data-table list-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Nomor Pembelian</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Supplier</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchases as $purchase)
                    <tr>
                        <td>{{ $purchases->firstItem() + $loop->index }}</td>
                        <td>{{ $purchase->purchase_number }}</td>
                        <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>
                        <td>{{ $purchase->supplier_name_snapshot ?? $purchase->supplier?->supplier_name ?? '—' }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}</td>
                        <td><x-ui.status :value="$purchase->status" /></td>
                        <td><a href="{{ route('purchases.show', $purchase->purchase_id) }}" class="btn btn-secondary btn-sm">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if($purchases->hasPages())
        <div class="list-pagination">{{ $purchases->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

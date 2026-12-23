@extends('layouts.app')

@section('title', 'Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1>Penjualan</h1>
        <p>Buat draft penjualan barang, jasa, atau keduanya.</p>
    </div>
    <a href="{{ route('sales.create') }}" class="btn btn-primary">+ Buat Penjualan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Penjualan</th>
                    <th>Tanggal</th>
                    <th>Petugas</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    <tr>
                        <td>{{ $sales->firstItem() + $loop->index }}</td>
                        <td>{{ $sale->sales_number }}</td>
                        <td>{{ $sale->sales_date->format('d-m-Y H:i') }}</td>
                        <td>{{ $sale->user->username }}</td>
                        <td>{{ $sale->details_count }}</td>
                        <td>Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}</td>
                        <td>
                            <span class="status-badge {{ $sale->status === 'draft' ? 'status-inactive' : 'status-active' }}">
                                {{ ucfirst($sale->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('sales.show', $sale) }}" class="btn">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada penjualan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 18px;">
        {{ $sales->links() }}
    </div>
</div>
@endsection

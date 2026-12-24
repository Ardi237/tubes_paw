
@extends('layouts.app')

@section('title', 'Data Pembelian')

@section('content')

<div class="card">

    <h2>Manajemen Pembelian</h2>

    @if($selectedSupplier)
        <p>Riwayat pembelian dari <strong>{{ $selectedSupplier->supplier_name }}</strong>.</p>
        <a href="{{ route('suppliers.show', $selectedSupplier) }}" class="btn btn-secondary">Kembali ke Supplier</a>
        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Semua Pembelian</a>
    @endif

    <p>
        Catat dan kelola pembelian barang dari supplier.
    </p>

    <a href="{{ route('purchases.create') }}" class="btn">
        + Input Pembelian
    </a>
    <a href="{{ route('purchases.report') }}" class="btn btn-secondary">Laporan Pembelian</a>

    <div class="table-responsive">
    <table>

        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Pembelian</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse($purchases as $purchase)

                <tr>

                    <td>{{ $purchases->firstItem() + $loop->index }}</td>

                    <td>{{ $purchase->purchase_number }}</td>

                    <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>

                    <td>{{ $purchase->supplier->supplier_name }}</td>

                    <td>
                        Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}
                    </td>

                    <td>
                        {{ ucfirst($purchase->status) }}
                    </td>

                    <td>
                        <a href="{{ route('purchases.show', $purchase->purchase_id) }}"
                           class="btn">
                            Detail
                        </a>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="7">Belum ada data pembelian.</td>
                </tr>

            @endforelse

        </tbody>

    </table>
    </div>

    <br>

    {{ $purchases->links() }}

</div>

@endsection

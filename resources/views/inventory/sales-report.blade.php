@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Penjualan</h1>
            <p>Rekap transaksi penjualan berdasarkan periode.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('inventory.product-sales-report', ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}">Statistik per Produk</a>
            <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Dari tanggal</label>
                <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
            </div>
            <div class="form-group">
                <label for="end_date">Sampai tanggal</label>
                <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
            </div>
            <div class="form-group">
                <label for="search">Pencarian</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor, petugas, keterangan">
            </div>
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('inventory.sales-export', array_filter($filters)) }}">
                Ekspor CSV
            </a>
        </form>

        <div class="stats-grid">
            <div>
                <small>Jumlah transaksi</small>
                <div class="metric-value">{{ $summary->transaction_count }}</div>
            </div>
            <div>
                <small>Total penjualan</small>
                <div class="metric-value">Rp {{ number_format((float) $summary->total_sales, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor Penjualan</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Jumlah Item</th>
                        <th>Total Penjualan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $item)
                        <tr>
                            <td>{{ $item->sales_number }}</td>
                            <td>{{ $item->sales_date }}</td>
                            <td>{{ $item->username }}</td>
                            <td>{{ $item->total_items }}</td>
                            <td>Rp {{ number_format((float) $item->total_amount, 0, ',', '.') }}</td>
                            <td><a class="text-link" href="{{ route('sales.show', $item->sales_id) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada data penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $reports->links() }}
@endsection

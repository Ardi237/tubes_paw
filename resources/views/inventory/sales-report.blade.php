@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    <div class="page-header">
        <div>
            <h1>Laporan Penjualan</h1>
            <p>Rekap transaksi penjualan berdasarkan periode.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Kembali</a>
    </div>

    <div class="card">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Dari tanggal</label>
                <input id="start_date" type="date" name="start_date" value="{{ $start }}">
            </div>
            <div class="form-group">
                <label for="end_date">Sampai tanggal</label>
                <input id="end_date" type="date" name="end_date" value="{{ $end }}">
            </div>
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('inventory.sales-export', ['start_date' => $start, 'end_date' => $end]) }}">
                Ekspor CSV
            </a>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor Penjualan</th>
                        <th>Tanggal</th>
                        <th>Jumlah Item</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $item)
                        <tr>
                            <td>{{ $item->sales_number }}</td>
                            <td>{{ $item->sales_date }}</td>
                            <td>{{ $item->total_items }}</td>
                            <td>Rp {{ number_format($item->total_sales, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Belum ada data penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $reports->links() }}
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
<div class="page-header">
    <div>
        <h1>Ringkasan Usaha</h1>
        <p>Halo, {{ auth()->user()->username }}. Pantau penjualan, kas, dan aktivitas terbaru.</p>
    </div>
</div>

<div class="card report-filter-panel">
    <form method="GET" action="{{ route('owner.dashboard') }}" class="filter-form">
        <div class="form-group">
            <label for="start_date">Dari tanggal</label>
            <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
        </div>
        <div class="form-group">
            <label for="end_date">Sampai tanggal</label>
            <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
        </div>
        <div class="report-filter-actions"><button type="submit" class="btn">Terapkan Periode</button></div>
    </form>
    <p class="report-note">Periode berlaku untuk penjualan, arus kas, dan aktivitas. Saldo dan jumlah data master menunjukkan kondisi saat ini.</p>
</div>

<section class="dashboard-section" aria-labelledby="owner-period-title">
    <div class="dashboard-section-heading"><h2 id="owner-period-title">Kinerja Periode</h2></div>
    <div class="dashboard-metrics">
        <x-ui.metric-card label="Total Penjualan" :note="$salesSummary->transaction_count.' penjualan posted'">Rp {{ number_format((float) $salesSummary->total_sales, 0, ',', '.') }}</x-ui.metric-card>
        <x-ui.metric-card label="Uang Masuk">Rp {{ number_format((float) $financeSummary->total_money_in, 0, ',', '.') }}</x-ui.metric-card>
        <x-ui.metric-card label="Uang Keluar">Rp {{ number_format((float) $financeSummary->total_money_out, 0, ',', '.') }}</x-ui.metric-card>
    </div>
</section>

<section class="dashboard-section" aria-labelledby="owner-current-title">
    <div class="dashboard-section-heading"><h2 id="owner-current-title">Kondisi Saat Ini</h2></div>
    <div class="dashboard-metrics">
        <x-ui.metric-card label="Saldo Keuangan" note="Gabungan akun aktif" :tone="(float) $totalBalance < 0 ? 'danger' : null">Rp {{ number_format((float) $totalBalance, 0, ',', '.') }}</x-ui.metric-card>
        <x-ui.metric-card label="Total Produk" note="Produk aktif">{{ $totalProducts }}</x-ui.metric-card>
        <x-ui.metric-card label="Total Supplier" note="Supplier aktif">{{ $totalSuppliers }}</x-ui.metric-card>
    </div>
</section>

<div class="card report-panel">
    <div class="report-panel-header">
        <h2>Aktivitas Terbaru</h2>
        <p>Transaksi keuangan pada periode yang dipilih.</p>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th scope="col">Nomor</th><th scope="col">Tanggal</th><th scope="col">Aktivitas</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse($recentTransactions as $transaction)
                    <tr>
                        <td>{{ $transaction->transaction_number }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d-m-Y H:i') }}</td>
                        <td>{{ $transaction->description ?? $transaction->transaction_categories_name }}</td>
                        <td><x-ui.status value="posted" label="Tercatat" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Belum ada aktivitas pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

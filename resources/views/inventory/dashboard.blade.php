@extends('layouts.app')

@section('title', 'Dashboard Persediaan')

@section('content')
<div class="page-header">
    <div>
        <h1>Dashboard Persediaan</h1>
        <p>{{ auth()->user()->hak_akses === 'owner' ? 'Ringkasan stok saat ini dan transaksi pada periode yang dipilih.' : 'Ringkasan stok saat ini.' }}</p>
    </div>
</div>

@if(auth()->user()->hak_akses === 'owner')
<div class="card report-filter-panel">
    <form method="GET" action="{{ route('inventory.dashboard') }}" class="filter-form">
        <div class="form-group"><label for="start_date">Dari tanggal</label><input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}"></div>
        <div class="form-group"><label for="end_date">Sampai tanggal</label><input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}"></div>
        <div class="report-filter-actions"><button type="submit" class="btn">Terapkan Periode</button></div>
    </form>
    <p class="report-note">Periode berlaku untuk penjualan dan arus kas. Angka stok menunjukkan kondisi saat ini.</p>
</div>
@endif

<section class="dashboard-section" aria-labelledby="inventory-current-title">
    <div class="dashboard-section-heading"><h2 id="inventory-current-title">Stok Saat Ini</h2></div>
    <div class="dashboard-metrics">
        <x-ui.metric-card label="Total Stok" note="Seluruh barang aktif">{{ number_format((int) $stock->total_stock, 0, ',', '.') }}</x-ui.metric-card>
        <x-ui.metric-card label="Jumlah Produk" note="Jenis barang aktif">{{ number_format((int) $stock->total_products, 0, ',', '.') }}</x-ui.metric-card>
        <x-ui.metric-card label="Stok Minimum" note="Barang yang perlu diperiksa" :tone="$lowStockCount > 0 ? 'danger' : null">{{ number_format($lowStockCount, 0, ',', '.') }}</x-ui.metric-card>
    </div>
</section>

@if(auth()->user()->hak_akses === 'owner')
<section class="dashboard-section" aria-labelledby="inventory-period-title">
    <div class="dashboard-section-heading"><h2 id="inventory-period-title">Kinerja Periode</h2></div>
    <div class="dashboard-metrics">
        <x-ui.metric-card label="Total Penjualan">Rp {{ number_format((float) $sales->total_sales, 0, ',', '.') }}</x-ui.metric-card>
        @if ($finance)
            <x-ui.metric-card label="Uang Masuk">Rp {{ number_format((float) $finance->total_money_in, 0, ',', '.') }}</x-ui.metric-card>
            <x-ui.metric-card label="Uang Keluar">Rp {{ number_format((float) $finance->total_money_out, 0, ',', '.') }}</x-ui.metric-card>
        @endif
    </div>
</section>
@endif

<div class="card">
    <h2>Buka Laporan</h2>
    <div class="dashboard-shortcuts">
        <a class="btn btn-secondary" href="{{ route('inventory.stock-card') }}">Kartu Stok</a>
        <a class="btn btn-secondary" href="{{ route('inventory.low-stock') }}">Stok Minimum</a>
        @if(auth()->user()->hak_akses === 'owner')
        <a class="btn btn-secondary" href="{{ route('inventory.sales-report') }}">Laporan Penjualan</a>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Persediaan')

@section('content')
    <div class="page-header">
        <div>
            <h1>Dashboard Persediaan</h1>
            <p>Ringkasan penjualan, stok, dan arus kas pada periode yang dipilih.</p>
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
            <button type="submit" class="btn">Terapkan Filter</button>
        </form>

        <small>
            Penjualan dan arus kas mengikuti periode. Nilai stok menampilkan kondisi terbaru dari produk aktif.
        </small>
    </div>

    <div class="stats-grid">
        <div class="card">
            <h3>Total Penjualan</h3>
            <div class="metric-value">Rp {{ number_format($sales->total_sales, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <h3>Total Stok</h3>
            <div class="metric-value">{{ $stock->total_stock }}</div>
        </div>
        <div class="card">
            <h3>Jumlah Produk</h3>
            <div class="metric-value">{{ $stock->total_products }}</div>
        </div>
        <div class="card">
            <h3>Stok Minimum</h3>
            <div class="metric-value">{{ $lowStockCount }}</div>
        </div>
        <div class="card">
            <h3>Uang Masuk</h3>
            <div class="metric-value">Rp {{ number_format($finance->total_money_in, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <h3>Uang Keluar</h3>
            <div class="metric-value">Rp {{ number_format($finance->total_money_out, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="card">
        <h2>Menu Laporan</h2>
        <div class="report-links">
            <a class="btn" href="{{ route('inventory.stock-card') }}">Kartu Stok</a>
            <a class="btn btn-secondary" href="{{ route('inventory.low-stock') }}">Stok Minimum</a>
            <a class="btn btn-secondary" href="{{ route('inventory.sales-report') }}">Laporan Penjualan</a>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')

    <div class="welcome-card">

        <h1>Selamat Datang, {{ auth()->user()->username }}!</h1>

        <p>
            Kelola dan pantau kegiatan operasional
            Yunus Fotocopy.
        </p>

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
            <button type="submit" class="btn">Terapkan Periode</button>
        </form>
        <small>Penjualan dan arus kas memakai periode yang sama.</small>
    </div>

    <div class="stats-grid">

        <div class="card">
            <p>Total Penjualan</p>
            <h2>Rp {{ number_format((float) $salesSummary->total_sales, 0, ',', '.') }}</h2>
            <small>{{ $salesSummary->transaction_count }} penjualan posted</small>
        </div>

        <div class="card">
            <p>Total Produk</p>
            <h2>{{ $totalProducts }}</h2>
            <small>Produk aktif</small>
        </div>

        <div class="card">
            <p>Total Supplier</p>
            <h2>{{ $totalSuppliers }}</h2>
            <small>Supplier aktif</small>
        </div>

        <div class="card">
            <p>Saldo Keuangan</p>
            <h2 class="{{ (float) $totalBalance < 0 ? 'text-danger' : '' }}">
                Rp {{ number_format((float) $totalBalance, 0, ',', '.') }}
            </h2>
            <small>Gabungan akun aktif</small>
        </div>

        <div class="card">
            <p>Uang Masuk</p>
            <h2 class="text-success">Rp {{ number_format((float) $financeSummary->total_money_in, 0, ',', '.') }}</h2>
            <small>Sesuai periode</small>
        </div>

        <div class="card">
            <p>Uang Keluar</p>
            <h2 class="text-danger">Rp {{ number_format((float) $financeSummary->total_money_out, 0, ',', '.') }}</h2>
            <small>Sesuai periode</small>
        </div>

    </div>

    <div class="card">

        <h3>Aktivitas Terbaru</h3>

        <div class="table-responsive">

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Aktivitas</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($recentTransactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_number }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d-m-Y H:i') }}</td>
                            <td>{{ $transaction->description ?? $transaction->transaction_categories_name }}</td>
                            <td><span class="status-badge status-active">Tercatat</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">Belum ada data aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>

    </div>

@endsection

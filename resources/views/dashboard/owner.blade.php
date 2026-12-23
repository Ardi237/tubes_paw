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

    <div class="stats-grid">

        <div class="card">
            <p>Total Penjualan</p>
            <h2>Rp {{ number_format((float) $totalSales, 0, ',', '.') }}</h2>
            <small>Akumulasi seluruh penjualan</small>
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
                            <td>{{ $transaction->transaction_date->format('d-m-Y H:i') }}</td>
                            <td>{{ $transaction->description ?? $transaction->transactionCategory->transaction_categories_name }}</td>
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

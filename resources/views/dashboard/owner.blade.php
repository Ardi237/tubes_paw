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
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

        <div class="card">
            <p>Total Produk</p>
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

        <div class="card">
            <p>Total Supplier</p>
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

        <div class="card">
            <p>Saldo Keuangan</p>
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

    </div>

    <div class="card">

        <h3>Aktivitas Terbaru</h3>

        <div class="table-responsive">

            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Aktivitas</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td colspan="4" class="empty-state">
                            Belum ada data aktivitas.
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>

    </div>

@endsection

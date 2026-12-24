@extends('layouts.app')

@section('title', 'Dashboard Karyawan')

@section('content')
<div class="page-header">
    <div>
        <h1>Dashboard Karyawan</h1>
        <p>Halo, {{ auth()->user()->username }}. Pilih pekerjaan yang ingin dilakukan.</p>
    </div>
</div>

<div class="card">
    <h2>Mulai Pekerjaan</h2>
    <p class="report-note">Buat penjualan baru atau lihat transaksi dan persediaan yang sudah tercatat.</p>
    <div class="dashboard-shortcuts">
        <a class="btn" href="{{ route('sales.create') }}">Buat Penjualan</a>
        <a class="btn btn-secondary" href="{{ route('sales.index') }}">Daftar Penjualan</a>
        <a class="btn btn-secondary" href="{{ route('inventory.dashboard') }}">Lihat Persediaan</a>
        <a class="btn btn-secondary" href="{{ route('inventory.sales-report') }}">Laporan Penjualan</a>
    </div>
</div>
@endsection

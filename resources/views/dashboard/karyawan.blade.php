@extends('layouts.app')

@section('title', 'Dashboard Karyawan')

@section('content')

    <div class="welcome-card">

        <h1>Selamat Datang, {{ auth()->user()->username }}!</h1>

        <p>
            Kelola aktivitas operasional harian
            Yunus Fotocopy.
        </p>

    </div>

    <div class="stats-grid">

        <div class="card">
            <p>Penjualan Hari Ini</p>
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

        <div class="card">
            <p>Persediaan Barang</p>
            <h2>—</h2>
            <small>Menunggu integrasi modul</small>
        </div>

    </div>

    <div class="card">

        <h3>Informasi Operasional</h3>

        <p class="empty-state">
            Belum ada informasi operasional.
        </p>

    </div>

@endsection

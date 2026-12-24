@extends('layouts.app')

@section('title', 'Buat Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1>Buat Draft Penjualan</h1>
        <p>Draft belum mengurangi stok dan belum mencatat transaksi keuangan.</p>
    </div>
    <a href="{{ route('sales.index') }}" class="btn btn-secondary">Kembali</a>
</div>

@include('sales._form', [
    'formAction' => route('sales.store'),
    'formMethod' => 'POST',
    'submitLabel' => 'Simpan Draft',
])
@endsection

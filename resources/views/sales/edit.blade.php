@extends('layouts.app')

@section('title', 'Ubah Draft Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1>Ubah Draft Penjualan</h1>
        <p>{{ $sale->sales_number }}</p>
    </div>
    <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary">Kembali</a>
</div>

@include('sales._form', [
    'formAction' => route('sales.update', $sale),
    'formMethod' => 'PUT',
    'submitLabel' => 'Simpan Perubahan',
])
@endsection

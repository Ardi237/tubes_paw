@extends('layouts.app')

@section('title', 'Ubah Draft Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1>Ubah Draft Penjualan</h1>
        <p>{{ $sale->sales_number }}</p>
    </div>
</div>

@include('sales._form', [
    'formAction' => route('sales.update', $sale),
    'formMethod' => 'PUT',
    'submitLabel' => 'Simpan Perubahan',
])
@endsection

@extends('layouts.app')
@section('title', 'Hasil Pembelian')
@section('content')
<div class="page-header">
    <div><h1>Hasil Pembelian</h1><p>{{ $groupNumber }}</p></div>
    <a href="{{ route('purchases.create') }}" class="btn">Pembelian Baru</a>
</div>
<div class="card detail-card">
    <dl class="detail-meta">
        <div><dt>Jumlah supplier</dt><dd>{{ $purchases->count() }}</dd></div>
        <div><dt>Total kelompok</dt><dd>Rp {{ number_format((float) $purchases->sum('total_amount'), 2, ',', '.') }}</dd></div>
    </dl>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Nomor PO</th><th>Supplier</th><th>Total</th><th>Status</th><th>Dokumen</th></tr></thead>
        <tbody>
        @foreach($purchases as $purchase)
            <tr>
                <td><a class="text-link" href="{{ route('purchases.show', $purchase) }}">{{ $purchase->po_number ?? $purchase->purchase_number }}</a></td>
                <td>{{ $purchase->supplier_name_snapshot }}</td>
                <td>Rp {{ number_format((float) $purchase->total_amount, 2, ',', '.') }}</td>
                <td><x-ui.status :value="$purchase->status" /></td>
                <td>
                    <a class="text-link" href="{{ route('purchases.po', $purchase) }}" target="_blank" rel="noopener">Cetak PO</a>
                    @if($purchase->status === 'posted' && $purchase->transaction_id)
                        · <a class="text-link" href="{{ route('purchases.receipt', $purchase) }}" target="_blank" rel="noopener">Bukti Pembelian</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
<a href="{{ route('purchases.index') }}" class="btn btn-secondary">Riwayat Pembelian</a>
@endsection

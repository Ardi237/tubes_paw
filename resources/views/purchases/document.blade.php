<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentType === 'po' ? 'PO' : 'Bukti Pembelian' }} {{ $purchase->po_number ?? $purchase->purchase_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/purchase-print.css') }}">
</head>
<body>
@php
    $isReceipt = $documentType === 'receipt';
    $money = fn ($value) => 'Rp '.number_format((float) $value, 2, ',', '.');
    $status = match ($purchase->status) { 'posted' => 'DITERIMA & LUNAS', 'cancelled' => 'DIBATALKAN', default => 'BELUM DISELESAIKAN' };
@endphp
<main class="purchase-document">
    <header class="document-header">
        <div class="store"><strong>{{ $purchase->store_name_snapshot }}</strong><p>{{ $purchase->store_address_snapshot }}</p></div>
        <div class="document-title"><h1>{{ $isReceipt ? 'BUKTI PEMBELIAN' : 'PURCHASE ORDER' }}</h1><strong>{{ $isReceipt ? $purchase->purchase_number : ($purchase->po_number ?? $purchase->purchase_number) }}</strong><p class="status">{{ $status }}</p></div>
    </header>
    <section class="document-meta">
        <div><span>Supplier</span><strong>{{ $purchase->supplier_name_snapshot ?? 'Tidak tercatat' }}</strong>
            @if($purchase->supplier_code_snapshot)<p>{{ $purchase->supplier_code_snapshot }}</p>@endif
            @if($purchase->supplier_address_snapshot)<p>{{ $purchase->supplier_address_snapshot }}</p>@endif
        </div>
        <dl>
            <div><dt>Tanggal pembelian</dt><dd>{{ $purchase->purchase_date->format('d-m-Y H:i') }}</dd></div>
            <div><dt>Nomor PO</dt><dd>{{ $purchase->po_number ?? $purchase->purchase_number }}</dd></div>
            <div><dt>Nomor pembelian</dt><dd>{{ $purchase->purchase_number }}</dd></div>
            <div><dt>Dicatat oleh</dt><dd>{{ $purchase->created_by_name_snapshot ?? 'Tidak tercatat' }}</dd></div>
        </dl>
    </section>
    <table>
        <thead><tr><th>No.</th><th>Barang</th><th class="number">Jumlah</th><th class="number">Harga / satuan</th><th class="number">Subtotal</th></tr></thead>
        <tbody>
        @foreach($purchase->details as $detail)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td><strong>{{ $detail->item_name_snapshot }}</strong>
                    @if($detail->product_code_snapshot)<small>{{ $detail->product_code_snapshot }}</small>@endif
                    @if($detail->supplier_product_code_snapshot)<small>Kode supplier: {{ $detail->supplier_product_code_snapshot }}</small>@endif
                    <small>1 {{ $detail->purchase_unit_name_snapshot ?? 'satuan supplier' }} = {{ $detail->conversion_quantity }} {{ $detail->stock_unit_name_snapshot ?? 'satuan stok' }}</small>
                </td>
                <td class="number">{{ $detail->quantity }} {{ $detail->purchase_unit_name_snapshot }}</td>
                <td class="number">{{ $money($detail->purchase_price) }}</td>
                <td class="number">{{ $money($detail->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <section class="summary">
        <div class="grand-total"><strong>Total Pembelian</strong><strong>{{ $money($purchase->total_amount) }}</strong></div>
        @if($isReceipt)
            @if($purchase->payment_account_name_snapshot)
                <div><span>Dibayar dari</span><span>{{ $purchase->payment_account_name_snapshot }}</span></div>
            @endif
            <div><span>Waktu pencatatan pembayaran</span><span>{{ $purchase->posted_at?->format('d-m-Y H:i') ?? 'Tidak tercatat' }}</span></div>
            <div><span>Pembayaran</span><span>{{ $money($purchase->total_amount) }}</span></div>
            <div><span>Sisa tagihan</span><span>{{ $money(0) }}</span></div>
        @endif
    </section>
    @if($purchase->notes)<section class="notes"><strong>Catatan</strong><p>{{ $purchase->notes }}</p></section>@endif
    <footer>
        <p>Kelompok pembelian: {{ $purchase->purchase_group_number ?? 'Tidak tercatat' }}</p>
        @if($isReceipt && $purchase->transaction)<p>Referensi pembayaran: {{ $purchase->transaction->transaction_number }}</p>@endif
    </footer>
</main>
<nav class="print-actions"><a href="{{ route('purchases.show', $purchase) }}">Kembali</a><button type="button" onclick="window.print()">{{ $isReceipt ? 'Cetak Bukti Pembelian' : 'Cetak PO' }}</button></nav>
</body>
</html>

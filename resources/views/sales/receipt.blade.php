<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->receipt_number ?? $sale->sales_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/sales-receipt-print.css') }}">
</head>
<body>
@php
    $subtotal = $sale->details->sum(fn ($detail) => (float) $detail->unit_price * (int) $detail->quantity);
    $discount = $sale->details->sum(fn ($detail) => (float) $detail->discount_amount);
    $money = fn ($amount) => 'Rp '.number_format((float) $amount, 2, ',', '.');
    $storeName = $sale->store_name_snapshot ?? $sale->storeProfile?->name ?? 'Yunus Fotocopy';
    $storeAddress = $sale->store_address_snapshot ?? $sale->storeProfile?->address ?? 'Jl. Payakumbuh, RT 05/RW 06, Menteng Atas, Setiabudi, Jakarta Selatan 12960';
@endphp
<main class="receipt">
    <header><h1>{{ $storeName }}</h1><p>{{ $storeAddress }}</p></header>
    <div class="divider"></div>
    <div class="meta"><span>Struk</span><strong>{{ $sale->receipt_number ?? $sale->sales_number }}</strong></div>
    <div class="meta"><span>Transaksi</span><span>{{ $sale->transaction?->transaction_number ?? $sale->sales_number }}</span></div>
    <div class="meta"><span>Waktu bayar</span><span>{{ ($sale->receipt_issued_at ?? $sale->payment->confirmed_at)->format('d-m-Y H:i') }}</span></div>
    <div class="meta"><span>Kasir</span><span>{{ $sale->user?->username ?? '—' }}</span></div>
    <div class="divider"></div>
    @foreach($sale->details as $detail)
        <div class="item"><strong>{{ $detail->item_name_snapshot ?? ($detail->saleGood?->good?->product?->product_name ?? $detail->saleService?->serviceVariant?->service?->product?->product_name ?? 'Item') }}</strong>
            <div><span>{{ $detail->quantity }} × {{ $money($detail->unit_price) }}</span><span>{{ $money($detail->subtotal) }}</span></div>
            @if((float) $detail->discount_amount > 0)<small>Diskon {{ $money($detail->discount_amount) }}</small>@endif
        </div>
    @endforeach
    <div class="divider"></div>
    <div class="line"><span>Subtotal</span><span>{{ $money($subtotal) }}</span></div>
    @if($discount > 0)<div class="line"><span>Diskon</span><span>− {{ $money($discount) }}</span></div>@endif
    <div class="line total"><strong>Total</strong><strong>{{ $money($sale->total_amount) }}</strong></div>
    <div class="line"><span>Metode</span><span>{{ $sale->payment->method === 'cash' ? 'Tunai' : ($sale->order_mode === 'titip' ? 'QRIS' : 'Non-tunai') }}</span></div>
    <div class="line"><span>Dibayar</span><span>{{ $money($sale->payment->paid_amount) }}</span></div>
    @if($sale->payment->method === 'cash')
        <div class="line"><span>Uang diterima</span><span>{{ $money($sale->payment->cash_received) }}</span></div>
        <div class="line"><span>Kembalian</span><span>{{ $money($sale->payment->change_amount) }}</span></div>
    @elseif($sale->payment->reference)
        <div class="line"><span>Referensi</span><span>{{ $sale->payment->reference }}</span></div>
    @endif
    <div class="divider"></div>
    <footer>LUNAS<br>Terima kasih</footer>
</main>
<nav class="print-actions"><a href="{{ route('sales.show', $sale) }}">Kembali</a><button type="button" onclick="window.print()">Cetak Struk</button></nav>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $sale->invoice_number ?? $sale->sales_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/sales-invoice-print.css') }}">
</head>
<body>
@php
    $subtotal = $sale->details->sum(fn ($detail) => (float) $detail->unit_price * (int) $detail->quantity);
    $discount = $sale->details->sum(fn ($detail) => (float) $detail->discount_amount);
    $money = fn ($amount) => 'Rp '.number_format((float) $amount, 2, ',', '.');
    $storeName = $sale->store_name_snapshot ?? $sale->storeProfile?->name ?? 'Yunus Fotocopy';
    $storeAddress = $sale->store_address_snapshot ?? $sale->storeProfile?->address ?? 'Jl. Payakumbuh, RT 05/RW 06, Menteng Atas, Setiabudi, Jakarta Selatan 12960';
    $isTitip = $sale->order_mode === 'titip' && $sale->accepted_at !== null;
    $isCancelled = $sale->status === 'cancelled';
    $isUnpaidTitip = $isTitip && $sale->status === 'draft';
    $documentStatus = $isCancelled ? 'DIBATALKAN' : ($sale->payment?->confirmed_at ? 'LUNAS' : ($isUnpaidTitip ? 'BELUM DIBAYAR' : 'TERCATAT'));
@endphp
<main class="invoice">
    <header class="header">
        <div class="store"><strong>{{ $storeName }}</strong><p>{{ $storeAddress }}</p></div>
        <div class="document"><h1>{{ $isTitip ? 'Invoice Pesanan Titip' : 'Invoice Penjualan' }}</h1><strong>{{ $sale->invoice_number ?? $sale->sales_number }}</strong><span>{{ $documentStatus }}</span></div>
    </header>
    <section class="meta">
        <div><span>Tanggal terbit</span><strong>{{ ($sale->invoice_issued_at ?? $sale->posted_at ?? $sale->sales_date)->format('d-m-Y H:i') }}</strong></div>
        <div><span>{{ $isTitip ? 'Nomor pesanan' : 'Nomor transaksi' }}</span><strong>{{ $isTitip ? $sale->sales_number : ($sale->transaction?->transaction_number ?? $sale->sales_number) }}</strong></div>
        <div><span>Kasir</span><strong>{{ $sale->user?->username ?? '—' }}</strong></div>
        <div><span>Metode pembayaran</span><strong>{{ $sale->payment?->method === 'cash' ? 'Tunai' : ($sale->payment?->method === 'non_cash' ? ($isTitip ? 'QRIS' : 'Non-tunai') : ($isUnpaidTitip ? 'Belum dibayar' : 'Tidak tercatat')) }}</strong></div>
        @if($isTitip)
            <div><span>Nomor WhatsApp</span><strong>{{ $sale->whatsapp_number }}</strong></div>
            @if($sale->pickup_due_at)
                <div><span>Perkiraan ambil</span><strong>{{ $sale->pickup_due_at->format('d-m-Y H:i') }}</strong></div>
            @endif
        @endif
    </section>
    <table>
        <thead><tr><th>Barang / jasa</th><th class="number">Jumlah</th><th class="number">Harga satuan</th><th class="number">Diskon</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
        @foreach($sale->details as $detail)
            <tr>
                <td>{{ $detail->item_name_snapshot ?? ($detail->saleGood?->good?->product?->product_name ?? $detail->saleService?->serviceVariant?->service?->product?->product_name ?? 'Item') }}</td>
                <td class="number">{{ $detail->quantity }}</td>
                <td class="number">{{ $money($detail->unit_price) }}</td>
                <td class="number">{{ $money($detail->discount_amount) }}</td>
                <td class="number">{{ $money($detail->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($isTitip && $sale->job_note)
        <section class="job-note"><strong>Catatan pekerjaan</strong><p>{{ $sale->job_note }}</p></section>
    @endif
    <section class="totals">
        <div><span>Subtotal</span><span>{{ $money($subtotal) }}</span></div>
        @if($discount > 0)<div><span>Diskon</span><span>− {{ $money($discount) }}</span></div>@endif
        <div class="grand"><strong>Total</strong><strong>{{ $money($sale->total_amount) }}</strong></div>
        @if($sale->payment?->confirmed_at)
            <div><span>Dibayar</span><span>{{ $money($sale->payment->paid_amount) }}</span></div>
            <div><span>Sisa tagihan</span><span>{{ $money(0) }}</span></div>
        @elseif($isUnpaidTitip)
            <div><span>Dibayar</span><span>{{ $money(0) }}</span></div>
            <div><span>Sisa tagihan</span><span>{{ $money($sale->total_amount) }}</span></div>
        @elseif($isCancelled)
            <div><span>Tagihan</span><span>Dibatalkan</span></div>
        @else
            <div><span>Catatan</span><span>Rincian pembayaran transaksi lama tidak tersedia</span></div>
        @endif
    </section>
    <footer>Nomor penjualan: {{ $sale->sales_number }}</footer>
</main>
<nav class="print-actions"><a href="{{ route('sales.show', $sale) }}">Kembali</a><button type="button" onclick="window.print()">Cetak Invoice</button></nav>
</body>
</html>

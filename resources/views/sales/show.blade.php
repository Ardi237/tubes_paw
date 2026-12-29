@extends('layouts.app')

@section('title', 'Detail Penjualan')

@section('content')
@php($isAcceptedTitip = $sale->order_mode === 'titip' && $sale->accepted_at !== null)
<div class="page-header">
    <div>
        <h1>{{ $isAcceptedTitip ? 'Detail Pesanan Titip' : 'Detail Penjualan' }}</h1>
        <p>{{ $sale->sales_number }}</p>
    </div>
    <div class="actions">
        @if($sale->status === 'draft' && ! $isAcceptedTitip)
            <a href="{{ route('sales.edit', $sale) }}" class="btn btn-secondary">Ubah Draft</a>
        @endif
        <a href="{{ route('sales.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="card detail-card">
    <dl class="detail-meta">
        <div><dt>Tanggal</dt><dd>{{ $sale->sales_date->format('d-m-Y H:i') }}</dd></div>
        <div><dt>Petugas</dt><dd>{{ $sale->user->username }}</dd></div>
        <div><dt>Status</dt><dd>
            @if($isAcceptedTitip)
                {{ $sale->status === 'posted' ? 'Lunas' : ($sale->status === 'cancelled' ? 'Dibatalkan' : 'Belum dibayar') }}
            @else
                <x-ui.status :value="$sale->status" />
            @endif
        </dd></div>
    </dl>
    @if($isAcceptedTitip)
        <dl class="detail-meta">
            <div><dt>Nomor WhatsApp</dt><dd>{{ $sale->whatsapp_number }}</dd></div>
            <div><dt>Perkiraan ambil</dt><dd>{{ $sale->pickup_due_at?->format('d-m-Y H:i') ?? '—' }}</dd></div>
            <div><dt>Catatan pekerjaan</dt><dd>{{ $sale->job_note ?: '—' }}</dd></div>
        </dl>
    @else
        <p class="detail-note"><strong>Keterangan:</strong> {{ $sale->description ?: '—' }}</p>
    @endif

    <section class="detail-section">
        <h2>Item Penjualan</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Item</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Diskon</th>
                        <th scope="col">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->details as $detail)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            @if($detail->saleGood)
                                <td>Barang</td>
                                <td>{{ $detail->item_name_snapshot ?? $detail->saleGood->good->product->product_name }}</td>
                            @else
                                <td>Jasa</td>
                                <td>{{ $detail->item_name_snapshot ?? ($detail->saleService->serviceVariant->service->product->product_name.' — '.$detail->saleService->serviceVariant->variant_name) }}</td>
                            @endif
                            <td>{{ $detail->quantity }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $detail->unit_price, 2, ',', '.') }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $detail->discount_amount, 2, ',', '.') }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="detail-total"><span>Total Penjualan</span><strong>Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}</strong></div>
    </section>
</div>

@if($sale->status === 'draft')
    @php($isEmployee = auth()->user()->hak_akses === 'karywan')
    <div class="card detail-action-card" id="payment">
        <h2>{{ $isAcceptedTitip ? 'Bayar Pesanan' : 'Bayar Penjualan' }}</h2>
        @if($isAcceptedTitip)
            <div class="form-actions">
                <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-secondary" target="_blank" rel="noopener">Buka Invoice dan Cetak</a>
            </div>
        @endif
        @unless($isEmployee)
            <p>{{ $isAcceptedTitip ? 'Pesanan belum dibayar dan belum menambah saldo. Pembayaran dapat dilakukan sekarang atau saat pengambilan.' : 'Draft ini belum memengaruhi stok atau saldo akun. Posting akan mengurangi stok barang dan mencatat pembayaran. Jasa tidak mengubah stok.' }}</p>
        @endunless
        <div class="detail-action-form">
            @include('sales._payment_form')
            <form method="POST" action="{{ route('sales.cancel', $sale) }}" data-confirm-title="{{ $isAcceptedTitip ? 'Batalkan pesanan titip?' : 'Batalkan draft penjualan?' }}" data-confirm-message="Pesanan atau draft ini akan dibatalkan dan tidak dapat dibayar." data-confirm-action="Ya, batalkan" data-confirm-tone="danger">
                @csrf
                @if($isAcceptedTitip)
                    <div class="form-group">
                        <label for="cancellation_reason">Alasan pembatalan</label>
                        <textarea id="cancellation_reason" name="cancellation_reason" maxlength="500" required>{{ old('cancellation_reason') }}</textarea>
                        @error('cancellation_reason')<small class="form-error">{{ $message }}</small>@enderror
                    </div>
                @endif
                <button type="submit" class="btn btn-danger">{{ $isAcceptedTitip ? 'Batalkan Pesanan' : ($isEmployee ? 'Batalkan' : 'Batalkan Draft') }}</button>
            </form>
        </div>
        @if(! $isEmployee && $paymentAccounts->isEmpty())
            <p class="text-danger">Belum ada akun penerimaan aktif yang memiliki saldo.</p>
        @elseif($isEmployee && ! $hasCashAccount && $paymentAccounts->isEmpty())
            <p class="text-danger">Belum ada akun penerimaan yang dapat digunakan. Hubungi owner.</p>
        @endif
    </div>
@elseif($sale->status === 'cancelled')
    <div class="card detail-action-card">
        <p>Penjualan atau pesanan ini telah dibatalkan. Detail disimpan sebagai riwayat.</p>
        @if($isAcceptedTitip)
            <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-secondary" target="_blank" rel="noopener">Buka Invoice Dibatalkan</a>
        @endif
        @if($sale->cancellation_reason)
            <p><strong>Alasan:</strong> {{ $sale->cancellation_reason }}</p>
            <p><strong>Dibatalkan oleh:</strong> {{ $sale->cancelledBy?->username ?? '—' }} pada {{ $sale->cancelled_at?->format('d-m-Y H:i') }}</p>
        @endif
    </div>
@elseif($sale->status === 'submitted')
    <div class="card detail-action-card"><p>Penjualan sedang menunggu proses posting.</p></div>
@elseif($sale->status === 'posted')
    <div class="card detail-action-card">
        <h2>Pencatatan Selesai</h2>
        <p>Penjualan sudah diposting ke stok dan keuangan.</p>
        <dl class="detail-meta">
            @if($sale->paymentAccount)
                <div><dt>Akun penerimaan</dt><dd>{{ $sale->paymentAccount->account_name }}</dd></div>
            @endif
            @if($sale->payment)
                <div><dt>Metode</dt><dd>{{ $sale->payment->method === 'cash' ? 'Tunai' : ($isAcceptedTitip ? 'QRIS' : 'Non-tunai') }}</dd></div>
                <div><dt>Dibayar</dt><dd>Rp {{ number_format((float) $sale->payment->paid_amount, 2, ',', '.') }}</dd></div>
                @if($sale->payment->method === 'cash')
                    <div><dt>Uang diterima</dt><dd>Rp {{ number_format((float) $sale->payment->cash_received, 2, ',', '.') }}</dd></div>
                    <div><dt>Kembalian</dt><dd>Rp {{ number_format((float) $sale->payment->change_amount, 2, ',', '.') }}</dd></div>
                @endif
            @endif
            @if($sale->transaction && auth()->user()->hak_akses === 'owner')
                <div>
                    <dt>Transaksi</dt>
                    <dd><a class="text-link" href="{{ route('finance.transactions.show', $sale->transaction) }}">{{ $sale->transaction->transaction_number }}</a></dd>
                </div>
            @endif
        </dl>
        <div class="form-actions">
            @if($sale->payment?->confirmed_at)
                <a href="{{ route('sales.receipt', $sale) }}" class="btn" target="_blank" rel="noopener">Buka Struk dan Cetak</a>
            @endif
            <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-secondary" target="_blank" rel="noopener">Buka Invoice dan Cetak</a>
        </div>
    </div>
@endif
@endsection

@extends('layouts.app')

@section('title', 'Detail Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1>Detail Penjualan</h1>
        <p>{{ $sale->sales_number }}</p>
    </div>
    <div class="actions">
        @if($sale->status === 'draft')
            <a href="{{ route('sales.edit', $sale) }}" class="btn btn-secondary">Ubah Draft</a>
        @endif
        <a href="{{ route('sales.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="card detail-card">
    <dl class="detail-meta">
        <div><dt>Tanggal</dt><dd>{{ $sale->sales_date->format('d-m-Y H:i') }}</dd></div>
        <div><dt>Petugas</dt><dd>{{ $sale->user->username }}</dd></div>
        <div><dt>Status</dt><dd><x-ui.status :value="$sale->status" /></dd></div>
    </dl>
    <p class="detail-note"><strong>Keterangan:</strong> {{ $sale->description ?: '—' }}</p>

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
                                <td>{{ $detail->saleGood->good->product->product_name }}</td>
                            @else
                                <td>Jasa</td>
                                <td>{{ $detail->saleService->serviceVariant->service->product->product_name }} — {{ $detail->saleService->serviceVariant->variant_name }}</td>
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
    <div class="card detail-action-card">
        <h2>Posting Penjualan</h2>
        <p>Draft ini belum memengaruhi stok atau saldo akun. Posting akan mengurangi stok barang dan mencatat pembayaran. Jasa tidak mengubah stok.</p>
        <div class="detail-action-form">
            <form method="POST" action="{{ route('sales.submit', $sale) }}" data-confirm-title="Posting penjualan?" data-confirm-message="Stok barang akan berkurang dan pembayaran dicatat ke akun yang dipilih. Tindakan ini tidak bisa diulang." data-confirm-action="Ya, posting penjualan">
                @csrf
                <div class="form-group">
                    <label for="payment_account_id">Terima pembayaran ke akun</label>
                    <select id="payment_account_id" name="payment_account_id" required>
                        <option value="">Pilih akun penerimaan</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->account_id }}" @selected(old('payment_account_id') == $account->account_id)>{{ $account->account_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn" @disabled($paymentAccounts->isEmpty())>Ajukan dan Posting</button>
            </form>
            <form method="POST" action="{{ route('sales.cancel', $sale) }}" data-confirm-title="Batalkan draft penjualan?" data-confirm-message="Draft ini akan dibatalkan dan tidak dapat diposting." data-confirm-action="Ya, batalkan draft" data-confirm-tone="danger">
                @csrf
                <button type="submit" class="btn btn-danger">Batalkan Draft</button>
            </form>
        </div>
        @if($paymentAccounts->isEmpty())
            <p class="text-danger">Belum ada akun penerimaan aktif yang memiliki saldo.</p>
        @endif
    </div>
@elseif($sale->status === 'cancelled')
    <div class="card detail-action-card"><p>Penjualan ini telah dibatalkan. Detail disimpan sebagai riwayat.</p></div>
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
            @if($sale->transaction && auth()->user()->hak_akses === 'owner')
                <div>
                    <dt>Transaksi</dt>
                    <dd><a class="text-link" href="{{ route('finance.transactions.show', $sale->transaction) }}">{{ $sale->transaction->transaction_number }}</a></dd>
                </div>
            @endif
        </dl>
        <div class="form-actions">
            <a href="{{ route('sales.invoice', $sale) }}" class="btn" target="_blank" rel="noopener">Buka Invoice dan Cetak</a>
        </div>
    </div>
@endif
@endsection

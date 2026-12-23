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

<div class="card">
    <div class="stats-grid">
        <div>
            <small>Tanggal</small>
            <strong style="display:block;">{{ $sale->sales_date->format('d-m-Y H:i') }}</strong>
        </div>
        <div>
            <small>Petugas</small>
            <strong style="display:block;">{{ $sale->user->username }}</strong>
        </div>
        <div>
            <small>Status</small>
            <strong style="display:block;">{{ ucfirst($sale->status) }}</strong>
        </div>
    </div>

    <p><strong>Keterangan:</strong> {{ $sale->description ?: '-' }}</p>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Jenis</th>
                    <th>Item</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Diskon</th>
                    <th>Subtotal</th>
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
                            <td>
                                {{ $detail->saleService->serviceVariant->service->product->product_name }}
                                — {{ $detail->saleService->serviceVariant->variant_name }}
                            </td>
                        @endif
                        <td>{{ $detail->quantity }}</td>
                        <td>Rp {{ number_format((float) $detail->unit_price, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->discount_amount, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 style="margin-top: 20px;">
        Total: Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}
    </h2>

    @if($sale->status === 'draft')
        <p>Draft ini belum memengaruhi stok atau saldo akun.</p>
        <div class="actions" style="margin-top: 16px; align-items: flex-end;">
            <form method="POST" action="{{ route('sales.submit', $sale) }}">
                @csrf
                <div class="form-group" style="margin-bottom: 10px; min-width: 260px;">
                    <label for="payment_account_id">Terima pembayaran ke akun</label>
                    <select id="payment_account_id" name="payment_account_id" required>
                        <option value="">Pilih akun penerimaan</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->account_id }}" @selected(old('payment_account_id') == $account->account_id)>
                                {{ $account->account_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    @disabled($paymentAccounts->isEmpty())
                    onclick="return confirm('Posting penjualan ini? Stok dan saldo akan diperbarui.')"
                >
                    Ajukan dan Posting
                </button>
            </form>

            <form method="POST" action="{{ route('sales.cancel', $sale) }}">
                @csrf
                <button type="submit" class="btn btn-danger" onclick="return confirm('Batalkan draft penjualan ini?')">
                    Batalkan Draft
                </button>
            </form>
        </div>

        @if($paymentAccounts->isEmpty())
            <p class="text-danger">Belum ada akun penerimaan aktif yang memiliki saldo.</p>
        @endif
    @elseif($sale->status === 'cancelled')
        <p>Penjualan ini telah dibatalkan. Detail disimpan sebagai riwayat.</p>
    @elseif($sale->status === 'submitted')
        <p>Penjualan sedang menunggu proses posting.</p>
    @elseif($sale->status === 'posted')
        <p>Penjualan sudah diposting ke stok dan keuangan.</p>
        @if($sale->paymentAccount)
            <p><strong>Akun penerimaan:</strong> {{ $sale->paymentAccount->account_name }}</p>
        @endif
        @if($sale->transaction && auth()->user()->hak_akses === 'owner')
            <p>
                <strong>Transaksi:</strong>
                <a class="text-link" href="{{ route('finance.index') }}#transaction-{{ $sale->transaction_id }}">
                    {{ $sale->transaction->transaction_number }}
                </a>
            </p>
        @endif
        <div class="actions" style="margin-top: 16px;">
            <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-primary" target="_blank" rel="noopener">
                Buka Invoice dan Cetak
            </a>
        </div>
    @endif
</div>
@endsection

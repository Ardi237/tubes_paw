@extends('layouts.app')

@section('title', 'Detail Pembelian')

@section('content')
<div class="page-header">
    <div>
        <h1>Detail Pembelian</h1>
        <p>{{ $purchase->purchase_number }}</p>
    </div>
    <div class="form-actions">
        <a href="{{ route('purchases.po', $purchase) }}" class="btn btn-secondary" target="_blank" rel="noopener">Cetak PO</a>
        @if($purchase->status === 'posted' && $purchase->transaction_id)
            <a href="{{ route('purchases.receipt', $purchase) }}" class="btn btn-secondary" target="_blank" rel="noopener">Bukti Pembelian</a>
        @endif
        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="card detail-card">
    <dl class="detail-meta">
        <div><dt>Tanggal</dt><dd>{{ $purchase->purchase_date->format('d-m-Y H:i') }}</dd></div>
        <div><dt>Nomor PO</dt><dd>{{ $purchase->po_number ?? $purchase->purchase_number }}</dd></div>
        <div><dt>Kelompok Pembelian</dt><dd>@if($purchase->purchase_group_number)<a class="text-link" href="{{ route('purchases.group', $purchase->purchase_group_number) }}">{{ $purchase->purchase_group_number }}</a>@else — @endif</dd></div>
        <div><dt>Supplier</dt><dd><a class="text-link" href="{{ route('suppliers.show', $purchase->supplier_id) }}">{{ $purchase->supplier_name_snapshot ?? $purchase->supplier?->supplier_name ?? '—' }}</a></dd></div>
        <div><dt>Dicatat oleh</dt><dd>{{ $purchase->created_by_name_snapshot ?? $purchase->user?->username ?? '—' }}</dd></div>
        <div><dt>Status</dt><dd><x-ui.status :value="$purchase->status" /></dd></div>
        @if($purchase->paymentAccount)
            <div><dt>Akun pembayaran</dt><dd>{{ $purchase->payment_account_name_snapshot ?? $purchase->paymentAccount->account_name }}</dd></div>
        @endif
        @if($purchase->transaction)
            <div><dt>Transaksi</dt><dd><a class="text-link" href="{{ route('finance.transactions.show', $purchase->transaction) }}">{{ $purchase->transaction->transaction_number }}</a></dd></div>
        @endif
    </dl>
    <p class="detail-note"><strong>Catatan:</strong> {{ $purchase->notes ?: '—' }}</p>

    <section class="detail-section">
        <h2>Daftar Barang</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Nama Barang</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Konversi</th>
                        <th scope="col">Harga Beli</th>
                        <th scope="col">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->details as $detail)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $detail->item_name_snapshot ?? $detail->good?->product?->product_name ?? 'Barang #'.$detail->goods_id }}</td>
                            <td>{{ $detail->quantity }} {{ $detail->purchase_unit_name_snapshot }}</td>
                            <td>{{ $detail->conversion_quantity }} {{ $detail->stock_unit_name_snapshot }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $detail->purchase_price, 0, ',', '.') }}</td>
                            <td class="cell-number">Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="detail-total"><span>Total Pembelian</span><strong>Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}</strong></div>
    </section>
</div>

@if($purchase->status === 'draft')
    <div class="card detail-action-card">
        <h2>Posting Pembelian</h2>
        <p>Posting akan menambah stok barang dan mencatat pembayaran dari akun yang dipilih.</p>
        <div class="detail-action-form">
            <form method="POST" action="{{ route('purchases.submit', $purchase->purchase_id) }}" data-confirm-title="Posting pembelian?" data-confirm-message="Stok barang akan bertambah dan pembayaran dicatat dari akun yang dipilih. Tindakan ini tidak bisa diulang." data-confirm-action="Ya, posting pembelian">
                @csrf
                <div class="form-group">
                    <label for="payment_account_id">Bayar dari akun</label>
                    <select id="payment_account_id" name="payment_account_id" required>
                        <option value="">Pilih akun pembayaran</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->account_id }}" @selected(old('payment_account_id') == $account->account_id)>
                                {{ $account->account_name }} — Saldo Rp {{ number_format((float) $account->balance->current_balance, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button class="btn" type="submit" @disabled($paymentAccounts->isEmpty())>Ajukan dan Posting Pembelian</button>
            </form>
            <form method="POST" action="{{ route('purchases.cancel', $purchase->purchase_id) }}" data-confirm-title="Batalkan draft pembelian?" data-confirm-message="Draft ini akan dibatalkan dan tidak dapat diposting." data-confirm-action="Ya, batalkan draft" data-confirm-tone="danger">
                @csrf
                <button class="btn btn-danger" type="submit">Batalkan Draft</button>
            </form>
        </div>
        @if($paymentAccounts->isEmpty())
            <p class="text-danger">Belum ada akun pembayaran aktif yang memiliki saldo.</p>
        @endif
    </div>
@elseif($purchase->status === 'submitted')
    <div class="card detail-action-card"><p>Pembelian sedang diproses oleh transaction engine.</p></div>
@elseif($purchase->status === 'posted')
    <div class="card detail-action-card"><p>Pembelian sudah diposting ke stok dan transaksi keuangan.</p></div>
@elseif($purchase->status === 'cancelled')
    <div class="card detail-action-card"><p>Pembelian telah dibatalkan. Detail tetap tersimpan sebagai riwayat.</p></div>
@endif
@endsection

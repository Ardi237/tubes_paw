@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
<div class="page-header">
    <div>
        <h1>Detail Transaksi</h1>
        <p>{{ $transaction->transaction_number }}</p>
    </div>
    <a href="{{ route('finance.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<div class="card detail-card">
    <dl class="detail-meta">
        <div><dt>Tanggal</dt><dd>{{ $transaction->transaction_date->format('d-m-Y H:i') }}</dd></div>
        <div><dt>Tipe</dt><dd>{{ $transaction->transactionType->transaction_type_name }}</dd></div>
        <div><dt>Kategori</dt><dd>{{ $transaction->transactionCategory->transaction_categories_name }}</dd></div>
        <div><dt>Sumber</dt><dd>{{ ucfirst($transaction->source_type) }}</dd></div>
        <div><dt>Dicatat oleh</dt><dd>{{ $transaction->createdBy?->username ?? 'Data lama/sistem' }}</dd></div>
    </dl>

    <p class="detail-note"><strong>Keterangan:</strong> {{ $transaction->description ?: '—' }}</p>

    <section class="detail-section">
    <h2>Perubahan Saldo</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Akun</th>
                    <th scope="col">Saldo Sebelum</th>
                    <th scope="col">Uang Masuk</th>
                    <th scope="col">Uang Keluar</th>
                    <th scope="col">Saldo Sesudah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->details as $detail)
                    <tr>
                        <td>{{ $detail->account->account_name }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $detail->balance_before, 2, ',', '.') }}</td>
                        <td class="cell-number text-success">Rp {{ number_format((float) $detail->money_in, 2, ',', '.') }}</td>
                        <td class="cell-number text-danger">Rp {{ number_format((float) $detail->money_out, 2, ',', '.') }}</td>
                        <td class="cell-number">Rp {{ number_format((float) $detail->balance_after, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    </section>

    @if($transaction->reversal)
        <div class="alert alert-danger detail-notice">
            Transaksi ini sudah dibalik oleh
            <a class="text-link" href="{{ route('finance.transactions.show', $transaction->reversal->reversal_transaction_id) }}">
                {{ $transaction->reversal->reversalTransaction->transaction_number }}
            </a>.
            Alasan: {{ $transaction->reversal->reason }}
        </div>
    @elseif($transaction->reverses)
        <div class="alert alert-success detail-notice">
            Ini adalah reversal untuk
            <a class="text-link" href="{{ route('finance.transactions.show', $transaction->reverses->original_transaction_id) }}">
                {{ $transaction->reverses->originalTransaction->transaction_number }}
            </a>.
        </div>
    @elseif($transaction->source_type === 'manual')
        <section class="detail-section">
        <h2>Reversal Transaksi</h2>
        <p>Reversal membuat transaksi lawan. Transaksi asli tetap tersimpan.</p>
        <form method="POST" action="{{ route('finance.transactions.reverse', $transaction) }}" data-confirm-title="Buat reversal transaksi?" data-confirm-message="Transaksi lawan akan dicatat dan saldo diperbarui. Transaksi asli tetap tersimpan." data-confirm-action="Ya, buat reversal" data-confirm-tone="danger">
            @csrf
            <div class="form-group">
                <label for="reason">Alasan reversal</label>
                <textarea id="reason" name="reason" required minlength="5">{{ old('reason') }}</textarea>
            </div>
            <button class="btn btn-danger" type="submit">Buat Reversal</button>
        </form>
        </section>
    @else
        <p class="table-note">Transaksi dari penjualan atau pembelian harus dibatalkan melalui modul asalnya.</p>
    @endif
</div>
@endsection

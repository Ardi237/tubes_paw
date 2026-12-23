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

<div class="card">
    <div class="stats-grid">
        <div><small>Tanggal</small><strong style="display:block;">{{ $transaction->transaction_date->format('d-m-Y H:i') }}</strong></div>
        <div><small>Tipe</small><strong style="display:block;">{{ $transaction->transactionType->transaction_type_name }}</strong></div>
        <div><small>Kategori</small><strong style="display:block;">{{ $transaction->transactionCategory->transaction_categories_name }}</strong></div>
        <div><small>Sumber</small><strong style="display:block;">{{ ucfirst($transaction->source_type) }}</strong></div>
        <div><small>Dicatat oleh</small><strong style="display:block;">{{ $transaction->createdBy?->username ?? 'Data lama/sistem' }}</strong></div>
    </div>

    <p><strong>Keterangan:</strong> {{ $transaction->description ?: '-' }}</p>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Akun</th>
                    <th>Saldo Sebelum</th>
                    <th>Uang Masuk</th>
                    <th>Uang Keluar</th>
                    <th>Saldo Sesudah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->details as $detail)
                    <tr>
                        <td>{{ $detail->account->account_name }}</td>
                        <td>Rp {{ number_format((float) $detail->balance_before, 2, ',', '.') }}</td>
                        <td class="text-success">Rp {{ number_format((float) $detail->money_in, 2, ',', '.') }}</td>
                        <td class="text-danger">Rp {{ number_format((float) $detail->money_out, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->balance_after, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($transaction->reversal)
        <div class="alert alert-danger" style="margin-top: 18px;">
            Transaksi ini sudah dibalik oleh
            <a class="text-link" href="{{ route('finance.transactions.show', $transaction->reversal->reversal_transaction_id) }}">
                {{ $transaction->reversal->reversalTransaction->transaction_number }}
            </a>.
            Alasan: {{ $transaction->reversal->reason }}
        </div>
    @elseif($transaction->reverses)
        <div class="alert alert-success" style="margin-top: 18px;">
            Ini adalah reversal untuk
            <a class="text-link" href="{{ route('finance.transactions.show', $transaction->reverses->original_transaction_id) }}">
                {{ $transaction->reverses->originalTransaction->transaction_number }}
            </a>.
        </div>
    @elseif($transaction->source_type === 'manual')
        <hr style="margin: 22px 0;">
        <h2>Reversal Transaksi</h2>
        <p>Reversal membuat transaksi lawan. Transaksi asli tetap tersimpan.</p>
        <form method="POST" action="{{ route('finance.transactions.reverse', $transaction) }}">
            @csrf
            <div class="form-group">
                <label for="reason">Alasan reversal</label>
                <textarea id="reason" name="reason" required minlength="5">{{ old('reason') }}</textarea>
            </div>
            <button class="btn btn-danger" type="submit" onclick="return confirm('Buat reversal untuk transaksi ini?')">Buat Reversal</button>
        </form>
    @else
        <p class="table-note">Transaksi dari penjualan atau pembelian harus dibatalkan melalui modul asalnya.</p>
    @endif
</div>
@endsection

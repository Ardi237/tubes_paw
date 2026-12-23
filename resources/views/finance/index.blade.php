@extends('layouts.app')

@section('title', 'Ringkasan Keuangan')

@section('content')
    <div class="page-header">
        <div>
            <h1>Ringkasan Keuangan</h1>
            <p>Saldo akun dan transaksi yang sudah dicatat oleh modul keuangan.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="card">
            <p>Saldo Akun Aktif</p>
            <div class="metric-value {{ (float) $totalBalance < 0 ? 'text-danger' : '' }}">
                Rp {{ number_format((float) $totalBalance, 0, ',', '.') }}
            </div>
        </div>
        <div class="card">
            <p>Total Uang Masuk</p>
            <div class="metric-value text-success">Rp {{ number_format((float) $totalMoneyIn, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <p>Total Uang Keluar</p>
            <div class="metric-value text-danger">Rp {{ number_format((float) $totalMoneyOut, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="card">
        <h2>Daftar Akun</h2>
        <p>Halaman ini hanya menampilkan data. Perubahan saldo tetap melalui proses transaksi.</p>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Akun</th>
                        <th>Jenis</th>
                        <th>Nomor</th>
                        <th>Saldo</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td>{{ $account->account_name }}</td>
                            <td>{{ $account->accountType->account_type_name }}</td>
                            <td>{{ $account->account_number ?? '-' }}</td>
                            <td class="{{ (float) ($account->balance?->current_balance ?? 0) < 0 ? 'text-danger' : '' }}">
                                Rp {{ number_format((float) ($account->balance?->current_balance ?? 0), 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="status-badge {{ $account->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada akun keuangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Riwayat Transaksi</h2>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Uang Masuk</th>
                        <th>Uang Keluar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr id="transaction-{{ $transaction->transaction_id }}">
                            <td>{{ $transaction->transaction_number }}</td>
                            <td>{{ $transaction->transaction_date->format('d-m-Y H:i') }}</td>
                            <td>{{ $transaction->transactionCategory->transaction_categories_name }}</td>
                            <td>
                                {{ $transaction->description ?? '-' }}
                                @if($transaction->purchase)
                                    <small class="table-note">
                                        Supplier: {{ $transaction->purchase->supplier->supplier_name }}
                                    </small>
                                @endif
                            </td>
                            <td class="text-success">
                                Rp {{ number_format((float) $transaction->details->sum('money_in'), 0, ',', '.') }}
                            </td>
                            <td class="text-danger">
                                Rp {{ number_format((float) $transaction->details->sum('money_out'), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada transaksi keuangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transactions->links() }}
    </div>
@endsection

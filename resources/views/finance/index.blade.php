@extends('layouts.app')

@section('title', 'Ringkasan Keuangan')

@section('content')
    <div class="page-header">
        <div>
            <h1>Ringkasan Keuangan</h1>
            <p>Saldo akun dan transaksi yang sudah dicatat oleh modul keuangan.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('finance.transactions.create') }}">+ Transaksi Manual</a>
            <a class="btn btn-secondary" href="{{ route('finance.categories.index') }}">Kategori</a>
            <a class="btn btn-secondary" href="{{ route('finance.reconciliation') }}">Rekonsiliasi</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Dari tanggal</label>
                <input id="start_date" type="date" name="start_date" value="{{ $filters['start_date'] }}">
            </div>
            <div class="form-group">
                <label for="end_date">Sampai tanggal</label>
                <input id="end_date" type="date" name="end_date" value="{{ $filters['end_date'] }}">
            </div>
            <div class="form-group">
                <label for="search">Pencarian</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor, akun, kategori">
            </div>
            <div class="form-group">
                <label for="transaction_type_id">Tipe</label>
                <select id="transaction_type_id" name="transaction_type_id">
                    <option value="">Semua tipe</option>
                    @foreach($transactionTypes as $type)
                        <option value="{{ $type->transaction_type_id }}" @selected($filters['transaction_type_id'] === $type->transaction_type_id)>
                            {{ $type->transaction_type_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="transaction_categories_id">Kategori</label>
                <select id="transaction_categories_id" name="transaction_categories_id">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->transaction_categories_id }}" @selected($filters['transaction_categories_id'] === $category->transaction_categories_id)>
                            {{ $category->transaction_categories_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="account_id">Akun</label>
                <select id="account_id" name="account_id">
                    <option value="">Semua akun</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->account_id }}" @selected($filters['account_id'] === $account->account_id)>
                            {{ $account->account_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Tampilkan</button>
            <a class="btn btn-secondary" href="{{ route('finance.export', array_filter($filters)) }}">Ekspor CSV</a>
        </form>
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
            <div class="metric-value text-success">Rp {{ number_format((float) $summary->total_money_in, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <p>Total Uang Keluar</p>
            <div class="metric-value text-danger">Rp {{ number_format((float) $summary->total_money_out, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <p>Arus Kas Bersih</p>
            @php($netCash = (float) $summary->total_money_in - (float) $summary->total_money_out)
            <div class="metric-value {{ $netCash < 0 ? 'text-danger' : 'text-success' }}">
                Rp {{ number_format($netCash, 0, ',', '.') }}
            </div>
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
                        <th>Sumber</th>
                        <th>Keterangan</th>
                        <th>Uang Masuk</th>
                        <th>Uang Keluar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr id="transaction-{{ $transaction->transaction_id }}">
                            <td>{{ $transaction->transaction_number }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d-m-Y H:i') }}</td>
                            <td>{{ $transaction->transaction_categories_name }}</td>
                            <td>{{ ucfirst($transaction->source_type) }}</td>
                            <td>
                                {{ $transaction->description ?? '-' }}
                                @if($transaction->purchase_number)
                                    <small class="table-note">
                                        {{ $transaction->purchase_number }} — {{ $transaction->supplier_name }}
                                    </small>
                                @elseif($transaction->sales_number)
                                    <small class="table-note">{{ $transaction->sales_number }}</small>
                                @endif
                            </td>
                            <td class="text-success">
                                Rp {{ number_format((float) $transaction->total_money_in, 0, ',', '.') }}
                            </td>
                            <td class="text-danger">
                                Rp {{ number_format((float) $transaction->total_money_out, 0, ',', '.') }}
                            </td>
                            <td>
                                <a class="text-link" href="{{ route('finance.transactions.show', $transaction->transaction_id) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Belum ada transaksi keuangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transactions->links() }}
    </div>
@endsection

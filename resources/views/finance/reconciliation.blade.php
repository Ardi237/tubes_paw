@extends('layouts.app')

@section('title', 'Rekonsiliasi Saldo')

@section('content')
<div class="page-header">
    <div>
        <h1>Rekonsiliasi Saldo</h1>
        <p>Pemeriksaan read-only antara saldo akun dan audit trail transaksi.</p>
    </div>
    <a href="{{ route('finance.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<div class="card report-panel">
    <div class="report-panel-header"><h2>Hasil Pemeriksaan</h2><p>Saldo audit dibandingkan dengan saldo akun saat ini.</p></div>
    <div class="table-responsive"><table class="data-table">
        <thead><tr><th>Akun</th><th>Detail</th><th>Saldo Audit</th><th>Saldo Aktual</th><th>Status</th><th>Temuan</th></tr></thead>
        <tbody>
            @forelse($results as $result)
                <tr>
                    <td>{{ $result->account->account_name }}</td>
                    <td>{{ $result->detail_count }}</td>
                    <td>Rp {{ number_format((float) $result->expected_balance, 2, ',', '.') }}</td>
                    <td>Rp {{ number_format((float) $result->actual_balance, 2, ',', '.') }}</td>
                    <td>
                        <span class="status-badge {{ $result->is_consistent ? 'status-active' : 'status-inactive' }}">
                            {{ $result->is_consistent ? 'Cocok' : 'Selisih' }}
                        </span>
                    </td>
                    <td>
                        @forelse($result->issues as $issue)
                            <small class="table-note text-danger">{{ $issue }}</small>
                        @empty
                            <small>Tidak ada masalah.</small>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">Belum ada akun untuk diperiksa.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
@endsection

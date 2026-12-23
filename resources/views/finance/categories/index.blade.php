@extends('layouts.app')

@section('title', 'Kategori Keuangan')

@section('content')
<div class="page-header">
    <div>
        <h1>Kategori Keuangan</h1>
        <p>Kategori sistem tidak dapat diubah. Kategori manual yang sudah dipakai tidak dapat diedit, tetapi boleh dinonaktifkan agar tidak dipakai pada transaksi baru.</p>
    </div>
    <a href="{{ route('finance.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('finance.categories.store') }}" class="card">
    @csrf
    <h2>Tambah Kategori Manual</h2>
    <div class="filter-form">
        <div class="form-group">
            <label for="transaction_type_id">Jenis</label>
            <select id="transaction_type_id" name="transaction_type_id" required>
                @foreach($types as $type)
                    <option value="{{ $type->transaction_type_id }}">{{ $type->transaction_type_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="transaction_categories_code">Kode</label>
            <input id="transaction_categories_code" name="transaction_categories_code" maxlength="20" required>
        </div>
        <div class="form-group">
            <label for="transaction_categories_name">Nama</label>
            <input id="transaction_categories_name" name="transaction_categories_name" maxlength="100" required>
        </div>
        <button class="btn" type="submit">Simpan Kategori</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Pemakaian</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td>{{ $category->transaction_categories_code }}</td>
                        <td>{{ $category->transaction_categories_name }}</td>
                        <td>{{ $category->transactionType->transaction_type_name }}</td>
                        <td>{{ $category->transactions_count }} transaksi</td>
                        <td>
                            <span class="status-badge {{ $category->is_active ? 'status-active' : 'status-inactive' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if($category->is_system)<small class="table-note">Sistem</small>@endif
                        </td>
                        <td>
                            @if(! $category->is_system && $category->transactions_count === 0)
                                <form method="POST" action="{{ route('finance.categories.update', $category) }}" class="actions">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="transaction_type_id" value="{{ $category->transaction_type_id }}">
                                    <input name="transaction_categories_code" value="{{ $category->transaction_categories_code }}" required style="max-width:130px;">
                                    <input name="transaction_categories_name" value="{{ $category->transaction_categories_name }}" required style="max-width:180px;">
                                    <button class="btn btn-secondary" type="submit">Ubah</button>
                                </form>
                            @endif
                            @if(! $category->is_system && $category->is_active)
                                <form method="POST" action="{{ route('finance.categories.deactivate', $category) }}" class="inline-form" style="margin-top:6px;">
                                    @csrf
                                    <button class="btn btn-danger" type="submit">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

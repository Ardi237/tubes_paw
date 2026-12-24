@extends('layouts.app')

@section('title', 'Transaksi Manual')

@section('content')
<div class="page-header">
    <div>
        <h1>Transaksi Manual</h1>
        <p>Catat pemasukan atau pengeluaran. Transaksi yang diposting tidak dapat diedit.</p>
    </div>
    <a href="{{ route('finance.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('finance.transactions.store') }}" class="card transaction-form" data-manual-transaction-form>
    @csrf

    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Transaksi</h2><p>Pilih jenis, kategori, akun, dan nominal yang akan dicatat.</p></div></div>
        <div class="form-grid">
    <div class="form-group">
        <label for="transaction_type_id">Jenis transaksi</label>
        <select id="transaction_type_id" name="transaction_type_id" required data-transaction-type>
            <option value="">Pilih jenis</option>
            @foreach($types as $type)
                <option value="{{ $type->transaction_type_id }}" @selected(old('transaction_type_id') == $type->transaction_type_id)>
                    {{ $type->transaction_type_name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="transaction_categories_id">Kategori</label>
        <select id="transaction_categories_id" name="transaction_categories_id" required data-transaction-category>
            <option value="">Pilih kategori</option>
            @foreach($categories as $category)
                <option
                    value="{{ $category->transaction_categories_id }}"
                    data-type-id="{{ $category->transaction_type_id }}"
                    @selected(old('transaction_categories_id') == $category->transaction_categories_id)
                >
                    {{ $category->transaction_categories_name }}
                </option>
            @endforeach
        </select>
        @if($categories->isEmpty())
            <small class="text-danger">Buat kategori manual terlebih dahulu melalui menu Kategori.</small>
        @endif
    </div>

    <div class="form-group">
        <label for="account_id">Akun</label>
        <select id="account_id" name="account_id" required>
            <option value="">Pilih akun</option>
            @foreach($accounts as $account)
                <option value="{{ $account->account_id }}" @selected(old('account_id') == $account->account_id)>
                    {{ $account->account_name }} — Saldo Rp {{ number_format((float) $account->balance->current_balance, 0, ',', '.') }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="transaction_date">Tanggal</label>
        <input id="transaction_date" type="datetime-local" name="transaction_date" value="{{ old('transaction_date', now()->format('Y-m-d\TH:i')) }}" required>
    </div>

    <div class="form-group">
        <label for="amount">Nominal</label>
        <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required>
    </div>

    <div class="form-group form-field-wide">
        <label for="description">Keterangan</label>
        <textarea id="description" name="description" placeholder="Tujuan transaksi">{{ old('description') }}</textarea>
    </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn" type="submit" @disabled($categories->isEmpty() || $accounts->isEmpty())>Posting Transaksi</button>
        <a class="btn btn-secondary" href="{{ route('finance.index') }}">Batal</a>
    </div>
</form>

@push('scripts')
<script>
    (() => {
        const type = document.querySelector('[data-transaction-type]');
        const category = document.querySelector('[data-transaction-category]');

        function filterCategories() {
            const selectedType = type.value;

            Array.from(category.options).forEach((option, index) => {
                if (index === 0) return;
                option.hidden = selectedType !== '' && option.dataset.typeId !== selectedType;
            });

            if (category.selectedOptions[0]?.hidden) {
                category.value = '';
            }
        }

        type.addEventListener('change', filterCategories);
        filterCategories();
    })();
</script>
@endpush
@endsection

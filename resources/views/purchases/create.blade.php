@extends('layouts.app')

@section('title', 'Input Pembelian')

@section('content')
@php
    $detailRows = old('details');
    $detailRows = is_array($detailRows) && count($detailRows) > 0
        ? array_slice(array_values($detailRows), 0, 100)
        : [['goods_supplier_id' => '', 'quantity' => 1, 'purchase_price' => '']];
@endphp
<div class="page-header">
    <div><h1>Input Pembelian Barang</h1><p>Pilih barang dari satu atau beberapa supplier. Konfirmasi mencatat barang diterima dan pembayaran lunas.</p></div>
    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Kembali</a>
</div>
<form id="purchase_form" method="POST" action="{{ route('purchases.store') }}" class="card transaction-form"
      data-confirm-title="Selesaikan pembelian?" data-confirm-action="Ya, konfirmasi pembelian">
    @csrf
    <input type="hidden" name="checkout_key" value="{{ old('checkout_key', (string) \Illuminate\Support\Str::uuid()) }}">
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Pembelian</h2></div></div>
        <div class="form-grid">
            <div class="form-group">
                <label for="purchase_date">Tanggal Pembelian</label>
                <input id="purchase_date" type="datetime-local" name="purchase_date" value="{{ old('purchase_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="form-group">
                <label for="payment_account_id">Bayar dari Akun</label>
                <select id="payment_account_id" name="payment_account_id" required>
                    <option value="">Pilih akun pembayaran</option>
                    @foreach($paymentAccounts as $account)
                        <option value="{{ $account->account_id }}" data-balance="{{ $account->balance->current_balance }}" @selected(old('payment_account_id') == $account->account_id)>
                            {{ $account->account_name }} — Saldo Rp {{ number_format((float) $account->balance->current_balance, 2, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group form-field-wide">
                <label for="purchase_notes">Catatan</label>
                <textarea id="purchase_notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea>
            </div>
        </div>
    </section>
    <section class="form-section">
        <div class="form-section-heading">
            <div><h2>Daftar Barang</h2><p>Pilih supplier untuk membatasi daftar barang, atau cari barang lalu pilih supplier yang menyediakannya.</p></div>
            <button type="button" id="add_item" class="btn btn-secondary">Tambah Barang</button>
        </div>
        @if($goodsSuppliers->isEmpty())<p class="text-danger">Belum ada barang aktif yang terhubung ke supplier.</p>@endif
        <div id="purchase_items" class="form-row-list">
            @foreach($detailRows as $index => $row)
                @include('purchases._row', compact('index', 'row'))
            @endforeach
        </div>
    </section>
    <section class="form-section" aria-live="polite">
        <div class="form-section-heading"><div><h2>Ringkasan per Supplier</h2><p>Setiap supplier mendapatkan satu nomor PO dan pembelian tersendiri.</p></div></div>
        <div class="table-responsive"><table class="data-table">
            <thead><tr><th>Supplier</th><th>Jenis Barang</th><th>Total</th></tr></thead>
            <tbody id="supplier_summary"></tbody>
        </table></div>
        <div class="detail-total"><span>Total Seluruh Pembelian</span><strong id="grand_total">Rp 0,00</strong></div>
        <p id="balance_hint" class="form-hint"></p>
    </section>
    <section class="form-section">
        <label class="checkbox-field">
            <input type="checkbox" name="receipt_confirmed" value="1" required @checked(old('receipt_confirmed'))>
            Barang sudah diterima lengkap dan pembayaran sudah dilakukan dari akun yang dipilih.
        </label>
        @if($paymentAccounts->isEmpty())<p class="text-danger">Belum ada akun pembayaran aktif yang memiliki catatan saldo.</p>@endif
    </section>
    <div class="form-actions">
        <button id="confirm_purchase" class="btn" type="submit" @disabled($paymentAccounts->isEmpty() || $goodsSuppliers->isEmpty())>Konfirmasi Pembelian</button>
        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>
<template id="purchase_row_template">
    @include('purchases._row', ['index' => '__INDEX__', 'row' => ['goods_supplier_id' => '', 'quantity' => 1, 'purchase_price' => '']])
</template>
@push('scripts')
<script src="{{ asset('js/purchase-checkout.js') }}" defer></script>
@endpush
@endsection

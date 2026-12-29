@extends('layouts.app')

@section('title', 'Kasir Penjualan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sales-cashier.css') }}">
@endpush

@section('content')
<div class="page-header">
    <div>
        <h1>Buat Draft Penjualan</h1>
        <p>Pilih barang atau jasa untuk penjualan langsung, atau jasa untuk pesanan titip.</p>
    </div>
    <div class="actions">
        <a href="{{ route('sales.titip.index') }}" class="btn btn-secondary">Cari Pesanan Titip</a>
        <a href="{{ route('sales.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Transaksi belum tersimpan.</strong> Periksa isian dan jumlahnya, lalu coba lagi.
    </div>
@endif

<form method="POST" action="{{ route(old('order_mode') === 'titip' ? 'sales.titip.store' : 'sales.store') }}"
    class="cashier-form" data-cashier-form data-direct-action="{{ route('sales.store') }}"
    data-titip-action="{{ route('sales.titip.store') }}">
    @csrf

    <fieldset class="cashier-mode card" data-mode-fieldset>
        <legend>Jenis transaksi</legend>
        <label><input type="radio" name="order_mode" value="direct" data-order-mode @checked(old('order_mode', 'direct') !== 'titip')> Selesai langsung</label>
        <label><input type="radio" name="order_mode" value="titip" data-order-mode @checked(old('order_mode') === 'titip')> Titip berkas</label>
    </fieldset>

    <div class="cashier-meta card" data-direct-fields>
        <div class="form-group">
            <label for="sales_date">Tanggal penjualan</label>
            <input id="sales_date" type="datetime-local" name="sales_date"
                value="{{ old('sales_date', now()->format('Y-m-d\TH:i')) }}" required>
            @error('sales_date')<small class="form-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="description">Keterangan <small>(opsional)</small></label>
            <input id="description" type="text" name="description" value="{{ old('description') }}"
                placeholder="Misalnya: pelanggan mengambil pesanan sore">
            @error('description')<small class="form-error">{{ $message }}</small>@enderror
        </div>
        <div class="cashier-operator"><small>Kasir</small><strong>{{ auth()->user()->username }}</strong></div>
    </div>

    <div class="cashier-titip card" data-titip-fields hidden>
        <div class="form-group">
            <label for="whatsapp_number">Nomor WhatsApp pelanggan</label>
            <input id="whatsapp_number" type="tel" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
                maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel" data-titip-phone disabled>
            @error('whatsapp_number')<small class="form-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="job_note">Catatan pekerjaan <small>(opsional)</small></label>
            <textarea id="job_note" name="job_note" maxlength="1000" rows="2" disabled>{{ old('job_note') }}</textarea>
            @error('job_note')<small class="form-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="pickup_due_at">Perkiraan waktu ambil <small>(opsional)</small></label>
            <input id="pickup_due_at" type="datetime-local" name="pickup_due_at" value="{{ old('pickup_due_at') }}" disabled>
            @error('pickup_due_at')<small class="form-error">{{ $message }}</small>@enderror
        </div>
        <p>Pesanan titip hanya berisi jasa. Nomor WA dapat dipakai untuk mencari pesanan ini nanti.</p>
    </div>

    <div class="cashier-layout">
        <section class="cashier-catalog card" aria-labelledby="catalog-title">
            <div class="cashier-section-heading">
                <div><h2 id="catalog-title">Pilih produk</h2><p>Tekan + Tambah Item untuk memasukkan produk ke keranjang.</p></div>
            </div>
            <div class="cashier-filters">
                <div class="form-group">
                    <label for="catalog-search">Cari nama produk</label>
                    <input id="catalog-search" type="search" placeholder="Ketik nama barang atau jasa" autocomplete="off" data-catalog-search>
                </div>
                <div class="form-group">
                    <label for="catalog-type">Kategori</label>
                    <select id="catalog-type" data-catalog-type>
                        <option value="all">Semua</option>
                        <option value="goods">Barang</option>
                        <option value="service">Jasa</option>
                    </select>
                </div>
            </div>
            <div class="cashier-products" data-catalog-list>
                @foreach($goods as $good)
                    <button type="button" class="cashier-product" data-catalog-item
                        data-key="goods:{{ $good->goods_id }}" data-type="goods" data-id="{{ $good->goods_id }}"
                        data-name="{{ $good->product->product_name }}" data-price="{{ $good->product->selling_price }}"
                        data-stock="{{ $good->stock_quantity }}" @disabled($good->stock_quantity < 1)>
                        <span class="cashier-product-type">Barang</span>
                        <strong>{{ $good->product->product_name }}</strong>
                        <span class="cashier-product-price">Rp {{ number_format((float) $good->product->selling_price, 2, ',', '.') }}</span>
                        <small>Stok {{ number_format($good->stock_quantity, 0, ',', '.') }}</small>
                        <span class="cashier-product-add">{{ $good->stock_quantity < 1 ? 'Stok habis' : '+ Tambah Item' }}</span>
                    </button>
                @endforeach
                @foreach($serviceVariants as $variant)
                    <button type="button" class="cashier-product" data-catalog-item
                        data-key="service:{{ $variant->service_variant_id }}" data-type="service"
                        data-id="{{ $variant->service_variant_id }}"
                        data-name="{{ $variant->service->product->product_name }} — {{ $variant->variant_name }}"
                        data-price="{{ $variant->selling_price }}">
                        <span class="cashier-product-type">Jasa</span>
                        <strong>{{ $variant->service->product->product_name }} — {{ $variant->variant_name }}</strong>
                        <span class="cashier-product-price">Rp {{ number_format((float) $variant->selling_price, 2, ',', '.') }}</span>
                        <small>Per layanan</small>
                        <span class="cashier-product-add">+ Tambah Item</span>
                    </button>
                @endforeach
            </div>
            <p class="cashier-no-results" data-catalog-empty hidden>Tidak ada produk yang cocok.</p>
            @if($goods->isEmpty() && $serviceVariants->isEmpty())
                <p class="cashier-no-results">Belum ada barang atau jasa aktif yang dapat dijual.</p>
            @endif
        </section>

        <aside class="cashier-cart card" aria-labelledby="cart-title">
            <div class="cashier-section-heading">
                <div><h2 id="cart-title">Keranjang</h2><p><span data-cart-count>0</span> jenis item dipilih</p></div>
            </div>
            <p class="cashier-cart-empty" data-cart-empty>Belum ada item. Pilih produk di sebelah kiri.</p>
            <div class="cashier-cart-list" data-cart-list></div>
            <div class="cashier-totals" aria-live="polite">
                <div><span>Subtotal</span><span data-cart-subtotal>Rp 0,00</span></div>
                <div><span>Diskon</span><span data-cart-discount>Rp 0,00</span></div>
                <div class="cashier-total"><span>Perkiraan total</span><strong data-cart-total>Rp 0,00</strong></div>
            </div>
            <p class="cashier-server-note">Total resmi dihitung ulang oleh server saat transaksi disimpan.</p>
            <button type="submit" class="btn btn-primary cashier-submit" data-cart-submit data-direct-submit disabled>Simpan Draft</button>
            <div data-titip-actions hidden>
                <button type="submit" name="payment_timing" value="now" class="btn btn-primary cashier-submit" data-cart-submit disabled>Bayar sekarang</button>
                <button type="submit" name="payment_timing" value="later" class="btn btn-secondary cashier-submit" data-cart-submit disabled>Bayar saat ambil</button>
            </div>
        </aside>
    </div>
</form>

<template data-cart-row-template>
    <div class="cashier-cart-row" data-cart-row>
        <div class="cashier-cart-row-heading">
            <div><strong data-row-name></strong><small data-row-price></small></div>
            <button type="button" class="btn btn-secondary btn-sm" data-row-remove>Hapus</button>
        </div>
        <div class="cashier-cart-row-controls">
            <div class="form-group"><label data-row-quantity-label>Jumlah</label><input type="number" min="1" max="1000000" required data-row-quantity></div>
            <div class="form-group"><label data-row-discount-label>Diskon (Rp)</label><input type="number" min="0" step="0.01" data-row-discount></div>
        </div>
        <div class="cashier-cart-row-total"><span>Jumlah</span><strong data-row-total>Rp 0,00</strong></div>
        <input type="hidden" data-row-type>
        <input type="hidden" data-row-id>
    </div>
</template>
@endsection

@push('scripts')
<script>window.cashierInitialItems = {{ Illuminate\Support\Js::from(old('details', [])) }};</script>
<script src="{{ asset('js/sales-cashier.js') }}" defer></script>
@endpush

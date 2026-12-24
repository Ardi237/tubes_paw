@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
<div class="page-header">
    <div><h1>Tambah Supplier Baru</h1><p>Isi identitas dan kontak pemasok barang.</p></div>
    <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('suppliers.store') }}" class="card transaction-form">
    @csrf
    <section class="form-section">
        <div class="form-section-heading"><div><h2>Informasi Supplier</h2></div></div>
        <div class="form-grid">
            <div class="form-group">
                <label for="supplier_code">Kode Supplier</label>
                <input id="supplier_code" type="text" name="supplier_code" value="{{ old('supplier_code') }}" maxlength="30" required>
            </div>
            <div class="form-group">
                <label for="supplier_name">Nama Supplier</label>
                <input id="supplier_name" type="text" name="supplier_name" value="{{ old('supplier_name') }}" required>
            </div>
            <div class="form-group">
                <label for="contact_person">Nama Kontak</label>
                <input id="contact_person" type="text" name="contact_person" value="{{ old('contact_person') }}">
            </div>
            <div class="form-group">
                <label for="phone">Nomor Telepon</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}">
            </div>
            <div class="form-group form-field-wide">
                <label for="address">Alamat</label>
                <textarea id="address" name="address">{{ old('address') }}</textarea>
            </div>
            <label class="checkbox-field form-field-wide">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', 1))>
                Supplier aktif
            </label>
        </div>
    </section>
    <div class="form-actions">
        <button type="submit" class="btn">Simpan Supplier</button>
        <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>
@endsection

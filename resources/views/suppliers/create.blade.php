@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')

<div class="card">

    <h2>Tambah Supplier Baru</h2>

    <form method="POST" action="{{ route('suppliers.store') }}">

        @csrf

        <label>Kode Supplier</label>
        <input type="text"
               name="supplier_code"
               value="{{ old('supplier_code') }}"
               maxlength="30"
               required>

        <label>Nama Supplier</label>
        <input type="text"
               name="supplier_name"
               value="{{ old('supplier_name') }}"
               required>

        <label>Nama Kontak</label>
        <input type="text"
               name="contact_person"
               value="{{ old('contact_person') }}">

        <label>Nomor Telepon</label>
        <input type="text"
               name="phone"
               value="{{ old('phone') }}"
               maxlength="20">

        <label>Email</label>
        <input type="email"
               name="email"
               value="{{ old('email') }}">

        <label>Alamat</label>
        <textarea name="address">{{ old('address') }}</textarea>

        <label>
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   checked
                   style="width:auto;">
            Supplier aktif
        </label>

        <br><br>

        <button type="submit" class="btn">
            Simpan Supplier
        </button>

        <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

@endsection

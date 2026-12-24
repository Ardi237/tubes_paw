@extends('layouts.app')

@section('title', 'Data Supplier')

@section('content')

<div class="card">

    <h2>Manajemen Supplier</h2>
    <p>Kelola data pemasok barang Yusuf Fotocopy.</p>

    <a href="{{ route('suppliers.create') }}" class="btn">
        + Tambah Supplier
    </a>

    <form method="GET" action="{{ route('suppliers.index') }}">

        <label>Cari Supplier</label>

        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Nama atau kode supplier">

        <label for="sort">Urutkan</label>
        <select id="sort" name="sort">
            <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
            <option value="name_desc" @selected($sort === 'name_desc')>Nama Z–A</option>
        </select>

        <br><br>

        <button type="submit" class="btn">Cari</button>

        <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">
            Reset
        </a>

    </form>

    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Supplier</th>
                <th>Kontak</th>
                <th>Telepon</th>
                <th>Barang Terhubung</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse($suppliers as $supplier)

                <tr>
                    <td>{{ $suppliers->firstItem() + $loop->index }}</td>

                    <td>{{ $supplier->supplier_code }}</td>

                    <td>{{ $supplier->supplier_name }}</td>

                    <td>{{ $supplier->contact_person ?? '-' }}</td>

                    <td>{{ $supplier->phone ?? '-' }}</td>

                    <td>
                        {{ $supplier->goodsSuppliers->where('is_active', true)->count() }}
                        barang
                    </td>

                    <td>
                        {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                    </td>

                    <td>
                        <div class="actions">

                            <a href="{{ route('suppliers.show', $supplier->supplier_id) }}"
                               class="btn btn-secondary">
                                Detail
                            </a>

                            <a href="{{ route('suppliers.edit', $supplier->supplier_id) }}"
                               class="btn">
                                Edit
                            </a>

                            @if($supplier->is_active)

                                <form method="POST"
                                      action="{{ route('suppliers.destroy', $supplier->supplier_id) }}"
                                      onsubmit="return confirm('Nonaktifkan supplier ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-danger">
                                        Nonaktifkan
                                    </button>

                                </form>

                            @endif

                        </div>
                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="8">Belum ada data supplier.</td>
                </tr>

            @endforelse

        </tbody>
    </table>
    </div>

    <br>

    {{ $suppliers->links() }}

</div>

@endsection

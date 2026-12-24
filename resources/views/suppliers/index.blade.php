@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
<x-ui.list-header title="Supplier" description="Kelola pemasok barang Yunus Fotocopy.">
    <a href="{{ route('suppliers.create') }}" class="btn">Tambah Supplier</a>
</x-ui.list-header>

<div class="card list-panel">
    <form method="GET" action="{{ route('suppliers.index') }}" class="list-filters">
        <div class="form-group filter-search">
            <label for="supplier-search">Cari supplier</label>
            <input id="supplier-search" type="search" name="search" value="{{ $search }}" placeholder="Nama atau kode supplier">
        </div>
        <div class="form-group">
            <label for="supplier-sort">Urutkan</label>
            <select id="supplier-sort" name="sort">
                <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
                <option value="name_desc" @selected($sort === 'name_desc')>Nama Z–A</option>
            </select>
        </div>
        <div class="list-filter-actions">
            <button type="submit" class="btn">Tampilkan</button>
            <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <x-ui.list-summary :paginator="$suppliers" name="supplier" />
    @if($suppliers->isEmpty())
        <div class="list-empty">Belum ada supplier yang sesuai pilihan.</div>
    @else
    <div class="table-responsive">
        <table class="data-table list-table">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Kode</th>
                    <th scope="col">Nama Supplier</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Telepon</th>
                    <th scope="col">Barang Terhubung</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suppliers as $supplier)
                    <tr>
                        <td>{{ $suppliers->firstItem() + $loop->index }}</td>
                        <td>{{ $supplier->supplier_code }}</td>
                        <td><strong>{{ $supplier->supplier_name }}</strong></td>
                        <td>{{ $supplier->contact_person ?? '—' }}</td>
                        <td>{{ $supplier->phone ?? '—' }}</td>
                        <td class="cell-number">{{ $supplier->goodsSuppliers->where('is_active', true)->count() }} barang</td>
                        <td><x-ui.status :value="$supplier->is_active ? 'active' : 'inactive'" :label="$supplier->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                        <td>
                            <div class="actions list-row-actions">
                                <a href="{{ route('suppliers.show', $supplier->supplier_id) }}" class="btn btn-secondary btn-sm">Detail</a>
                                <a href="{{ route('suppliers.edit', $supplier->supplier_id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                @if($supplier->is_active)
                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier->supplier_id) }}" data-confirm-title="Nonaktifkan supplier?" data-confirm-message="{{ $supplier->supplier_name }} tidak dapat dipilih untuk pembelian baru. Riwayatnya tetap tersimpan." data-confirm-action="Ya, nonaktifkan" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if($suppliers->hasPages())
        <div class="list-pagination">{{ $suppliers->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

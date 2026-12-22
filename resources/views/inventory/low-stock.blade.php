
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stok Minimum</title>
    <style>
        body { font-family: Arial; padding: 25px; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
        }
        th { background: #dc2626; color: white; }
        .warning { color: red; font-weight: bold; }
    </style>
</head>
<body>

<h1>Daftar Stok Minimum</h1>

<a href="{{ route('inventory.dashboard') }}">Kembali</a>

<table>
    <thead>
        <tr>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Stok Saat Ini</th>
            <th>Minimum Stok</th>
            <th>Status</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($goods as $item)
        <tr>
            <td>{{ $item->product_code }}</td>
            <td>{{ $item->product_name }}</td>
            <td>{{ $item->stock_quantity }}</td>
            <td>{{ $item->minimum_stock }}</td>
            <td class="warning">Stok Rendah</td>
        </tr>
        @empty
        <tr>
            <td colspan="5">
                Tidak ada barang dengan stok minimum.
            </td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $goods->links() }}

</body>
</html>

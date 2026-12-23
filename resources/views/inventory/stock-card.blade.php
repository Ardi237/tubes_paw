
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Stok</title>
    <style>
        body { font-family: Arial; padding: 25px; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th { background: #2563eb; color: white; }
    </style>
</head>
<body>

<h1>Kartu Stok Barang</h1>

<a href="{{ route('inventory.dashboard') }}">Kembali</a>

<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>Nama Barang</th>
            <th>Sumber</th>
            <th>Stok Sebelum</th>
            <th>Stok Masuk</th>
            <th>Stok Keluar</th>
            <th>Stok Sesudah</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($movements as $item)
        <tr>
            <td>{{ $item->created_at }}</td>
            <td>{{ $item->product_name }}</td>
            <td>{{ $item->source_type }}</td>
            <td>{{ $item->stock_before }}</td>
            <td>{{ $item->stock_in }}</td>
            <td>{{ $item->stock_out }}</td>
            <td>{{ $item->stock_after }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="7">
                Belum ada riwayat pergerakan stok.
            </td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $movements->links() }}

</body>
</html>

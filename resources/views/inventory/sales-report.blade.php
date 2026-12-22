
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan</title>
    <style>
        body { font-family: Arial; padding: 25px; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
        }
        th { background: #16a34a; color: white; }
    </style>
</head>
<body>

<h1>Laporan Penjualan</h1>

<a href="{{ route('inventory.dashboard') }}">Kembali</a>

<form method="GET">
    <label>Dari:</label>
    <input type="date" name="start_date" value="{{ $start }}">

    <label>Sampai:</label>
    <input type="date" name="end_date" value="{{ $end }}">

    <button type="submit">Cari</button>

    <a href="{{ route('inventory.sales-export', [
        'start_date' => $start,
        'end_date' => $end
    ]) }}">
        Ekspor CSV
    </a>
</form>

<br>

<table>
    <thead>
        <tr>
            <th>Nomor Penjualan</th>
            <th>Tanggal</th>
            <th>Jumlah Item</th>
            <th>Total Penjualan</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($reports as $item)
        <tr>
            <td>{{ $item->sales_number }}</td>
            <td>{{ $item->sales_date }}</td>
            <td>{{ $item->total_items }}</td>
            <td>
                Rp {{ number_format($item->total_sales, 0, ',', '.') }}
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="4">Belum ada data penjualan.</td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $reports->links() }}

</body>
</html>

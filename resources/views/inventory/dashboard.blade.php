<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Inventory - Syah</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px #ddd;
        }

        .number {
            font-size: 26px;
            font-weight: bold;
            color: #2563eb;
        }

        a, button {
            padding: 10px;
            margin: 5px;
            display: inline-block;
        }

        input {
            padding: 9px;
        }
    </style>
</head>
<body>
<div class="container">

    <h1>Dashboard Persediaan</h1>
    <p>Syah Raditya - PAW2</p>

    <form method="GET">
        <label>Dari tanggal:</label>
        <input type="date" name="start_date"
               value="{{ $start }}">

        <label>Sampai tanggal:</label>
        <input type="date" name="end_date"
               value="{{ $end }}">

        <button type="submit">Filter</button>
    </form>

    <!-- TAMBAHAN: mulai -->
    <p><small>
        Sumber data: Penjualan dari tabel sales dan sales_detail.
        Total stok, jumlah produk, dan stok minimum dari tabel goods (kondisi saat ini).
        Uang masuk dan keluar dari tabel transactions dan transaction_details.
        Penjualan dan uang mengikuti filter tanggal.
    </small></p>
    <!-- TAMBAHAN: selesai -->

    <br>

    <div class="cards">

        <div class="card">
            <h3>Total Penjualan</h3>
            <div class="number">
                Rp {{ number_format($sales->total_sales, 0, ',', '.') }}
            </div>
        </div>

        <div class="card">
            <h3>Total Stok</h3>
            <div class="number">
                {{ $stock->total_stock }}
            </div>
        </div>

        <div class="card">
            <h3>Jumlah Produk</h3>
            <div class="number">
                {{ $stock->total_products }}
            </div>
        </div>

        <div class="card">
            <h3>Stok Minimum</h3>
            <div class="number">
                {{ $lowStockCount }}
            </div>
        </div>

        <div class="card">
            <h3>Uang Masuk</h3>
            <div class="number">
                Rp {{ number_format($finance->total_money_in, 0, ',', '.') }}
            </div>
        </div>

        <div class="card">
            <h3>Uang Keluar</h3>
            <div class="number">
                Rp {{ number_format($finance->total_money_out, 0, ',', '.') }}
            </div>
        </div>

    </div>

    <br>

    <h2>Menu Laporan</h2>

    <a href="{{ route('inventory.stock-card') }}">
        Kartu Stok
    </a>

    <a href="{{ route('inventory.low-stock') }}">
        Stok Minimum
    </a>

    <a href="{{ route('inventory.sales-report') }}">
        Laporan Penjualan
    </a>

</div>
</body>
</html>
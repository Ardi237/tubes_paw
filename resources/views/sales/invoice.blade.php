<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $sale->sales_number }} | Yunus Fotocopy</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #f1f5f9;
            color: #172033;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }
        .invoice {
            width: min(100%, 820px);
            margin: 0 auto;
            padding: 32px;
            background: white;
            border: 1px solid #dbe3ec;
            border-radius: 14px;
        }
        .invoice-header,
        .invoice-meta,
        .invoice-footer,
        .print-actions {
            display: flex;
            justify-content: space-between;
            gap: 18px;
        }
        .invoice-header { align-items: flex-start; margin-bottom: 26px; }
        .invoice-header h1 { margin: 0; color: #1e3a5f; }
        .invoice-header p,
        .invoice-meta p { margin: 2px 0; }
        .invoice-number { text-align: right; }
        .invoice-meta {
            padding: 16px;
            border-radius: 10px;
            background: #f8fafc;
            margin-bottom: 22px;
        }
        .paid {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-weight: 700;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; }
        .number { text-align: right; white-space: nowrap; }
        .invoice-total { margin: 22px 0; text-align: right; }
        .invoice-total strong { display: block; color: #1e3a5f; font-size: 25px; }
        .invoice-footer { color: #64748b; align-items: flex-end; }
        .print-actions { width: min(100%, 820px); margin: 18px auto 0; justify-content: flex-end; }
        .button {
            padding: 10px 16px;
            border: 0;
            border-radius: 8px;
            background: #1e3a5f;
            color: white;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
        }
        .button-secondary { background: #e2e8f0; color: #172033; }
        @media (max-width: 560px) {
            body { padding: 10px; }
            .invoice { padding: 18px 14px; }
            .invoice-header,
            .invoice-meta,
            .invoice-footer { flex-direction: column; }
            .invoice-number { text-align: left; }
            .table-wrap { overflow-x: auto; }
            th, td { padding: 9px 6px; }
            .print-actions { flex-direction: column; }
            .button { width: 100%; text-align: center; }
        }
        @media print {
            @page { margin: 12mm; }
            body { padding: 0; background: white; }
            .invoice { width: 100%; padding: 0; border: 0; border-radius: 0; }
            .print-actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="invoice">
        <header class="invoice-header">
            <div>
                <h1>YUNUS FOTOCOPY</h1>
                <p>Invoice Penjualan</p>
            </div>
            <div class="invoice-number">
                <strong>{{ $sale->sales_number }}</strong>
                <p>{{ $sale->sales_date->format('d-m-Y H:i') }}</p>
                <span class="paid">LUNAS</span>
            </div>
        </header>

        <section class="invoice-meta">
            <div>
                <small>Petugas</small>
                <p><strong>{{ $sale->user->username }}</strong></p>
            </div>
            <div>
                <small>Metode pembayaran</small>
                <p><strong>{{ $sale->paymentAccount->account_name }}</strong></p>
            </div>
            <div>
                <small>Nomor transaksi</small>
                <p><strong>{{ $sale->transaction->transaction_number }}</strong></p>
            </div>
        </section>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="number">Jumlah</th>
                        <th class="number">Harga</th>
                        <th class="number">Diskon</th>
                        <th class="number">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->details as $detail)
                        <tr>
                            <td>
                                @if($detail->saleGood)
                                    {{ $detail->saleGood->good->product->product_name }}
                                @else
                                    {{ $detail->saleService->serviceVariant->service->product->product_name }}
                                    — {{ $detail->saleService->serviceVariant->variant_name }}
                                @endif
                            </td>
                            <td class="number">{{ $detail->quantity }}</td>
                            <td class="number">Rp {{ number_format((float) $detail->unit_price, 2, ',', '.') }}</td>
                            <td class="number">Rp {{ number_format((float) $detail->discount_amount, 2, ',', '.') }}</td>
                            <td class="number">Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <section class="invoice-total">
            <small>Total pembayaran</small>
            <strong>Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}</strong>
        </section>

        <footer class="invoice-footer">
            <p>{{ $sale->description ?: 'Terima kasih telah menggunakan layanan kami.' }}</p>
            <small>Dicetak {{ now()->format('d-m-Y H:i') }}</small>
        </footer>
    </main>

    <div class="print-actions">
        <a href="{{ route('sales.show', $sale) }}" class="button button-secondary">Kembali</a>
        <button type="button" class="button" onclick="window.print()">Cetak Invoice</button>
    </div>
</body>
</html>

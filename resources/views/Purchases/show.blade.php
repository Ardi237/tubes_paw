
@extends('layouts.app')

@section('title', 'Detail Pembelian')

@section('content')

<div class="card">

    <h2>Detail Pembelian</h2>

    <p>
        <strong>Nomor Pembelian:</strong>
        {{ $purchase->purchase_number }}
    </p>

    <p>
        <strong>Supplier:</strong>
        {{ $purchase->supplier->supplier_name }}
    </p>

    <p>
        <strong>Tanggal:</strong>
        {{ $purchase->purchase_date->format('d-m-Y H:i') }}
    </p>

    <p>
        <strong>Status:</strong>
        {{ ucfirst($purchase->status) }}
    </p>

    <p>
        <strong>Catatan:</strong>
        {{ $purchase->notes ?? '-' }}
    </p>

    <hr>

    <h3>Daftar Barang</h3>

    <table>

        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Konversi</th>
                <th>Harga Beli</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>

            @foreach($purchase->details as $detail)

                <tr>

                    <td>{{ $loop->iteration }}</td>

                    <td>
                        {{ $detail->good->product->product_name }}
                    </td>

                    <td>{{ $detail->quantity }}</td>

                    <td>{{ $detail->conversion_quantity }}</td>

                    <td>
                        Rp {{ number_format((float) $detail->purchase_price, 0, ',', '.') }}
                    </td>

                    <td>
                        Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                    </td>

                </tr>

            @endforeach

        </tbody>

    </table>

    <hr>

    <h2>
        Total:
        Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}
    </h2>

    @if($purchase->status === 'draft')

        <form method="POST"
              action="{{ route('purchases.submit', $purchase->purchase_id) }}"
              style="display:inline;">

            @csrf

            <button class="btn"
                    onclick="return confirm('Ajukan pembelian ini?')">
                Ajukan Pembelian
            </button>

        </form>

        <form method="POST"
              action="{{ route('purchases.cancel', $purchase->purchase_id) }}"
              style="display:inline;">

            @csrf

            <button class="btn btn-danger"
                    onclick="return confirm('Batalkan pembelian ini?')">
                Batalkan
            </button>

        </form>

    @elseif($purchase->status === 'submitted')

        <p>
            Pembelian sudah diajukan dan menunggu proses posting
            dari transaction engine.
        </p>

    @elseif($purchase->status === 'posted')

        <p>
            Pembelian sudah diposting ke transaksi keuangan dan stok.
        </p>

    @elseif($purchase->status === 'cancelled')

        <p>Pembelian telah dibatalkan.</p>

    @endif

    <br><br>

    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">
        Kembali
    </a>

</div>

@endsection

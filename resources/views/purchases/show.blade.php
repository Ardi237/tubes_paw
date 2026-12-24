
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
        <x-ui.status :value="$purchase->status" />
    </p>

    @if($purchase->paymentAccount)
        <p>
            <strong>Akun Pembayaran:</strong>
            {{ $purchase->paymentAccount->account_name }}
        </p>
    @endif

    @if($purchase->transaction)
        <p>
            <strong>Nomor Transaksi:</strong>
            <a class="text-link"
               href="{{ route('finance.index') }}#transaction-{{ $purchase->transaction_id }}">
                {{ $purchase->transaction->transaction_number }}
            </a>
        </p>
    @endif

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

            <label for="payment_account_id">Bayar dari akun</label>
            <select id="payment_account_id" name="payment_account_id" required>
                <option value="">Pilih akun pembayaran</option>
                @foreach($paymentAccounts as $account)
                    <option value="{{ $account->account_id }}" @selected(old('payment_account_id') == $account->account_id)>
                        {{ $account->account_name }}
                        — Saldo Rp {{ number_format((float) $account->balance->current_balance, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>

            @if($paymentAccounts->isEmpty())
                <p class="text-danger">
                    Belum ada akun pembayaran aktif yang memiliki saldo.
                </p>
            @endif

            <button class="btn"
                    type="submit"
                    @disabled($paymentAccounts->isEmpty())
                    onclick="return confirm('Ajukan pembelian ini?')">
                Ajukan dan Posting Pembelian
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
            Pembelian sedang diproses oleh transaction engine.
        </p>

    @elseif($purchase->status === 'posted')

        <p>
            Pembelian sudah diposting ke stok dan transaksi keuangan.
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

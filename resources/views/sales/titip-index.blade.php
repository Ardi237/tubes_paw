@extends('layouts.app')

@section('title', 'Cari Pesanan Titip')

@section('content')
<div class="page-header">
    <div>
        <h1>Cari Pesanan Titip</h1>
        <p>Cari dengan nomor WhatsApp pelanggan. Satu nomor dapat memiliki beberapa pesanan.</p>
    </div>
    <div class="actions">
        <a href="{{ route('sales.create') }}" class="btn">Buat Pesanan</a>
        <a href="{{ route('sales.index') }}" class="btn btn-secondary">Penjualan</a>
    </div>
</div>

<form method="GET" action="{{ route('sales.titip.index') }}" class="card" style="margin-bottom: 18px;">
    <div class="form-group">
        <label for="whatsapp_number">Nomor WhatsApp</label>
        <input id="whatsapp_number" type="search" name="whatsapp_number" value="{{ $phone }}"
            maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel">
        @error('whatsapp_number')<small class="form-error">{{ $message }}</small>@enderror
    </div>
    <button type="submit" class="btn">Cari Pesanan</button>
    @if($phone !== '')
        <a href="{{ route('sales.titip.index') }}" class="btn btn-secondary">Tampilkan Semua</a>
    @endif
</form>

<div class="card list-panel">
    <x-ui.list-summary :paginator="$orders" name="pesanan" />
    @if($orders->isEmpty())
        <div class="list-empty">{{ $phone !== '' ? 'Tidak ada pesanan untuk nomor WhatsApp tersebut.' : 'Belum ada pesanan titip.' }}</div>
    @else
        <div class="table-responsive">
            <table class="data-table list-table">
                <thead>
                    <tr>
                        <th scope="col">Nomor Pesanan</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Nomor WA</th>
                        <th scope="col">Rincian</th>
                        <th scope="col">Total</th>
                        <th scope="col">Pembayaran</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>{{ $order->sales_number }}</td>
                            <td>{{ $order->accepted_at?->format('d-m-Y H:i') ?? $order->sales_date->format('d-m-Y H:i') }}</td>
                            <td>{{ $order->whatsapp_number }}</td>
                            <td>
                                @foreach($order->details as $detail)
                                    <div>{{ $detail->item_name_snapshot }} × {{ $detail->quantity }}</div>
                                @endforeach
                            </td>
                            <td class="cell-number">Rp {{ number_format((float) $order->total_amount, 2, ',', '.') }}</td>
                            <td>
                                @if($order->status === 'cancelled')
                                    Dibatalkan
                                @elseif($order->status === 'posted' && $order->payment?->confirmed_at)
                                    Lunas
                                @else
                                    Belum dibayar
                                @endif
                            </td>
                            <td><a href="{{ route('sales.show', $order) }}" class="btn btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if($orders->hasPages())
        <div class="list-pagination">{{ $orders->onEachSide(1)->links('pagination.list') }}</div>
    @endif
</div>
@endsection

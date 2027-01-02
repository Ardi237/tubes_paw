@push('styles')
<link rel="stylesheet" href="{{ asset('css/sales-payment.css') }}">
@endpush
@php($isTitipPayment = $sale->order_mode === 'titip')

<form method="POST" action="{{ route('sales.submit', $sale) }}" class="sales-payment-form"
    data-payment-form data-total="{{ $sale->total_amount }}" data-employee="{{ $isEmployee ? '1' : '0' }}"
    data-confirm-title="Konfirmasi pembayaran?"
    data-confirm-message="{{ $isTitipPayment ? 'Pastikan pembayaran sudah diterima. Pesanan akan ditandai lunas dan pemasukan dicatat.' : 'Pembayaran akan dicatat, stok barang akan berkurang, dan penjualan diposting.' }}"
    data-confirm-action="Ya, konfirmasi pembayaran">
    @csrf
    <div class="sales-payment-total"><span>Total yang harus dibayar</span><strong>Rp {{ number_format((float) $sale->total_amount, 2, ',', '.') }}</strong></div>

    <div class="form-group">
        <label for="payment_method">Metode pembayaran</label>
        <select id="payment_method" name="payment_method" required data-payment-method>
            <option value="">Pilih metode</option>
            <option value="cash" @selected(old('payment_method') === 'cash')>Tunai</option>
            <option value="non_cash" @selected(old('payment_method') === 'non_cash')>{{ $isTitipPayment ? 'QRIS' : 'Non-tunai' }}</option>
        </select>
    </div>

    <div class="form-group" data-cash-wrap hidden>
        <label for="cash_received">Uang tunai diterima (Rp)</label>
        <input id="cash_received" name="cash_received" type="number" min="0" step="0.01"
            value="{{ old('cash_received') }}" inputmode="decimal" data-cash-received>
        <small data-cash-warning></small>
        <div class="sales-payment-change"><span>Kembalian</span><strong data-cash-change>Rp 0,00</strong></div>
    </div>

    <div class="form-group" data-noncash-wrap hidden>
        @if($isTitipPayment)
            <p>Pastikan pembayaran QRIS sudah terlihat masuk sebelum dikonfirmasi.</p>
        @endif
        <label for="payment_reference">Referensi pembayaran <small>(opsional)</small></label>
        <input id="payment_reference" name="payment_reference" type="text" maxlength="100" value="{{ old('payment_reference') }}">
        <label class="sales-payment-confirm" for="payment_confirmed">
            <input id="payment_confirmed" name="payment_confirmed" type="checkbox" value="1" @checked(old('payment_confirmed')) data-payment-confirmed>
            Saya telah memastikan pembayaran {{ $isTitipPayment ? 'QRIS' : 'non-tunai' }} diterima.
        </label>
    </div>

    <button type="submit" class="btn" data-payment-submit>
        Konfirmasi Pembayaran
    </button>
</form>

@push('scripts')
<script src="{{ asset('js/sales-payment.js') }}" defer></script>
@endpush

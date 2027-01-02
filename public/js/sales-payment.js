(() => {
    const form = document.querySelector('[data-payment-form]');
    if (!form) return;

    const method = form.querySelector('[data-payment-method]');
    const cashWrap = form.querySelector('[data-cash-wrap]');
    const cash = form.querySelector('[data-cash-received]');
    const cashWarning = form.querySelector('[data-cash-warning]');
    const changeOutput = form.querySelector('[data-cash-change]');
    const noncashWrap = form.querySelector('[data-noncash-wrap]');
    const confirmed = form.querySelector('[data-payment-confirmed]');
    const totalCents = Math.round(Number(form.dataset.total) * 100);
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });

    function update() {
        const isCash = method.value === 'cash';
        const isNoncash = method.value === 'non_cash';
        cashWrap.hidden = !isCash;
        noncashWrap.hidden = !isNoncash;
        cash.required = isCash;
        confirmed.required = isNoncash;

        const received = Math.round(Number(cash.value || 0) * 100);
        const shortfall = isCash && cash.value !== '' && received < totalCents;
        cash.setCustomValidity(shortfall ? 'Uang diterima kurang dari total.' : '');
        cashWarning.textContent = shortfall ? 'Uang diterima kurang dari total penjualan.' : '';
        changeOutput.textContent = currency.format(Math.max(0, received - totalCents) / 100);
    }

    method.addEventListener('change', update);
    cash.addEventListener('input', update);
    update();
})();

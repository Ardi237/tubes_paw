(() => {
    const form = document.querySelector('[data-payment-form]');
    if (!form) return;

    const method = form.querySelector('[data-payment-method]');
    const accountWrap = form.querySelector('[data-payment-account-wrap]');
    const account = form.querySelector('[data-payment-account]');
    const cashWrap = form.querySelector('[data-cash-wrap]');
    const cash = form.querySelector('[data-cash-received]');
    const cashWarning = form.querySelector('[data-cash-warning]');
    const changeOutput = form.querySelector('[data-cash-change]');
    const noncashWrap = form.querySelector('[data-noncash-wrap]');
    const confirmed = form.querySelector('[data-payment-confirmed]');
    const isEmployee = form.dataset.employee === '1';
    const totalCents = Math.round(Number(form.dataset.total) * 100);
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });

    function update() {
        const isCash = method.value === 'cash';
        const isNoncash = method.value === 'non_cash';
        cashWrap.hidden = !isCash;
        noncashWrap.hidden = !isNoncash;
        cash.required = isCash;
        confirmed.required = isNoncash;

        if (accountWrap && account) {
            accountWrap.hidden = !method.value || (isEmployee && isCash);
            account.required = !accountWrap.hidden;
            [...account.options].forEach((option) => {
                if (!option.value) return;
                option.hidden = option.dataset.kind !== method.value;
                option.disabled = option.dataset.kind !== method.value;
            });
            if (account.selectedOptions[0]?.disabled) account.value = '';
        }

        const received = Math.round(Number(cash.value || 0) * 100);
        const shortfall = isCash && cash.value !== '' && received < totalCents;
        cash.setCustomValidity(shortfall ? 'Uang diterima kurang dari total.' : '');
        cashWarning.textContent = shortfall ? 'Uang diterima kurang dari total penjualan.' : '';
        changeOutput.textContent = currency.format(Math.max(0, received - totalCents) / 100);
    }

    method.addEventListener('change', update);
    cash.addEventListener('input', update);
    account?.addEventListener('change', update);
    update();
})();

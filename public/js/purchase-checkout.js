(() => {
    const form = document.getElementById('purchase_form');
    if (!form) return;
    const items = document.getElementById('purchase_items');
    const addButton = document.getElementById('add_item');
    const account = document.getElementById('payment_account_id');
    const button = document.getElementById('confirm_purchase');
    const money = cents => 'Rp ' + (cents / 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let busy = false;

    function reindex() {
        items.querySelectorAll('.purchase-row').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach(field => field.name = field.name.replace(/details\[[^\]]+\]/, `details[${index}]`));
            row.querySelectorAll('[id]').forEach(field => field.id = field.id.replace(/-(?:\d+|__INDEX__)$/, `-${index}`));
            row.querySelectorAll('label[for]').forEach(label => label.htmlFor = label.htmlFor.replace(/-(?:\d+|__INDEX__)$/, `-${index}`));
            row.querySelector('.remove-row').disabled = items.children.length === 1;
        });
        addButton.disabled = items.children.length >= 100;
    }

    function filter(row) {
        const supplier = row.querySelector('.supplier-select').value;
        const search = row.querySelector('.item-search').value.trim().toLocaleLowerCase('id-ID');
        const select = row.querySelector('.mapping-select');
        Array.from(select.options).forEach(option => {
            if (!option.value) return;
            const wrongSupplier = supplier && option.dataset.supplierId !== supplier;
            const wrongSearch = search && !option.dataset.search.toLocaleLowerCase('id-ID').includes(search);
            option.hidden = Boolean(wrongSupplier || (wrongSearch && !option.selected));
            option.disabled = Boolean(wrongSupplier);
            if (wrongSupplier && option.selected) select.value = '';
        });
    }

    function refresh() {
        const groups = new Map();
        const seen = new Set();
        let total = 0;
        let complete = true;
        items.querySelectorAll('.purchase-row').forEach(row => {
            const select = row.querySelector('.mapping-select');
            const option = select.selectedOptions[0];
            const quantityInput = row.querySelector('.quantity-input');
            const priceInput = row.querySelector('.price-input');
            const quantity = Number(quantityInput.value) || 0;
            const price = priceInput.value === '' ? Number(option?.dataset.price || 0) : Number(priceInput.value);
            const subtotal = Math.round((Number.isFinite(price) ? price : 0) * 100) * quantity;
            select.setCustomValidity(seen.has(select.value) ? 'Barang dari supplier ini sudah dipilih pada baris lain.' : '');
            if (select.value) seen.add(select.value);
            complete = complete && Boolean(select.value) && !select.validationMessage;
            quantityInput.min = option?.dataset.minimum || 1;
            row.querySelector('.conversion-hint').textContent = select.validationMessage && select.value
                ? select.validationMessage : select.value
                ? `${quantity} ${option.dataset.purchaseUnit} × ${option.dataset.conversion} ${option.dataset.stockUnit} = ${quantity * Number(option.dataset.conversion)} ${option.dataset.stockUnit} masuk. Minimum pembelian ${option.dataset.minimum} ${option.dataset.purchaseUnit}.`
                : 'Pilih barang untuk melihat satuan dan jumlah stok masuk.';
            row.querySelector('.subtotal').textContent = money(subtotal);
            if (!select.value) return;
            const supplier = option.dataset.supplierId;
            const group = groups.get(supplier) || { name: option.dataset.supplierName, count: 0, total: 0 };
            group.count++;
            group.total += subtotal;
            groups.set(supplier, group);
            total += subtotal;
        });
        const summary = document.getElementById('supplier_summary');
        summary.replaceChildren();
        for (const group of groups.values()) {
            const row = document.createElement('tr');
            for (const value of [group.name, group.count, money(group.total)]) {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.append(cell);
            }
            summary.append(row);
        }
        if (!groups.size) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 3;
            cell.textContent = 'Belum ada barang dipilih.';
            row.append(cell);
            summary.append(row);
        }
        document.getElementById('grand_total').textContent = money(total);
        const balance = Math.round(Number(account.selectedOptions[0]?.dataset.balance || 0) * 100);
        const insufficient = Boolean(account.value) && total > balance;
        const validTotal = Number.isSafeInteger(total) && total > 0 && total <= 999999999999999;
        const hint = document.getElementById('balance_hint');
        hint.textContent = !account.value ? 'Pilih akun sumber pembayaran.' : insufficient
            ? 'Saldo tidak cukup untuk seluruh pembelian.' : `Perkiraan sisa saldo: ${money(balance - total)}.`;
        hint.classList.toggle('text-danger', insufficient);
        button.disabled = busy || !complete || !validTotal || insufficient || account.options.length <= 1 || Array.from(groups.values()).some(group => group.total <= 0);
        form.dataset.confirmMessage = `${groups.size} supplier, total ${money(total)}. Stok akan bertambah dan saldo akun berkurang. Pastikan barang diterima dan pembayaran sudah dilakukan.`;
    }

    addButton.addEventListener('click', () => {
        if (items.children.length >= 100) return;
        items.append(document.getElementById('purchase_row_template').content.cloneNode(true));
        reindex();
        refresh();
        items.lastElementChild.querySelector('.supplier-select').focus();
    });
    items.addEventListener('click', event => {
        const remove = event.target.closest('.remove-row');
        if (!remove || items.children.length <= 1) return;
        remove.closest('.purchase-row').remove();
        reindex();
        refresh();
    });
    items.addEventListener('input', event => {
        if (event.target.matches('.item-search')) filter(event.target.closest('.purchase-row'));
        refresh();
    });
    items.addEventListener('change', event => {
        const row = event.target.closest('.purchase-row');
        if (event.target.matches('.supplier-select')) {
            const before = row.querySelector('.mapping-select').value;
            filter(row);
            if (before !== row.querySelector('.mapping-select').value) row.querySelector('.price-input').value = '';
        }
        if (event.target.matches('.mapping-select')) {
            const option = event.target.selectedOptions[0];
            row.querySelector('.price-input').value = option?.dataset.price || '';
            row.querySelector('.supplier-select').value = option?.dataset.supplierId || '';
            row.querySelector('.quantity-input').value = Math.max(Number(row.querySelector('.quantity-input').value) || 1, Number(option?.dataset.minimum || 1));
            filter(row);
        }
        refresh();
    });
    account.addEventListener('change', refresh);
    document.addEventListener('submit', event => {
        if (event.target !== form || form.dataset.confirmApproved !== 'true') return;
        if (busy) { event.preventDefault(); return; }
        busy = true;
        button.disabled = true;
        button.textContent = 'Memproses Pembelian…';
    });
    window.addEventListener('pageshow', () => { busy = false; button.textContent = 'Konfirmasi Pembelian'; refresh(); });
    reindex();
    items.querySelectorAll('.purchase-row').forEach(filter);
    refresh();
})();
